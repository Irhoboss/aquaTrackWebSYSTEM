@extends('layouts.app')
@section('title', 'Shopping cart')
@section('subtitle', 'Review your items before checkout')
@section('content')
@if($lines)
  <div class="checkout-layout">
    <section class="at-card card-body-pad">
      <div class="section-heading"><div><h2 class="h5 mb-1">Your items</h2><p class="text-muted small mb-2">Choose the items you want to order now. Unchecked items will stay in your cart.</p><label class="cart-select-all"><input type="checkbox" id="cartSelectAll" form="cartCheckoutSelection" checked> Select all</label></div><span class="pill pill-info">{{ count($lines) }} {{ \Illuminate\Support\Str::plural('item', count($lines)) }}</span></div>
      <form id="cartCheckoutSelection" method="get" action="{{ route('checkout.index') }}"><input type="hidden" name="selection" value="1"></form>
      <div class="cart-lines mt-3">
        @foreach($lines as $line)
          <article class="cart-line">
            <div class="cart-product-art"><i class="bi bi-droplet-half"></i></div>
            <div class="cart-product-copy"><div class="cart-product-title"><input type="checkbox" class="cart-item-select" form="cartCheckoutSelection" name="items[]" value="{{ $line['product']->id }}" data-cart-item data-subtotal="{{ number_format($line['subtotal'], 2, '.', '') }}" checked><strong>{{ $line['product']->name }}</strong></div><span>{{ $line['product']->unit }} · ₱{{ number_format($line['product']->price, 2) }} each</span><small>{{ $line['product']->stock }} in stock</small></div>
            <form class="cart-quantity" method="post" action="{{ route('cart.update', $line['product']) }}">@csrf @method('PATCH')<label for="cart-qty-{{ $line['product']->id }}">Qty</label><input id="cart-qty-{{ $line['product']->id }}" class="form-control" type="number" name="quantity" min="1" max="{{ min($line['product']->stock, 99) }}" value="{{ $line['quantity'] }}"><button class="btn btn-soft btn-sm" type="submit" aria-label="Update quantity"><i class="bi bi-arrow-repeat"></i></button></form>
            <strong class="cart-line-total">₱{{ number_format($line['subtotal'], 2) }}</strong>
            <form method="post" action="{{ route('cart.remove', $line['product']) }}" data-confirm="Remove {{ $line['product']->name }} from your cart?" data-confirm-label="Remove item">@csrf @method('DELETE')<button class="btn btn-soft btn-sm text-danger" type="submit" aria-label="Remove {{ $line['product']->name }}"><i class="bi bi-trash"></i></button></form>
          </article>
        @endforeach
      </div>
      <a class="btn btn-soft mt-3" href="{{ route('store.index') }}"><i class="bi bi-arrow-left"></i> Continue shopping</a>
    </section>
    <aside class="at-card card-body-pad cart-summary"><h2 class="h5">Selected items</h2><div class="summary-row"><span>Products</span><strong id="cartSelectedSubtotal" data-all-subtotal="{{ number_format($subtotal, 2, '.', '') }}">₱{{ number_format($subtotal, 2) }}</strong></div><div class="summary-row"><span>Delivery fee</span><strong id="cartSelectedDeliveryFee" data-delivery-fee="{{ number_format($deliveryFee, 2, '.', '') }}">₱{{ number_format($deliveryFee, 2) }}</strong></div><hr><div class="summary-row summary-total"><span>Total</span><strong id="cartSelectedTotal" data-all-total="{{ number_format($total, 2, '.', '') }}">₱{{ number_format($total, 2) }}</strong></div><p class="small text-muted mt-2 mb-0" id="cartSelectionCount">All {{ count($lines) }} {{ \Illuminate\Support\Str::plural('item', count($lines)) }} selected.</p><p class="small text-muted mt-2 mb-0">No additional fee is configured. The total shown is the amount recorded for this order.</p><button class="btn btn-primary w-100 mt-3" type="submit" form="cartCheckoutSelection" id="checkoutSelectedButton">Continue to checkout <i class="bi bi-arrow-right"></i></button><p class="small text-muted mt-3 mb-0"><i class="bi bi-shield-check me-1"></i>Stock is confirmed when you place the order.</p></aside>
  </div>
@else
  <section class="at-card card-body-pad cart-empty"><span class="cart-empty-icon"><i class="bi bi-cart3"></i></span><h2 class="h4">Your cart is empty</h2><p class="text-muted">Browse the shop and add the products you need.</p><a class="btn btn-primary" href="{{ route('store.index') }}">Browse products</a></section>
@endif
@endsection
@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
(() => {
  const items = [...document.querySelectorAll('[data-cart-item]')];
  const selectAll = document.getElementById('cartSelectAll');
  const subtotal = document.getElementById('cartSelectedSubtotal');
  const deliveryFee = document.getElementById('cartSelectedDeliveryFee');
  const total = document.getElementById('cartSelectedTotal');
  const count = document.getElementById('cartSelectionCount');
  const checkout = document.getElementById('checkoutSelectedButton');
  if (!items.length || !selectAll || !subtotal || !deliveryFee || !total || !count || !checkout) return;
  const money = value => `₱${Number(value).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  const update = () => {
    const selected = items.filter(item => item.checked);
    const selectedSubtotal = selected.reduce((sum, item) => sum + Number(item.dataset.subtotal || 0), 0);
    const fee = selected.length ? Number(deliveryFee.dataset.deliveryFee || 0) : 0;
    subtotal.textContent = money(selectedSubtotal);
    deliveryFee.textContent = money(fee);
    total.textContent = money(selectedSubtotal + fee);
    count.textContent = `${selected.length} ${selected.length === 1 ? 'item' : 'items'} selected.`;
    checkout.disabled = selected.length === 0;
    selectAll.checked = selected.length === items.length;
    selectAll.indeterminate = selected.length > 0 && selected.length < items.length;
  };
  items.forEach(item => item.addEventListener('change', update));
  selectAll.addEventListener('change', () => {
    items.forEach(item => { item.checked = selectAll.checked; });
    update();
  });
  update();
})();
</script>
@endpush
