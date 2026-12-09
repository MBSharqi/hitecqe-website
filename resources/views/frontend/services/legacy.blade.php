@php
    $details = collect(config('content.services.legacy_sections'))
        ->filter(fn ($label, $section) => ! empty($content[$section])
            || ($section !== 'offerings' && site_image_has('services.'.$section)));
@endphp

@if ($details->isNotEmpty())
    <section class="section section--services-why" aria-labelledby="services-details-heading">
        <div class="container-xl">
            <div class="services-head" data-reveal>
                <h2 id="services-details-heading">Service details</h2>
            </div>
            <div class="services-grid">
                @foreach ($details as $section => $label)
                    @php
                        $detail = $content[$section] ?? [];
                        $slot = 'services.'.$section;
                    @endphp
                    <article class="service-card" data-reveal>
                        @if (site_image_has($slot))
                            <img class="img-fluid" src="{{ site_image_url($slot) }}" alt="" loading="lazy">
                        @endif
                        @if (! empty($detail['eyebrow']))
                            <p class="services-kicker">{{ $detail['eyebrow'] }}</p>
                        @endif
                        <h3>{{ filled($detail['title'] ?? null) ? $detail['title'] : $label }}</h3>
                        @if (! empty($detail['lead']))
                            <p>{{ $detail['lead'] }}</p>
                        @endif
                        @if (! empty($detail['points']))
                            <ul>
                                @foreach ($detail['points'] as $point)
                                    <li>{{ $point }}</li>
                                @endforeach
                            </ul>
                        @endif
                        @foreach ($detail['items'] ?? [] as $item)
                            <div>
                                <h4>{{ $item['title'] }}</h4>
                                <p>{{ $item['body'] }}</p>
                            </div>
                        @endforeach
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif
