<?php

use App\Http\Controllers\Admin\AgentController;
use App\Http\Controllers\Admin\AgentMediaController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\CampaignController;
use App\Http\Controllers\Admin\CommissionController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GoogleCalendarController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ProformaInvoiceController;
use App\Http\Controllers\Admin\QuoteController;
use App\Http\Controllers\Admin\ReferralSourceController;
use App\Http\Controllers\Admin\SiteVisitController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WhatsAppEnquiryController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\NewsletterImageController;
use App\Http\Controllers\PublicQuoteController;
use App\Http\Controllers\ServicePageController;
use App\Http\Controllers\SubscriberController;
use App\Http\Controllers\WebmailController;
use App\Http\Controllers\WhatsAppRedirectController;
use App\Http\Controllers\WhatsAppWebhookController;
use App\Http\Middleware\EnsureActiveUser;
use Illuminate\Support\Facades\Route;

require __DIR__.'/agents.php';

Route::domain((string) config('webmail.branded_host'))
    ->get('/', WebmailController::class)
    ->name('webmail.branded');

Route::view('/', 'welcome')->name('home');
Route::view('/privacy', 'legal.privacy')->name('legal.privacy');
Route::view('/terms', 'legal.terms')->name('legal.terms');
Route::view('/service-policy', 'legal.service-policy')->name('legal.service-policy');
Route::get('/email', WebmailController::class)->name('email.login');
Route::get('/webmail', WebmailController::class)->name('webmail');
Route::get('/whatsapp', WhatsAppRedirectController::class)
    ->middleware('throttle:60,1')
    ->name('whatsapp.redirect');
Route::get('/services/{service}', [ServicePageController::class, 'show'])
    ->whereIn('service', array_keys(config('cleaning-services')))
    ->name('services.show');
Route::get('/sitemap.xml', function () {
    $urls = collect(config('cleaning-services'))
        ->keys()
        ->map(fn (string $service) => route('services.show', $service))
        ->prepend(route('legal.service-policy'))
        ->prepend(route('legal.terms'))
        ->prepend(route('legal.privacy'))
        ->prepend(route('home'));

    return response()
        ->view('sitemap', compact('urls'))
        ->header('Content-Type', 'application/xml; charset=UTF-8');
})->name('sitemap');
Route::view('/resend/webhook', 'resend-webhook-status')->name('resend.webhook.status');
Route::get('/storage/newsletters/{year}/{month}/{filename}', NewsletterImageController::class)
    ->where([
        'year' => '[0-9]{4}',
        'month' => '(?:0[1-9]|1[0-2])',
        'filename' => '[A-Za-z0-9][A-Za-z0-9_-]{0,200}\.(?:jpg|jpeg|png|webp)',
    ])
    ->name('newsletter.images.show');
Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify'])->middleware('throttle:30,1')->name('whatsapp.webhook.verify');
Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'receive'])->middleware('throttle:120,1')->name('whatsapp.webhook.receive');
Route::post('/newsletter', [SubscriberController::class, 'store'])->middleware('throttle:5,1')->name('newsletter.store');
Route::match(['get', 'post'], '/newsletter/unsubscribe/{subscriber}', [SubscriberController::class, 'unsubscribe'])
    ->middleware('signed')
    ->name('newsletter.unsubscribe');
Route::get('/quotation/{quote}', PublicQuoteController::class)
    ->middleware(['signed', 'throttle:60,1'])
    ->name('quotes.public');

