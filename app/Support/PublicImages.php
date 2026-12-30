<?php

namespace App\Support;

use App\Models\Post;
use App\Models\Project;
use App\Models\SiteImage;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PublicImages
{
    /**
     * The database callback receives the new path and returns the old path, if any.
     *
     * @param  Closure(?string): ?string  $persist
     */
    public function change(Closure $persist, ?UploadedFile $file = null, string $directory = ''): ?string
    {
        $path = null;

        if ($file) {
            $candidate = $file->hashName($directory);

            try {
                $path = $file->store($directory, 'public') ?: null;
            } catch (Throwable $exception) {
                Log::warning('Public image upload failed.', ['exception_type' => $exception::class]);
            }

            if ($path === null) {
                return $this->removeUnused($candidate)
                    ? 'The image could not be uploaded. Please try again.'
                    : 'The upload failed and the partial image could not be removed.';
            }
        }

        $cleanupFailed = false;

        try {
            DB::transaction(function () use ($persist, $path, &$cleanupFailed): void {
                $previous = $persist($path);

                if ($previous && $previous !== $path) {
                    DB::afterCommit(function () use ($previous, &$cleanupFailed): void {
                        $cleanupFailed = ! $this->removeUnused($previous);
                    });
                }
            });
        } catch (Throwable $exception) {
            Log::error('Image record could not be saved.', ['exception_type' => $exception::class]);

            if ($path !== null && ! $this->removeUnused($path)) {
                return 'The change could not be saved and the new upload could not be removed.';
            }

            return 'The change could not be saved. Please try again.';
        }

        return $cleanupFailed
            ? 'The change was saved, but the previous image file could not be removed.'
            : null;
    }

    private function removeUnused(string $path): bool
    {
        $segments = explode('/', $path);

        if (! in_array($segments[0], ['site', 'posts', 'projects'], true)
            || count($segments) < 2
            || array_intersect($segments, ['', '.', '..'])
            || str_contains($path, '\\')) {
            return true;
        }

        try {
            if (SiteImage::where('path', $path)->exists()
                || Post::where('cover_image', $path)->exists()
                || Project::where('cover_image', $path)->exists()) {
                return true;
            }

            $disk = Storage::disk('public');

            if (! $disk->exists($path) || $disk->delete($path)) {
                return true;
            }
        } catch (Throwable $exception) {
            Log::warning('Public image cleanup failed.', ['path' => $path, 'exception_type' => $exception::class]);

            return false;
        }

        Log::warning('Public image cleanup failed.', ['path' => $path]);

        return false;
    }
}
