@extends('layouts.app')

@section('content')
    @if(have_posts())
        @while(have_posts())
            @php the_post() @endphp
            <article>
                <h2><a href="{{ get_permalink() }}">{{ get_the_title() }}</a></h2>
                <p>{{ get_the_excerpt() }}</p>
            </article>
        @endwhile

        <?php the_posts_pagination() ?>
    @else
        <p>{{ __('Nothing found.', 'helix') }}</p>
    @endif
@endsection
