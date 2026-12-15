@extends('layouts.guest')
@section('title', $title)
@section('heading', $title)
@section('lead', $title === 'Privacy policy' ? 'AquaTrack - Privacy notice - Version 1.0' : 'AquaTrack - Station policies - Version 1.0')
@section('content')
<div class="legal-content">
  <p class="notice notice-info">This notice describes the information currently handled by AquaTrack and how the station uses it. The station operator should keep the business and privacy contact details below accurate.</p>
  <section class="legal-business" aria-labelledby="legal-business-heading">
    <h3 id="legal-business-heading">Business details</h3>
    <dl>
      <dt>Legal operator</dt><dd>{{ $operatorName ?: 'Not configured - enter the legal business name in Settings.' }}</dd>
      <dt>Station</dt><dd>{{ $stationName ?: 'Not configured' }}</dd>
      <dt>Address</dt><dd>{{ $stationAddress ?: 'Not configured - enter the business address in Settings.' }}</dd>
      <dt>Station contact</dt><dd>{{ $stationContact ?: 'Not configured' }}</dd>
      <dt>Privacy contact</dt><dd>@if($privacyContact)<a href="mailto:{{ $privacyContact }}">{{ $privacyContact }}</a>@else Not configured - enter a privacy contact email in Settings.@endif</dd>
    </dl>
  </section>
  @foreach($sections as [$heading, $paragraphs])
    <section class="legal-section">
      <h3>{{ $heading }}</h3>
      @foreach($paragraphs as $paragraph)<p>{{ $paragraph }}</p>@endforeach
    </section>
  @endforeach
  @if($title === 'Privacy policy')
    <p class="small text-muted">For more information about data privacy rights, visit the <a href="https://privacy.gov.ph/data-subject-rights/" target="_blank" rel="noopener">National Privacy Commission</a>.</p>
  @endif
  <p class="small text-muted">Effective date: December 15, 2026 - Version 1.0</p>
  <a class="btn btn-soft" href="{{ route('home') }}">Return to AquaTrack</a>
</div>
@endsection
