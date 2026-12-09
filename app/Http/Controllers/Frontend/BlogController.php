<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Support\Seo;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(): View
    {
        $posts = Post::query()
            ->published()
            ->latest('published_at')
            ->simplePaginate(6);

        return view('frontend.blog.index', [
            'posts' => $posts,
            'seo' => Seo::page('blog', $posts->currentPage() > 1 ? ['page' => $posts->currentPage()] : []),
        ]);
    }

    public function show(Post $post): View
    {
        abort_unless($post->isPubliclyVisible(), 404);

        return view('frontend.blog.show', ['post' => $post, 'seo' => Seo::detail($post)]);
    }
}
