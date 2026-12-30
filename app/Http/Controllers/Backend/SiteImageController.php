<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\UpdateSiteImageRequest;
use App\Models\SiteImage;
use App\Support\PublicImages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class SiteImageController extends Controller
{
    public function index(): View
    {
        return view('backend.images.index', [
            'pages' => config('site_images.pages'),
            'images' => SiteImage::query()->get()->keyBy('slot'),
        ]);
    }

    public function update(UpdateSiteImageRequest $request, PublicImages $images, string $slot): RedirectResponse
    {
        abort_unless(array_key_exists($slot, SiteImage::slots()), 404);

        $error = $images->change(function (string $path) use ($slot): ?string {
            $record = SiteImage::query()->where('slot', $slot)->lockForUpdate()->first()
                ?? new SiteImage(['slot' => $slot]);
            $previous = $record->path;
            $record->path = $path;
            throw_unless($record->save(), RuntimeException::class);

            return $previous;
        }, $request->file('image'), 'site/'.Str::before($slot, '.'));

        if ($error !== null) {
            return back()->with('image_error', $error);
        }

        return back()->with('success', 'Image updated successfully.');
    }

    public function destroy(PublicImages $images, string $slot): RedirectResponse
    {
        abort_unless(array_key_exists($slot, SiteImage::slots()), 404);

        $error = $images->change(function () use ($slot): ?string {
            $record = SiteImage::query()->where('slot', $slot)->lockForUpdate()->first();

            if ($record === null) {
                return null;
            }

            throw_unless($record->delete(), RuntimeException::class);

            return $record->path;
        });

        if ($error !== null) {
            return back()->with('image_error', $error);
        }

        return back()->with('success', 'Image deleted successfully.');
    }
}
