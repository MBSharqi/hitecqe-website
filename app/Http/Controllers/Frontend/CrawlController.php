<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Project;
use App\Support\Seo;
use Illuminate\Http\Response;

class CrawlController extends Controller
{
    public function sitemap(): Response
    {
        return response()->view('seo.sitemap', [
            'pages' => array_keys(config('seo.pages')),
            'posts' => Post::query()->published()->select('id', 'slug', 'updated_at')->lazyById(),
            'projects' => Project::query()->published()->select('id', 'slug', 'updated_at')->lazyById(),
        ], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        return response()->view('seo.robots', ['sitemap' => Seo::url('sitemap')], 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
