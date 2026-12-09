<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\PageContent;
use App\Models\Project;
use App\Support\Seo;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        return view('frontend.about.index', [
            'content' => PageContent::page('about'),
        ]);
    }

    public function services(): View
    {
        return view('frontend.services.index', [
            'content' => PageContent::page('services'),
        ]);
    }

    public function portfolio(): View
    {
        $published = Project::query()
            ->published()
            ->ordered()
            ->get();

        $featured = $published->firstWhere('is_featured', true) ?? $published->first();
        $projects = $published
            ->when($featured, fn ($items) => $items->where('id', '!=', $featured->id))
            ->values();

        return view('frontend.portfolio.index', compact('featured', 'projects'));
    }

    public function project(string $slug): View
    {
        $project = Project::query()->published()->where('slug', $slug)->firstOrFail();

        return view('frontend.portfolio.show', ['project' => $project, 'seo' => Seo::detail($project)]);
    }
}