Route::middleware('guest:web')->group(function () {
    Route::get('/admin/login', [AuthController::class, 'create'])->name('login');
    Route::post('/admin/login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

Route::post('/admin/logout', [AuthController::class, 'destroy'])->middleware('auth:web')->name('logout');

Route::prefix('admin')->name('admin.')->middleware(['auth:web', EnsureActiveUser::class])->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/site-visits', [SiteVisitController::class, 'index'])->name('site-visits.index');
    Route::get('/site-visits/calendar/events', [SiteVisitController::class, 'calendarEvents'])->name('site-visits.calendar-events');
    Route::get('/site-visits/{siteVisit}', [SiteVisitController::class, 'show'])->name('site-visits.show');
    Route::patch('/site-visits/{siteVisit}', [SiteVisitController::class, 'update'])->name('site-visits.update');
    Route::patch('/site-visits/{siteVisit}/assessment', [SiteVisitController::class, 'updateAssessment'])->name('site-visits.assessment.update');
    Route::post('/site-visits/{siteVisit}/photos', [SiteVisitController::class, 'uploadPhoto'])->middleware('throttle:20,1')->name('site-visits.photos.store');
    Route::get('/site-visits/{siteVisit}/photos/{photo}', [SiteVisitController::class, 'photo'])->name('site-visits.photos.show');
    Route::patch('/site-visits/{siteVisit}/photos/{photo}', [SiteVisitController::class, 'updatePhoto'])->name('site-visits.photos.update');
    Route::delete('/site-visits/{siteVisit}/photos/{photo}', [SiteVisitController::class, 'deletePhoto'])->middleware('can:manage-users')->name('site-visits.photos.destroy');
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::patch('/bookings/{booking}', [BookingController::class, 'update'])->name('bookings.update');

    Route::middleware('can:manage-documents')->group(function () {
        Route::get('/agents', [AgentController::class, 'index'])->name('agents.index');
        Route::get('/agents/{agent}', [AgentController::class, 'show'])->name('agents.show');
        Route::patch('/agents/{agent}', [AgentController::class, 'update'])->name('agents.update');
        Route::patch('/agents/{agent}/commission', [AgentController::class, 'updateCommission'])->name('agents.commission');
        Route::get('/agents/{agent}/photo', [AgentController::class, 'photo'])->name('agents.photo');
        Route::get('/commissions', [CommissionController::class, 'index'])->name('commissions.index');
        Route::get('/commissions/export', [CommissionController::class, 'export'])->name('commissions.export');
        Route::post('/commissions/backfill', [CommissionController::class, 'backfill'])->name('commissions.backfill');
        Route::patch('/commissions/settings', [CommissionController::class, 'updateSettings'])->name('commissions.settings');
        Route::post('/commissions/agents/{agent}/pay', [CommissionController::class, 'payAgent'])->name('commissions.pay-agent');
        Route::post('/commission-plans', [CommissionController::class, 'storePlan'])->name('commissions.plans.store');
        Route::patch('/commission-plans/{plan}', [CommissionController::class, 'updatePlan'])->name('commissions.plans.update');
        Route::patch('/commissions/{commission}', [CommissionController::class, 'update'])->name('commissions.update');
        Route::get('/agent-media', [AgentMediaController::class, 'index'])->name('agent-media.index');
        Route::post('/agent-media', [AgentMediaController::class, 'store'])->name('agent-media.store');
        Route::patch('/agent-media/{media}', [AgentMediaController::class, 'update'])->name('agent-media.update');
        Route::get('/agent-media/{media}/download', [AgentMediaController::class, 'download'])->name('agent-media.download');
        Route::post('/agent-media-folders', [AgentMediaController::class, 'storeFolder'])->name('agent-media.folders.store');
        Route::patch('/agent-media-folders/{folder}', [AgentMediaController::class, 'updateFolder'])->name('agent-media.folders.update');
        Route::delete('/agent-media-folders/{folder}', [AgentMediaController::class, 'destroyFolder'])->name('agent-media.folders.destroy');
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/quotes/create', [QuoteController::class, 'create'])->name('quotes.create');
        Route::get('/quotes', [QuoteController::class, 'index'])->name('quotes.index');
        Route::get('/quotes/{quote}/print', [QuoteController::class, 'printable'])->name('quotes.print');
        Route::get('/quotes/{quote}', [QuoteController::class, 'show'])->name('quotes.show');
        Route::patch('/quotes/{quote}', [QuoteController::class, 'update'])->name('quotes.update');
        Route::patch('/quotes/{quote}/items', [QuoteController::class, 'updateItems'])->name('quotes.items.update');
        Route::patch('/quotes/{quote}/contacts', [QuoteController::class, 'updateContacts'])->name('quotes.contacts.update');
        Route::patch('/quotes/{quote}/site-visit', [QuoteController::class, 'updateSiteVisit'])->name('quotes.site-visit.update');
        Route::post('/quotes/{quote}/send', [QuoteController::class, 'send'])->name('quotes.send');
        Route::post('/quotes/{quote}/convert', [QuoteController::class, 'convert'])->name('quotes.convert');
        Route::post('/quotes/{quote}/book', [QuoteController::class, 'book'])->name('quotes.book');
        Route::get('/proforma-invoices', [ProformaInvoiceController::class, 'index'])->name('proforma-invoices.index');
        Route::post('/quotes/{quote}/proforma-invoice', [ProformaInvoiceController::class, 'store'])->name('proforma-invoices.store');
        Route::get('/proforma-invoices/{proformaInvoice}/print', [ProformaInvoiceController::class, 'printable'])->name('proforma-invoices.print');
        Route::get('/proforma-invoices/{proformaInvoice}', [ProformaInvoiceController::class, 'show'])->name('proforma-invoices.show');
        Route::patch('/proforma-invoices/{proformaInvoice}', [ProformaInvoiceController::class, 'update'])->name('proforma-invoices.update');
        Route::post('/proforma-invoices/{proformaInvoice}/sync-from-quote', [ProformaInvoiceController::class, 'syncFromQuote'])->name('proforma-invoices.sync');
        Route::post('/proforma-invoices/{proformaInvoice}/send', [ProformaInvoiceController::class, 'send'])->name('proforma-invoices.send');
        Route::delete('/proforma-invoices/{proformaInvoice}', [ProformaInvoiceController::class, 'destroy'])->name('proforma-invoices.destroy');
        Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'printable'])->name('invoices.print');
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::patch('/invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
        Route::post('/invoices/{invoice}/send', [InvoiceController::class, 'send'])->name('invoices.send');
        Route::post('/invoices/{invoice}/payments', [InvoiceController::class, 'payment'])->name('invoices.payments');
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        Route::get('/whatsapp-enquiries', [WhatsAppEnquiryController::class, 'index'])->name('whatsapp-enquiries.index');
        Route::post('/bookings/{booking}/send', [BookingController::class, 'send'])->name('bookings.send');
        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::get('/subscribers', [SubscriberController::class, 'index'])->name('subscribers.index');
        Route::post('/subscribers', [SubscriberController::class, 'adminStore'])->name('subscribers.store');
        Route::post('/subscribers/import', [SubscriberController::class, 'import'])->name('subscribers.import');
        Route::get('/subscribers/export', [SubscriberController::class, 'export'])->name('subscribers.export');
        Route::patch('/subscribers/segments', [SubscriberController::class, 'updateSegments'])->name('subscribers.segments');
        Route::delete('/subscribers', [SubscriberController::class, 'bulkDestroy'])->name('subscribers.bulk-destroy');
        Route::delete('/subscribers/{subscriber}', [SubscriberController::class, 'destroy'])->name('subscribers.destroy');
        Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
        Route::post('/campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
        Route::post('/campaigns/images', [CampaignController::class, 'uploadImage'])->middleware('throttle:20,1')->name('campaigns.images.store');
        Route::get('/campaigns/{campaign}/analytics', [CampaignController::class, 'analytics'])->name('campaigns.analytics');
        Route::get('/campaigns/{campaign}/edit', [CampaignController::class, 'edit'])->name('campaigns.edit');
        Route::patch('/campaigns/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');
        Route::post('/campaigns/{campaign}/duplicate', [CampaignController::class, 'duplicate'])->name('campaigns.duplicate');
        Route::post('/campaigns/{campaign}/send', [CampaignController::class, 'send'])->name('campaigns.send');
        Route::get('/referrals', [ReferralSourceController::class, 'index'])->name('referrals.index');
        Route::post('/referrals', [ReferralSourceController::class, 'store'])->name('referrals.store');
        Route::patch('/referrals/{referral}', [ReferralSourceController::class, 'update'])->name('referrals.update');
    });

    Route::middleware('can:manage-users')->group(function () {
        Route::delete('/customers/{customer}/test-data', [CustomerController::class, 'destroyTestData'])->name('customers.test-data.destroy');
        Route::get('/integrations/google-calendar', [GoogleCalendarController::class, 'index'])->name('integrations.google-calendar.index');
        Route::get('/integrations/google-calendar/connect', [GoogleCalendarController::class, 'connect'])->name('integrations.google-calendar.connect');
        Route::get('/integrations/google-calendar/callback', [GoogleCalendarController::class, 'callback'])->name('integrations.google-calendar.callback');
        Route::post('/integrations/google-calendar/disconnect', [GoogleCalendarController::class, 'disconnect'])->name('integrations.google-calendar.disconnect');
        Route::post('/integrations/google-calendar/sync-upcoming', [GoogleCalendarController::class, 'syncUpcoming'])->name('integrations.google-calendar.sync-upcoming');
        Route::post('/bookings/{booking}/calendar/retry', [GoogleCalendarController::class, 'retry'])->name('bookings.calendar.retry');
        Route::post('/site-visits/{siteVisit}/calendar/retry', [GoogleCalendarController::class, 'retrySiteVisit'])->name('site-visits.calendar.retry');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
    });
});
