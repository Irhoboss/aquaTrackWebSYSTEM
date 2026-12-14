@extends('layouts.app')
@section('title', 'Checkout')
@section('subtitle', 'Confirm your delivery details and place your order')
@section('content')
<div class="checkout-layout">
  <section class="at-card card-body-pad">
    <div class="section-heading"><div><h2 class="h5 mb-1">Delivery details</h2><p class="small text-muted mb-0">We’ll use these details to coordinate your order.</p></div><a class="btn btn-soft btn-sm checkout-edit-link" href="{{ route('cart.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Edit cart</a></div>
    <form method="post" action="{{ route('checkout.store') }}" class="row g-3 mt-1" data-confirm="Place this order for ₱{{ number_format($total, 2) }}?" data-confirm-label="Place order">
      @csrf
      <input type="hidden" name="delivery_fee_quote" value="{{ number_format($deliveryFee, 2, '.', '') }}">
      @foreach($selectedItems as $selectedItem)<input type="hidden" name="items[]" value="{{ $selectedItem }}">@endforeach
      <div class="col-md-6"><label class="form-label" for="customer_name">Full name</label><input class="form-control" id="customer_name" name="customer_name" value="{{ old('customer_name', $user->name) }}" maxlength="120" required></div>
      <div class="col-md-6"><label class="form-label" for="phone">Contact number</label><input class="form-control" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30" autocomplete="tel" required></div>
      <div class="col-12"><label class="form-label" for="delivery_address">Delivery address</label><textarea class="form-control" id="delivery_address" name="delivery_address" rows="3" maxlength="1000" autocomplete="street-address" required>{{ old('delivery_address', $user->default_delivery_address) }}</textarea></div>
      <div class="col-12"><label class="form-label" for="note">Order note <span class="text-muted fw-normal">(optional)</span></label><textarea class="form-control" id="note" name="note" rows="2" maxlength="1000" placeholder="Delivery instructions or other details">{{ old('note', $user->default_delivery_notes) }}</textarea></div>
      <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="pricing_acknowledged" value="1" id="pricing_acknowledged" required><label class="form-check-label" for="pricing_acknowledged">I confirm the displayed total, including the delivery fee, before placing this order.</label></div></div>
      <div class="col-12"><button class="btn btn-primary btn-lg w-100" type="submit">Place order · ₱{{ number_format($total, 2) }}</button></div>
    </form>
  </section>
  <aside class="at-card card-body-pad cart-summary"><h2 class="h5">Your order</h2><div class="checkout-order-lines">@foreach($lines as $line)<div class="checkout-order-line"><span><strong>{{ $line['quantity'] }} ×</strong> {{ $line['product']->name }}</span><strong>₱{{ number_format($line['subtotal'], 2) }}</strong></div>@endforeach</div><hr><div class="summary-row"><span>Products</span><strong>₱{{ number_format($subtotal, 2) }}</strong></div><div class="summary-row"><span>Delivery fee</span><strong>₱{{ number_format($deliveryFee, 2) }}</strong></div><div class="summary-row summary-total"><span>Total</span><strong>₱{{ number_format($total, 2) }}</strong></div><p class="small text-muted mt-3 mb-0">This total is fixed before you submit the order. The team will confirm delivery details with you.</p></aside>
</div>
@endsection
