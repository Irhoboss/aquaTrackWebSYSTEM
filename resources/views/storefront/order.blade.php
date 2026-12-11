@extends('layouts.app')
@section('title', 'Order details')
@section('subtitle', $order->order_number)
@section('content')
<div class="order-tracking-layout order-tracking-page">
  <main class="order-tracking-main">
    <section class="at-card card-body-pad">
      <div class="order-tracking-heading">
        <div><span class="small text-muted">ORDER STATUS &amp; TIMELINE</span><h2 class="h4">{{ $order->status_label }}</h2></div>
        <span class="pill {{ $order->status === 'delivered' ? 'pill-ok' : ($order->status === 'cancelled' ? 'pill-bad' : 'pill-info') }}">{{ $order->order_number }}</span>
      </div>
      @if($order->status === 'cancelled')
        <div class="notice mt-3">This order was cancelled. Contact the station if you need assistance.</div>
      @else
        @include('storefront.partials.order-progress', ['order' => $order])
      @endif
    </section>

    @if($order->status !== 'cancelled')
      <section class="at-card card-body-pad order-map-card">
        @include('storefront.partials.order-map', ['order' => $order])
      </section>
    @endif

    <section class="at-card card-body-pad">
      <div class="order-summary-head mb-2">
        <h2>Order summary</h2>
        <div class="order-summary-actions">
          <a class="btn btn-primary btn-sm" href="{{ route('orders.receipt', $order) }}"><i class="bi bi-receipt me-1"></i>View receipt</a>
          <a class="btn btn-soft btn-sm" href="{{ route('orders.index') }}">My orders</a>
        </div>
      </div>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead><tr><th>Product</th><th>Quantity</th><th class="text-end">Subtotal</th></tr></thead>
          <tbody>
            @foreach($order->items as $item)
              <tr><td>{{ $item->product_name }}</td><td>{{ $item->quantity }}</td><td class="text-end">₱{{ number_format($item->subtotal, 2) }}</td></tr>
            @endforeach
          </tbody>
          <tfoot>
            <tr><th colspan="2">Delivery fee</th><th class="text-end">₱{{ number_format($order->delivery_fee, 2) }}</th></tr>
            <tr><th colspan="2">Total</th><th class="text-end">₱{{ number_format($order->total, 2) }}</th></tr>
          </tfoot>
        </table>
      </div>
    </section>
  </main>

  <aside class="order-tracking-side">
    <section class="at-card card-body-pad">
      <h2 class="h5">Delivery details</h2>
      <dl class="order-details">
        <div><dt>Name</dt><dd>{{ $order->customer_name }}</dd></div>
        <div><dt>Contact</dt><dd>{{ $order->phone }}</dd></div>
        <div><dt>Address</dt><dd>{{ $order->delivery_address }}</dd></div>
        @if($order->note)<div><dt>Note</dt><dd>{{ $order->note }}</dd></div>@endif
      </dl>
      <a class="btn btn-soft" href="{{ route('support-chat.index') }}"><i class="bi bi-chat-dots me-1"></i>Contact the station</a>
    </section>

    <section class="at-card card-body-pad">
      <h2 class="h5">Rider &amp; vehicle updates</h2>
      <div class="order-update-status">
        <span class="pill {{ $order->status === 'delivered' ? 'pill-ok' : ($order->status === 'cancelled' ? 'pill-bad' : 'pill-info') }}">{{ $order->status_label }}</span>
        <span class="small text-muted">Latest status recorded by the station</span>
      </div>
      <dl class="order-details order-rider-details">
        <div><dt>Assigned rider</dt><dd>{{ $trackingRider?->name ?? 'Not assigned yet' }}</dd></div>
        <div><dt>Vehicle</dt><dd>Not recorded</dd></div>
      </dl>
      <a class="btn btn-soft btn-sm" href="{{ route('support-chat.index') }}"><i class="bi bi-chat-dots me-1"></i>Contact delivery support</a>
    </section>

    <section class="at-card card-body-pad">
      <h2 class="h5">Order history &amp; station info</h2>
      <div class="order-station-info">
        <span class="order-station-icon"><i class="bi bi-building" aria-hidden="true"></i></span>
        <div>
          <strong>{{ $brand['name'] ?? 'AquaTrack Station' }}</strong>
          <span>{{ \App\Support\Setting::get('station_contact') ?: 'Station contact not configured' }}</span>
          @if($stationAddress = \App\Support\Setting::get('station_address'))<span>{{ $stationAddress }}</span>@endif
        </div>
      </div>
      <div class="order-history-stats">
        <div><span>Past orders</span><strong>{{ $orderHistory['pastOrders'] }}</strong></div>
        <div><span>Refills this month</span><strong>{{ $orderHistory['refillsThisMonth'] }}</strong></div>
      </div>
      <div class="order-activity-list mt-3 pt-3 border-top" style="border-color:var(--at-line)!important">
        <div class="order-activity-item">
          <i class="bi bi-receipt" aria-hidden="true"></i>
          <div><strong>Order placed</strong><span>@dt($order->created_at)</span></div>
        </div>
        <div class="order-activity-item">
          <i class="bi bi-truck" aria-hidden="true"></i>
          <div><strong>{{ $order->status_label }}</strong><span>{{ $order->delivered_at ? \App\Support\Fmt::dt($order->delivered_at) : 'Latest status recorded by the station' }}</span></div>
        </div>
      </div>
    </section>
  </aside>
</div>
@endsection
