<?php

namespace App\Http\Controllers;

use App\Actions\Workspaces\AcceptWorkspaceInvitation;
use App\Models\WorkspaceInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkspaceInvitationController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $invitation = $this->findInvitation($token);
        abort_if($invitation->accepted_at || $invitation->expires_at->isPast(), 410);
        abort_unless(strtolower($invitation->email) === strtolower($request->user()->email), 403);

        return view('workspaces.invitation', compact('invitation'));
    }

    public function accept(
        Request $request,
        string $token,
        AcceptWorkspaceInvitation $acceptInvitation,
    ): RedirectResponse {
        $workspace = $acceptInvitation->handle($request->user(), $token);

        return redirect()->route('dashboard')->with('status', 'You joined '.$workspace->name.'.');
    }

    private function findInvitation(string $token): WorkspaceInvitation
    {
        return WorkspaceInvitation::query()
            ->with('workspace')
            ->where('token_hash', hash('sha256', $token))
            ->firstOrFail();
    }
}
