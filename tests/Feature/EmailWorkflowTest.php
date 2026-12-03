<?php

namespace Tests\Feature;

use App\Jobs\SendNewsletterCampaign;
use App\Listeners\HandleResendEmailEvent;
use App\Livewire\SiteVisitForm;
use App\Mail\BookingConfirmationMail;
use App\Mail\InvoiceMail;
use App\Mail\InvoiceOverdueReminderMail;
use App\Mail\NewSiteVisitNotificationMail;
use App\Mail\NewsletterMail;
use App\Mail\NewsletterPreviewMail;
use App\Mail\PaymentReceiptMail;
use App\Mail\QuoteMail;
use App\Mail\SiteVisitConfirmationMail;
use App\Mail\SubscriberWelcomeMail;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\EmailEvent;
use App\Models\Invoice;
use App\Models\NewsletterCampaign;
use App\Models\Payment;
use App\Models\Quote;
use App\Models\Service;
use App\Models\SiteVisitRequest;
use App\Models\Subscriber;
use App\Models\User;
use App\Support\NewsletterBatchSender;
use App\Support\NewsletterHtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Mockery;
use Resend\Contracts\Client as ResendClient;
use Resend\Laravel\Events\EmailOpened;
use Tests\TestCase;

class EmailWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_branded_whatsapp_link_opens_the_hub_widget_on_the_home_page(): void
    {
        $this->get(route('whatsapp.redirect', ['text' => 'Hello CuciNow']))
            ->assertRedirect(route('home', ['whatsapp' => 1]));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('https://hub.cucinow.co/widget.js', false)
            ->assertSee('data-cucinow-wa', false)
            ->assertDontSee('https://wa.me/', false);
    }

    public function test_site_visit_submission_queues_customer_and_team_emails(): void
    {
        Mail::fake();
        $service = Service::create(['code' => 'office-cleaning', 'name' => 'Office Cleaning', 'unit' => 'job', 'is_active' => true]);

        Livewire::test(SiteVisitForm::class)
            ->set('cleanTypes', ['general_cleaning', 'carpet_cleaning'])
            ->set('spaceType', 'office')
            ->set('name', 'Aina Rahman')
            ->set('phone', '0123456789')
            ->set('email', 'aina@example.com')
            ->set('preferredDate', now()->addDay()->format('Y-m-d'))
            ->set('preferredTimeSlot', 'morning')
            ->call('submit')
            ->assertHasNoErrors();

        Mail::assertQueued(SiteVisitConfirmationMail::class, fn ($mail) => $mail->hasTo('aina@example.com'));
        Mail::assertQueued(NewSiteVisitNotificationMail::class, fn ($mail) => $mail->hasTo(config('company.notifications_email')));
    }

    public function test_admin_can_queue_transactional_customer_emails(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['is_active' => true]);
        $customer = Customer::create(['name' => 'Example Customer', 'phone' => '0111111111', 'email' => 'customer@example.com']);
        $quote = Quote::create(['quote_number' => 'Q-EMAIL-1', 'customer_id' => $customer->id, 'status' => 'draft', 'subtotal' => 250, 'total' => 250, 'valid_until' => now()->addDays(14), 'service_address' => 'Example Tower']);
        $quote->items()->create(['description' => 'Office Cleaning', 'quantity' => 1, 'unit' => 'job', 'unit_price' => 250, 'amount' => 250]);
        $invoice = Invoice::create(['invoice_number' => 'INV-EMAIL-1', 'customer_id' => $customer->id, 'quote_id' => $quote->id, 'status' => 'draft', 'issued_at' => today(), 'due_at' => today()->addDays(14), 'subtotal' => 250, 'total' => 250, 'balance' => 250]);
        $invoice->items()->create(['description' => 'Office Cleaning', 'quantity' => 1, 'unit' => 'job', 'unit_price' => 250, 'amount' => 250]);

        $this->actingAs($admin)->post(route('admin.quotes.send', $quote))->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.invoices.send', $invoice))->assertSessionHas('success');
        $this->assertDatabaseHas('quotes', ['id' => $quote->id, 'status' => 'draft', 'sent_at' => null]);
        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'status' => 'draft', 'sent_at' => null]);
        $this->assertSame(2, EmailEvent::where('event_type', 'app.queued')->count());
        $this->actingAs($admin)->post(route('admin.quotes.book', $quote), ['scheduled_start' => now()->addDay()->format('Y-m-d H:i:s')])->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.invoices.payments', $invoice), ['amount' => 100, 'method' => 'fpx', 'paid_at' => now()->format('Y-m-d H:i:s'), 'reference' => 'TEST-PAYMENT'])->assertSessionHas('success');

        Mail::assertQueued(QuoteMail::class, fn ($mail) => $mail->hasTo('customer@example.com'));
        Mail::assertQueued(InvoiceMail::class, fn ($mail) => $mail->hasTo('customer@example.com'));
        Mail::assertQueued(BookingConfirmationMail::class, fn ($mail) => $mail->hasTo('customer@example.com'));
        Mail::assertQueued(PaymentReceiptMail::class, fn ($mail) => $mail->hasTo('customer@example.com'));
    }

    public function test_subscriber_receives_welcome_email_and_can_unsubscribe(): void
    {
        Mail::fake();

        $this->post(route('newsletter.store'), ['email' => 'reader@example.com'])->assertSessionHas('newsletter_success');
        $subscriber = Subscriber::where('email', 'reader@example.com')->firstOrFail();

        Mail::assertQueued(SubscriberWelcomeMail::class, fn ($mail) => $mail->hasTo('reader@example.com'));

        $url = URL::signedRoute('newsletter.unsubscribe', ['subscriber' => $subscriber->id]);
        $this->get($url)->assertOk()->assertSee('You have been unsubscribed');
        $this->assertDatabaseHas('subscribers', ['id' => $subscriber->id, 'status' => 'unsubscribed']);
    }

    public function test_campaign_dispatch_submits_active_subscribers_as_a_batch(): void
    {
        Subscriber::create(['email' => 'one@example.com', 'status' => 'subscribed', 'subscribed_at' => now()]);
        Subscriber::create(['email' => 'two@example.com', 'status' => 'subscribed', 'subscribed_at' => now()]);
        Subscriber::create(['email' => 'off@example.com', 'status' => 'unsubscribed', 'subscribed_at' => now()]);
        $campaign = NewsletterCampaign::create(['name' => 'Test', 'subject' => 'A cleaner workspace', 'content' => 'Campaign content', 'status' => 'queued']);
        $batchSender = Mockery::mock(NewsletterBatchSender::class);
        $batchSender->shouldReceive('send')
            ->once()
            ->withArgs(fn ($sentCampaign, $subscribers, $batchNumber): bool => $sentCampaign->is($campaign)
                && $subscribers->pluck('email')->all() === ['one@example.com', 'two@example.com']
                && $batchNumber === 1);

        (new SendNewsletterCampaign($campaign->id))->handle(batchSender: $batchSender);

        $campaign->refresh();
        $this->assertSame('sent', $campaign->status);
        $this->assertSame(2, $campaign->recipient_count);
        $this->assertNotNull($campaign->sent_at);
    }

    public function test_campaign_dispatch_sends_one_resend_batch_per_queue_execution(): void
    {
        config(['newsletter.batch_size' => 100]);
        Subscriber::insert(collect(range(1, 205))->map(fn (int $number): array => [
            'email' => "subscriber{$number}@example.com",
            'status' => 'subscribed',
            'source' => 'test',
            'subscribed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ])->all());
        $campaign = NewsletterCampaign::create(['name' => 'Large list', 'subject' => 'Subject', 'content' => 'Content', 'status' => 'queued']);
        $batchSizes = [];
        $batchNumbers = [];
        $batchSender = Mockery::mock(NewsletterBatchSender::class);
        $batchSender->shouldReceive('send')
            ->times(3)
            ->andReturnUsing(function ($sentCampaign, $subscribers, $batchNumber) use (&$batchSizes, &$batchNumbers, $campaign): void {
                $this->assertTrue($sentCampaign->is($campaign));
                $batchSizes[] = $subscribers->count();
                $batchNumbers[] = $batchNumber;
            });

        (new SendNewsletterCampaign($campaign->id))->handle(batchSender: $batchSender);
        $campaign->refresh();
        $this->assertSame('sending', $campaign->status);
        $this->assertSame(100, $campaign->processed_count);
        $this->assertSame(1, $campaign->delivery_batch_number);
        $this->assertNotNull($campaign->next_batch_at);

        // The audience ceiling is frozen when delivery starts.
        Subscriber::create([
            'email' => 'late-subscriber@example.com',
            'status' => 'subscribed',
            'subscribed_at' => now(),
        ]);

        // A duplicate/stale job cannot advance or resend the campaign.
        (new SendNewsletterCampaign($campaign->id))->handle(batchSender: $batchSender);

        (new SendNewsletterCampaign(
            $campaign->id,
            (int) $campaign->delivery_cursor,
            (int) $campaign->delivery_batch_number + 1,
        ))->handle(batchSender: $batchSender);
        $campaign->refresh();
        $this->assertSame('sending', $campaign->status);
        $this->assertSame(200, $campaign->processed_count);

        (new SendNewsletterCampaign(
            $campaign->id,
            (int) $campaign->delivery_cursor,
            (int) $campaign->delivery_batch_number + 1,
        ))->handle(batchSender: $batchSender);

        $this->assertSame([100, 100, 5], $batchSizes);
        $this->assertSame([1, 2, 3], $batchNumbers);
        $campaign->refresh();
        $this->assertSame(205, $campaign->recipient_count);
        $this->assertSame(205, $campaign->processed_count);
        $this->assertSame('sent', $campaign->status);
        $this->assertNull($campaign->next_batch_at);
        $this->assertSame(205, $campaign->delivery_cursor);
    }

    public function test_newsletter_batch_sender_preserves_personalisation_unsubscribe_and_analytics_tags(): void
    {
        config([
            'app.url' => 'https://cucinow.co',
            'mail.from.address' => 'hello@cucinow.co',
            'mail.from.name' => 'CuciNow.co by Thursina',
            'company.email' => 'hello@cucinow.co',
        ]);
        $campaign = NewsletterCampaign::create([
            'name' => 'Personalised batch',
            'subject' => 'Hello {FirstName}',
            'preview_text' => 'Prepared for {Email}',
            'content' => '<p>Hi {Name}.</p>',
            'status' => 'sending',
        ]);
        $subscriber = Subscriber::create([
            'name' => 'Aina Rahman',
            'email' => 'aina@example.com',
            'status' => 'subscribed',
            'subscribed_at' => now(),
        ]);
        $batchService = Mockery::mock();
        $batchService->shouldReceive('send')
            ->once()
            ->withArgs(function (array $messages, array $options) use ($campaign, $subscriber): bool {
                $this->assertCount(1, $messages);
                $message = $messages[0];
                $this->assertSame('CuciNow.co by Thursina <hello@cucinow.co>', $message['from']);
                $this->assertSame(['aina@example.com'], $message['to']);
                $this->assertSame('Hello Aina', $message['subject']);
                $this->assertStringContainsString('Hi Aina Rahman.', $message['html']);
                $this->assertStringContainsString('/newsletter/unsubscribe/', $message['html']);
                $this->assertStringContainsString('?ref=newsletter', $message['html']);
                $this->assertStringContainsString('?ref=newsletter#site-visit', $message['html']);
                $this->assertStringContainsString('Hi Aina Rahman.', $message['text']);
                $this->assertStringContainsString('/newsletter/unsubscribe/', $message['text']);
                $this->assertStringContainsString('?ref=newsletter#site-visit', $message['text']);
                $this->assertSame('List-Unsubscribe=One-Click', $message['headers']['List-Unsubscribe-Post']);
                $this->assertSame([
                    ['name' => 'category', 'value' => 'newsletter'],
                    ['name' => 'campaign_id', 'value' => (string) $campaign->id],
                    ['name' => 'subscriber_id', 'value' => (string) $subscriber->id],
                ], $message['tags']);
                $this->assertSame("newsletter-campaign-{$campaign->id}-batch-1", $options['idempotency_key']);
                $this->assertSame('strict', $options['batch_validation']);

                return true;
            });
        $resend = Mockery::mock(ResendClient::class);
        $resend->shouldReceive('batch')->once()->andReturn($batchService);

        (new NewsletterBatchSender($resend))->send($campaign, collect([$subscriber]), 1);
    }

    public function test_failed_partial_campaign_resumes_from_its_next_batch_without_becoming_editable(): void
    {
        config(['newsletter.batch_size' => 2]);
        foreach (range(1, 3) as $number) {
            Subscriber::create([
                'email' => "resume{$number}@example.com",
                'status' => 'subscribed',
                'subscribed_at' => now(),
            ]);
        }
        $campaign = NewsletterCampaign::create([
            'name' => 'Resume test',
            'subject' => 'Subject',
            'content' => 'Content',
            'status' => 'queued',
        ]);
        $sender = Mockery::mock(NewsletterBatchSender::class);
        $sender->shouldReceive('send')->once();
        (new SendNewsletterCampaign($campaign->id))->handle(batchSender: $sender);
        $campaign->refresh();

        $failedBatch = new SendNewsletterCampaign(
            $campaign->id,
            (int) $campaign->delivery_cursor,
            (int) $campaign->delivery_batch_number + 1,
        );
        $failedBatch->failed(new \RuntimeException('Temporary provider failure'));
        $campaign->refresh();
        $this->assertSame('failed', $campaign->status);
        $this->assertSame(2, $campaign->processed_count);

        $admin = User::factory()->create(['is_active' => true]);
        $this->actingAs($admin)->get(route('admin.campaigns.edit', $campaign))
            ->assertRedirect(route('admin.campaigns.index'));

        Queue::fake();
        $this->actingAs($admin)->post(route('admin.campaigns.send', $campaign))
            ->assertSessionHas('success');
        Queue::assertPushed(SendNewsletterCampaign::class, fn (SendNewsletterCampaign $job): bool => $job->campaignId === $campaign->id
            && $job->expectedCursor === (int) $campaign->delivery_cursor
            && $job->expectedBatchNumber === 2
        );
    }

    public function test_admin_send_now_queues_campaign_dispatch_job(): void
    {
        Queue::fake();
        $admin = User::factory()->create(['is_active' => true]);
        $campaign = NewsletterCampaign::create(['name' => 'Test', 'subject' => 'Subject', 'content' => 'Content', 'status' => 'draft']);

        $this->actingAs($admin)->post(route('admin.campaigns.send', $campaign))->assertSessionHas('success');

        Queue::assertPushed(SendNewsletterCampaign::class, fn ($job) => $job->campaignId === $campaign->id && $job->queue === 'newsletters');
        $this->assertDatabaseHas('newsletter_campaigns', ['id' => $campaign->id, 'status' => 'queued']);
    }

    public function test_admin_can_build_a_sanitized_html_newsletter(): void
    {
        $admin = User::factory()->create(['is_active' => true]);

        $this->actingAs($admin)
            ->get(route('admin.campaigns.index'))
            ->assertOk()
            ->assertSee('data-html-editor', false)
            ->assertSee('data-editor-image-button', false)
            ->assertSee('data-editor-merge-tag="{Name}"', false)
            ->assertSee('data-editor-merge-tag="{UnsubscribeURL}"', false)
            ->assertSee('&lt;/&gt; HTML', false);

        $this->actingAs($admin)->post(route('admin.campaigns.store'), [
            'name' => 'HTML campaign',
            'subject' => 'A cleaner workplace',
            'preview_text' => 'Professional cleaning notes',
            'content' => '<h2>Welcome</h2><p onclick="alert(1)">A <strong>cleaner</strong> workplace.</p><a href="https://cucinow.co">Book now</a><a href="javascript:alert(1)">Unsafe</a><script>alert(1)</script>',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $campaign = NewsletterCampaign::where('name', 'HTML campaign')->firstOrFail();

        $this->assertStringContainsString('<h2', $campaign->content);
        $this->assertStringContainsString('<strong>cleaner</strong>', $campaign->content);
        $this->assertStringContainsString('href="https://cucinow.co"', $campaign->content);
        $this->assertStringNotContainsString('onclick', $campaign->content);
        $this->assertStringNotContainsString('javascript:', $campaign->content);
        $this->assertStringNotContainsString('<script', $campaign->content);

        $subscriber = Subscriber::create(['email' => 'html@example.com', 'status' => 'subscribed', 'subscribed_at' => now()]);
        $rendered = (new NewsletterMail($campaign, $subscriber))->render();

        $this->assertStringContainsString('<strong>cleaner</strong>', $rendered);
        $this->assertStringNotContainsString('onclick', $rendered);
    }

    public function test_newsletter_merge_tags_personalize_subject_preview_and_content(): void
    {
        config(['app.url' => 'https://cucinow.co']);

        $campaign = NewsletterCampaign::create([
            'name' => 'Personalised campaign',
            'subject' => 'A cleaner space for {FirstName}',
            'preview_text' => 'Prepared for {Name} at {Email}',
            'content' => '<p>Hello {FirstName},</p><p>{Name} · {Email}</p><p><a href="{WebsiteURL}">Visit CuciNow</a> · <a href="{UnsubscribeURL}">Unsubscribe</a></p>',
            'status' => 'draft',
        ]);
        $subscriber = Subscriber::create([
            'name' => 'Aina Rahman',
            'email' => 'aina@example.com',
            'status' => 'subscribed',
            'subscribed_at' => now(),
        ]);

        $mail = new NewsletterMail($campaign, $subscriber);
        $rendered = $mail->render();

        $this->assertSame('A cleaner space for Aina', $mail->envelope()->subject);
        $this->assertSame('Prepared for Aina Rahman at aina@example.com', $mail->previewLine);
        $this->assertStringContainsString('Hello Aina,', $rendered);
        $this->assertStringContainsString('Aina Rahman · aina@example.com', $rendered);
        $this->assertStringContainsString('?ref=newsletter"', $rendered);
        $this->assertStringContainsString('?ref=newsletter#site-visit"', $rendered);
        $this->assertStringContainsString('/newsletter/unsubscribe/', $rendered);
        $this->assertStringNotContainsString('{FirstName}', $rendered);
        $this->assertStringNotContainsString('{UnsubscribeURL}', $rendered);
    }

    public function test_newsletter_name_merge_tags_use_a_friendly_fallback(): void
    {
        $campaign = NewsletterCampaign::create([
            'name' => 'Fallback campaign',
            'subject' => 'Hello {FirstName}',
            'content' => '<p>Hi {Name}, welcome to CuciNow.</p>',
            'status' => 'draft',
        ]);
        $subscriber = Subscriber::create([
            'email' => 'unnamed@example.com',
            'status' => 'subscribed',
            'subscribed_at' => now(),
        ]);

        $mail = new NewsletterMail($campaign, $subscriber);

        $this->assertSame('Hello there', $mail->envelope()->subject);
        $this->assertStringContainsString('Hi there, welcome to CuciNow.', $mail->render());
    }

    public function test_admin_can_upload_a_safe_newsletter_image(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_active' => true]);

        $response = $this->actingAs($admin)->postJson(route('admin.campaigns.images.store'), [
            'image' => UploadedFile::fake()->image('clean-office.jpg', 1200, 630),
            'alt' => 'A professionally cleaned office',
        ]);

        $response->assertOk()->assertJsonPath('alt', 'A professionally cleaned office');
        $this->assertCount(1, Storage::disk('public')->allFiles('newsletters'));

        $url = $response->json('url');
        $sanitized = app(NewsletterHtmlSanitizer::class)->sanitize(
            '<img src="'.$url.'" alt="A clean office" onerror="alert(1)"><img src="https://example.com/tracker.gif" alt="Tracker">',
        );

        $this->assertStringContainsString('src="'.$url.'"', $sanitized);
        $this->assertStringContainsString('alt="A clean office"', $sanitized);
        $this->assertStringNotContainsString('onerror', $sanitized);
        $this->assertStringNotContainsString('example.com', $sanitized);
    }

    public function test_public_newsletter_image_fallback_serves_only_existing_images(): void
    {
        Storage::fake('public');
        $path = 'newsletters/2026/10/campaign-image.png';
        Storage::disk('public')->put($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScL6WQAAAABJRU5ErkJggg=='));

        $response = $this->get(route('newsletter.images.show', [
            'year' => '2026',
            'month' => '10',
            'filename' => 'campaign-image.png',
        ]));

        $response
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $cacheControl = $response->headers->get('Cache-Control');

        $this->assertStringContainsString('public', $cacheControl);
        $this->assertStringContainsString('max-age=31536000', $cacheControl);
        $this->assertStringContainsString('immutable', $cacheControl);

        $this->get('/storage/newsletters/2026/10/missing.png')->assertNotFound();

        $disallowedFile = $this->get('/storage/newsletters/2026/10/not-an-image.pdf');

        $this->assertContains($disallowedFile->getStatusCode(), [403, 404]);
    }

    public function test_admin_can_send_an_immediate_newsletter_preview(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['is_active' => true, 'email' => 'admin-preview@example.com']);

        $this->actingAs($admin)->post(route('admin.campaigns.store'), [
            'action' => 'test',
            'name' => 'Preview campaign',
            'subject' => 'Preview subject',
            'preview_text' => 'Preview text',
            'content' => '<p>Preview <strong>message</strong>.</p>',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        Mail::assertSent(NewsletterPreviewMail::class, fn ($mail) => $mail->hasTo('admin-preview@example.com'));
        Mail::assertNothingQueued();
        $this->assertDatabaseMissing('newsletter_campaigns', ['name' => 'Preview campaign']);
    }

    public function test_admin_can_save_and_queue_a_campaign_from_the_editor(): void
    {
        Queue::fake();
        $admin = User::factory()->create(['is_active' => true]);

        $this->actingAs($admin)->post(route('admin.campaigns.store'), [
            'action' => 'send',
            'name' => 'Immediate campaign',
            'subject' => 'Send this campaign',
            'content' => '<p>Campaign content.</p>',
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $campaign = NewsletterCampaign::where('name', 'Immediate campaign')->firstOrFail();

        $this->assertSame('queued', $campaign->status);
        $this->assertNull($campaign->scheduled_at);
        Queue::assertPushed(SendNewsletterCampaign::class, fn ($job) => $job->campaignId === $campaign->id && $job->queue === 'newsletters');
    }

    public function test_admin_can_edit_a_draft_campaign_but_not_sent_history(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $draft = NewsletterCampaign::create([
            'name' => 'Original draft',
            'subject' => 'Original subject',
            'content' => '<p>Original content.</p>',
            'status' => 'draft',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.campaigns.edit', $draft))
            ->assertOk()
            ->assertSee('Edit campaign')
            ->assertSee('Original draft')
            ->assertSee('Original content.', false);

        $this->actingAs($admin)->patch(route('admin.campaigns.update', $draft), [
            'action' => 'draft',
            'name' => 'Updated draft',
            'subject' => 'Updated subject',
            'preview_text' => 'Updated preview',
            'content' => '<h2>Updated</h2><p onclick="alert(1)">Safe content.</p>',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $draft->refresh();
        $this->assertSame('Updated draft', $draft->name);
        $this->assertSame('draft', $draft->status);
        $this->assertStringContainsString('<h2', $draft->content);
        $this->assertStringNotContainsString('onclick', $draft->content);

        $draft->update(['status' => 'sent', 'sent_at' => now()]);

        $this->actingAs($admin)->patch(route('admin.campaigns.update', $draft), [
            'action' => 'draft',
            'name' => 'Do not overwrite',
            'subject' => 'Do not overwrite',
            'content' => '<p>Do not overwrite.</p>',
        ])->assertRedirect(route('admin.campaigns.index'))->assertSessionHas('error');

        $this->assertSame('Updated draft', $draft->refresh()->name);
    }

    public function test_admin_can_duplicate_sent_campaign_as_a_clean_editable_draft(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $sent = NewsletterCampaign::create([
            'name' => 'August update',
            'subject' => 'A cleaner workplace',
            'preview_text' => 'August cleaning notes',
            'content' => '<h2>August</h2><p>Useful content.</p>',
            'status' => 'sent',
            'scheduled_at' => now()->subDay(),
            'sent_at' => now(),
            'recipient_count' => 125,
            'open_count' => 70,
            'click_count' => 15,
            'bounce_count' => 2,
            'unsubscribe_count' => 1,
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.campaigns.duplicate', $sent))
            ->assertSessionHas('success');

        $copy = NewsletterCampaign::where('name', 'Copy of August update')->firstOrFail();

        $response->assertRedirect(route('admin.campaigns.edit', $copy));
        $this->assertSame($sent->subject, $copy->subject);
        $this->assertSame($sent->content, $copy->content);
        $this->assertSame('draft', $copy->status);
        $this->assertNull($copy->scheduled_at);
        $this->assertNull($copy->sent_at);
        $this->assertSame(0, $copy->recipient_count);
        $this->assertSame(0, $copy->open_count);
        $this->assertSame(0, $copy->click_count);
        $this->assertSame(0, $copy->bounce_count);
        $this->assertSame(0, $copy->unsubscribe_count);
    }

    public function test_campaign_delivery_page_directs_staff_to_resend_without_loading_local_analytics(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $campaign = NewsletterCampaign::create([
            'name' => 'Analytics campaign',
            'subject' => 'Campaign performance',
            'content' => '<p>Measure this campaign.</p>',
            'status' => 'sent',
            'recipient_count' => 4,
            'sent_at' => now()->subDay(),
        ]);
        $this->actingAs($admin)
            ->get(route('admin.campaigns.analytics', $campaign))
            ->assertOk()
            ->assertSee('Campaign analytics are managed in Resend')
            ->assertSee('Open Resend email logs')
            ->assertDontSee('Unique opens');
    }

    public function test_resend_webhook_event_ignores_newsletter_campaign_tracking(): void
    {
        $subscriber = Subscriber::create(['email' => 'reader@example.com', 'status' => 'subscribed', 'subscribed_at' => now()]);
        $campaign = NewsletterCampaign::create(['name' => 'Test', 'subject' => 'Subject', 'content' => 'Content', 'status' => 'sent']);
        $payload = [
            'type' => 'email.opened',
            'created_at' => now()->toIso8601String(),
            'data' => [
                'email_id' => 'resend-email-123',
                'to' => [$subscriber->email],
                'tags' => ['category' => 'newsletter', 'campaign_id' => (string) $campaign->id, 'subscriber_id' => (string) $subscriber->id],
            ],
        ];
        $listener = new HandleResendEmailEvent;

        $listener->handle(new EmailOpened($payload));
        $listener->handle(new EmailOpened($payload));

        $this->assertDatabaseCount('email_events', 0);
        $this->assertSame(0, $campaign->refresh()->open_count);
    }

    public function test_unsigned_resend_webhook_requests_are_rejected(): void
    {
        $this->postJson('/resend/webhook', ['type' => 'email.opened', 'data' => []])->assertForbidden();
    }

    public function test_resend_webhook_browser_visit_shows_a_safe_status_page(): void
    {
        $this->get('/resend/webhook')
            ->assertOk()
            ->assertSee('Webhook endpoint is ready.')
            ->assertSee('Status: Ready to receive events');
    }

    public function test_customer_email_templates_render_with_business_details(): void
    {
        $customer = Customer::create(['name' => 'Aina Rahman', 'phone' => '0111111111', 'email' => 'aina@example.com']);
        $service = Service::create(['code' => 'office-cleaning', 'name' => 'Office Cleaning', 'unit' => 'job', 'is_active' => true]);
        $siteVisit = SiteVisitRequest::create(['reference_number' => 'SV-RENDER-1', 'customer_id' => $customer->id, 'service_id' => $service->id, 'status' => 'new', 'space_type' => 'office', 'preferred_date' => now()->addDay(), 'preferred_time_slot' => 'morning', 'site_address' => 'Example Tower', 'postcode' => '40160']);
        $quote = Quote::create(['quote_number' => 'Q-RENDER-1', 'customer_id' => $customer->id, 'status' => 'sent', 'subtotal' => 250, 'total' => 250, 'deposit_percentage' => 35, 'valid_until' => now()->addDays(14), 'service_address' => 'Example Tower']);
        $quote->items()->create(['service_id' => $service->id, 'description' => 'Office Cleaning', 'quantity' => 1, 'unit' => 'job', 'unit_price' => 250, 'amount' => 250]);
        $invoice = Invoice::create(['invoice_number' => 'INV-RENDER-1', 'customer_id' => $customer->id, 'quote_id' => $quote->id, 'status' => 'overdue', 'issued_at' => today(), 'due_at' => today()->subDay(), 'subtotal' => 250, 'total' => 250, 'balance' => 250]);
        $invoice->items()->create(['description' => 'Office Cleaning', 'quantity' => 1, 'unit' => 'job', 'unit_price' => 250, 'amount' => 250]);
        $booking = Booking::create(['booking_number' => 'BK-RENDER-1', 'customer_id' => $customer->id, 'quote_id' => $quote->id, 'service_id' => $service->id, 'status' => 'confirmed', 'scheduled_start' => now()->addDay(), 'service_address' => 'Example Tower', 'total' => 250]);
        $payment = Payment::create(['payment_number' => 'PAY-RENDER-1', 'invoice_id' => $invoice->id, 'method' => 'fpx', 'status' => 'completed', 'amount' => 100, 'paid_at' => now()]);
        $subscriber = Subscriber::create(['email' => 'reader@example.com', 'status' => 'subscribed', 'subscribed_at' => now()]);
        $campaign = NewsletterCampaign::create(['name' => 'Render', 'subject' => 'Cleaning note', 'content' => 'Useful content', 'status' => 'draft']);

        $mailables = [
            new SiteVisitConfirmationMail($siteVisit),
            new NewSiteVisitNotificationMail($siteVisit),
            new QuoteMail($quote),
            new InvoiceMail($invoice),
            new BookingConfirmationMail($booking),
            new PaymentReceiptMail($payment),
            new InvoiceOverdueReminderMail($invoice),
            new NewsletterMail($campaign, $subscriber),
            new SubscriberWelcomeMail($subscriber),
        ];

        foreach ($mailables as $mailable) {
            $this->assertStringContainsString('CuciNow.co', $mailable->render());
        }

        $quoteEmail = (new QuoteMail($quote))->render();
        $this->assertStringContainsString('Project confirmation requires a 35% deposit.', $quoteEmail);
        $this->assertStringNotContainsString('requires a 40% deposit', $quoteEmail);
        $this->assertStringContainsString('0111111111', $quoteEmail);
        $this->assertStringContainsString('aina@example.com', $quoteEmail);
    }
}
