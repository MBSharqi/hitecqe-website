<?php

namespace App\Support;

use App\Models\Post;
use App\Models\Project;
use App\Models\SiteImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Seo
{
    public static function url(string $name, array $parameters = []): string
    {
        return rtrim(config('app.url'), '/').route($name, $parameters, absolute: false);
    }

    public static function page(?string $routeName, array $parameters = []): array
    {
        $pages = config('seo.pages');
        $page = $routeName === null ? null : ($pages[$routeName] ?? null);

        return ($page ?? $pages['home']) + [
            'canonical' => $page ? self::url($routeName, $parameters) : null,
            'image' => self::logo(),
            'type' => 'website',
            'card' => 'summary',
            'robots' => 'index, follow',
        ];
    }

    public static function detail(Post|Project $entry): array
    {
        $isPost = $entry instanceof Post;
        $section = $isPost ? 'blog' : 'portfolio';
        $summary = $isPost ? $entry->excerpt : $entry->description;
        $metadata = self::page($section);
        $hasCover = $entry->hasCoverImage();

        return [
            'title' => Str::squish(strip_tags($entry->title)).' | '.config('seo.site_name'),
            'description' => Str::limit(Str::squish(strip_tags($summary)), 155, '…', preserveWords: true)
                ?: $metadata['description'],
            'canonical' => self::url($section.'.show', [$entry->slug]),
            'image' => $hasCover
                ? self::asset(($entry->isStoredCover() ? 'storage/' : '').$entry->cover_image)
                : $metadata['image'],
            'type' => $isPost ? 'article' : 'website',
            'card' => $hasCover ? 'summary_large_image' : $metadata['card'],
        ] + $metadata;
    }

    public static function organization(): array
    {
        $home = self::url('home');
        $settings = site_settings();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => $home.'#organization',
            'name' => config('seo.site_name'),
            'url' => $home,
            'description' => config('seo.pages.home.description'),
            'logo' => self::logo(),
            'email' => $settings['email'],
            'telephone' => $settings['phone_link'],
            'sameAs' => array_values(array_filter([$settings['facebook_url'], $settings['instagram_url']])),
        ]);
    }

    private static function logo(): string
    {
        return once(function (): string {
            $logo = SiteImage::keyed()->get('brand.logo');

            if ($logo?->url() && Storage::disk('public')->exists($logo->path)) {
                return self::asset('storage/'.$logo->path);
            }

            return self::asset(config('seo.fallback_image'));
        });
    }

    private static function asset(string $path): string
    {
        return rtrim(config('app.asset_url') ?: config('app.url'), '/').'/'.ltrim($path, '/');
    }
}
