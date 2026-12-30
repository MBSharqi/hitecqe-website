<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\StorePostRequest;
use App\Http\Requests\Backend\UpdatePostRequest;
use App\Models\Post;
use App\Support\PublicImages;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class PostController extends Controller
{
    public function index(): View
    {
        $posts = Post::query()
            ->latest()
            ->simplePaginate(12);

        return view('backend.posts.index', compact('posts'));
    }

    public function create(): View
    {
        return view('backend.posts.create', ['post' => null]);
    }

    public function store(StorePostRequest $request, PublicImages $images): RedirectResponse
    {
        $data = $request->safe()->except(['cover_image']);
        $data['slug'] = Post::makeSlug($data['title']);
        $data['published_at'] = $this->resolvePublishedAt($data['status'], $data['published_at'] ?? null);

        $error = $images->change(function (?string $path) use ($data): ?string {
            $post = new Post($data + ['cover_image' => $path]);
            throw_unless($post->save(), RuntimeException::class);

            return null;
        }, $request->file('cover_image'), 'posts/covers');

        if ($error !== null) {
            return back()->withInput()->withErrors(['cover_image' => $error]);
        }

        return redirect()
            ->route('admin.posts.index')
            ->with('success', 'Post created successfully.');
    }

    public function edit(Post $post): View
    {
        return view('backend.posts.edit', compact('post'));
    }

    public function update(UpdatePostRequest $request, PublicImages $images, Post $post): RedirectResponse
    {
        $data = $request->safe()->except(['cover_image', 'remove_cover']);
        $remove = $request->boolean('remove_cover');
        $error = $images->change(function (?string $path) use ($post, $data, $remove): ?string {
            $current = Post::query()->lockForUpdate()->findOrFail($post->id);
            $data['slug'] = Post::makeSlug($data['title'], $current->id);
            $data['published_at'] = $this->resolvePublishedAt(
                $data['status'],
                $data['published_at'] ?? null,
                $current->published_at
            );
            $previous = null;

            if ($path !== null || $remove) {
                $previous = $current->isStoredCover() ? $current->cover_image : null;
                $data['cover_image'] = $path;
            }

            throw_unless($current->update($data), RuntimeException::class);

            return $previous;
        }, $request->file('cover_image'), 'posts/covers');

        if ($error !== null) {
            return back()->withInput()->withErrors(['cover_image' => $error]);
        }

        return redirect()
            ->route('admin.posts.index')
            ->with('success', 'Post updated successfully.');
    }

    public function destroy(PublicImages $images, Post $post): RedirectResponse
    {
        $error = $images->change(function () use ($post): ?string {
            $current = Post::query()->lockForUpdate()->findOrFail($post->id);
            throw_unless($current->delete(), RuntimeException::class);

            return $current->isStoredCover() ? $current->cover_image : null;
        });

        if ($error !== null) {
            return redirect()->route('admin.posts.index')->with('image_error', $error);
        }

        return redirect()
            ->route('admin.posts.index')
            ->with('success', 'Post deleted successfully.');
    }

    private function resolvePublishedAt(string $status, ?string $publishedAt, ?Carbon $existing = null): ?Carbon
    {
        if ($status !== 'published') {
            return null;
        }

        if ($publishedAt) {
            $date = Carbon::parse($publishedAt, config('app.timezone'));

            return $date->isFuture() ? now() : $date;
        }

        return $existing ?: now();
    }
}
