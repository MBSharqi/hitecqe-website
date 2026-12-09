@extends('layouts.frontend')

@section('title', 'Services | ' . config('app.name'))
@section('meta_description', 'Explore Hitecqe services: custom Laravel software, company websites, product UI design, and ongoing maintenance for startups and growing businesses.')

@push('styles')
    @vite('resources/css/services.css')
@endpush

@section('content')
    @php
        $hero = $content['hero'] ?? [];
        $core = $content['core'] ?? [];
        $stack = $content['stack'] ?? [];
        $process = $content['process'] ?? [];
        $why = $content['why'] ?? [];
        $faq = $content['faq'] ?? [];
        $cta = $content['cta'] ?? [];
        $pageBg = page_bg_url('services');
        $serviceIcons = [
            'code' => '<path d="M16 18 22 12 16 6"/><path d="m8 6-6 6 6 6"/>',
            'globe' => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
            'design' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
            'support' => '<path d="M3 14h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a9 9 0 0 1 18 0v7a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3"/>',
        ];
    @endphp

    <div class="services-page">
        <section
            class="page-hero page-hero--services{{ $pageBg ? ' page-hero--cover' : '' }}"
            @if ($pageBg)
                style="--page-hero-bg: url('{{ $pageBg }}')"
            @endif
        >
            <div class="container-xl page-hero__inner page-hero__inner--center" data-reveal>
                @if (! empty($hero['badge']))
                    <p class="services-badge">
                        <span class="services-badge__dot" aria-hidden="true"></span>
                        {{ $hero['badge'] }}
                    </p>
                @endif
                <h1 class="page-hero__title">{{ $hero['title'] ?? '' }}</h1>
                <p class="page-hero__lead">{{ $hero['lead'] ?? '' }}</p>
                <div class="services-hero__actions">
                    <a href="{{ route('contact') }}" class="btn-signal">{{ $hero['primary_cta'] ?? 'Get a Free Consultation' }}</a>
                    <a href="{{ route('about') }}" class="btn-quiet btn-quiet--on-dark">{{ $hero['secondary_cta'] ?? 'Learn About Us' }} →</a>
                </div>
            </div>
        </section>

        <section class="section section--services-core" id="core-services">
            <div class="container-xl">
                <div class="services-head" data-reveal>
                    <p class="services-kicker">{{ $core['eyebrow'] ?? 'Core Services' }}</p>
                    <h2>{{ $core['title'] ?? '' }}</h2>
                    <p>{{ $core['lead'] ?? '' }}</p>
                </div>
                <div class="services-grid" data-stagger="90">
                    @foreach (($core['cards'] ?? []) as $card)
                        @php $icon = $serviceIcons[$card['icon'] ?? ''] ?? $serviceIcons['code']; @endphp
                        <article class="service-card" data-stagger-item data-reveal>
                            <div class="service-card__icon" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $icon !!}</svg>
                            </div>
                            <h3>{{ $card['title'] ?? '' }}</h3>
                            <p>{{ $card['body'] ?? '' }}</p>
                            @if (! empty($card['tags']))
                                <div class="service-card__tags">
                                    @foreach ($card['tags'] as $tag)
                                        <span>{{ $tag }}</span>
                                    @endforeach
                                </div>
                            @endif
                            <a href="{{ route('contact') }}" class="service-card__link">Learn More <span aria-hidden="true">→</span></a>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        @include('frontend.services.legacy', ['content' => $content])

        <section class="section section--services-stack">
            <div class="container-xl">
                <div class="services-head" data-reveal>
                    <p class="services-kicker">{{ $stack['eyebrow'] ?? 'Technology Stack' }}</p>
                    <h2>{{ $stack['title'] ?? '' }}</h2>
                    <p>{{ $stack['lead'] ?? '' }}</p>
                </div>
                <div class="stack-grid" data-stagger="80">
                    @foreach (($stack['groups'] ?? []) as $group)
                        <article class="stack-group" data-stagger-item data-reveal>
                            <h3>{{ $group['label'] ?? '' }}</h3>
                            <div class="stack-group__chips">
                                @foreach (($group['items'] ?? []) as $item)
                                    <span>{{ $item }}</span>
                                @endforeach
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="section section--services-process">
            <div class="container-xl">
                <div class="services-head" data-reveal>
                    <p class="services-kicker">{{ $process['eyebrow'] ?? 'Our Process' }}</p>
                    <h2>{{ $process['title'] ?? '' }}</h2>
                    <p>{{ $process['lead'] ?? '' }}</p>
                </div>
                <ol class="process-rail" data-stagger="90">
                    @foreach (($process['steps'] ?? []) as $index => $step)
                        <li class="process-rail__item" data-stagger-item data-reveal>
                            <span class="process-rail__step">Step {{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <h3>{{ $step['title'] ?? '' }}</h3>
                            <p>{{ $step['body'] ?? '' }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section class="section section--services-why">
            <div class="container-xl">
                <div class="services-head" data-reveal>
                    <p class="services-kicker">{{ $why['eyebrow'] ?? 'Why Choose Us' }}</p>
                    <h2>{{ $why['title'] ?? '' }}</h2>
                    <p>{{ $why['lead'] ?? '' }}</p>
                </div>
                <div class="why-grid" data-stagger="90">
                    @foreach (($why['cards'] ?? []) as $card)
                        <article class="why-card" data-stagger-item data-reveal>
                            <h3>{{ $card['title'] ?? '' }}</h3>
                            <p>{{ $card['body'] ?? '' }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="section section--services-faq">
            <div class="container-xl services-faq">
                <div class="services-head" data-reveal>
                    <p class="services-kicker">{{ $faq['eyebrow'] ?? 'FAQ' }}</p>
                    <h2>{{ $faq['title'] ?? '' }}</h2>
                    <p>
                        {{ $faq['lead'] ?? '' }}
                        <a href="{{ route('contact') }}" class="text-link">Contact us →</a>
                    </p>
                </div>
                <div class="faq-list" data-faq>
                    @foreach (($faq['items'] ?? []) as $index => $item)
                        <div class="faq-item{{ $index === 0 ? ' is-open' : '' }}" data-faq-item>
                            <button type="button" class="faq-item__trigger" data-faq-trigger aria-expanded="{{ $index === 0 ? 'true' : 'false' }}">
                                <span>{{ $item['question'] ?? '' }}</span>
                                <span class="faq-item__icon" aria-hidden="true"></span>
                            </button>
                            <div class="faq-item__panel" @if ($index !== 0) hidden @endif>
                                <p>{{ $item['answer'] ?? '' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="section section--cta">
            <div class="container-xl">
                <div class="cta-band" data-reveal>
                    <div class="cta-band__copy">
                        <p class="eyebrow">{{ $cta['eyebrow'] ?? 'Start a project' }}</p>
                        <h2>{{ $cta['title'] ?? '' }}</h2>
                        <p>{{ $cta['lead'] ?? '' }}</p>
                    </div>
                    <div class="cta-band__actions">
                        <a href="{{ route('contact') }}" class="btn-signal">Talk to Hitecqe</a>
                        <a href="{{ route('portfolio') }}" class="btn-quiet">View portfolio</a>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
