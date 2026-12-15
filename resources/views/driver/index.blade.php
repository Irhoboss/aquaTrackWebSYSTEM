@extends('layouts.app')
@section('title', 'Driver home')
@section('subtitle', 'Your delivery and container scan workspace')
@section('content')
<section class="driver-dashboard" aria-label="Driver dashboard">
  <section class="driver-welcome at-card" data-live-refresh-url="{{ route('live.version', 'orders') }}">
    <div class="driver-welcome-copy">
      <span class="driver-dashboard-eyebrow"><i class="bi bi-truck" aria-hidden="true"></i> DELIVERY WORKSPACE</span>
      <h2>Ready for today’s deliveries?</h2>
      <p>Your assigned stops and container checks, all in one place.</p>
      <div class="driver-welcome-meta">
        <span class="driver-duty-pill {{ auth()->user()->duty_status === 'on_duty' ? 'is-on-duty' : 'is-off-duty' }}"><i class="bi {{ auth()->user()->duty_status === 'on_duty' ? 'bi-check-circle-fill' : 'bi-pause-circle' }}" aria-hidden="true"></i>{{ auth()->user()->duty_status === 'on_duty' ? 'On duty' : 'Off duty' }}</span>
        <span><i class="bi bi-calendar3" aria-hidden="true"></i>{{ now()->timezone('Asia/Manila')->format('D, M j') }}</span>
      </div>
    </div>
    <a class="driver-scan-action" href="{{ route('driver.scan') }}"><span class="driver-scan-icon"><i class="bi bi-qr-code-scan" aria-hidden="true"></i></span><span><strong>Open deliveries</strong><small>Scan an order or container</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
  </section>

  <section class="driver-dashboard-stats" aria-label="Delivery summary">
    <article class="at-card driver-dashboard-stat"><span class="driver-dashboard-stat-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span><span><small>To deliver</small><strong>{{ $deliveriesCount }}</strong></span></article>
    <article class="at-card driver-dashboard-stat"><span class="driver-dashboard-stat-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></span><span><small>Completed today</small><strong>{{ $completedToday }}</strong></span></article>
    <article class="at-card driver-dashboard-stat"><span class="driver-dashboard-stat-icon"><i class="bi bi-droplet-half" aria-hidden="true"></i></span><span><small>Containers available</small><strong>{{ $availableContainers }}</strong></span></article>
  </section>

  <div class="driver-dashboard-lists">
    <section class="at-card driver-list-card">
      <div class="driver-list-heading"><div><span class="driver-list-kicker">YOUR ROUTE</span><h2>Orders to deliver</h2></div><span class="pill pill-info">{{ $deliveriesCount }}</span></div>
      @forelse($orders as $order)
        <a class="driver-list-row" href="{{ route('driver.scan', ['order'=>$order->order_number]) }}"><span class="driver-list-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span><span class="driver-list-copy"><strong>{{ $order->order_number }}</strong><small>{{ $order->customer_name }} · {{ $order->status_label }}</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
      @empty
        <div class="driver-dashboard-empty"><span><i class="bi bi-check2-circle" aria-hidden="true"></i></span><div><strong>No deliveries assigned</strong><small>New delivery assignments will appear here.</small></div></div>
      @endforelse
    </section>

    <section class="at-card driver-list-card">
      <div class="driver-list-heading"><div><span class="driver-list-kicker">STATION INVENTORY</span><h2>Containers</h2></div><span class="pill pill-muted">{{ $containersCount }}</span></div>
      @forelse($containers as $container)
        <a class="driver-list-row" href="{{ route('driver.scan', ['type'=>'container','code'=>$container->code]) }}"><span class="driver-list-icon"><i class="bi bi-droplet-half" aria-hidden="true"></i></span><span class="driver-list-copy"><strong>{{ $container->code }}</strong><small>{{ $container->type }} · {{ $container->status_label }}</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
      @empty
        <div class="driver-dashboard-empty"><span><i class="bi bi-bucket" aria-hidden="true"></i></span><div><strong>No containers available</strong><small>Available station containers will appear here.</small></div></div>
      @endforelse
    </section>
  </div>
</section>
@endsection
