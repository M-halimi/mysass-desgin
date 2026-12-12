<?php

namespace App\Http\Controllers;

use App\Actions\Projects\NormalizeProjectUrl;
use App\Actions\Workspaces\ResolveCurrentWorkspace;
use App\Enums\ProjectStatus;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class ProjectController extends Controller
{
    public function index(Request $request, ResolveCurrentWorkspace $currentWorkspace): View
    {
        $workspace = $currentWorkspace->handle($request->user());
        Gate::authorize('viewAny', [Project::class, $workspace]);

        $projects = $workspace->projects()
            ->withCount('pages')
            ->when($request->query('status') === 'archived', fn ($query) => $query->where('status', ProjectStatus::Archived))
            ->when($request->query('status') !== 'archived', fn ($query) => $query->where('status', ProjectStatus::Active))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('projects.index', compact('workspace', 'projects'));
    }

    public function create(Request $request, ResolveCurrentWorkspace $currentWorkspace): View
    {
        $workspace = $currentWorkspace->handle($request->user());
        Gate::authorize('create', [Project::class, $workspace]);

        return view('projects.create', compact('workspace'));
    }

    public function store(
        Request $request,
        ResolveCurrentWorkspace $currentWorkspace,
        NormalizeProjectUrl $normalizeUrl,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        Gate::authorize('create', [Project::class, $workspace]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'url' => ['required', 'string', 'max:2048'],
            'label' => ['nullable', 'string', 'max:120'],
        ]);
        $url = $this->normalizedUrl($normalizeUrl, $validated['url']);

        $project = DB::transaction(function () use ($request, $workspace, $validated, $url): Project {
            $project = $workspace->projects()->create([
                'created_by_user_id' => $request->user()->getKey(),
                'name' => $validated['name'],
                'status' => ProjectStatus::Active,
            ]);

            $project->pages()->create([
                'workspace_id' => $workspace->getKey(),
                'url' => $url,
                'url_hash' => hash('sha256', $url),
                'label' => $validated['label'] ?? null,
            ]);

            $workspace->activities()->create([
                'actor_user_id' => $request->user()->getKey(),
                'event' => 'project.created',
                'subject_type' => Project::class,
                'subject_id' => $project->getKey(),
                'created_at' => now(),
            ]);

            return $project;
        });

        return redirect()->route('projects.show', $project)->with('status', 'Project and page URL saved. No scan was started.');
    }

    public function show(
        Request $request,
        int $project,
        ResolveCurrentWorkspace $currentWorkspace,
    ): View {
        $workspace = $currentWorkspace->handle($request->user());
        $project = $workspace->projects()->with('pages')->findOrFail($project);
        Gate::authorize('view', $project);

        return view('projects.show', compact('workspace', 'project'));
    }

    public function edit(
        Request $request,
        int $project,
        ResolveCurrentWorkspace $currentWorkspace,
    ): View {
        $workspace = $currentWorkspace->handle($request->user());
        $project = $workspace->projects()->findOrFail($project);
        Gate::authorize('update', $project);

        return view('projects.edit', compact('workspace', 'project'));
    }

    public function update(
        Request $request,
        int $project,
        ResolveCurrentWorkspace $currentWorkspace,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        $project = $workspace->projects()->findOrFail($project);
        Gate::authorize('update', $project);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
        ]);

        $project->update(['name' => $validated['name']]);
        $workspace->activities()->create([
            'actor_user_id' => $request->user()->getKey(),
            'event' => 'project.updated',
            'subject_type' => Project::class,
            'subject_id' => $project->getKey(),
            'created_at' => now(),
        ]);

        return redirect()->route('projects.show', $project)->with('status', 'Project updated.');
    }

    public function archive(
        Request $request,
        int $project,
        ResolveCurrentWorkspace $currentWorkspace,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        $project = $workspace->projects()->findOrFail($project);
        Gate::authorize('update', $project);

        $project->update([
            'status' => ProjectStatus::Archived,
            'archived_at' => now(),
        ]);
        $workspace->activities()->create([
            'actor_user_id' => $request->user()->getKey(),
            'event' => 'project.archived',
            'subject_type' => Project::class,
            'subject_id' => $project->getKey(),
            'created_at' => now(),
        ]);

        return redirect()->route('projects.index')->with('status', 'Project archived.');
    }

    public function restore(
        Request $request,
        int $project,
        ResolveCurrentWorkspace $currentWorkspace,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        $project = $workspace->projects()->findOrFail($project);
        Gate::authorize('update', $project);

        $project->update([
            'status' => ProjectStatus::Active,
            'archived_at' => null,
        ]);
        $workspace->activities()->create([
            'actor_user_id' => $request->user()->getKey(),
            'event' => 'project.restored',
            'subject_type' => Project::class,
            'subject_id' => $project->getKey(),
            'created_at' => now(),
        ]);

        return redirect()->route('projects.index')->with('status', 'Project restored.');
    }

    public function destroy(
        Request $request,
        int $project,
        ResolveCurrentWorkspace $currentWorkspace,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        $project = $workspace->projects()->findOrFail($project);
        Gate::authorize('delete', $project);

        $projectId = $project->getKey();
        $project->delete();
        $workspace->activities()->create([
            'actor_user_id' => $request->user()->getKey(),
            'event' => 'project.deleted',
            'subject_type' => Project::class,
            'subject_id' => $projectId,
            'created_at' => now(),
        ]);

        return redirect()->route('projects.index')->with('status', 'Project deleted.');
    }

    private function normalizedUrl(NormalizeProjectUrl $normalizeUrl, string $url): string
    {
        try {
            return $normalizeUrl->handle($url);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['url' => $exception->getMessage()]);
        }
    }
}
