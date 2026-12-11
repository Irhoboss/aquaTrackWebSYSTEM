@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
<div class="at-card">
  <div class="card-head notification-history-head">
    <div><h2>Notifications</h2><p class="small text-muted mb-0">Order updates, rider assignments, and system alerts appear here.</p></div>
    @if($unreadCount > 0)<form method="post" action="{{ route('notifications.readall') }}" data-no-loading="1">@csrf<button class="btn btn-soft btn-sm">Mark all as read</button></form>@endif
  </div>
  @forelse($notifications as $n)
    <article class="notification-history-item border-top" style="border-color:var(--at-line)!important">
      <span class="notification-history-icon {{ $n->read_at ? '' : 'unread' }}" aria-hidden="true"><i class="bi {{ $n->icon }}"></i></span>
      <div class="notification-history-copy"><div class="fw-bold">{{ $n->title }}</div><div class="small text-muted">{{ $n->body }}</div><div class="small text-muted mt-1">@dt($n->created_at)</div></div>
      <div class="notification-history-actions">
        @if(!$n->read_at)<form method="post" action="{{ route('notifications.read', $n) }}" data-no-loading="1">@csrf<button class="btn btn-soft btn-sm">Mark read</button></form>@endif
        @if($n->url)<form method="post" action="{{ route('notifications.read', $n) }}?go=1" data-no-loading="1">@csrf<button class="btn btn-circle" aria-label="Open"><i class="bi bi-arrow-right"></i></button></form>@endif
      </div>
    </article>
  @empty
    <div class="notification-history-empty">
      <i class="bi bi-bell-slash" aria-hidden="true"></i>
      <strong>No notifications yet</strong>
      <p>New orders, order status changes, rider assignments, and system alerts will show up here.</p>
    </div>
  @endforelse
  <div class="p-3">{{ $notifications->links() }}</div>
</div>
@endsection
