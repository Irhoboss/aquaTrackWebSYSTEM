@extends('layouts.app')
@section('title', 'Orders')
@section('subtitle', 'Confirm orders and prepare deliveries')
@section('content')
<section class="at-card card-body-pad">
  @if($orders->isEmpty())<div class="cart-empty"><span class="cart-empty-icon"><i class="bi bi-receipt"></i></span><h2 class="h5">No orders yet</h2><p class="text-muted">Customer checkouts will show here.</p></div>
  @else
    <div class="orders-manage-list">
      @foreach($orders as $order)
        @php $nextStatuses = match($order->status) { 'pending' => ['processing','cancelled'], 'confirmed' => ['processing','refilling','out_for_delivery','cancelled'], 'processing' => ['refilling','cancelled'], 'preparing' => ['refilling','out_for_delivery','cancelled'], 'refilling' => ['out_for_delivery','cancelled'], 'delivery_failed' => ['out_for_delivery','cancelled'], default => [] }; @endphp
        <article class="orders-manage-row">
          <div class="orders-manage-info"><span class="orders-manage-number">{{ $order->order_number }}</span><span class="pill {{ $order->status === 'cancelled' ? 'pill-bad' : ($order->status === 'delivered' ? 'pill-ok' : 'pill-info') }}">{{ $order->status_label }}</span><strong>{{ $order->customer_name }}</strong><span class="small text-muted">{{ $order->customer?->phone ?? $order->phone }} · {{ $order->items->sum('quantity') }} items</span><span class="small text-muted">{{ \Illuminate\Support\Str::limit($order->delivery_address, 90) }}</span></div>
          <strong class="orders-manage-total">₱{{ number_format($order->total, 2) }}</strong>
          @if($nextStatuses)
            <form class="orders-manage-actions" method="post" action="{{ route('operations.orders.status', $order) }}" data-cancel-confirm="Cancel order {{ $order->order_number }}? Its reserved product stock will be returned." data-cancel-label="Cancel order">@csrf @method('PATCH')
              <label class="visually-hidden" for="order-next-{{ $order->id }}">Update status for {{ $order->order_number }}</label><select class="form-select form-select-sm" id="order-next-{{ $order->id }}" name="status" required><option value="" selected>{{ $order->status_label }}</option>@foreach($nextStatuses as $status)<option value="{{ $status }}">{{ ['processing' => 'Processing', 'refilling' => 'Refilling', 'out_for_delivery' => 'On the way', 'cancelled' => 'Cancel order'][$status] }}</option>@endforeach</select><button class="btn btn-primary btn-sm orders-manage-save" type="submit"><i class="bi bi-check-lg d-sm-none"></i><span>Save</span></button>
            </form>
          @endif
        </article>
      @endforeach
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
  @endif
</section>
@endsection
