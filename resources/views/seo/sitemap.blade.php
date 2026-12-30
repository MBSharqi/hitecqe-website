@php
    echo '<?xml version="1.0" encoding="UTF-8"?>';
@endphp
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach ($pages as $name)
        <url>
            <loc>{{ \App\Support\Seo::url($name) }}</loc>
        </url>
    @endforeach
    @foreach (['blog.show' => $posts, 'portfolio.show' => $projects] as $name => $entries)
        @foreach ($entries as $entry)
            <url>
                <loc>{{ \App\Support\Seo::url($name, [$entry->slug]) }}</loc>
                @if ($entry->updated_at)
                    <lastmod>{{ $entry->updated_at->toAtomString() }}</lastmod>
                @endif
            </url>
        @endforeach
    @endforeach
</urlset>
