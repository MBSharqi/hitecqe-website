<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\StoreProjectRequest;
use App\Http\Requests\Backend\UpdateProjectRequest;
use App\Models\Project;
use App\Support\PublicImages;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class ProjectController extends Controller
{
    public function index(): View
    {
        $projects = Project::query()
            ->ordered()
            ->simplePaginate(12);

        return view('backend.projects.index', compact('projects'));
    }

    public function create(): View
    {
        return view('backend.projects.create', ['project' => null]);
    }

    public function store(StoreProjectRequest $request, PublicImages $images): RedirectResponse
    {
        $data = $request->safe()->except(['cover_image']);
        $data['slug'] = Project::makeSlug($data['title']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        $error = $images->change(function (?string $path) use ($data): ?string {
            if (! empty($data['is_featured'])) {
                Project::clearFeatured();
            }

            $project = new Project($data + ['cover_image' => $path]);
            throw_unless($project->save(), RuntimeException::class);

            return null;
        }, $request->file('cover_image'), 'projects/covers');

        if ($error !== null) {
            return back()->withInput()->withErrors(['cover_image' => $error]);
        }

        return redirect()
            ->route('admin.projects.index')
            ->with('success', 'Project created successfully.');
    }

    public function edit(Project $project): View
    {
        return view('backend.projects.edit', compact('project'));
    }

    public function update(UpdateProjectRequest $request, PublicImages $images, Project $project): RedirectResponse
    {
        $data = $request->safe()->except(['cover_image', 'remove_cover']);
        $data['slug'] = Project::makeSlug($data['title'], $project->id);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        $remove = $request->boolean('remove_cover');
        $error = $images->change(function (?string $path) use ($project, $data, $remove): ?string {
            $current = Project::query()->lockForUpdate()->findOrFail($project->id);
            $previous = null;

            if ($path !== null || $remove) {
                $previous = $current->isStoredCover() ? $current->cover_image : null;
                $data['cover_image'] = $path;
            }

            if (! empty($data['is_featured'])) {
                Project::clearFeatured($current->id);
            }

            throw_unless($current->update($data), RuntimeException::class);

            return $previous;
        }, $request->file('cover_image'), 'projects/covers');

        if ($error !== null) {
            return back()->withInput()->withErrors(['cover_image' => $error]);
        }

        return redirect()
            ->route('admin.projects.index')
            ->with('success', 'Project updated successfully.');
    }

    public function destroy(PublicImages $images, Project $project): RedirectResponse
    {
        $error = $images->change(function () use ($project): ?string {
            $current = Project::query()->lockForUpdate()->findOrFail($project->id);
            throw_unless($current->delete(), RuntimeException::class);

            return $current->isStoredCover() ? $current->cover_image : null;
        });

        if ($error !== null) {
            return redirect()->route('admin.projects.index')->with('image_error', $error);
        }

        return redirect()
            ->route('admin.projects.index')
            ->with('success', 'Project deleted successfully.');
    }
}
