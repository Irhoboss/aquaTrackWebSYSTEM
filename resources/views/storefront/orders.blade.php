@extends('layouts.app')
@section('title', 'My orders')
@section('subtitle', 'Track orders you placed with the station')
@section('content')
<section class="at-card card-body-pad" data-live-refresh-url="{{ route('live.version', 'orders') }}">
  <form method="get" class="orders-filter mb-3" role="search">
    <div class="orders-search"><i class="bi bi-search" aria-hidden="true"></i><input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="Search order number"></div>
    <select class="form-select" name="status" aria-label="Filter by status">
      <option value="">All statuses</option>
      @foreach(['pending'=>'Pending','confirmed'=>'Confirmed','preparing'=>'Preparing','out_for_delivery'=>'Out for delivery','delivered'=>'Delivered','cancelled'=>'Cancelled'] as $value=>$label)
        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
      @endforeach
    </select>
    <button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1"></i>Filter</button>
    @if(request()->filled('q') || request()->filled('status'))<a class="btn btn-soft" href="{{ route('orders.index') }}">Clear</a>@endif
  </form>
  @if($orders->isEmpty())<div class="cart-empty"><span class="cart-empty-icon"><i class="bi bi-receipt"></i></span><h2 class="h5">No orders yet</h2><p class="text-muted">Your completed checkouts will appear here.</p><a class="btn btn-primary" href="{{ route('store.index') }}">Browse products</a></div>
  @else
    <div class="table-responsive customer-orders-table d-none d-lg-block"><table class="table align-middle"><thead><tr><th>Order</th><th>Placed</th><th>Items</th><th>Status</th><th class="text-end">Total</th><th></th></tr></thead><tbody>
      @foreach($orders as $order)<tr><td class="fw-bold">{{ $order->order_number }}</td><td>@dt($order->created_at)</td><td>{{ $order->items->sum('quantity') }}</td><td><span class="pill {{ $order->status === 'delivered' ? 'pill-ok' : ($order->status === 'cancelled' ? 'pill-bad' : 'pill-info') }}">{{ $order->status_label }}</span></td><td class="text-end">₱{{ number_format($order->total, 2) }}</td><td class="text-end"><a class="btn btn-soft btn-sm" href="{{ route('orders.show', $order) }}">Details</a> <a class="btn btn-soft btn-sm" href="{{ route('orders.receipt', $order) }}">Receipt</a></td></tr>@endforeach
    </tbody></table></div>
    <div class="customer-order-cards d-grid d-lg-none">
      @foreach($orders as $order)
        <article class="customer-order-card">
          <div class="customer-order-card-head">
            <div class="customer-order-number"><span>Order</span><strong>{{ $order->order_number }}</strong></div>
            <span class="pill {{ $order->status === 'delivered' ? 'pill-ok' : ($order->status === 'cancelled' ? 'pill-bad' : 'pill-info') }}">{{ $order->status_label }}</span>
          </div>
          <div class="customer-order-card-meta">
            <div><span>Placed</span><strong>@dt($order->created_at)</strong></div>
            <div><span>Items</span><strong>{{ $order->items->sum('quantity') }}</strong></div>
          </div>
          <div class="customer-order-card-footer">
            <div class="customer-order-total"><span>Total</span><strong>₱{{ number_format($order->total, 2) }}</strong></div>
            <div class="customer-order-actions">
              <a class="btn btn-soft btn-sm" href="{{ route('orders.show', $order) }}"><i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>Details</a>
              <a class="btn btn-soft btn-sm" href="{{ route('orders.receipt', $order) }}"><i class="bi bi-receipt me-1" aria-hidden="true"></i>Receipt</a>
            </div>
          </div>
        </article>
      @endforeach
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
  @endif
</section>
@endsection
