@extends('layouts.guest')
@section('title', '419')
@section('heading', '419 · Session expired')
@section('lead', 'Your session expired or this form was open too long. Sign in again to continue.')
@section('content')
<div class="d-grid gap-2"><a class="btn btn-primary" href="{{ route('login') }}">Sign in again</a><a class="btn btn-soft" href="{{ route('home') }}">Return to AquaTrack home</a></div>
@endsection
