<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="live-version-url" content="{{ route('system.live.version') }}">
  <title>@yield('title', 'Dashboard') · AquaTrack</title>
  @if($brand['favicon'])<link rel="icon" href="{{ $brand['favicon'] }}">@endif
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="{{ asset('css/aquatrack.css') }}?v={{ filemtime(public_path('css/aquatrack.css')) }}" rel="stylesheet">
  <script nonce="{{ request()->attributes->get('csp_nonce') }}">(function(){try{var t=localStorage.getItem('aq-theme');if(!t)t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.dataset.theme=t}catch(e){}})()</script>
  @stack('head')
</head>
<body class="{{ request()->routeIs('dashboard') ? 'dashboard-glass-page' : '' }}">
  <a class="skip-link" href="#main-content">Skip to main content</a>
  <aside class="at-sidebar" aria-label="Main navigation">@include('partials.sidebar')</aside>

  <div class="offcanvas offcanvas-start" tabindex="-1" id="menu" style="width: 290px">
    <div class="offcanvas-header"><h5 class="offcanvas-title">Menu</h5><button class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button></div>
    <div class="offcanvas-body">@include('partials.sidebar', ['mobile' => true])</div>
  </div>

  <div class="at-main" id="main-content" tabindex="-1">
    <header class="at-topbar">
      <button class="btn btn-soft btn-sm d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#menu" aria-label="Open menu"><i class="bi bi-list fs-5"></i></button>
      <div class="me-auto">
        <h1>@yield('title', 'Dashboard')</h1>
        @hasSection('subtitle')<div class="small text-muted d-none d-sm-block">@yield('subtitle')</div>@endif
      </div>
      <button class="btn btn-soft theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false" title="Switch color theme"><i class="bi bi-moon-stars-fill"></i></button>

      @if(auth()->user()->role === 'customer')
        @php $cartCount = auth()->user()->cartItems()->sum('quantity') + array_sum((array) session('aq_cart', [])); @endphp
        <a class="btn btn-soft position-relative" href="{{ route('cart.index') }}" aria-label="Shopping cart, {{ $cartCount }} items"><i class="bi bi-cart3"></i><span class="d-none d-md-inline ms-1">Cart</span>@if($cartCount)<span class="badge rounded-pill text-bg-danger position-absolute top-0 start-100 translate-middle">{{ $cartCount }}</span>@endif</a>
      @endif

      <div class="dropdown notification-dropdown">
        <button class="btn btn-soft at-bell position-relative" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Notifications">
          <i class="bi bi-bell"></i>
          <span id="unreadBadge" data-summary-url="{{ route('notifications.summary') }}" class="badge rounded-pill text-bg-danger" @if($unreadCount < 1) hidden @endif>{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
        </button>
        <div class="dropdown-menu dropdown-menu-end p-2 notification-menu" style="width: min(360px, 92vw)">
          <div class="d-flex justify-content-between align-items-center px-2 py-1">
            <strong>Notifications</strong>
            @if($unreadCount > 0)
              <form method="post" action="{{ route('notifications.readall') }}" data-no-loading="1">@csrf<button class="btn btn-link btn-sm p-0">Mark all as read</button></form>
            @endif
          </div>
          @forelse($navNotifications as $n)
            <form method="post" action="{{ route('notifications.read', $n) }}?go=1" data-no-loading="1">@csrf
              <button class="dropdown-item notification-menu-item text-wrap d-flex gap-2 align-items-start {{ $n->read_at ? 'is-read' : 'is-unread' }}">
                <span class="notification-menu-icon {{ $n->read_at ? '' : 'unread' }}" aria-hidden="true"><i class="bi {{ $n->icon }}"></i></span>
                <span class="notification-menu-copy"><span class="d-block fw-bold">{{ $n->title }}</span><span class="d-block small text-muted">{{ \Illuminate\Support\Str::limit($n->body, 80) }}</span><span class="small text-muted">@dt($n->created_at)</span></span>
              </button>
            </form>
          @empty
            <div class="notification-menu-empty"><i class="bi bi-bell-slash" aria-hidden="true"></i><strong>No notifications yet</strong><span>Order updates and system alerts will appear here.</span></div>
          @endforelse
          <a class="dropdown-item text-center fw-bold mt-1" href="{{ route('notifications.index') }}">View all notifications</a>
        </div>
      </div>

      <div class="dropdown at-account-dropdown">
        <button class="btn p-0 border-0" data-bs-toggle="dropdown" aria-label="Account menu">
          @if(auth()->user()->avatar_url)<img class="at-avatar" src="{{ auth()->user()->avatar_url }}" alt="Profile picture of {{ auth()->user()->name }}">@else<span class="at-avatar">{{ auth()->user()->initials }}</span>@endif
        </button>
        <div class="dropdown-menu dropdown-menu-end" style="min-width: 220px">
          <div class="px-3 py-2"><div class="fw-bold">{{ auth()->user()->name }}</div><div class="small text-muted">{{ auth()->user()->role_label }}</div></div>
          <a class="dropdown-item" href="{{ route('profile.show') }}"><i class="bi bi-person me-2"></i>My profile</a>
          <a class="dropdown-item" href="{{ route('profile.show') }}#password"><i class="bi bi-key me-2"></i>Change password</a>
          <hr class="my-1">
          <form method="post" action="{{ route('logout') }}" data-logout-confirm="1">@csrf<button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign out</button></form>
        </div>
      </div>
    </header>

    @include('partials.flash')
    @yield('content')

    <footer class="text-center small text-muted mt-4 no-print">
      {{ $brand['name'] }} · AquaTrack. Sensor readings do not certify water as potable.
      <nav class="mt-2" aria-label="Legal links"><a href="{{ route('legal.privacy') }}">Privacy</a> · <a href="{{ route('legal.terms') }}">Terms</a> · <a href="{{ route('legal.refunds') }}">Refunds</a> · <a href="{{ route('legal.cookies') }}">Cookies</a> · <button type="button" class="footer-link" data-cookie-reopen>Cookie settings</button></nav>
    </footer>
  </div>

  <nav class="at-bottom" aria-label="Quick navigation">
    @if(auth()->user()->role === 'customer')<a href="{{ route('store.index') }}" class="{{ request()->routeIs('store.*') ? 'active' : '' }}"><i class="bi bi-shop"></i>Shop</a><a href="{{ route('cart.index') }}" class="{{ request()->routeIs('cart.*', 'checkout.*') ? 'active' : '' }}"><i class="bi bi-cart3"></i>Cart</a><a href="{{ route('orders.index') }}" class="{{ request()->routeIs('orders.*') ? 'active' : '' }}"><i class="bi bi-receipt"></i>Orders</a>
    @elseif(auth()->user()->role === 'driver')<a href="{{ route('driver.dashboard') }}" class="{{ request()->routeIs('driver.dashboard') ? 'active' : '' }}"><i class="bi bi-speedometer2"></i>Driver</a><a href="{{ route('driver.scan') }}" class="{{ request()->routeIs('driver.scan*') ? 'active' : '' }}"><i class="bi bi-truck"></i>Deliveries</a>
    @else
    @can('dashboard.view')<a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><i class="bi bi-grid-1x2"></i>Home</a>@endcan
    @can('monitoring.view')<a href="{{ route('monitoring.index') }}" class="{{ request()->routeIs('monitoring.*', 'readings.*') ? 'active' : '' }}"><i class="bi bi-droplet-half"></i>pH</a>
    @else<a href="{{ route('alerts.index') }}" class="{{ request()->routeIs('alerts.*') ? 'active' : '' }}"><i class="bi bi-bell"></i>Alerts</a>@endcan
    @can('containers.view')<a href="{{ route('containers.index') }}" class="{{ request()->routeIs('containers.*') ? 'active' : '' }}"><i class="bi bi-bucket"></i>Containers</a>@endcan
    <button data-bs-toggle="offcanvas" data-bs-target="#menu" aria-label="More"><i class="bi bi-three-dots"></i>More</button>
    @endif
  </nav>

  @if(auth()->user()->role === 'customer')
    <section class="aq-chat-window" id="aqChatWindow" aria-label="AquaTrack customer support" hidden>
      <iframe title="Customer support chat" data-src="{{ route('support-chat.index', ['widget' => 1]) }}" loading="lazy"></iframe>
    </section>
    <button class="aq-chat-fab" type="button" data-chat-toggle aria-expanded="false" aria-controls="aqChatWindow" aria-label="Open customer chat" title="Chat with support"><i class="bi bi-chat-dots-fill" aria-hidden="true"></i></button>
  @endif

  <div class="modal fade" id="aqConfirmModal" tabindex="-1" aria-labelledby="aqConfirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content at-card">
      <div class="modal-header border-0 pb-1"><h2 class="modal-title fs-5" id="aqConfirmTitle">Confirm action</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body pt-2" id="aqConfirmMessage">Are you sure you want to continue?</div>
      <div class="modal-footer border-0 pt-0"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">Cancel</button><button type="button" class="btn btn-primary" id="aqConfirmProceed">Continue</button></div>
    </div></div>
  </div>

  @if(session('signed_in'))
    <div class="modal fade aq-session-modal" id="aqSignedInModal" tabindex="-1" aria-labelledby="aqSignedInTitle" aria-describedby="aqSignedInMessage" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
      <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-body">
          <div class="aq-logout-icon aq-logout-success" aria-hidden="true"><svg class="aq-session-mark aq-session-mark-check" viewBox="0 0 24 24" focusable="false"><path d="m5 12 4.5 4.5L19 7"></path></svg></div>
          <h2 class="aq-logout-title" id="aqSignedInTitle">Welcome back!</h2>
          <p class="aq-logout-message" id="aqSignedInMessage">You have successfully signed in to AquaTrack.</p>
          <div class="aq-logout-actions">
            <button type="button" class="btn btn-primary aq-logout-button" data-bs-dismiss="modal">Continue</button>
          </div>
        </div>
      </div></div>
    </div>
  @endif

  @if(session('order_placed'))
    <div class="modal fade aq-session-modal" id="aqOrderPlacedModal" tabindex="-1" aria-labelledby="aqOrderPlacedTitle" aria-describedby="aqOrderPlacedMessage" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-body">
          <div class="aq-logout-icon aq-logout-success" aria-hidden="true"><svg class="aq-session-mark aq-session-mark-check" viewBox="0 0 24 24" focusable="false"><path d="m5 12 4.5 4.5L19 7"></path></svg></div>
          <h2 class="aq-logout-title" id="aqOrderPlacedTitle">Order placed successfully!</h2>
          <p class="aq-logout-message" id="aqOrderPlacedMessage">Your order <strong>{{ session('order_placed.number') }}</strong> is now being processed.</p>
          <div class="aq-logout-actions">
            <button type="button" class="btn aq-logout-cancel" data-bs-dismiss="modal">Continue</button>
            <a class="btn btn-primary aq-logout-button" href="{{ route('orders.receipt', session('order_placed.id')) }}">View receipt</a>
          </div>
        </div>
      </div></div>
    </div>
  @endif

  @if(session('cart_added'))
    <div class="modal fade aq-session-modal" id="aqCartAddedModal" tabindex="-1" aria-labelledby="aqCartAddedTitle" aria-describedby="aqCartAddedMessage" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-body">
          <div class="aq-logout-icon aq-logout-success" aria-hidden="true"><svg class="aq-session-mark aq-session-mark-check" viewBox="0 0 24 24" focusable="false"><path d="m5 12 4.5 4.5L19 7"></path></svg></div>
          <h2 class="aq-logout-title" id="aqCartAddedTitle">Added to cart!</h2>
          <p class="aq-logout-message" id="aqCartAddedMessage"><strong>{{ session('cart_added.quantity') }} × {{ session('cart_added.name') }}</strong> added successfully. Your cart now has {{ session('cart_added.cart_count') }} {{ \Illuminate\Support\Str::plural('item', session('cart_added.cart_count')) }}.</p>
          <div class="aq-logout-actions">
            <button type="button" class="btn aq-logout-cancel" data-bs-dismiss="modal">Continue shopping</button>
            <a class="btn btn-primary aq-logout-button" href="{{ route('cart.index') }}">View cart</a>
          </div>
        </div>
      </div></div>
    </div>
  @endif

  <div class="modal fade aq-logout-modal" id="aqLogoutConfirmModal" tabindex="-1" aria-labelledby="aqLogoutConfirmTitle" aria-describedby="aqLogoutConfirmMessage" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
      <div class="modal-body">
        <div class="aq-logout-icon aq-logout-warning" aria-hidden="true"><svg class="aq-session-mark aq-session-mark-alert" viewBox="0 0 24 24" focusable="false"><path d="M12 5v9"></path><circle cx="12" cy="18" r="1"></circle></svg></div>
        <h2 class="aq-logout-title" id="aqLogoutConfirmTitle">Sign out of AquaTrack?</h2>
        <p class="aq-logout-message" id="aqLogoutConfirmMessage">You can sign back in at any time.</p>
        <div class="aq-logout-actions">
          <button type="button" class="btn aq-logout-cancel" data-bs-dismiss="modal">Not now</button>
          <button type="button" class="btn btn-primary aq-logout-button" id="aqLogoutProceed">Sign out</button>
        </div>
      </div>
    </div></div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  @include('partials.cookie-consent')
  <script src="{{ asset('js/aquatrack.js') }}?v={{ filemtime(public_path('js/aquatrack.js')) }}"></script>
  @stack('scripts')
  @if(session('order_placed'))
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
      document.addEventListener('DOMContentLoaded', () => {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('aqOrderPlacedModal')).show();
      });
    </script>
  @endif
  @if(session('cart_added'))
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
      document.addEventListener('DOMContentLoaded', () => {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('aqCartAddedModal')).show();
      });
    </script>
  @endif
  <script nonce="{{ request()->attributes->get('csp_nonce') }}">
    (() => {
      const toggle = document.querySelector('[data-chat-toggle]');
      const panel = document.getElementById('aqChatWindow');
      if (!toggle || !panel) return;
      const setOpen = open => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Close customer chat' : 'Open customer chat');
        toggle.title = open ? 'Close chat' : 'Chat with support';
        toggle.querySelector('i').className = `bi ${open ? 'bi-x-lg' : 'bi-chat-dots-fill'}`;
        const frame = panel.querySelector('iframe');
        if (open && !frame.hasAttribute('src')) frame.src = frame.dataset.src;
      };
      toggle.addEventListener('click', () => setOpen(panel.hidden));
      document.addEventListener('keydown', event => { if (event.key === 'Escape' && !panel.hidden) { setOpen(false); toggle.focus(); } });
      const notifications = document.querySelector('.notification-dropdown');
      const topbar = document.querySelector('.at-topbar');
      const notificationMenu = notifications?.querySelector('.notification-menu');
      const notificationAnchor = notificationMenu?.parentElement;
      const notificationPlaceholder = notificationMenu?.nextSibling;
      const placeNotifications = () => {
        if (!notificationMenu || !notifications?.classList.contains('show')) return;
        const trigger = notifications.querySelector('[data-bs-toggle="dropdown"]');
        const bounds = topbar?.getBoundingClientRect();
        const top = Math.ceil(Math.max(bounds?.bottom ?? 0, trigger?.getBoundingClientRect().bottom ?? 0) + 8);
        notificationMenu.style.setProperty('--notification-top', `${top}px`);
      };
      notifications?.addEventListener('show.bs.dropdown', () => {
        topbar?.classList.add('notifications-open');
        if (notificationMenu && notificationMenu.parentElement !== document.body) document.body.append(notificationMenu);
        requestAnimationFrame(placeNotifications);
      });
      notifications?.addEventListener('shown.bs.dropdown', placeNotifications);
      notifications?.addEventListener('hidden.bs.dropdown', () => {
        topbar?.classList.remove('notifications-open');
        if (notificationMenu && notificationAnchor && notificationMenu.parentElement === document.body) {
          notificationAnchor.insertBefore(notificationMenu, notificationPlaceholder?.parentNode === notificationAnchor ? notificationPlaceholder : null);
        }
      });
      window.addEventListener('resize', placeNotifications, {passive:true});
      window.addEventListener('pageshow', event => { if (event.persisted) window.location.reload(); });
    })();
  </script>
</body>
</html>
