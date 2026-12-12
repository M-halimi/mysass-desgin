<?php

namespace App\Http\Controllers;

use App\Actions\Projects\NormalizeProjectUrl;
use App\Actions\Workspaces\ResolveCurrentWorkspace;
use App\Models\ProjectPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ProjectPageController extends Controller
{
    public function store(
        Request $request,
        int $project,
        ResolveCurrentWorkspace $currentWorkspace,
        NormalizeProjectUrl $normalizeUrl,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        $project = $workspace->projects()->findOrFail($project);
        Gate::authorize('update', $project);

        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
            'label' => ['nullable', 'string', 'max:120'],
        ]);

        try {
            $url = $normalizeUrl->handle($validated['url']);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['url' => $exception->getMessage()]);
        }

        $urlHash = hash('sha256', $url);
        if ($project->pages()->where('url_hash', $urlHash)->exists()) {
            throw ValidationException::withMessages(['url' => 'This URL is already registered for the project.']);
        }

        $page = $project->pages()->create([
            'workspace_id' => $workspace->getKey(),
            'url' => $url,
            'url_hash' => $urlHash,
            'label' => $validated['label'] ?? null,
        ]);

        $workspace->activities()->create([
            'actor_user_id' => $request->user()->getKey(),
            'event' => 'project.page_added',
            'subject_type' => ProjectPage::class,
            'subject_id' => $page->getKey(),
            'created_at' => now(),
        ]);

        return redirect()->route('projects.show', $project)->with('status', 'Page URL saved. No scan was started.');
    }

    public function destroy(
        Request $request,
        int $project,
        int $page,
        ResolveCurrentWorkspace $currentWorkspace,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        $project = $workspace->projects()->findOrFail($project);
        Gate::authorize('update', $project);
        $page = $project->pages()->where('workspace_id', $workspace->getKey())->findOrFail($page);

        $pageId = $page->getKey();
        $page->delete();
        $workspace->activities()->create([
            'actor_user_id' => $request->user()->getKey(),
            'event' => 'project.page_removed',
            'subject_type' => ProjectPage::class,
            'subject_id' => $pageId,
            'created_at' => now(),
        ]);

        return redirect()->route('projects.show', $project)->with('status', 'Page URL removed.');
    }
}
