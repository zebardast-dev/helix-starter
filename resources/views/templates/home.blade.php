{{-- Template Name: Home --}}
@extends('layouts.app')

@section('content')
    @php
        $frontPage = is_front_page() && is_page() ? get_queried_object() : null;
    @endphp
    @if ($frontPage instanceof \WP_Post && (trim($frontPage->post_content) !== '' || post_password_required($frontPage)))
        <article>
            <h1>{{ get_the_title($frontPage) }}</h1>
            <div>{!! apply_filters('the_content', get_the_content(null, false, $frontPage)) !!}</div>
        </article>
    @else
        <h1>{{ get_bloginfo('name') }}</h1>
    @endif
@endsection
