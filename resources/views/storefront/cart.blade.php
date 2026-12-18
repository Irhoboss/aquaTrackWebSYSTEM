@extends('layouts.app')
@section('title', 'Shopping cart')
@section('subtitle', 'Review your items before checkout')
@section('content')
@php($orderableCount = collect($lines)->where('can_order', true)->count())
@if($lines)
  <div class="checkout-layout">
    <section class="at-card card-body-pad">
      <div class="section-heading">
        <div>
          <h2 class="h5 mb-1">Your items</h2>
          <p class="text-muted small mb-2">Choose the items you want to order now. Unchecked items will stay in your cart.</p>
          <label class="cart-select-all"><input type="checkbox" id="cartSelectAll" form="cartCheckoutSelection" @checked($orderableCount > 0)> Select available items</label>
        </div>
        <span class="pill pill-info">{{ count($lines) }} {{ \Illuminate\Support\Str::plural('item', count($lines)) }}</span>
      </div>
      <form id="cartCheckoutSelection" method="get" action="{{ route('checkout.index') }}"><input type="hidden" name="selection" value="1"></form>
      <div class="cart-lines mt-3">
        @foreach($lines as $line)
          <article class="cart-line">
            <div class="cart-product-art"><i class="bi bi-droplet-half"></i></div>
            <div class="cart-product-copy">
              <div class="cart-product-title">
                <input type="checkbox" class="cart-item-select" form="cartCheckoutSelection" name="items[]" value="{{ $line['product']->id }}" data-cart-item data-price="{{ number_format($line['product']->price, 2, '.', '') }}" @checked($line['can_order']) @disabled(!$line['can_order']) aria-label="Select {{ $line['product']->name }} for checkout">
                <strong>{{ $line['product']->name }}</strong>
              </div>
              <span>{{ $line['product']->unit }} &middot; &#8369;{{ number_format($line['product']->price, 2) }} each</span>
              <small>{{ $line['can_order'] ? $line['product']->stock.' in stock' : $line['product']->shop_availability_label.' - cannot be checked out' }}</small>
            </div>
            <form class="cart-quantity" method="post" action="{{ route('cart.update', $line['product']) }}">
              @csrf @method('PATCH')
              <label for="cart-qty-{{ $line['product']->id }}">Qty</label>
              <input id="cart-qty-{{ $line['product']->id }}" class="form-control" type="number" name="quantity" min="1" max="{{ max(1, min($line['product']->stock, 99)) }}" value="{{ $line['quantity'] }}" data-cart-quantity data-stock="{{ $line['product']->stock }}" data-saved-quantity="{{ $line['quantity'] }}" @disabled(!$line['can_order'])>
              <button class="btn btn-soft btn-sm" type="submit" aria-label="Update quantity" @disabled(!$line['can_order'])><i class="bi bi-arrow-repeat"></i></button>
            </form>
            <strong class="cart-line-total">&#8369;{{ number_format($line['subtotal'], 2) }}</strong>
            <form method="post" action="{{ route('cart.remove', $line['product']) }}" data-confirm="Remove {{ $line['product']->name }} from your cart?" data-confirm-label="Remove item">
              @csrf @method('DELETE')
              <button class="btn btn-soft btn-sm text-danger" type="submit" aria-label="Remove {{ $line['product']->name }}"><i class="bi bi-trash"></i></button>
            </form>
          </article>
        @endforeach
      </div>
      <a class="btn btn-soft mt-3" href="{{ route('store.index') }}"><i class="bi bi-arrow-left"></i> Continue shopping</a>
    </section>
    <aside class="at-card card-body-pad cart-summary">
      <h2 class="h5">Selected items</h2>
      <div class="summary-row"><span>Products</span><strong id="cartSelectedSubtotal" data-all-subtotal="{{ number_format($subtotal, 2, '.', '') }}">&#8369;{{ number_format($subtotal, 2) }}</strong></div>
      <div class="summary-row"><span>Delivery fee</span><strong id="cartSelectedDeliveryFee" data-delivery-fee="{{ number_format($deliveryFee, 2, '.', '') }}">&#8369;{{ number_format($deliveryFee, 2) }}</strong></div>
      <hr>
      <div class="summary-row summary-total"><span>Total</span><strong id="cartSelectedTotal" data-all-total="{{ number_format($total, 2, '.', '') }}">&#8369;{{ number_format($total, 2) }}</strong></div>
      <p class="small text-muted mt-2 mb-0" id="cartSelectionCount">{{ $orderableCount }} available {{ \Illuminate\Support\Str::plural('item', $orderableCount) }} selected.</p>
      <p class="small text-danger mt-2 mb-0" id="cartQuantityMessage" role="status" hidden></p>
      <button class="btn btn-primary w-100 mt-3" type="submit" form="cartCheckoutSelection" id="checkoutSelectedButton" @disabled(!$orderableCount)>Continue to checkout <i class="bi bi-arrow-right"></i></button>
      <p class="small text-muted mt-3 mb-0"><i class="bi bi-shield-check me-1"></i>Stock is confirmed when you place the order.</p>
    </aside>
  </div>
