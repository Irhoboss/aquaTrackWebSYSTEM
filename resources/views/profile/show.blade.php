@extends('layouts.app')
@section('title', 'My profile')
@section('content')
<div class="profile-layout {{ $user->role === 'driver' ? 'profile-driver-layout' : '' }} {{ $user->role === 'customer' ? 'profile-customer-layout' : '' }}">
  <aside class="profile-sidebar">
    <div class="at-card card-body-pad text-center profile-summary">
      @if($user->avatar_url)<img id="avatarPreview" src="{{ $user->avatar_url }}" class="at-avatar lg mb-3" alt="Profile photo">
      @else<span id="avatarInitials" class="at-avatar lg mb-3">{{ $user->initials }}</span><img id="avatarPreview" class="at-avatar lg mb-3 d-none" alt="Profile photo preview">@endif
      <h2 class="h5 mb-0 profile-name">{{ $user->name }}</h2>
      <div class="text-muted small mb-2">{{ '@'.$user->username }}</div>
      <div class="profile-badges"><span class="pill pill-info">{{ $user->role_label }}</span><span class="pill pill-{{ $user->is_active ? 'ok' : 'muted' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span></div>
      <hr>
      <dl class="text-start small mb-0">
        <dt>Account created</dt><dd>@dt($user->created_at)</dd>
        <dt>Last sign-in</dt><dd class="mb-0">{{ $user->last_login_at ? \App\Support\Fmt::dt($user->last_login_at) : '—' }}</dd>
      </dl>
    </div>
    @if($user->role === 'driver')
      <section class="at-card card-body-pad profile-extra-card driver-duty-card">
        <h2 class="h6 mb-3"><i class="bi bi-truck" aria-hidden="true"></i>Duty &amp; Vehicle Info</h2>
        <div class="driver-duty-status">
          <span class="small fw-semibold">Duty Status</span>
          <form method="post" action="{{ route('profile.duty.update') }}" class="driver-duty-control">@csrf @method('PUT')
            @php($onDuty = ($user->duty_status ?? 'off_duty') === 'on_duty')<input type="hidden" name="duty_status" value="{{ $onDuty ? 'on_duty' : 'off_duty' }}"><label class="driver-duty-switch"><input type="checkbox" role="switch" data-duty-switch aria-label="Duty status" @checked($onDuty)><span aria-hidden="true"></span></label><span class="small fw-semibold {{ $onDuty ? '' : 'is-off-duty' }}" data-duty-label>{{ $onDuty ? 'On Duty' : 'Off Duty' }}</span>
          </form>
        </div>
        <div class="driver-vehicle-details">
          <div class="driver-vehicle-detail"><i class="bi bi-truck" aria-hidden="true"></i><div><span>Assigned Vehicle</span><strong>{{ $user->vehicle_info ?: 'Not assigned yet' }}</strong></div></div>
          <div class="driver-vehicle-detail"><i class="bi bi-geo-alt" aria-hidden="true"></i><div><span>Route</span><strong>{{ $user->vehicle_route ?: 'No route assigned' }}</strong></div></div>
        </div>
      </section>
      <section class="at-card card-body-pad profile-extra-card driver-delivery-summary"><h2 class="h6 mb-3"><i class="bi bi-box-seam me-2"></i>Delivery Summary</h2><div class="row g-2"><div class="col-6"><div class="at-tile"><div class="v">{{ $profileExtras['deliverySummary']['today'] }}</div><div class="l">Completed today</div></div></div><div class="col-6"><div class="at-tile"><div class="v">{{ $profileExtras['deliverySummary']['gallons'] }}</div><div class="l">Gallons delivered</div></div></div></div></section>
    @elseif(in_array($user->role, ['admin','owner','manager','staff'], true))
      <section class="at-card card-body-pad mt-3 profile-extra-card profile-station-card">
        <h2 class="h6 mb-3"><i class="bi bi-info-circle me-2"></i>Station info</h2>
        <div class="fw-semibold">{{ \App\Support\Setting::get('station_name', 'AquaTrack Station') }}</div>
        <div class="small text-muted mt-2"><i class="bi bi-geo-alt me-1"></i>{{ \App\Support\Setting::get('station_address') ?: 'Nasugbu, Batangas' }}</div>
        <div class="small mt-2"><i class="bi bi-activity me-1"></i>pH Sensor: @if(($profileExtras['stationOverview']['device']?->isOnline() ?? false))<span class="text-success fw-semibold">Online</span>@else<span class="text-muted">Offline</span>@endif @if($profileExtras['stationOverview']['reading'])({{ number_format((float)$profileExtras['stationOverview']['reading']->ph_value, 2) }} pH)@endif</div>
        @can('settings.manage')<a class="btn btn-soft btn-sm mt-3 align-self-center" href="{{ route('settings.index') }}"><i class="bi bi-sliders me-1"></i>Quick Edit Settings</a>@endcan
      </section>
      <section class="at-card card-body-pad mt-3 profile-extra-card">
        <h2 class="h6 mb-3"><i class="bi bi-grid-1x2 me-2"></i>Station overview</h2>
        <div class="row g-2"><div class="col-6"><div class="at-tile"><div class="v">{{ $profileExtras['stationOverview']['staff'] }}</div><div class="l">Active Staff</div></div></div><div class="col-6"><div class="at-tile"><div class="v">{{ $profileExtras['stationOverview']['customers'] }}</div><div class="l">Total Customers</div></div></div></div>
        <div class="small text-muted mt-2">Operational Summary</div>
      </section>
    @elseif($user->role === 'customer')
      <section class="at-card card-body-pad mt-3 profile-extra-card"><h2 class="h6 mb-3">Default delivery address</h2><div class="d-flex gap-2 align-items-start mb-3"><i class="bi bi-geo-alt text-success mt-1"></i><div>{{ $user->default_delivery_address ?: 'No default address saved yet.' }}<div class="small text-muted">{{ $user->default_delivery_notes }}</div></div></div><details class="profile-address-edit"><summary class="btn btn-soft btn-sm">{{ $user->default_delivery_address ? 'Edit address' : 'Add address' }}</summary><form method="post" action="{{ route('profile.delivery-address.update') }}" class="vstack gap-2 mt-3">@csrf @method('PUT')<label class="form-label mb-0" for="default_delivery_address">Delivery address</label><textarea class="form-control" id="default_delivery_address" name="default_delivery_address" rows="3" maxlength="1000" required>{{ old('default_delivery_address', $user->default_delivery_address) }}</textarea><label class="form-label mb-0" for="default_delivery_notes">Delivery notes</label><textarea class="form-control" id="default_delivery_notes" name="default_delivery_notes" rows="2" maxlength="1000">{{ old('default_delivery_notes', $user->default_delivery_notes) }}</textarea><button class="btn btn-primary btn-sm align-self-start">Save address</button></form></details></section>
      <section class="at-card card-body-pad mt-3 profile-extra-card"><h2 class="h6 mb-3">Order &amp; Gallon Summary</h2><div class="row g-2"><div class="col-6"><div class="at-tile"><div class="v">{{ $profileExtras['customerSummary']['orders'] }}</div><div class="l">Total orders</div></div></div><div class="col-6"><div class="at-tile"><div class="v">{{ $profileExtras['customerSummary']['borrowedGallons'] }}</div><div class="l">Borrowed gallons</div></div></div></div></section>
    @endif
  </aside>

  <main class="profile-main {{ $user->role === 'customer' ? 'customer-profile-main' : '' }}">
   <div class="profile-settings-grid">
    <div class="at-card card-body-pad profile-edit-card">
      <h2 class="h6 mb-3">Edit profile</h2>
      <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="row g-3">
        @csrf @method('PUT')
        <div class="col-md-6"><label class="form-label">Full name</label><input name="name" autocomplete="name" value="{{ old('name', $user->name) }}" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Username</label><input name="username" autocomplete="username" value="{{ old('username', $user->username) }}" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" autocomplete="email" value="{{ old('email', $user->email) }}" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Contact number</label><input name="phone" autocomplete="tel" value="{{ old('phone', $user->phone) }}" class="form-control"></div>
        <div class="col-12"><label class="form-label" for="avatar">Profile photo <span class="text-muted fw-normal">(JPG, PNG or WebP, max 2 MB)</span></label>
          <div class="profile-photo-control">@if($user->avatar_url)<img id="avatarFormPreview" src="{{ $user->avatar_url }}" class="at-avatar lg" alt="Current profile photo">@else<span id="avatarFormInitials" class="at-avatar lg">{{ $user->initials }}</span><img id="avatarFormPreview" class="at-avatar lg d-none" alt="Profile photo preview">@endif<input type="file" name="avatar" id="avatar" accept="image/png,image/jpeg,image/webp" class="form-control"></div></div>
        <div class="col-12 d-flex gap-2"><button class="btn btn-primary">Save changes</button>
          @if($user->avatar)<button class="btn btn-soft" form="removeAvatar" type="submit">Remove photo</button>@endif</div>
      </form>
      @if($user->avatar)<form id="removeAvatar" method="post" action="{{ route('profile.avatar.remove') }}" data-confirm="Remove your profile photo?">@csrf @method('DELETE')</form>@endif
      <div class="small text-muted mt-2">Your role and account status can only be changed by an administrator.</div>
    </div>

    <div class="at-card card-body-pad profile-password-card" id="password">
      <h2 class="h6 mb-3">Change password</h2>
      @if($passwordOtpPending)
        <p class="small text-muted">Enter the verification code sent to {{ $user->email }} to confirm your password change.</p>
        <form method="post" action="{{ route('profile.password.otp.verify') }}" class="row g-3">
          @csrf
          <div class="col-12"><label class="form-label" for="password_change_code">Verification code</label>@include('partials.otp-input', ['name' => 'code'])</div>
          <div class="col-12"><button class="btn btn-primary">Verify and update password</button></div>
        </form>
        <form method="post" action="{{ route('profile.password.otp.resend') }}" class="mt-2">
          @csrf
          <button class="btn btn-link btn-sm px-0">Send a new code</button>
        </form>
      @else
        <form method="post" action="{{ route('profile.password') }}" class="row g-3">
          @csrf @method('PUT')
          @unless($user->must_change_password)
            <div class="col-12"><label class="form-label">Current password</label><input type="password" name="current_password" class="form-control" autocomplete="current-password" required></div>
          @else
            <div class="col-12"><p class="text-muted small mb-0">Choose a new password to replace your temporary password. A verification code will be sent to your email.</p></div>
          @endunless
          <div class="col-md-6"><label class="form-label">New password</label><input type="password" name="password" class="form-control" autocomplete="new-password" required></div>
          <div class="col-md-6"><label class="form-label">Confirm new password</label><input type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required></div>
          <div class="col-12"><button class="btn btn-primary">Send verification code</button></div>
        </form>
      @endif
    </div>

    @if($user->role === 'customer')
      <section class="at-card card-body-pad border-danger profile-delete-card">
        <h2 class="h6 text-danger">Delete account</h2>
        <p class="small text-muted">This permanently disables your account and removes your profile, contact details, feedback, and support messages. Order totals and items are retained with the customer identity and delivery details anonymized.</p>
        <form method="post" action="{{ route('profile.account.destroy') }}" class="row g-3" data-confirm="Permanently delete your AquaTrack account and anonymize its order records?" data-confirm-label="Delete account">
          @csrf @method('DELETE')
          <div class="col-md-6"><label class="form-label" for="delete_account_password">Current password</label><input id="delete_account_password" type="password" name="current_password" class="form-control" autocomplete="current-password" required></div>
          <div class="col-md-6"><label class="form-label" for="delete_account_confirmation">Type DELETE to confirm</label><input id="delete_account_confirmation" name="delete_confirmation" class="form-control" autocomplete="off" required></div>
          <div class="col-12"><button class="btn btn-danger" type="submit">Delete my account</button></div>
        </form>
      </section>
    @endif
   </div>
   @if($user->role !== 'customer')
   <div class="at-card profile-activity">
     <div class="card-head"><h2>My activity</h2>@can('audit.view')<a class="small fw-bold" href="{{ route('audit.index') }}">View all</a>@endcan</div>
     @forelse($activity as $l)
       @php($activityLabel = ['login' => 'Login', 'logout' => 'Logout', 'login.google' => 'Google login', 'order.status_updated' => 'Order status updated', 'driver.order_status_updated' => 'Order status updated', 'order.rider_assigned' => 'Rider assigned', 'user.driver_details_updated' => 'Vehicle details updated', 'driver.duty_status_updated' => 'Duty status updated'][$l->action] ?? \Illuminate\Support\Str::headline(str_replace('.', ' ', $l->action)))
       <div class="px-3 py-2 border-top" style="border-color:var(--at-line)!important"><div class="fw-bold small">{{ $activityLabel }} <span class="fw-normal text-muted">{{ $l->subject_label }}</span></div><div class="small text-muted">@dt($l->created_at)</div></div>
     @empty @include('partials.empty', ['icon' => 'bi-journal', 'title' => 'No activity yet']) @endforelse
     @if($activity instanceof \Illuminate\Contracts\Pagination\Paginator)<div class="p-3 profile-pagination">{{ $activity->links() }}</div>@endif
   </div>
   @endif
  </main>
</div>
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.getElementById('avatar').addEventListener('change', function () {
  const f = this.files[0]; if (!f) return;
  if (f.size > 2 * 1024 * 1024) { alert('Image must be 2 MB or smaller.'); this.value = ''; return; }
  const url = URL.createObjectURL(f);
  ['avatarPreview', 'avatarFormPreview'].forEach(id => { const img = document.getElementById(id); if (img) { img.src = url; img.classList.remove('d-none'); } });
  ['avatarInitials', 'avatarFormInitials'].forEach(id => document.getElementById(id)?.classList.add('d-none'));
});
</script>
@endpush
