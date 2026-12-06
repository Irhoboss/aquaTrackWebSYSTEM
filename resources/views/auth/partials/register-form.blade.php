<form method="post" action="{{ route('register.store') }}" class="d-grid gap-3">
  @csrf
  <div><label class="form-label" for="register_name">Full name</label><input id="register_name" name="name" value="{{ old('name') }}" class="form-control" autocomplete="name" required></div>
  <div class="row g-3">
    <div class="col-sm-6"><label class="form-label" for="register_username">Username</label><input id="register_username" name="username" value="{{ old('username') }}" class="form-control" autocomplete="username" required></div>
    <div class="col-sm-6"><label class="form-label" for="register_phone">Contact number <span class="text-muted fw-normal">(optional)</span></label><input id="register_phone" name="phone" value="{{ old('phone') }}" class="form-control" autocomplete="tel"></div>
  </div>
  <div><label class="form-label" for="register_email">Email</label><input id="register_email" type="email" name="email" value="{{ old('email') }}" class="form-control" autocomplete="email" required></div>
  <div><label class="form-label" for="register_password">Password</label><input id="register_password" type="password" name="password" class="form-control" autocomplete="new-password" required></div>
  <div><label class="form-label" for="register_password_confirmation">Confirm password</label><input id="register_password_confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required></div>
  <div class="form-check legal-agreement"><input class="form-check-input" type="checkbox" name="legal_accepted" value="1" id="legal_accepted" required @checked(old('legal_accepted'))><label class="form-check-label" for="legal_accepted">I am at least 18 (or have parent/guardian consent) and agree to the <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener">Terms of Service</a> and <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">Privacy Policy</a>.</label></div>
  <button class="btn btn-primary btn-lg" type="submit">Register</button>
</form>
