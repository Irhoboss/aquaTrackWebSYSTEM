@extends('layouts.app')
@section('title', 'Deliveries')
@section('subtitle', 'Open an order and record its delivery status')
@section('content')
<div class="driver-scan-layout">
  <section class="at-card card-body-pad driver-scan-card">
    <div class="driver-scan-heading"><span class="driver-scan-icon"><i class="bi bi-truck"></i></span><div><h2 class="h5 mb-1">Scan a delivery QR</h2><p class="small text-muted mb-0">Scan the QR code on the customer’s e-receipt to open the order.</p></div></div>
    <div class="driver-qr-scanner">
      <div id="driverQrReader" class="driver-qr-reader" aria-label="Delivery QR scanner"></div>
      <p class="driver-qr-status small text-muted mb-0" id="driverQrStatus" role="status" aria-live="polite">Allow camera access to scan an order QR. You can also enter the order number below.</p>
    </div>
    <div class="scan-divider">OR ENTER ORDER NUMBER</div>
    <form method="get" action="{{ route('driver.scan') }}" class="row g-2 mt-3">
      <div class="col-12"><label class="form-label" for="orderNumber">Or enter order number</label><input class="form-control" id="orderNumber" name="order" value="{{ $orderNumber }}" placeholder="Example: AT-261129-ABC123" required></div>
      <div class="col-12"><button class="btn btn-primary w-100" type="submit">Open delivery</button></div>
    </form>
    <div class="driver-scan-tips" aria-label="Scan guide">
      <div class="driver-scan-tip"><i class="bi bi-qr-code-scan"></i><span><strong>Scan the receipt QR</strong><small>The QR contains the order number and opens its delivery details.</small></span></div>
      <div class="driver-scan-tip"><i class="bi bi-keyboard"></i><span><strong>Camera fallback</strong><small>If camera access is unavailable, enter the order number manually.</small></span></div>
    </div>
    <p class="small text-muted mt-3 mb-0">Only orders that are out for delivery or need a retry can be updated here.</p>
  </section>
  <section class="driver-scan-result">
    @if($error)<div class="alert alert-danger border-0 rounded-4">{{ $error }}</div>
    @elseif($order)
      <article class="at-card card-body-pad scan-record">
        <div class="section-heading"><div><span class="small text-muted">DELIVERY ORDER</span><h2 class="h4 mb-0">{{ $order->order_number }}</h2></div><span class="pill {{ $order->status === 'delivery_failed' ? 'pill-warn' : 'pill-info' }}">{{ str($order->status)->replace('_',' ')->title() }}</span></div>
        <dl class="order-details"><div><dt>Customer</dt><dd>{{ $order->customer_name }}</dd></div><div><dt>Contact</dt><dd><a href="tel:{{ $order->phone }}">{{ $order->phone }}</a></dd></div><div><dt>Delivery address</dt><dd>{{ $order->delivery_address }}</dd></div><div><dt>Items</dt><dd>@foreach($order->items as $item){{ $item->quantity }} × {{ $item->product_name }}@if(!$loop->last), @endif @endforeach</dd></div></dl>
        <a class="btn btn-soft w-100 mb-3" href="{{ route('driver.orders.receipt', $order) }}">View internal receipt</a>
        <form method="post" action="{{ route('driver.scan.order') }}" class="driver-update-form" data-confirm="Update delivery status for {{ $order->order_number }}?" data-confirm-label="Update order">@csrf<input type="hidden" name="token" value="{{ $order->delivery_token }}"><label class="form-label" for="orderStatus">Update order status</label><select class="form-select" id="orderStatus" name="status" required>@if($order->status === 'out_for_delivery')<option value="delivered">Delivered</option><option value="delivery_failed">Could not deliver · send back to station</option>@else<option value="out_for_delivery">Retry delivery</option>@endif</select><button class="btn btn-primary w-100 mt-3" type="submit">Save order status</button></form>
      </article>
    @else
      <div class="at-card card-body-pad driver-scan-placeholder"><i class="bi bi-truck"></i><h2 class="h5">Choose a delivery</h2><p class="text-muted mb-0">Enter an order number to see its delivery details and allowed status updates.</p></div>
    @endif
  </section>
</div>
@endsection
@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
  const qrStatus = document.getElementById('driverQrStatus');
  if (!window.Html5Qrcode) {
    qrStatus.textContent = 'QR scanner library is unavailable. Enter the order number manually.';
  } else {
    const scanner = new Html5Qrcode('driverQrReader');
    let orderOpened = false;
    scanner.start(
      { facingMode: 'environment' },
      { fps: 10, qrbox: { width: 230, height: 230 } },
      decodedText => {
        if (orderOpened) return;
        orderOpened = true;
        qrStatus.textContent = 'QR read. Opening delivery…';
        window.location.assign(@json(route('driver.scan')) + '?order=' + encodeURIComponent(decodedText.trim()));
      }
    ).then(() => {
      qrStatus.textContent = 'Camera is on. Point it at the QR code on the e-receipt.';
    }).catch(error => {
      qrStatus.textContent = `Camera unavailable (${error}). Enter the order number manually.`;
    });
  }
</script>
@endpush
