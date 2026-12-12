<?php

namespace App\Http\Controllers;

use App\Actions\Workspaces\CreateWorkspace;
use App\Actions\Workspaces\ResolveCurrentWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function dashboard(Request $request, ResolveCurrentWorkspace $currentWorkspace): View
    {
        $workspace = $currentWorkspace->handle($request->user());
        Gate::authorize('view', $workspace);

        return view('workspaces.dashboard', [
            'workspace' => $workspace,
            'projects' => $workspace->projects()
                ->where('status', 'active')
                ->withCount('pages')
                ->latest()
                ->limit(5)
                ->get(),
            'activities' => $workspace->activities()
                ->with('actor')
                ->latest('created_at')
                ->limit(8)
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('workspaces.create');
    }

    public function store(Request $request, CreateWorkspace $createWorkspace): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $workspace = $createWorkspace->handle($request->user(), $validated['name']);

        return redirect()->route('dashboard')->with('status', 'Workspace created.');
    }

    public function switch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'workspace_id' => ['required', 'integer'],
        ]);

        $membership = $request->user()->memberships()
            ->with('workspace')
            ->where('workspace_id', $validated['workspace_id'])
            ->firstOrFail();

        $request->user()->forceFill([
            'current_workspace_id' => $membership->workspace_id,
        ])->save();

        return redirect()->route('dashboard');
    }
}
