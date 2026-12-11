@php
  $mapPositions = [[14, 76], [27, 52], [49, 43], [72, 53], [92, 20]];
  [$riderX, $riderY] = $mapPositions[max(0, min(4, $order->progress_step))];
@endphp
<section class="order-mini-map" aria-labelledby="order-map-title">
  <div class="order-mini-map-heading">
    <h3 id="order-map-title">Delivery route</h3>
    <span class="order-map-disclosure"><i class="bi bi-info-circle" aria-hidden="true"></i> Illustrative · not live GPS</span>
  </div>
  <div class="order-mini-map-canvas" role="img" aria-label="Illustrative route from the station to your delivery. The rider marker follows the order status and does not show a real location.">
    <svg viewBox="0 0 900 280" preserveAspectRatio="none" aria-hidden="true" focusable="false">
      <path class="order-map-park" d="M0 0h215l-35 52-84 10L0 98zm628 178 74-44 198 28v118H648z"/>
      <path class="order-map-water" d="m770 0 130 0v118l-82-18z"/>
      <g class="order-map-minor-roads">
        <path d="M-20 174 255 0M-5 245 356 0M104 300 410 0M300 300 522 0M510 300 730 0M710 300 914 34"/>
        <path d="M-10 48 910 224M-18 126 918 276M50-10 875 290M-15 204 730-8"/>
        <path d="M168 0 342 280M440 0 590 280M650 0 790 280"/>
      </g>
      <g class="order-map-major-roads">
        <path d="M-20 226 240 88 420 150 604 55 920 178"/>
        <path d="M135 300 340 166 526 208 706 118 920 30"/>
      </g>
      <path class="order-map-route-shadow" d="M70 230c88 5 103-81 172-82s98 48 171 20 61-72 97-63 81 83 141 43 114-86 181-98"/>
      <path class="order-map-route" d="M70 230c88 5 103-81 172-82s98 48 171 20 61-72 97-63 81 83 141 43 114-86 181-98"/>
    </svg>
    <span class="order-map-point order-map-station" aria-hidden="true"><i class="bi bi-shop"></i></span>
    <span class="order-map-point order-map-rider" style="left:{{ $riderX }}%;top:{{ $riderY }}%" aria-hidden="true"><i class="bi bi-bicycle"></i></span>
    <span class="order-map-point order-map-destination" aria-hidden="true"><i class="bi bi-house-door-fill"></i></span>
    <span class="order-map-label order-map-label-start">Station</span>
    <span class="order-map-label order-map-label-end">Delivery</span>
  </div>
  <p class="order-mini-map-note">The rider marker illustrates the current delivery stage; it does not show the rider’s actual location.</p>
</section>
