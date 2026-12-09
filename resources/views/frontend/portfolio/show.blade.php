@extends('layouts.frontend')

@section('content')
    @php $pageBg = page_bg_url('portfolio'); @endphp
    <article class="post-page">
        <header
            class="page-hero page-hero--post{{ $pageBg ? ' page-hero--cover' : '' }}"
            @if ($pageBg)
                style="--page-hero-bg: url('{{ $pageBg }}')"
            @endif
        >
            <div class="container-xl page-hero__inner">
                <p class="eyebrow" data-reveal>Portfolio project</p>
                <h1 class="page-hero__title" data-reveal>{{ $project->title }}</h1>
            </div>
        </header>

        @if ($project->hasCoverImage())
            <div class="container-xl">
                <div class="post-page__cover" data-reveal>
                    <img src="{{ $project->cover_url }}" alt="{{ $project->title }}" width="1600" height="1066">
                </div>
            </div>
        @endif

        <div class="section section--post-body">
            <div class="container-xl">
                <div class="post-page__body" data-reveal>
                    <p>{!! nl2br(e($project->description)) !!}</p>
                    @if ($project->focus || $project->outcome)
                        <dl class="featured__meta">
                            @if ($project->focus)
                                <div>
                                    <dt>Focus</dt>
                                    <dd>{{ $project->focus }}</dd>
                                </div>
                            @endif
                            @if ($project->outcome)
                                <div>
                                    <dt>Outcome</dt>
                                    <dd>{{ $project->outcome }}</dd>
                                </div>
                            @endif
                        </dl>
                    @endif
                    @if ($project->tags)
                        <p class="work__tags">{{ $project->tags }}</p>
                    @endif
                </div>

                <div class="post-page__footer" data-reveal>
                    <a href="{{ route('portfolio') }}" class="text-link">← Back to portfolio</a>
                    <a href="{{ route('contact') }}" class="btn-signal">Start a project</a>
                </div>
            </div>
        </div>
    </article>
@endsection
