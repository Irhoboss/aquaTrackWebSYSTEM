@php
  $steps = ['Order received', 'Processing', 'Refilling', 'On the way', 'Delivered'];
  $icons = ['bi-receipt', 'bi-gear-fill', 'bi-droplet-fill', 'bi-truck', 'bi-check-circle-fill'];
  $currentStep = $order->progress_step;
  $fill = $order->progress_percent;
  $waterY = 151 - (int) round($fill * 1.28);
  $clipId = 'order-jar-'.$order->id;
@endphp
<div class="order-tracker order-tracker-glass" role="group" aria-label="Order progress: {{ $order->status_label }}, {{ $fill }} percent complete">
  <div class="order-jar" role="img" aria-label="Water jar {{ $fill }} percent full">
    <svg viewBox="0 0 120 180" aria-hidden="true" focusable="false">
      <defs>
        <clipPath id="{{ $clipId }}"><path d="M42 14h36v20c0 10 23 16 23 34v80c0 10-7 18-17 18H36c-10 0-17-8-17-18V68c0-18 23-24 23-34z"/></clipPath>
        <linearGradient id="{{ $clipId }}-water" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#7ce8ef"/><stop offset="1" stop-color="#24a9c5"/></linearGradient>
        <linearGradient id="{{ $clipId }}-glass" x1="0" x2="1" y1="0" y2="0"><stop offset="0" stop-color="#fff" stop-opacity=".7"/><stop offset=".22" stop-color="#dffaff" stop-opacity=".23"/><stop offset=".72" stop-color="#c1f3f5" stop-opacity=".12"/><stop offset="1" stop-color="#6fb9c4" stop-opacity=".36"/></linearGradient>
      </defs>
      @if($fill > 0)
        <g class="order-jar-water-group" clip-path="url(#{{ $clipId }})">
          <path class="order-jar-water" fill="url(#{{ $clipId }}-water)" d="M18 {{ $waterY }}q12-10 24 0t24 0t24 0t12 0v166H18z"/>
          <path class="order-jar-water-surface" d="M18 {{ $waterY }}q12-10 24 0t24 0t24 0t12 0"/>
          <path class="order-jar-water-ripple" d="M18 {{ $waterY + 13 }}q12-7 24 0t24 0t24 0t12 0"/>
        </g>
      @endif
      <path class="order-jar-outline" fill="url(#{{ $clipId }}-glass)" d="M42 14h36v20c0 10 23 16 23 34v80c0 10-7 18-17 18H36c-10 0-17-8-17-18V68c0-18 23-24 23-34z"/>
      <path class="order-jar-highlight" d="M31 73v66q0 12 12 15"/>
      <path class="order-jar-side-shadow" d="M88 69q11 7 11 19v48q0 12-10 17"/>
      <ellipse class="order-jar-base-highlight" cx="60" cy="158" rx="26" ry="3"/>
      <path class="order-jar-neck" d="M43 14h34"/>
    </svg>
    <span class="order-jar-percent">{{ $fill }}%</span>
  </div>
  <ol class="order-progress">
    @foreach($steps as $index => $label)
      <li class="order-progress-step {{ $index < $currentStep ? 'is-complete' : '' }} {{ $index === $currentStep ? 'is-current' : '' }}" aria-label="{{ $label }}" @if($index === $currentStep) aria-current="step" @endif title="{{ $label }}">
        <span class="order-progress-icon" aria-hidden="true"><i class="bi {{ $icons[$index] }}"></i></span>
        <span class="order-progress-label">{{ $label }}</span>
      </li>
    @endforeach
  </ol>
  @if($order->status === 'delivery_failed')
    <p class="order-tracker-note mb-0">Delivery was unsuccessful. The station is arranging another attempt.</p>
  @endif
</div>
