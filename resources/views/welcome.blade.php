@php
    $faqs = [
        ['Which areas do you cover?','Our launch focus is Klang Valley, starting from our Sungai Buloh operating base. Larger or outstation projects can be reviewed case by case.'],
        ['Is the site visit really free?','Yes. There is no charge and no obligation for a confirmed site assessment within our service coverage. For locations outside Selangor, a site visit fee may apply depending on the customer’s location. We use the visit to understand access, site condition and the correct cleaning scope.'],
        ['Do you provide cleaning equipment and chemicals?','Yes, the required method, equipment and materials are confirmed for each scope. Tell us about sensitive surfaces, pets or site restrictions.'],
        ['Can I arrange recurring office cleaning?','Yes. We provide dedicated daily cleaners stationed at your office to handle regular cleaning and maintenance. The service is arranged on a monthly basis, with payment billed monthly. Custom cleaning schedules can also be discussed based on your office requirements.'],
        ['Can you clean before or after an event?','Yes. CuciNow offers pre-event preparation and post-event hall or venue cleaning, subject to access and timing.'],
        ['How early should I book?','Two to five days ahead is recommended. Urgent requests are reviewed based on team availability.'],
        ['How do payments work?','Your confirmed quotation or invoice will show the accepted payment methods and due date. Online FPX, e-wallet/card, bank transfer and cash can be enabled by the business. Payment by cheque is also accepted, payable to THURSINA CLEANING & SERVICES.'],
        ['Is SST included?','SST is shown only when legally applicable and the business is registered to charge it. Any applicable tax appears clearly on the final invoice.'],
    ];
    $homeUrl = route('home');
    $homeSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => ['LocalBusiness', 'Organization'],
                '@id' => $homeUrl.'#business',
                'name' => 'CuciNow.co',
                'legalName' => config('company.legal_name'),
                'identifier' => config('company.registration_number'),
                'url' => $homeUrl,
                'logo' => asset('images/cucinow-logo.png'),
                'image' => asset('images/og-cucinow.png'),
                'telephone' => '+60 11-1242 8593',
                'email' => config('company.email'),
                'foundingDate' => (string) config('company.established'),
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => 'No.48A, Jalan BRP 1/2 Bukit Rahman Putra',
                    'addressLocality' => 'Sungai Buloh',
                    'addressRegion' => 'Selangor',
                    'addressCountry' => 'MY',
                ],
                'areaServed' => [
                    ['@type' => 'AdministrativeArea', 'name' => 'Klang Valley'],
                    ['@type' => 'State', 'name' => 'Selangor'],
                    ['@type' => 'City', 'name' => 'Kuala Lumpur'],
                ],
            ],
            [
                '@type' => 'WebSite',
                '@id' => $homeUrl.'#website',
                'url' => $homeUrl,
                'name' => 'CuciNow.co',
                'publisher' => ['@id' => $homeUrl.'#business'],
                'inLanguage' => 'en-MY',
            ],
            [
                '@type' => 'FAQPage',
                '@id' => $homeUrl.'#faq',
                'mainEntity' => collect($faqs)->map(fn ($faq) => [
                    '@type' => 'Question',
                    'name' => $faq[0],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq[1]],
                ])->all(),
            ],
        ],
    ];
@endphp

