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
          <div class="orders-manage-info"><span class="orders-manage-number">{{ $order->order_number }}</span><span class="pill {{ $order->status === 'cancelled' ? 'pill-bad' : ($order->status === 'delivered' ? 'pill-ok' : 'pill-info') }}">{{ $order->status_label }}</span><strong>{{ $order->customer_name }}</strong><span class="small text-muted">{{ $order->customer?->phone ?? $order->phone }} · {{ $order->items->sum('quantity') }} items</span><span class="small text-muted">{{ \Illuminate\Support\Str::limit($order->delivery_address, 90) }}</span><a class="small fw-bold mt-1" href="{{ route('operations.orders.receipt', $order) }}">View internal receipt</a>
            <div class="orders-manage-assignment">
              <span class="small text-muted">Assigned rider: <strong>{{ $order->assignedRider?->name ?? 'None' }}</strong></span>
              @can('orders.assign_driver')
                @if(!in_array($order->status, ['delivered', 'cancelled'], true))
                  <form method="post" action="{{ route('operations.orders.rider', $order) }}">
                    @csrf @method('PATCH')
                    <label class="visually-hidden" for="order-rider-{{ $order->id }}">Assign rider for {{ $order->order_number }}</label>
                    <select class="form-select form-select-sm" id="order-rider-{{ $order->id }}" name="driver_id">
                      @if($order->status !== 'out_for_delivery')<option value="" @selected(!$order->assigned_driver_id)>Unassigned</option>@endif
                      @foreach($drivers as $driver)
                        <option value="{{ $driver->id }}" @selected((int) $order->assigned_driver_id === $driver->id)>{{ $driver->name }}{{ $driver->is_active ? '' : ' (inactive)' }}</option>
                      @endforeach
                    </select>
                    <button class="btn btn-soft btn-sm" type="submit">Save rider</button>
                  </form>
                  <span class="small text-muted">Assign an active rider before marking the order on the way.</span>
                    @if($drivers->where('is_active', true)->isEmpty())<span class="small text-danger">No active driver accounts are available to assign.</span>@endif
                @endif
              @endcan
            </div>
          </div>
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
