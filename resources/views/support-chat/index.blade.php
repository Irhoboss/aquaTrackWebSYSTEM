@extends('layouts.app')
@section('title', $isCustomer && ($isDirectChat || $isDirectInbox) ? 'Contact the team' : ($isDirectChat || $isDirectInbox ? 'Team messages' : (($isCustomer || $isDriver) ? 'Contact support' : ($isAdmin ? 'Team messages' : 'Customer chat'))))
@section('subtitle', $isCustomer && ($isDirectChat || $isDirectInbox) ? 'Message the owner, staff, or delivery rider' : ($isDirectChat || $isDirectInbox ? 'Direct messages with your team' : ($isSelfChat ? 'Your message goes to the station support team: owner/admin, managers, and support staff.' : (($isCustomer || $isDriver) ? 'Message the AquaTrack team' : ($isAdmin ? 'Contact customers, staff, and drivers' : 'Reply to customer messages')))))
@section('content')
@php
  $query = $isDirectChat ? ['dm' => 1, 'direct' => 1, 'contact' => $customer?->id] : ($isDirectInbox ? ['direct' => 1] : ($isSelfChat ? ($isCustomer || $isDriver ? [] : ['contact_support' => 1]) : [($isAdmin ? 'contact' : 'customer') => $customer?->id]));
@endphp
<div class="support-layout {{ $isSelfChat ? 'customer-chat' : '' }} {{ $isDirectInbox ? 'direct-inbox' : '' }}">
  @if($isDirectInbox || $isDirectChat || (!$isCustomer && !$isSelfChat))
  <aside class="at-card support-inbox">
    @if(!$isAdmin && !$isDriver && !$isDirectInbox)<a class="support-contact-link" href="{{ route('support-chat.index', ['contact_support' => 1]) }}"><i class="bi bi-chat-heart" aria-hidden="true"></i> Contact support</a>@endif
    @if(!$isDirectInbox)<a class="support-contact-link" href="{{ route('support-chat.index', ['direct' => 1]) }}"><i class="bi bi-people" aria-hidden="true"></i> Direct team messages</a>@endif
    @if($isDirectInbox)<a class="support-contact-link" href="{{ route('support-chat.index') }}"><i class="bi bi-chat-dots" aria-hidden="true"></i> Customer support inbox</a>@endif
    <div class="support-inbox-head"><h2>{{ $isCustomer ? 'Team contacts' : ($isDirectInbox ? 'Team contacts' : ($isAdmin ? 'People' : 'Customers')) }}</h2><span class="small text-muted">{{ $customers->count() }}</span></div>
    @forelse($customers as $person)
      @php $lastMessage = $person->id === optional($customer)->id ? $messages->last() : null; @endphp
      @php $personUrl = $isDirectInbox || $isDirectChat ? ['dm' => 1, 'direct' => 1, 'contact' => $person->id] : [($isAdmin ? 'contact' : 'customer') => $person->id]; @endphp
      <a class="support-person {{ optional($customer)->id === $person->id ? 'active' : '' }}" href="{{ route('support-chat.index', $personUrl) }}">
        <span class="at-avatar">{{ $person->initials }}</span>
        <span class="support-person-copy"><strong>{{ $person->name }}</strong><small>{{ ($isAdmin || $isDirectInbox || $isDirectChat) ? ($person->role === 'admin' ? 'Owner / Administrator' : ($person->role === 'driver' ? 'Delivery Rider' : $person->role_label)).' · ' : '' }}{{ $lastMessage?->body ?? $person->email }}</small></span>
      </a>
    @empty
      <p class="text-muted p-3 mb-0">No active contacts yet.</p>
    @endforelse
  </aside>
  @endif

  <section class="at-card support-conversation" data-chat-updates="{{ route('support-chat.updates', $query) }}">
    @if($customer)
      <header class="support-chat-head">
        <span class="at-avatar">{{ $isSelfChat ? 'AD' : $customer->initials }}</span>
        <span><strong>{{ $isSelfChat ? 'AquaTrack Support' : $customer->name }}</strong><small>{{ $isSelfChat ? 'We usually reply as soon as possible' : ($customer->role_label.' · '.$customer->email) }}</small></span>
        @if($isCustomer && !$isDirectChat)<a class="support-contact-link ms-auto" href="{{ route('support-chat.index', ['direct' => 1]) }}">Choose contact</a>@endif
      </header>
      <div class="support-messages" id="supportMessages" aria-live="polite">
        @forelse($messages as $message)
          <article class="support-message {{ $message->sender_id === auth()->id() ? 'mine' : '' }}" data-message-id="{{ $message->id }}">
            <div class="support-bubble"><strong>{{ $message->sender_id === auth()->id() ? 'You' : $message->sender?->name }}</strong><p>{{ $message->body }}</p><time>{{ $message->created_at->format('M j, g:i a') }}</time></div>
          </article>
        @empty
          <div class="support-chat-empty"><i class="bi bi-chat-heart"></i><strong>Start the conversation</strong><span>Send a message and the team will get back to you here.</span></div>
        @endforelse
      </div>
      <form class="support-compose" method="post" action="{{ route('support-chat.store', $query) }}">
        @csrf
        <span class="visually-hidden">Message</span>
        <textarea id="supportBody" aria-label="Message" name="body" rows="1" maxlength="4000" placeholder="Write a message…" autocomplete="off" required>{{ old('body') }}</textarea>
        <button class="btn btn-primary" type="submit"><span>Send</span><i class="bi bi-send-fill"></i></button>
      </form>
      @error('body')<div class="text-danger small px-3 pb-2">{{ $message }}</div>@enderror
    @else
      <div class="support-chat-empty"><i class="bi bi-chat-dots"></i><strong>Select a contact</strong><span>{{ $isCustomer ? 'Choose the owner, a staff member, or a delivery rider to start a private conversation.' : 'Choose someone to view your conversation and send a message.' }}</span></div>
    @endif
  </section>
</div>
@endsection
@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
(() => {
  const pane = document.getElementById('supportMessages');
  if (!pane) return;
  const conversation = document.querySelector('[data-chat-updates]');
  let latest = Math.max(0, ...Array.from(pane.querySelectorAll('[data-message-id]'), el => Number(el.dataset.messageId)));
  const nearBottom = () => pane.scrollHeight - pane.scrollTop - pane.clientHeight < 120;
  pane.scrollTop = pane.scrollHeight;
  const poll = async () => {
    try {
      const response = await fetch(`${conversation.dataset.chatUpdates}?after=${latest}`, {headers:{Accept:'application/json'}, credentials:'same-origin'});
      if (!response.ok) return;
      const messages = await response.json();
      const shouldScroll = nearBottom();
      if (messages.length) pane.querySelector('.support-chat-empty')?.remove();
      messages.forEach(message => {
        if (message.id <= latest) return;
        const article = document.createElement('article'); article.className = `support-message${message.mine ? ' mine' : ''}`; article.dataset.messageId = message.id;
        const bubble = document.createElement('div'); bubble.className = 'support-bubble';
        const sender = document.createElement('strong'); sender.textContent = message.mine ? 'You' : message.sender;
        const body = document.createElement('p'); body.textContent = message.body;
        const time = document.createElement('time'); time.textContent = message.time;
        bubble.append(sender, body, time); article.append(bubble); pane.append(article); latest = message.id;
      });
      if (shouldScroll && messages.length) pane.scrollTop = pane.scrollHeight;
    } catch (_) {}
  };
  window.setInterval(poll, 5000);
})();
</script>
@endpush
