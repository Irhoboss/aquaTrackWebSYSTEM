@extends('layouts.app')
@section('title', 'E-receipt')
@section('subtitle', 'Proof of order · '.$order->order_number)
@section('content')
<article class="at-card card-body-pad e-receipt">
  <div class="e-receipt-actions no-print">
    <a class="btn btn-soft" href="{{ $receiptBackUrl }}"><i class="bi bi-arrow-left me-1"></i>Back</a>
    <button class="btn btn-primary" type="button" data-print-receipt><i class="bi bi-printer me-1"></i>Print / Save as PDF</button>
  </div>
  <header class="e-receipt-header">
    <div>
      <span class="small text-muted">AQUATRACK · E-RECEIPT</span>
      <h2 class="h4 mb-1">{{ $brand['name'] ?? 'AquaTrack' }}</h2>
      <p class="mb-0 text-muted">{{ $customerReceipt ? 'Proof of order for claiming' : 'Order summary · internal copy' }}</p>
    </div>
    @if($customerReceipt)
      <div class="e-receipt-qr">
        <div id="orderReceiptQr" data-order-number="{{ $order->order_number }}" aria-label="QR code for order {{ $order->order_number }}"></div>
        <span>Show this order code when claiming</span>
      </div>
    @endif
  </header>

  <div class="e-receipt-number">
    <span>Order number</span>
    <strong>{{ $order->order_number }}</strong>
  </div>

  <dl class="e-receipt-details">
    @if($customerReceipt)
      <div><dt>Customer</dt><dd>{{ $order->customer_name }}</dd></div>
      <div><dt>Contact</dt><dd>{{ $order->phone }}</dd></div>
    @endif
    <div><dt>Order date</dt><dd>@dt($order->created_at)</dd></div>
    <div><dt>Status</dt><dd>{{ $order->status_label }}</dd></div>
    @if($customerReceipt)
      <div class="e-receipt-address"><dt>Delivery address</dt><dd>{{ $order->delivery_address }}</dd></div>
    @endif
  </dl>

  <div class="table-responsive">
    <table class="table align-middle e-receipt-items">
      <thead><tr><th>Item</th><th>Qty</th><th class="text-end">Unit price</th><th class="text-end">Amount</th></tr></thead>
      <tbody>
        @foreach($order->items as $item)
          <tr><td>{{ $item->product_name }}</td><td>{{ $item->quantity }}</td><td class="text-end">₱{{ number_format($item->unit_price, 2) }}</td><td class="text-end">₱{{ number_format($item->subtotal, 2) }}</td></tr>
        @endforeach
      </tbody>
      <tfoot>
        <tr><th colspan="3">Delivery fee</th><th class="text-end">₱{{ number_format($order->delivery_fee, 2) }}</th></tr>
        <tr><th colspan="3">Total</th><th class="text-end">₱{{ number_format($order->total, 2) }}</th></tr>
      </tfoot>
    </table>
  </div>
  <p class="e-receipt-disclaimer mb-0">{{ $customerReceipt ? 'This receipt confirms the order only; it is not proof of payment. Keep the order number and QR code for claiming.' : 'This internal copy shows order items and totals only. Customer contact, delivery details, and claiming QR are not included.' }}</p>
</article>
@endsection
@push('scripts')
@if($customerReceipt)
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
@endif
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
  document.querySelector('[data-print-receipt]')?.addEventListener('click', () => window.print());
  @if($customerReceipt)
  const receiptQr = document.getElementById('orderReceiptQr');
  if (window.QRCode && receiptQr) {
    new QRCode(receiptQr, {
      text: receiptQr.dataset.orderNumber,
      width: 112,
      height: 112,
      colorDark: '#102848',
      colorLight: '#ffffff',
      correctLevel: QRCode.CorrectLevel.M
    });
  }
  @endif
</script>
@endpush