<x-layouts.public :canonical="$homeUrl" :structured-data="$homeSchema" :preload-image="asset('images/hero-cleaning.webp')">
    <section class="hero">
        <div class="site-shell hero-grid">
            <div class="hero-copy">
                <p class="eyebrow"><span></span> Commercial cleaning &middot; Klang Valley</p>
                <h1>Commercial cleaning for offices, halls &amp; large spaces.</h1>
                <h2 class="hero-ms">Claim your <em>FREE</em> site visit &mdash; no guesswork, just results.</h2>
                <p class="hero-lead">Every space has different needs. That's why our team visits first, assesses the job, and arrives fully equipped with the right machinery and cleaning materials for your exact site.</p>
                <div class="hero-actions">
                    <a href="#site-visit" class="button">Book my free site visit <small>No obligation &middot; Clear quotation</small></a>
                    <button type="button" class="text-link" data-cucinow-wa>Talk to our team <span>&rarr;</span></button>
                </div>
                <div class="hero-proof">
                    <div><strong>2000</strong><span>Thursina experience</span></div>
                    <div><strong>2 sectors</strong><span>Government & private experience</span></div>
                    <div><strong>6 services</strong><span>Commercial &amp; specialist cleaning</span></div>
                </div>
            </div>
            <div id="site-visit" class="hero-form-column" aria-label="Book a free CuciNow site visit">
                <div class="hero-form-orbit orbit-one"></div><div class="hero-form-orbit orbit-two"></div>
                <div class="hero-form-badge"><span>Free</span> site assessment</div>
                <livewire:site-visit-form />
            </div>
        </div>
    </section>

    <section class="trust-strip" aria-label="Service principles"><div class="site-shell"><span>Trained operations</span><span>Professional High-Powered Machinery</span><span>Scope confirmed upfront</span><span>Zero-defect mindset</span></div></section>

    @php($spaceTypes = [
        ['01','Corporate Office','Workstations, meeting rooms and shared facilities.','office-cleaning'],
        ['02','Grand Hall','Large-capacity spaces that need planned teams and machinery.','grand-hall-event-cleaning'],
        ['03','Hotel / Ballroom','Guest-facing spaces where timing and presentation matter.','hotel-ballroom-cleaning'],
        ['04','Event Place','Pre-event preparation or a thorough post-event reset.','event-place-cleaning'],
        ['05','Factory / Warehouse','Operational areas with access, safety and surface considerations.','factory-warehouse-cleaning'],
        ['06','Universities','Academic, administrative and shared campus spaces.','university-cleaning'],
    ])
    @php($cleanTypes = [
        ['01','Deep Clean','A detailed reset for built-up dust, grime and overlooked areas.','deep-cleaning'],
        ['02','Tiles Cleaning','Targeted care for tiled surfaces, grout lines and embedded dirt.','tile-floor-cleaning'],
        ['03','Carpet Cleaning','Machine-assisted care for carpet fibres, embedded dirt and visible wear.','carpet-cleaning'],
        ['04','Window Cleaning','Clearer glass and frames, planned around access and working height.','window-cleaning'],
        ['05','General Cleaning','Practical upkeep for everyday dust, surfaces and high-use areas.','general-cleaning'],
        ['06','Disinfect and Fragrance','Hygiene-focused treatment followed by a clean, fresh finish.','disinfection-fragrance'],
    ])
    <section id="scope-guide" class="scope-guide section-pad">
        <div class="site-shell">
            <div class="section-heading scope-heading">
                <div><p class="eyebrow"><span></span> Space &amp; clean guide</p><h2>Different spaces.<br>Different cleaning demands.</h2></div>
                <p>Start with where the work happens, then identify the result you need. We use both to recommend the right method, machinery, manpower and timing.</p>
            </div>
            <div class="scope-builder">
                <section class="scope-panel space-panel" aria-labelledby="space-type-heading">
                    <header class="scope-panel-head"><div><span>01</span><p>Choose the environment</p></div><h3 id="space-type-heading">Space Type</h3></header>
                    <div class="space-type-grid">
                        @foreach($spaceTypes as [$number,$name,$description,$service])
                            <a href="{{ url('/services/'.$service) }}" class="space-type-card"><span>{{ $number }}</span><h4>{{ $name }}</h4><p>{{ $description }}</p><b>Explore service &rarr;</b></a>
                        @endforeach
                    </div>
                </section>
                <section class="scope-panel clean-panel" aria-labelledby="clean-type-heading">
                    <header class="scope-panel-head"><div><span>02</span><p>Define the result</p></div><h3 id="clean-type-heading">Clean Type</h3></header>
                    <div class="clean-type-list">
                        @foreach($cleanTypes as [$number,$name,$description,$service])
                            <a href="{{ url('/services/'.$service) }}"><span>{{ $number }}</span><div><h4>{{ $name }}</h4><p>{{ $description }}</p></div><b aria-hidden="true">&rarr;</b></a>
                        @endforeach
                    </div>
                </section>
            </div>
            <div class="scope-outcome">
                <div class="scope-formula" aria-label="Space type plus clean type equals a site-specific scope"><span>Space type</span><b>+</b><span>Clean type</span><b>=</b><strong>Site-specific scope</strong></div>
                <a href="#site-visit" class="button button-dark">Find the right clean <small>Free site visit</small></a>
            </div>
        </div>
    </section>

    <section id="how-it-works" class="dark-section section-pad">
        <div class="site-shell"><div class="section-heading light"><div><p class="eyebrow"><span></span> Simple by design</p><h2>From “need cleaning”<br>to ready-to-use.</h2></div><p>No long back-and-forth. Share the essentials and our team coordinates the rest.</p></div>
            <div class="process-grid">
                <article><span>01</span><h3>Book a free visit</h3><p>Choose your space and clean types, then share your contact details and preferred visit time.</p></article>
                <article><span>02</span><h3>We assess the site</h3><p>Our team reviews access, condition, measurements and the required method.</p></article>
                <article><span>03</span><h3>Receive a clear quote</h3><p>We prepare the service scope, timing and pricing for your approval.</p></article>
                <article><span>04</span><h3>Clean & hand over</h3><p>Our operations team completes the agreed scope and closes the job clearly.</p></article>
            </div>
        </div>
    </section>

    <section id="about" class="section-pad about-section">
        <div class="site-shell about-grid">
            <div class="about-panel"><p class="eyebrow"><span></span> Built on experience</p><h2>Built on legacy,<br>now venturing digitally.</h2><p><strong>CuciNow.co was born from the experience of Thursina Cleaning &amp; Services.</strong> With years of hands-on work across land, building maintenance and specialist cleaning, Thursina has served both government and private-sector projects since establishment in 2000.</p><p>Building on that foundation, CuciNow.co is our new digital-first brand — bringing that same operational experience into a clearer, more modern way to book and manage cleaning services for offices, halls and event spaces. Expect ongoing updates and content as we grow this space online.</p><a href="#site-visit" class="text-link">Book a free site visit <span>&rarr;</span></a></div>
            <div class="principle-list">
                <article><span>01</span><div><h3>Clear scope</h3><p>We confirm what is included, the working area and practical site conditions before final pricing.</p></div></article>
                <article><span>02</span><div><h3>Fit-for-site methods</h3><p>Equipment, chemicals and manpower are matched to the service instead of using one approach everywhere.</p></div></article>
                <article><span>03</span><div><h3>Quality feedback loop</h3><p>Thursina's stated commitment is to use client feedback to improve future service and uphold a zero-defect mindset.</p></div></article>
                <article><span>04</span><div><h3>Budget-aware delivery</h3><p>Scope decisions balance the expected result, safety, timing and agreed quotation.</p></div></article>
            </div>
        </div>
    </section>

    @php($educationVideos = collect(config('education.videos', []))->map(fn ($video) => [...$video, 'id' => \App\Support\YouTube::id($video['youtube'] ?? null), 'short' => \App\Support\YouTube::isShort($video['youtube'] ?? null)])->filter(fn ($video) => $video['id'])->values())
    @if($educationVideos->isNotEmpty())
    <section id="education" class="education-section section-pad">
        <div class="site-shell">
            <div class="section-heading">
                <div><p class="eyebrow"><span></span> {{ config('education.eyebrow') }}</p><h2>{!! config('education.heading') !!}</h2></div>
                <p>{{ config('education.lead') }}</p>
            </div>
            <div @class(['education-grid', 'is-shorts' => $educationVideos->every('short')])>
                @foreach($educationVideos as $video)
                    <article @class(['education-card', 'is-short' => $video['short']])>
                        <a class="education-player" href="{{ $video['short'] ? 'https://www.youtube.com/shorts/' : 'https://www.youtube.com/watch?v=' }}{{ $video['id'] }}" target="_blank" rel="noopener" data-youtube-facade="{{ $video['id'] }}" data-youtube-title="{{ $video['title'] }}" aria-label="Play video: {{ $video['title'] }}">
                            @if($video['short'])<img src="https://i.ytimg.com/vi/{{ $video['id'] }}/oar2.jpg" alt="" loading="lazy" decoding="async" width="1080" height="1920">@else<img src="https://i.ytimg.com/vi/{{ $video['id'] }}/hqdefault.jpg" alt="" loading="lazy" decoding="async" width="480" height="360">@endif
                            <span class="education-play" aria-hidden="true"></span>
                        </a>
                        <h3>{{ $video['title'] }}</h3>
                        @if(!empty($video['summary']))<p>{{ $video['summary'] }}</p>@endif
                    </article>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    @php($clients = [['Maybank.png','Maybank'],['CIMB.png','CIMB'],['Tenaga Nasional.png','Tenaga Nasional'],['University of Malaya.png','University of Malaya'],['UiTM.png','UiTM'],['JKR.png','JKR'],['MRT.png','MRT Corp'],['Perodua.png','Perodua'],['Proton.png','Proton'],['J&T Express.png','J&T Express'],['Firefly.png','Firefly'],['NSG Group.png','NSG Group']])
    <section class="experience-section section-pad">
        <div class="site-shell">
            <p class="eyebrow"><span></span> Thursina profile experience</p>
            <h2>Work across complex,<br>high-expectation environments.</h2>
            <p class="experience-lead">The supplied company profile records client and project experience associated with organisations and sites including:</p>
        </div>
        <div class="experience-marquee" aria-label="Selected organisations from Thursina's historical company profile">
            <div class="experience-track">
                @foreach([false,true] as $duplicate)
                    <div class="experience-logo-set" @if($duplicate) aria-hidden="true" @endif>
                        @foreach($clients as [$file,$client])
                            <figure class="experience-logo"><img src="{{ asset('images/clients/'.$file) }}" alt="{{ $duplicate ? '' : $client.' logo' }}" loading="lazy" decoding="async" width="240" height="135"></figure>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
        <div class="site-shell"><p class="source-note">Logos reflect historical company-profile experience and do not imply current contracts or endorsements.</p></div>
    </section>

    <section id="faq" class="section-pad faq-section"><div class="site-shell faq-grid"><div><p class="eyebrow"><span></span> FAQ</p><h2>Before you book.</h2><p>Still unsure? Message us on WhatsApp and describe the space.</p></div><div class="accordion-list" data-accordion>
        @foreach ($faqs as [$question,$answer])<details name="cucinow-faq"><summary>{{ $question }}<span>+</span></summary><p>{{ $answer }}</p></details>@endforeach
    </div></div></section>

    <section class="final-cta"><div class="site-shell final-cta-inner"><div><p>Ready when your space is.</p><h2>Clean. Starts. Now.</h2></div><a href="#site-visit" class="button button-dark">Book my free site visit <small>No obligation &middot; Clear quotation</small></a></div></section>

    <section class="newsletter"><div class="site-shell newsletter-inner"><div><h2>Useful cleaning notes. No clutter.</h2><p>Occasional service reminders, practical tips and CuciNow updates.</p></div><form action="{{ route('newsletter.store') }}" method="post">@csrf<input name="email" type="email" required placeholder="Your email address" aria-label="Email address"><button type="submit">Subscribe</button></form>@if(session('newsletter_success'))<p class="form-success">{{ session('newsletter_success') }}</p>@endif</div></section>
</x-layouts.public>
