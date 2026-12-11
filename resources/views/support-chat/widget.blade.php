<!doctype html>
<html lang="en" data-theme="{{ request()->cookie('aq-theme', 'light') }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Customer support · AquaTrack</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="{{ asset('css/aquatrack.css') }}?v={{ filemtime(public_path('css/aquatrack.css')) }}" rel="stylesheet">
  <style nonce="{{ request()->attributes->get('csp_nonce') }}">
    html,body { width:100%; height:100%; margin:0; overflow:hidden; background:transparent; }
    body { display:flex; font-family:var(--bs-body-font-family,system-ui,sans-serif); }
    .widget-chat { display:flex; width:100%; height:100%; flex-direction:column; overflow:hidden; color:var(--at-ink); background:rgba(255,255,255,.92); }
    [data-theme="dark"] .widget-chat { background:rgba(24,46,52,.94); }
    .widget-head { display:flex; min-width:0; align-items:center; gap:10px; padding:13px 16px; border-bottom:1px solid var(--at-line); }
    .widget-head-icon { display:grid; width:36px; height:36px; flex:none; place-items:center; border-radius:12px; color:#fff; background:linear-gradient(110deg,#0f766e,#14b8a6); }
    .widget-head-copy { display:grid; min-width:0; flex:1; gap:2px; }
    .widget-head-copy small { color:var(--at-muted); font-size:.72rem; }
    .widget-head>a { flex:none; white-space:nowrap; }
    .widget-messages { display:flex; flex:1; min-height:0; flex-direction:column; gap:10px; overflow:auto; padding:14px; }
    .widget-messages .support-chat-empty { min-height:100%; }
    .widget-messages .support-bubble { max-width:90%; padding:9px 12px; }
    .widget-compose { display:flex; align-items:flex-end; gap:8px; padding:10px; border-top:1px solid var(--at-line); background:var(--at-glass); }
    .widget-compose textarea { min-width:0; max-height:100px; flex:1; resize:none; padding:9px 12px; border:1px solid var(--at-line); border-radius:12px; color:var(--at-ink); background:var(--at-field); }
    .widget-compose textarea:focus { outline:2px solid var(--at-teal); }
    .widget-compose .btn { width:42px; height:42px; flex:none; padding:0; }
  </style>
</head>
<body>
  <section class="widget-chat" aria-label="Conversation with AquaTrack Support">
    <header class="widget-head">
      <span class="widget-head-icon"><i class="bi bi-chat-heart-fill" aria-hidden="true"></i></span>
      <span class="widget-head-copy"><strong>AquaTrack Support</strong><small>We usually reply as soon as possible</small></span>
      <a class="ms-auto small" href="{{ route('support-chat.index', ['direct' => 1]) }}" target="_top">Choose contact</a>
    </header>
    <div class="widget-messages" id="widgetMessages" aria-live="polite" data-updates="{{ route('support-chat.updates') }}">
      @forelse($messages as $message)
        <article class="support-message {{ $message->sender_id === auth()->id() ? 'mine' : '' }}" data-message-id="{{ $message->id }}">
          <div class="support-bubble"><strong>{{ $message->sender_id === auth()->id() ? 'You' : 'AquaTrack Support' }}</strong><p>{{ $message->body }}</p><time>{{ $message->created_at->format('M j, g:i a') }}</time></div>
        </article>
      @empty
        <div class="support-chat-empty"><i class="bi bi-chat-heart"></i><strong>How can we help?</strong><span>Send us a message and our team will reply here.</span></div>
      @endforelse
    </div>
    <form class="widget-compose" method="post" action="{{ route('support-chat.store', ['widget' => 1]) }}">
      @csrf
      <label class="visually-hidden" for="widgetMessage">Your message</label>
      <textarea id="widgetMessage" name="body" rows="1" maxlength="4000" placeholder="Write a message…" required></textarea>
      <button class="btn btn-primary" type="submit" aria-label="Send message"><i class="bi bi-send-fill"></i></button>
    </form>
  </section>
  <script nonce="{{ request()->attributes->get('csp_nonce') }}">
    (() => {
      const pane = document.getElementById('widgetMessages');
      let latest = Math.max(0, ...Array.from(pane.querySelectorAll('[data-message-id]'), item => Number(item.dataset.messageId)));
      const nearBottom = () => pane.scrollHeight - pane.scrollTop - pane.clientHeight < 100;
      pane.scrollTop = pane.scrollHeight;
      const poll = async () => {
        try {
          const response = await fetch(`${pane.dataset.updates}?after=${latest}`, { headers:{Accept:'application/json'}, credentials:'same-origin' });
          if (!response.ok) return;
          const messages = await response.json();
          const scroll = nearBottom();
          if (messages.length) pane.querySelector('.support-chat-empty')?.remove();
          messages.forEach(message => {
            if (message.id <= latest) return;
            const article = document.createElement('article'); article.className = `support-message${message.mine ? ' mine' : ''}`; article.dataset.messageId = message.id;
            const bubble = document.createElement('div'); bubble.className = 'support-bubble';
            const sender = document.createElement('strong'); sender.textContent = message.mine ? 'You' : 'AquaTrack Support';
            const body = document.createElement('p'); body.textContent = message.body;
            const time = document.createElement('time'); time.textContent = message.time;
            bubble.append(sender,body,time); article.append(bubble); pane.append(article); latest = message.id;
          });
          if (scroll && messages.length) pane.scrollTop = pane.scrollHeight;
        } catch (_) {}
      };
      window.setInterval(poll,5000);
    })();
  </script>
</body>
</html>
