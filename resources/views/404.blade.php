@extends('layouts.app')

@section('content')
    <h1>{{ __('Page not found', 'helix') }}</h1>
    <p>{{ __('The page you are looking for does not exist.', 'helix') }}</p>
    <a href="{{ home_url('/') }}">{{ __('Back to home', 'helix') }}</a>
@endsection
