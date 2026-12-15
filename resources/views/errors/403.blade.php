@extends('layouts.guest')
@section('title', '403')
@section('heading', '403 · Access denied')
@section('lead', 'You do not have permission to open this page.')
@section('content')
@php
  $user = auth()->user();
  $safeDestination = match ($user?->role) {
      'customer' => route('store.index'),
      'driver' => route('driver.dashboard'),
      'manager' => route('monitoring.index'),
      'admin', 'owner', 'staff' => route('dashboard'),
      default => route('login'),
  };
@endphp
<div class="d-grid gap-2"><a class="btn btn-primary" href="{{ $safeDestination }}">{{ $user ? 'Go to my dashboard' : 'Sign in' }}</a><a class="btn btn-soft" href="{{ route('home') }}">Return to AquaTrack home</a></div>
@endsection
