@php($otpValue = preg_replace('/\D/', '', old($name ?? 'code', '')))
<div class="otp-field" data-otp-input data-otp-name="{{ $name ?? 'code' }}" data-otp-value="{{ $otpValue }}">
  <input type="hidden" name="{{ $name ?? 'code' }}" value="{{ $otpValue }}">
  <div class="otp-boxes" role="group" aria-label="Six-digit verification code">
    @for($digit = 0; $digit < 6; $digit++)
      <input class="otp-box" type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="{{ $digit === 0 ? 'one-time-code' : 'off' }}" maxlength="1" aria-label="Digit {{ $digit + 1 }}" value="{{ $otpValue[$digit] ?? '' }}" @if($digit === 0) autofocus @endif>
    @endfor
  </div>
</div>