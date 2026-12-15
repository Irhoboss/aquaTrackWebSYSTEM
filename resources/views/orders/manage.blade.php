@extends('layouts.app')
@section('title', 'Orders')
@section('subtitle', 'Confirm orders and prepare deliveries')
@section('content')
<section class="orders-inspo-head" aria-label="Order overview" data-live-refresh-url="{{ route('live.version', 'orders') }}">
  @foreach([['all','All orders',$counts['all'],'bi-receipt'],['pending','Pending / received',$counts['pending'],'bi-hourglass-split'],['on_way','Out for delivery',$counts['on_way'],'bi-truck'],['delivered','Delivered',$counts['delivered'],'bi-check2-circle']] as [$key,$label,$value,$icon])
    <div class="at-card orders-stat-card"><span>{{ $label }}</span><strong>{{ $value }}</strong><i class="bi {{ $icon }}" aria-hidden="true"></i></div>
  @endforeach
</section>
<form method="get" action="{{ route('operations.orders.index') }}" class="orders-toolbar at-card">
  <label class="orders-search"><i class="bi bi-search" aria-hidden="true"></i><span class="visually-hidden">Search orders</span><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Search order ID, customer, or rider…"></label>
  <div class="orders-filters">
    <a class="{{ request('status') ? '' : 'active' }}" href="{{ route('operations.orders.index', request()->except('status','page')) }}">All ({{ $counts['all'] }})</a>
    <a class="{{ request('status') === 'pending' ? 'active' : '' }}" href="{{ route('operations.orders.index', array_merge(request()->except('page'), ['status'=>'pending'])) }}">Order received ({{ $counts['pending'] }})</a>
    <a class="{{ request('status') === 'out_for_delivery' ? 'active' : '' }}" href="{{ route('operations.orders.index', array_merge(request()->except('page'), ['status'=>'out_for_delivery'])) }}">On the way ({{ $counts['on_way'] }})</a>
    <a class="{{ request('status') === 'delivered' ? 'active' : '' }}" href="{{ route('operations.orders.index', array_merge(request()->except('page'), ['status'=>'delivered'])) }}">Delivered ({{ $counts['delivered'] }})</a>
  </div>
  <details class="orders-date-filter">
    <summary class="orders-date-trigger btn-icon-quiet" title="Filter by date" aria-label="Filter by date"><i class="bi bi-funnel" aria-hidden="true"></i><span class="visually-hidden">Filter by date</span></summary>
    <div class="orders-date-panel"><label>From<input class="form-control" type="date" name="from" value="{{ request('from') }}"></label><label>To<input class="form-control" type="date" name="to" value="{{ request('to') }}"></label><button class="btn btn-icon-quiet" type="submit" title="Apply date filter" aria-label="Apply date filter"><i class="bi bi-check-lg" aria-hidden="true"></i></button></div>
  </details>
  @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
</form>
<section class="orders-list-shell">
  @if($orders->isEmpty())<div class="at-card card-body-pad cart-empty"><span class="cart-empty-icon"><i class="bi bi-receipt"></i></span><h2 class="h5">No orders yet</h2><p class="text-muted">Customer checkouts will show here.</p></div>
  @else
    <div class="orders-manage-list">
      @foreach($orders as $order)
        @php $nextStatuses = match($order->status) { 'pending' => ['processing','cancelled'], 'confirmed' => ['processing','refilling','out_for_delivery','cancelled'], 'processing' => ['refilling','cancelled'], 'preparing' => ['refilling','out_for_delivery','cancelled'], 'refilling' => ['out_for_delivery','cancelled'], 'delivery_failed' => ['out_for_delivery','cancelled'], default => [] }; @endphp
        <article class="orders-manage-row">
          <div class="orders-manage-info"><span class="orders-manage-number">{{ $order->order_number }}</span><span class="pill {{ $order->status === 'cancelled' ? 'pill-bad' : ($order->status === 'delivered' ? 'pill-ok' : 'pill-info') }}">{{ $order->status_label }}</span><strong>{{ $order->customer_name }}</strong><span class="small text-muted">{{ $order->customer?->phone ?? $order->phone }} · {{ $order->items->sum('quantity') }} items</span><span class="small text-muted">{{ \Illuminate\Support\Str::limit($order->delivery_address, 90) }}</span><a class="small fw-bold mt-1" href="{{ route('operations.orders.receipt', $order) }}">View internal receipt</a>
          </div>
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
                    <button class="btn btn-icon-quiet" type="submit" title="Save rider" aria-label="Save rider"><i class="bi bi-person-check" aria-hidden="true"></i></button>
                  </form>
                    @if($drivers->where('is_active', true)->isEmpty())<span class="small text-danger">No active driver accounts are available to assign.</span>@endif
                @endif
                @if(in_array($order->status, ['delivered', 'cancelled'], true))
                  <div class="orders-manage-readonly"><select class="form-select form-select-sm" disabled><option>{{ $order->assignedRider?->name ?? 'Unassigned' }}</option></select><button class="btn btn-icon-quiet" type="button" title="Save rider" aria-label="Save rider" disabled><i class="bi bi-person-check" aria-hidden="true"></i></button></div>
                @endif
              @endcan
          </div>
          <strong class="orders-manage-total">₱{{ number_format($order->total, 2) }}</strong>
          @if($nextStatuses)
            <form class="orders-manage-actions" method="post" action="{{ route('operations.orders.status', $order) }}" data-cancel-confirm="Cancel order {{ $order->order_number }}? Its reserved product stock will be returned." data-cancel-label="Cancel order">@csrf @method('PATCH')
              <label for="order-next-{{ $order->id }}">Order status</label><select class="form-select form-select-sm" id="order-next-{{ $order->id }}" name="status" required><option value="" selected>{{ $order->status_label }}</option>@foreach($nextStatuses as $status)<option value="{{ $status }}">{{ ['processing' => 'Processing', 'refilling' => 'Refilling', 'out_for_delivery' => 'On the way', 'cancelled' => 'Cancel order'][$status] }}</option>@endforeach</select><button class="btn btn-icon-quiet orders-manage-save" type="submit" title="Save order status" aria-label="Save order status"><i class="bi bi-check-lg" aria-hidden="true"></i></button>
            </form>
          @else
            <div class="orders-manage-actions orders-manage-actions-static" aria-label="Order status: {{ $order->status_label }}">
              <label>Order status</label><select class="form-select form-select-sm" disabled><option>{{ $order->status_label }}</option></select>
              <button class="btn btn-icon-quiet orders-manage-save" type="button" title="Save order status" aria-label="Save order status" disabled><i class="bi bi-check-lg" aria-hidden="true"></i></button>
            </div>
          @endif
        </article>
      @endforeach
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
  @endif
</section>
@endsection