@else
  <section class="at-card card-body-pad cart-empty"><span class="cart-empty-icon"><i class="bi bi-cart3"></i></span><h2 class="h4">Your cart is empty</h2><p class="text-muted">Browse the shop and add the products you need.</p><a class="btn btn-primary" href="{{ route('store.index') }}">Browse products</a></section>
@endif
@endsection
@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
(() => {
  const items = [...document.querySelectorAll('[data-cart-item]:not(:disabled)')];
  const quantities = [...document.querySelectorAll('[data-cart-quantity]:not(:disabled)')];
  const selectAll = document.getElementById('cartSelectAll');
  const subtotal = document.getElementById('cartSelectedSubtotal');
  const deliveryFee = document.getElementById('cartSelectedDeliveryFee');
  const total = document.getElementById('cartSelectedTotal');
  const count = document.getElementById('cartSelectionCount');
  const checkout = document.getElementById('checkoutSelectedButton');
  const checkoutForm = document.getElementById('cartCheckoutSelection');
  const message = document.getElementById('cartQuantityMessage');
  if (!items.length || !selectAll || !subtotal || !deliveryFee || !total || !count || !checkout) return;
  const money = value => `${String.fromCharCode(8369)}${Number(value).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  let saving = false;
  let submitAfterSave = false;
  const update = () => {
    const selected = items.filter(item => item.checked);
    document.querySelectorAll('.cart-item-select').forEach(item => {
      if (item.disabled) return;
      const line = item.closest('.cart-line');
      const quantity = Number(line?.querySelector('[data-cart-quantity]')?.value || 0);
      const lineTotal = line?.querySelector('.cart-line-total');
      if (lineTotal) lineTotal.textContent = money(Number(item.dataset.price || 0) * quantity);
    });
    const selectedSubtotal = selected.reduce((sum, item) => {
      const quantity = item.closest('.cart-line')?.querySelector('[data-cart-quantity]');
      const price = Number(item.dataset.price || 0);
      const amount = Number(quantity?.value || 0);
      return sum + price * amount;
    }, 0);
    const invalidSelectedQuantity = selected.some(item => {
      const input = item.closest('.cart-line')?.querySelector('[data-cart-quantity]');
      const amount = Number(input?.value || 0);
      return !Number.isInteger(amount) || amount < 1 || amount > Number(input?.dataset.stock || 0);
    });
    const fee = selected.length ? Number(deliveryFee.dataset.deliveryFee || 0) : 0;
    subtotal.textContent = money(selectedSubtotal);
    deliveryFee.textContent = money(fee);
    total.textContent = money(selectedSubtotal + fee);
    count.textContent = `${selected.length} ${selected.length === 1 ? 'item' : 'items'} selected.`;
    checkout.disabled = selected.length === 0 || invalidSelectedQuantity || saving;
    selectAll.checked = selected.length === items.length;
    selectAll.indeterminate = selected.length > 0 && selected.length < items.length;
  };
  items.forEach(item => item.addEventListener('change', update));
  selectAll.addEventListener('change', () => { items.forEach(item => { item.checked = selectAll.checked; }); update(); });
  quantities.forEach(input => input.addEventListener('input', () => {
    const amount = Number(input.value || 0);
    const invalid = !Number.isInteger(amount) || amount < 1 || amount > Number(input.dataset.stock || 0);
    if (message) {
      message.hidden = !invalid;
      message.textContent = invalid ? `Enter a quantity from 1 to ${input.dataset.stock}; that is the available stock.` : '';
    }
    update();
  }));

  checkoutForm?.addEventListener('submit', async event => {
    if (submitAfterSave) {
      submitAfterSave = false;
      return;
    }
    event.preventDefault();
    if (saving) return;

    const selected = items.filter(item => item.checked);
    const invalidSelectedQuantity = selected.some(item => {
      const input = item.closest('.cart-line')?.querySelector('[data-cart-quantity]');
      const amount = Number(input?.value || 0);
      return !Number.isInteger(amount) || amount < 1 || amount > Number(input?.dataset.stock || 0);
    });
    if (!selected.length || invalidSelectedQuantity) {
      if (message && invalidSelectedQuantity) {
        message.hidden = false;
        message.textContent = 'The quantity is higher than available stock. Correct it before checkout.';
      }
      update();
      return;
    }

    const changed = quantities.filter(input => {
      const amount = Number(input.value || 0);
      return Number(input.value) !== Number(input.dataset.savedQuantity)
        && Number.isInteger(amount) && amount > 0 && amount <= Number(input.dataset.stock || 0);
    });
    if (!changed.length) return checkoutForm.submit();

    saving = true;
    if (message) {
      message.hidden = false;
      message.textContent = 'Saving quantity changes…';
    }
    update();
    try {
      for (const input of changed) {
        const response = await fetch(input.form.action, {
          method: 'POST',
          body: new FormData(input.form),
          headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          credentials: 'same-origin'
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(result.errors?.quantity?.[0] || 'Could not save the quantity. Please check stock and try again.');
        input.dataset.savedQuantity = String(result.quantity ?? input.value);
        input.dataset.stock = String(result.stock ?? input.dataset.stock);
      }
      submitAfterSave = true;
      checkoutForm.requestSubmit();
    } catch (error) {
      if (message) {
        message.hidden = false;
        message.textContent = error.message;
      }
    } finally {
      saving = false;
      update();
    }
  });
  update();
})();
</script>
@endpush
