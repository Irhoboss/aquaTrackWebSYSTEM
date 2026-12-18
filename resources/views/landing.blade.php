<!doctype html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="description" content="AquaTrack water delivery and quality monitoring, brought together in one simple service.">
  <meta name="live-version-url" content="{{ route('system.live.version') }}">
  <title>{{ $brand['name'] ?? 'AquaTrack' }} · Water made simple</title>
  @if(!empty($brand['favicon']))<link rel="icon" href="{{ $brand['favicon'] }}">@endif
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="{{ asset('css/aquatrack.css') }}?v={{ filemtime(public_path('css/aquatrack.css')) }}" rel="stylesheet">
  <script nonce="{{ request()->attributes->get('csp_nonce') }}">(function(){try{var t=localStorage.getItem('aq-theme');if(!t)t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.dataset.theme=t}catch(e){}})()</script>
</head>
<body class="landing-page">
  <div class="landing-liquid-cursor" data-liquid-cursor aria-hidden="true"></div>
  <div class="landing-scroll-progress" data-scroll-progress aria-hidden="true"></div>
  @include('partials.page-transition')
  <header class="landing-nav-wrap">
    <nav class="landing-nav" aria-label="Main navigation">
      <a class="landing-brand" href="{{ route('home') }}">
        @if(!empty($brand['logo']))<img src="{{ $brand['logo'] }}" alt="">@else<span class="at-drop"><i class="bi bi-droplet-fill"></i></span>@endif
        <span><strong>{{ $brand['name'] ?? 'AquaTrack' }}</strong><small>WATER · QUALITY · CARE</small></span>
      </a>
      <div class="landing-links"><a href="#home">Home</a><a href="#about">About</a><a href="#how-it-works">How it works</a><a href="#water-quality">Water quality</a><a href="#products">Products</a><a href="#faq">FAQ</a></div>
      <div class="landing-nav-actions">
        <a class="btn btn-soft landing-login" href="{{ route('login') }}"><i class="bi bi-person-circle"></i><span>Sign in</span></a>
        <a class="btn btn-primary" href="{{ \App\Support\Setting::get('registration_enabled') ? route('register') : route('login') }}"><span>{{ \App\Support\Setting::get('registration_enabled') ? 'Create account' : 'Get started' }}</span><i class="bi bi-arrow-up-right"></i></a>
      </div>
      <button class="btn btn-soft theme-toggle landing-theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false" title="Switch color theme"><i class="bi bi-moon-stars-fill" aria-hidden="true"></i><span class="landing-theme-text">Dark mode</span><span class="landing-theme-switch" aria-hidden="true"><span></span></span></button>
      <button class="btn btn-soft landing-menu-toggle" type="button" aria-label="Open navigation" aria-expanded="false" data-landing-menu-toggle><i class="bi bi-list"></i></button>
    </nav>
    <div class="landing-mobile-links" data-landing-menu>
      <a href="#home">Home</a><a href="#about">About us</a><a href="#how-it-works">How it works</a><a href="#water-quality">Water quality</a><a href="#products">Products</a><a href="#faq">FAQ</a><a href="#contact">Contact</a><a href="{{ route('login') }}">My account</a>
    </div>
  </header>

  <a class="skip-link" href="#main-content">Skip to main content</a>
  <main id="main-content" tabindex="-1">
    <section class="landing-hero" id="home">
      <div class="landing-hero-inner">
        <div class="landing-hero-copy">
          <span class="landing-eyebrow"><i class="bi bi-stars"></i> WATER REFILL SERVICE</span>
          <h1 data-particle-headline>Good water.<br><span>Clear peace of mind.</span><canvas class="landing-headline-particles" data-headline-particles aria-hidden="true"></canvas></h1>
          <p>Order from your local station and follow delivery updates. AquaTrack also displays station monitoring readings; readings are not a certification of water safety.</p>
          <div class="landing-hero-actions">
            <a class="btn btn-primary btn-lg" href="{{ \App\Support\Setting::get('registration_enabled') ? route('register') : route('login') }}">Explore AquaTrack <i class="bi bi-arrow-right ms-1"></i></a>
            <a class="landing-text-link" href="#products">See available products <i class="bi bi-arrow-down-right"></i></a>
          </div>
          <div class="landing-trust"><span><i class="bi bi-shield-check"></i> Account protected</span><span><i class="bi bi-truck"></i> Delivery updates</span><span><i class="bi bi-droplet-half"></i> Quality monitoring</span></div>
        </div>
        <div class="landing-visual" aria-label="AquaTrack water service illustration">
          <div class="landing-orbit orbit-a"></div><div class="landing-orbit orbit-b"></div>
          <div class="landing-glass landing-water-card aq-tilt-card" data-tilt-card>
            <div class="landing-water-top"><span><i class="bi bi-droplet-fill"></i> AQUATRACK WATER</span><span class="landing-live"><i></i> STATION MONITORING</span></div>
            <div class="landing-bottle-scene">@include('partials.water-bottle', ['bottleClass' => 'landing-hero-bottle', 'label' => 'Philzen Natural Mineral Water'])<div class="landing-water-ripple ripple-one"></div><div class="landing-water-ripple ripple-two"></div></div>
            <div class="landing-water-foot"><span><i class="bi bi-check-circle-fill"></i> Your water, on your schedule</span><i class="bi bi-arrow-up-right-circle"></i></div>
          </div>
          <div class="landing-float landing-float-quality"><span class="landing-float-icon"><i class="bi bi-activity"></i></span><span><b>Quality insights</b><small>Clear, useful readings</small></span></div>
          <div class="landing-float landing-float-delivery"><span class="landing-float-icon peach"><i class="bi bi-box-seam"></i></span><span><b>Easy reorders</b><small>Track each delivery</small></span></div>
        </div>
      </div>
      <a href="#about" class="landing-scroll-cue" aria-label="Scroll to learn more"><i class="bi bi-chevron-double-down"></i></a>
    </section>

    <section class="landing-steps landing-section" id="how-it-works">
      <div class="landing-section-heading"><span class="landing-eyebrow"><i class="bi bi-signpost-split"></i> SIMPLE FROM START TO REFILL</span><h2>Your water routine, in a few steps.</h2><p>One place to browse, order, and follow your delivery.</p></div>
      <div class="landing-steps-grid">
        <article class="landing-step landing-glass aq-tilt-card" data-tilt-card><span class="landing-step-number">01</span><i class="bi bi-person-plus"></i><h3>Create your account</h3><p>Set up your account to access ordering and customer support.</p></article>
        <article class="landing-step landing-glass aq-tilt-card" data-tilt-card><span class="landing-step-number">02</span><i class="bi bi-basket2"></i><h3>Choose a refill</h3><p>Browse products that are currently listed by your local station.</p></article>
        <article class="landing-step landing-glass aq-tilt-card" data-tilt-card><span class="landing-step-number">03</span><i class="bi bi-truck"></i><h3>Follow your order</h3><p>Check your order status and contact the team if you need help.</p></article>
      </div>
    </section>

    <section class="landing-order-status landing-section" id="order-status" aria-labelledby="landing-order-status-title">
      <div class="landing-order-status-heading">
        <div><span class="landing-eyebrow"><i class="bi bi-signpost-2"></i> EVERY UPDATE, IN ONE PLACE</span><h2 id="landing-order-status-title">Know where your refill is.</h2><p>Sign in, open <strong>My orders</strong>, then choose <strong>Details</strong> to see the latest status and delivery progress.</p></div>
        <a class="btn btn-primary" href="{{ route('login') }}">Check my orders <i class="bi bi-arrow-up-right"></i></a>
      </div>
      <div class="landing-status-track landing-glass" aria-label="Order status stages, from order received to delivered">
        <span class="landing-status-bubble bubble-one" aria-hidden="true"></span><span class="landing-status-bubble bubble-two" aria-hidden="true"></span><span class="landing-status-bubble bubble-three" aria-hidden="true"></span>
        <div class="landing-status-track-line" aria-hidden="true"><span></span></div>
        <ol class="landing-status-stages" role="group" aria-label="Preview order status stages">
          <li class="is-first is-active" data-order-stage data-progress="0"><button class="landing-status-stage-button" type="button" aria-pressed="true"><span class="landing-status-node"><i class="bi bi-receipt"></i></span><span class="landing-status-caption">STAGE 1</span><strong>Order received</strong><small>Your order is in.</small></button></li>
          <li data-order-stage data-progress="25"><button class="landing-status-stage-button" type="button" aria-pressed="false"><span class="landing-status-node"><i class="bi bi-gear-fill"></i></span><span class="landing-status-caption">STAGE 2</span><strong>Processing</strong><small>The station is preparing it.</small></button></li>
          <li data-order-stage data-progress="50"><button class="landing-status-stage-button" type="button" aria-pressed="false"><span class="landing-status-node"><i class="bi bi-droplet-fill"></i></span><span class="landing-status-caption">STAGE 3</span><strong>Refilling</strong><small>Your water is being prepared.</small></button></li>
          <li data-order-stage data-progress="75"><button class="landing-status-stage-button" type="button" aria-pressed="false"><span class="landing-status-node"><i class="bi bi-truck"></i></span><span class="landing-status-caption">STAGE 4</span><strong>On the way</strong><small>Your rider is delivering it.</small></button></li>
          <li class="is-last" data-order-stage data-progress="100"><button class="landing-status-stage-button" type="button" aria-pressed="false"><span class="landing-status-node"><i class="bi bi-check-lg"></i></span><span class="landing-status-caption">COMPLETE</span><strong>Delivered</strong><small>Your refill has arrived.</small></button></li>
        </ol>
      </div>
      <p class="landing-status-footnote" data-status-hint aria-live="polite"><i class="bi bi-hand-index-thumb" aria-hidden="true"></i> Select a stage to preview the journey. Your live status is under My orders → Details.</p>
    </section>

    <section class="landing-monitor landing-section" id="water-quality">
      <div class="landing-monitor-copy"><span class="landing-eyebrow"><i class="bi bi-activity"></i> STATION MONITORING</span><h2>See the latest station reading.</h2><p>Readings are shared for monitoring and operational awareness. They do not certify water as safe or potable.</p><a class="btn btn-soft" href="{{ route('login') }}">Explore monitoring <i class="bi bi-arrow-up-right"></i></a></div>
      <div class="landing-monitor-card landing-glass aq-tilt-card" data-tilt-card>
        <div class="landing-monitor-head"><span><i class="bi bi-droplet-half"></i> Latest pH reading</span><span class="landing-monitor-status"><i></i> {{ $latestReading ? 'Reading available' : 'Awaiting upload' }}</span></div>
        <strong class="landing-ph-value">{{ $latestReading && $latestReading->ph_value !== null ? number_format($latestReading->ph_value, 2) : '—' }}</strong>
        <div class="landing-ph-track" aria-hidden="true"><span @if($latestReading && $latestReading->ph_value !== null) style="--ph-position:{{ max(0,min(100,($latestReading->ph_value / 14) * 100)) }}%" @endif></span></div>
        <div class="landing-ph-labels"><span>0</span><span>pH scale</span><span>14</span></div>
        <div class="landing-monitor-foot"><span>Configured range: {{ number_format($phMin, 1) }}–{{ number_format($phMax, 1) }}</span><span>{{ $latestReading?->measured_at?->timezone(config('app.timezone'))->format('M j, g:i A') ?? 'No reading yet' }}</span></div>
      </div>
    </section>

    @if($customerFeedback->isNotEmpty())
      <section class="landing-reviews landing-section" aria-labelledby="landing-reviews-title">
        <div class="landing-section-heading"><span class="landing-eyebrow"><i class="bi bi-chat-square-heart"></i> CUSTOMER NOTES</span><h2 id="landing-reviews-title">In our customers’ words.</h2><p>Recent feedback shared by AquaTrack customers.</p></div>
        <div class="landing-review-grid">
          @foreach($customerFeedback as $feedback)
            <article class="landing-review landing-glass aq-tilt-card" data-tilt-card><div class="landing-review-stars" aria-label="{{ $feedback->rating }} out of 5 stars">@for($star = 0; $star < $feedback->rating; $star++)<i class="bi bi-star-fill" aria-hidden="true"></i>@endfor</div><blockquote>“{{ $feedback->comment }}”</blockquote><span>{{ $feedback->name }}</span></article>
          @endforeach
        </div>
      </section>
    @endif

    <section class="landing-about landing-section" id="about">
      <div class="landing-about-art">
        <div class="landing-about-ring">@include('partials.water-bottle', ['bottleClass' => 'landing-about-bottle', 'label' => 'Philzen Natural Mineral Water'])</div>
        <div class="landing-stat landing-stat-one"><strong>1</strong><span>simple place<br>to manage orders</span></div>
        <div class="landing-stat landing-stat-two"><i class="bi bi-graph-up-arrow"></i><span>Water quality<br>insights</span></div>
      </div>
      <div class="landing-about-copy">
        <span class="landing-eyebrow"><i class="bi bi-water"></i> A BETTER WAY TO STAY SUPPLIED</span>
        <h2>Water service that fits your day.</h2>
        <p>From choosing a refill to checking your order status, AquaTrack makes the everyday essentials easier to manage.</p>
        <div class="landing-benefit"><span><i class="bi bi-droplet"></i></span><div><h3>Quality in view</h3><p>Monitoring tools help the station keep water conditions visible and organized.</p></div></div>
        <div class="landing-benefit"><span><i class="bi bi-truck"></i></span><div><h3>Delivery without guesswork</h3><p>Follow order updates and contact customer support when you need a hand.</p></div></div>
        <a class="btn btn-soft landing-about-link" href="{{ route('login') }}">Get to know AquaTrack <i class="bi bi-arrow-right"></i></a>
      </div>
    </section>

    <section class="landing-faq landing-section" id="faq">
      <div class="landing-section-heading"><span class="landing-eyebrow"><i class="bi bi-question-circle"></i> GOOD TO KNOW</span><h2>Common questions.</h2><p>Quick answers about using AquaTrack.</p></div>
      <div class="accordion landing-faq-list" id="landingFaq">
        <div class="accordion-item landing-glass aq-tilt-card" data-tilt-card><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqOrder" aria-expanded="false" aria-controls="faqOrder">How do I place an order?<i class="bi bi-plus-lg"></i></button></h3><div id="faqOrder" class="accordion-collapse collapse" data-bs-parent="#landingFaq"><div class="accordion-body">Sign in or create an account, choose an available product, then follow the checkout steps. You can check order updates from your account.</div></div></div>
        <div class="accordion-item landing-glass aq-tilt-card" data-tilt-card><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqMonitor" aria-expanded="false" aria-controls="faqMonitor">What do the pH readings mean?<i class="bi bi-plus-lg"></i></button></h3><div id="faqMonitor" class="accordion-collapse collapse" data-bs-parent="#landingFaq"><div class="accordion-body">They are station monitoring measurements recorded by the configured device. They are operational information and are not a certification of water safety or potability.</div></div></div>
        <div class="accordion-item landing-glass aq-tilt-card" data-tilt-card><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqHelp" aria-expanded="false" aria-controls="faqHelp">How can I get help with a delivery?<i class="bi bi-plus-lg"></i></button></h3><div id="faqHelp" class="accordion-collapse collapse" data-bs-parent="#landingFaq"><div class="accordion-body">Sign in and message customer support from your account. The AquaTrack team can help with your order or delivery questions.</div></div></div>
      </div>
    </section>

    <section class="landing-products landing-section" id="products">
      <div class="landing-section-heading"><span class="landing-eyebrow"><i class="bi bi-droplet"></i> MADE FOR YOUR ROUTINE</span><h2>Choose your water.</h2><p>Explore products currently available from your local station.</p></div>
      <div class="landing-product-grid">
        @forelse($products as $product)
          <article class="landing-product landing-glass aq-tilt-card" data-tilt-card>
            <div class="landing-product-art{{ $product->image_path ? '' : ' has-water-bottle' }}">@if($product->image_path)<img src="{{ asset($product->image_path) }}" alt="{{ $product->name }}">@else @include('partials.water-bottle', ['bottleClass' => 'landing-product-bottle', 'label' => 'Philzen Natural Mineral Water']) @endif</div>
            <div class="landing-product-info"><span class="landing-product-unit">{{ $product->unit }}</span><h3>{{ $product->name }}</h3><p>{{ \Illuminate\Support\Str::limit($product->description ?: 'Available from your local AquaTrack station.', 78) }}</p><div class="landing-product-bottom"><strong>₱{{ number_format($product->price, 2) }}</strong><span class="stock-live is-{{ $product->shop_availability }}">{{ $product->shop_availability_label }}</span><a href="{{ route('login') }}" aria-label="Sign in to order {{ $product->name }}"><i class="bi bi-arrow-up-right"></i></a></div></div>
          </article>
        @empty
          <div class="landing-empty landing-glass aq-tilt-card" data-tilt-card><span><i class="bi bi-box-seam"></i></span><h3>Products are being prepared</h3><p>Please check back soon or sign in to contact the station.</p><a class="btn btn-soft" href="{{ route('login') }}">Contact the station</a></div>
        @endforelse
      </div>
      <div class="landing-products-cta"><span>Ready for a refill?</span><a class="btn btn-primary" href="{{ \App\Support\Setting::get('registration_enabled') ? route('register') : route('login') }}">{{ \App\Support\Setting::get('registration_enabled') ? 'Create your account' : 'Sign in to order' }} <i class="bi bi-arrow-right"></i></a></div>
    </section>

    <section class="landing-contact landing-section" id="contact">
      <div class="landing-contact-card landing-glass aq-tilt-card" data-tilt-card><div class="landing-contact-icon"><i class="bi bi-chat-heart"></i></div><div><span class="landing-eyebrow">HERE WHEN YOU NEED US</span><h2>Questions about your water order?</h2><p>Sign in to message the AquaTrack team and get help with your account or delivery.</p></div><a class="btn btn-primary" href="{{ route('support-chat.index') }}">Contact customer care <i class="bi bi-arrow-right"></i></a></div>
    </section>
  </main>

  <footer class="landing-footer">
    <div class="landing-footer-main">
      <section class="landing-footer-brand">
        <a class="landing-brand" href="#home">
          @if(!empty($brand['logo']))<img src="{{ $brand['logo'] }}" alt="">@else<span class="at-drop" aria-hidden="true"><i class="bi bi-droplet-fill"></i></span>@endif
          <span><strong>{{ $brand['name'] ?? 'AquaTrack' }}</strong><small>WATER · QUALITY · CARE</small></span>
        </a>
        <p>Order refills, follow deliveries, and keep station water monitoring in view with AquaTrack.</p>
        <span class="landing-footer-tagline">ORDER. TRACK. REFILL.</span>
      </section>
      <nav class="landing-footer-column" aria-label="Explore AquaTrack">
        <h2>Navigate</h2>
        <a href="#home">Home</a><a href="#about">About AquaTrack</a><a href="#how-it-works">How it works</a><a href="#water-quality">Water quality</a><a href="#products">Products</a><a href="#faq">FAQ</a><a href="#contact">Contact</a>
      </nav>
      <nav class="landing-footer-column" aria-label="My account">
        <h2>My account</h2>
        <a href="{{ route('login') }}">Sign in</a>
        @if(\App\Support\Setting::get('registration_enabled'))
          <a href="{{ route('register') }}">Create account</a>
        @endif
        <a href="{{ route('login') }}">Order water</a>
      </nav>
      <section class="landing-footer-column landing-footer-contact">
        <h2>Get in touch</h2>
        @if($address = \App\Support\Setting::get('station_address'))
          <p><i class="bi bi-geo-alt-fill" aria-hidden="true"></i><span>{{ $address }}</span></p>
        @endif
        @if($contact = \App\Support\Setting::get('station_contact'))
          <p><i class="bi bi-telephone-fill" aria-hidden="true"></i><span>{{ $contact }}</span></p>
        @endif
        @if($email = \App\Support\Setting::get('privacy_contact_email'))
          <p><i class="bi bi-envelope-fill" aria-hidden="true"></i><a href="mailto:{{ $email }}">{{ $email }}</a></p>
        @endif
        @unless($address || $contact || $email)
          <p>Sign in to contact the AquaTrack team about your account or delivery.</p>
        @endunless
      </section>
    </div>
    <div class="landing-footer-bottom">
      <span>© {{ now()->year }} {{ $brand['name'] ?? 'AquaTrack' }}@if($operator = \App\Support\Setting::get('legal_operator_name')) · {{ $operator }}@endif. Monitoring readings do not certify water as potable.</span>
      <nav aria-label="Legal links">
        <a href="{{ route('legal.privacy') }}">Privacy</a><a href="{{ route('legal.terms') }}">Terms</a><a href="{{ route('legal.refunds') }}">Refunds</a><a href="{{ route('legal.cookies') }}">Cookies</a><button type="button" class="footer-link" data-cookie-reopen>Cookie settings</button>
      </nav>
    </div>
  </footer>
  @include('partials.cookie-consent')

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="{{ asset('js/aquatrack.js') }}?v={{ filemtime(public_path('js/aquatrack.js')) }}"></script>
  <script nonce="{{ request()->attributes->get('csp_nonce') }}">
    const scrollProgress = document.querySelector('[data-scroll-progress]');
    let scrollProgressFrame = 0;
    const updateScrollProgress = () => {
      if (scrollProgressFrame) return;
      scrollProgressFrame = requestAnimationFrame(() => {
        const scrollable = document.documentElement.scrollHeight - window.innerHeight;
        const progress = scrollable > 0 ? Math.min(1, Math.max(0, window.scrollY / scrollable)) : 0;
        scrollProgress?.style.setProperty('--scroll-progress', progress);
        scrollProgressFrame = 0;
      });
    };
    window.addEventListener('scroll', updateScrollProgress, { passive: true });
    window.addEventListener('resize', updateScrollProgress, { passive: true });
    updateScrollProgress();

    const liquidCursor = document.querySelector('[data-liquid-cursor]');
    if (liquidCursor && matchMedia('(pointer:fine)').matches && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
      document.body.classList.add('has-liquid-cursor');
      let cursorFrame = 0;
      window.addEventListener('pointermove', event => {
        if (cursorFrame) return;
        cursorFrame = requestAnimationFrame(() => {
          liquidCursor.style.setProperty('--cursor-x', `${event.clientX}px`);
          liquidCursor.style.setProperty('--cursor-y', `${event.clientY}px`);
          liquidCursor.classList.add('is-visible');
          cursorFrame = 0;
        });
      }, { passive: true });
      document.addEventListener('pointerover', event => liquidCursor.classList.toggle('is-pressed', !!event.target.closest('a, button, [role="button"]')));
      document.addEventListener('pointerout', event => { if (event.target.closest('a, button, [role="button"]')) liquidCursor.classList.remove('is-pressed'); });
      document.addEventListener('pointerleave', () => liquidCursor.classList.remove('is-visible'));
    }

    const particleCanvas = document.querySelector('[data-headline-particles]');
    const particleHeadline = particleCanvas?.closest('[data-particle-headline]');
    if (particleCanvas && particleHeadline && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
      const context = particleCanvas.getContext('2d');
      let particles = [];
      let particleFrame = 0;
      let particleWidth = 0;
      let particleHeight = 0;
      const resizeParticles = () => {
        const bounds = particleHeadline.getBoundingClientRect();
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        particleWidth = bounds.width; particleHeight = bounds.height;
        particleCanvas.width = particleWidth * ratio; particleCanvas.height = particleHeight * ratio;
        particleCanvas.style.width = `${particleWidth}px`; particleCanvas.style.height = `${particleHeight}px`;
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        particles = Array.from({ length: Math.min(42, Math.floor(particleWidth / 14)) }, () => ({ x: Math.random() * particleWidth, y: Math.random() * particleHeight, radius: .7 + Math.random() * 1.8, speed: .12 + Math.random() * .32, alpha: .18 + Math.random() * .38 }));
      };
      const drawParticles = () => {
        context.clearRect(0, 0, particleWidth, particleHeight);
        particles.forEach(particle => {
          particle.y -= particle.speed;
          if (particle.y < -3) { particle.y = particleHeight + 3; particle.x = Math.random() * particleWidth; }
          context.beginPath(); context.arc(particle.x, particle.y, particle.radius, 0, Math.PI * 2);
          context.fillStyle = `rgba(40, 174, 169, ${particle.alpha})`; context.fill();
        });
        particleFrame = requestAnimationFrame(drawParticles);
      };
      resizeParticles(); drawParticles();
      window.addEventListener('resize', () => { cancelAnimationFrame(particleFrame); resizeParticles(); drawParticles(); }, { passive: true });
    }

    if (matchMedia('(pointer:fine)').matches && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
      document.querySelectorAll('.landing-page [data-tilt-card]').forEach(card => {
        card.addEventListener('pointermove', event => {
          const bounds = card.getBoundingClientRect();
          card.style.setProperty('--card-glow-x', `${event.clientX - bounds.left}px`);
          card.style.setProperty('--card-glow-y', `${event.clientY - bounds.top}px`);
          card.classList.add('has-cursor-glow');
        }, { passive: true });
        card.addEventListener('pointerleave', () => card.classList.remove('has-cursor-glow'));
      });
    }

    const statusTrack = document.querySelector('.landing-status-track');
    const statusStages = [...document.querySelectorAll('[data-order-stage]')];
    const statusHint = document.querySelector('[data-status-hint]');
    if (statusTrack && statusStages.length) {
      let selectedStage = 0;
      const previewStage = index => {
        const stage = statusStages[index];
        if (!stage) return;
        statusTrack.style.setProperty('--status-fill', `${Number(stage.dataset.progress) / 100}`);
        statusStages.forEach((item, itemIndex) => item.classList.toggle('is-active', itemIndex === index));
        const title = stage.querySelector('strong')?.textContent?.trim();
        const description = stage.querySelector('small')?.textContent?.trim();
        if (statusHint && title && description) statusHint.innerHTML = `<i class="bi bi-hand-index-thumb" aria-hidden="true"></i> Previewing <strong>${title}</strong> — ${description} Your live status is under My orders → Details.`;
      };
      statusTrack.style.setProperty('--status-fill', '0');
      statusStages.forEach((stage, index) => {
        const button = stage.querySelector('button');
        button?.addEventListener('pointerenter', () => previewStage(index));
        button?.addEventListener('focus', () => previewStage(index));
        button?.addEventListener('click', () => {
          selectedStage = index;
          statusStages.forEach((item, itemIndex) => item.querySelector('button')?.setAttribute('aria-pressed', String(itemIndex === selectedStage)));
          previewStage(index);
        });
      });
      statusTrack.addEventListener('pointerleave', () => previewStage(selectedStage));
      statusTrack.addEventListener('focusout', event => {
        if (!statusTrack.contains(event.relatedTarget)) previewStage(selectedStage);
      });
    }

    if (matchMedia('(pointer:fine)').matches && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
      document.querySelectorAll('.landing-page .btn-primary').forEach(button => {
        button.addEventListener('pointermove', event => {
          const bounds = button.getBoundingClientRect();
          button.style.setProperty('--magnetic-x', `${(event.clientX - bounds.left - bounds.width / 2) * .1}px`);
          button.style.setProperty('--magnetic-y', `${(event.clientY - bounds.top - bounds.height / 2) * .14}px`);
        }, { passive: true });
        button.addEventListener('pointerleave', () => {
          button.style.removeProperty('--magnetic-x');
          button.style.removeProperty('--magnetic-y');
        });
      });
    }

    document.querySelector('[data-landing-menu-toggle]')?.addEventListener('click', function () {
      const menu = document.querySelector('[data-landing-menu]');
      const open = this.getAttribute('aria-expanded') !== 'true';
      this.setAttribute('aria-expanded', String(open));
      this.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
      this.querySelector('i').className = `bi ${open ? 'bi-x-lg' : 'bi-list'}`;
      menu?.classList.toggle('is-open', open);
    });
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches && 'IntersectionObserver' in window) {
      const revealObserver = new IntersectionObserver(entries => entries.forEach(entry => {
        if (entry.isIntersecting) { entry.target.classList.add('is-visible'); revealObserver.unobserve(entry.target); }
      }), { threshold: .12, rootMargin: '0px 0px -36px 0px' });
      document.querySelectorAll('.landing-section, .landing-hero-copy, .landing-visual').forEach(el => {
        el.classList.add('landing-reveal'); revealObserver.observe(el);
      });
    }
    const hero = document.querySelector('.landing-hero');
    if (hero && !matchMedia('(prefers-reduced-motion: reduce)').matches && matchMedia('(pointer:fine)').matches) {
      let frame = 0;
      hero.addEventListener('pointermove', event => {
        if (frame) return;
        frame = requestAnimationFrame(() => {
          const rect = hero.getBoundingClientRect();
          hero.style.setProperty('--pointer-x', `${((event.clientX - rect.left) / rect.width - .5) * 12}px`);
          hero.style.setProperty('--pointer-y', `${((event.clientY - rect.top) / rect.height - .5) * 12}px`);
          frame = 0;
        });
      }, { passive: true });
      hero.addEventListener('pointerleave', () => { hero.style.setProperty('--pointer-x', '0px'); hero.style.setProperty('--pointer-y', '0px'); });
    }
  </script>
</body>
</html>
