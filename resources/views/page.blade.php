@extends('layouts.app')

@section('content')
    <article>
        <h1>{{ get_the_title($post) }}</h1>
        <div>{!! apply_filters('the_content', get_the_content(null, false, $post)) !!}</div>
    </article>
@endsection
