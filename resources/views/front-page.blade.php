@extends('layouts.app')

@section('content')
    @php
        $frontPage = is_front_page() && is_page() ? get_queried_object() : null;
        $showFrontPage = $frontPage instanceof \WP_Post
            && (get_page_template_slug($frontPage) !== 'blade-template-home.blade.php'
                || trim($frontPage->post_content) !== ''
                || post_password_required($frontPage));
    @endphp
    @if ($showFrontPage)
        <article>
            <h1>{{ get_the_title($frontPage) }}</h1>
            <div>{!! apply_filters('the_content', get_the_content(null, false, $frontPage)) !!}</div>
        </article>
    @else
        <h1>{{ get_bloginfo('name') }}</h1>
        <p>{{ get_bloginfo('description') }}</p>
    @endif
@endsection
