@extends('layouts.app')
@section('title', $user->exists ? 'Edit user' : 'Create user')
@section('content')
<div class="at-card card-body-pad user-form-card">
<form method="post" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="row g-3">
  @csrf @if($user->exists) @method('PUT') @endif
  <div class="col-md-6"><label class="form-label">Full name</label><input name="name" autocomplete="name" value="{{ old('name', $user->name) }}" class="form-control" required></div>
  <div class="col-md-6"><label class="form-label">Username</label><input name="username" autocomplete="username" value="{{ old('username', $user->username) }}" class="form-control" required></div>
  <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" autocomplete="email" value="{{ old('email', $user->email) }}" class="form-control" required></div>
  <div class="col-md-6"><label class="form-label">Contact number</label><input name="phone" autocomplete="tel" value="{{ old('phone', $user->phone) }}" class="form-control"></div>
  <div class="col-md-6"><label class="form-label">Role</label><select name="role" class="form-select">@foreach(($user->exists ? \App\Models\User::ROLES : collect(\App\Models\User::ROLES)->only(['staff', 'driver'])->all()) as $k => $v)<option value="{{ $k }}" @selected(old('role', $user->role) === $k)>{{ $v }}</option>@endforeach</select></div>
  <div class="col-12" data-driver-details @if(old('role', $user->role) !== 'driver') hidden @endif><div class="profile-extra-card"><h2 class="h6">Duty &amp; Vehicle Info</h2><p class="small text-muted">These details appear in the driver's profile and can be updated here by an administrator.</p><div class="row g-3">
      <div class="col-md-4"><label class="form-label" for="duty_status">Duty status</label><select class="form-select" id="duty_status" name="duty_status"><option value="on_duty" @selected(old('duty_status', $user->duty_status) === 'on_duty')>On duty</option><option value="off_duty" @selected(old('duty_status', $user->duty_status ?? 'off_duty') === 'off_duty')>Off duty</option></select></div>
      <div class="col-md-4"><label class="form-label" for="vehicle_info">Assigned vehicle</label><input class="form-control" id="vehicle_info" name="vehicle_info" maxlength="120" value="{{ old('vehicle_info', $user->vehicle_info) }}" placeholder="Tricycle (ABC 1234)"></div>
      <div class="col-md-4"><label class="form-label" for="vehicle_route">Route</label><input class="form-control" id="vehicle_route" name="vehicle_route" maxlength="180" value="{{ old('vehicle_route', $user->vehicle_route) }}" placeholder="Brgy. Looc & San Jose"></div>
      <div class="col-md-4"><label class="form-label" for="vehicle_capacity_gallons">Max gallons per trip</label><input class="form-control" type="number" id="vehicle_capacity_gallons" name="vehicle_capacity_gallons" min="1" max="999" value="{{ old('vehicle_capacity_gallons', $user->vehicle_capacity_gallons) }}" placeholder="25"></div>
    </div></div></div>
  @if($user->exists)<div class="col-md-6 d-flex align-items-end"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="act" @checked(old('is_active', $user->is_active))><label class="form-check-label" for="act">Account is active</label></div></div>
  @else<div class="col-12 small text-muted">Only staff and driver accounts are created here. Customer accounts are activated automatically after email verification. A temporary password is shown once after saving, and the user must change it at first sign-in.</div>@endif
  <div class="col-12 d-flex gap-2"><button class="btn btn-primary">{{ $user->exists ? 'Save changes' : 'Create account' }}</button><a class="btn btn-soft" href="{{ route('users.index') }}">Cancel</a></div>
</form></div>
@endsection
@push('scripts')
<script>
(() => {
  const role = document.querySelector('select[name="role"]');
  const driverFields = document.querySelector('[data-driver-details]');
  if (!role || !driverFields) return;
  const syncDriverFields = () => { driverFields.hidden = role.value !== 'driver'; };
  role.addEventListener('change', syncDriverFields);
  syncDriverFields();
})();
</script>
@endpush
