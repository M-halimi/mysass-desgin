<x-layouts::app :title="$workspace->name">
    @php
        $role = $workspace->roleFor(auth()->user());
        $roleTranslationKey = match ($role) {
            \App\Enums\WorkspaceRole::Owner => 'roleOwner',
            \App\Enums\WorkspaceRole::Administrator => 'roleAdministrator',
            \App\Enums\WorkspaceRole::Designer => 'roleDesigner',
            \App\Enums\WorkspaceRole::Developer => 'roleDeveloper',
            \App\Enums\WorkspaceRole::ClientViewer => 'roleClientViewer',
            default => 'roleMember',
        };
        $eventLabels = [
            'workspace.created' => ['activityWorkspaceCreated', 'Workspace created'],
            'workspace.invitation.created' => ['activityMemberInvited', 'Member invited'],
            'workspace.invitation.accepted' => ['activityInvitationAccepted', 'Invitation accepted'],
            'workspace.membership.role_changed' => ['activityMemberRoleChanged', 'Member role changed'],
            'workspace.membership.removed' => ['activityMemberRemoved', 'Member removed'],
            'project.created' => ['activityProjectCreated', 'Project created'],
            'project.updated' => ['activityProjectUpdated', 'Project updated'],
            'project.archived' => ['activityProjectArchived', 'Project archived'],
            'project.restored' => ['activityProjectRestored', 'Project restored'],
            'project.deleted' => ['activityProjectDeleted', 'Project deleted'],
            'project.page_added' => ['activityPageUrlAdded', 'Page URL added'],
            'project.page_removed' => ['activityPageUrlRemoved', 'Page URL removed'],
        ];
    @endphp

    <div class="workspace-home">
        <x-ui.breadcrumb :items="[['label' => 'Workspace', 'key' => 'workspace'], ['label' => $workspace->name]]" />

        <header class="app-page-header workspace-page-header">
            <div>
                <p class="app-section-label">FORMIQ / {{ $workspace->name }}</p>
                <h1 class="app-page-title mt-2">{{ $workspace->name }}</h1>
                <p class="app-page-intro" data-i18n="workspaceProjectIntro">Keep projects and page URLs together for this workspace. FORMIQ stores these references only and does not visit or scan them.</p>
            </div>
            <x-ui.badge tone="accent"><span data-i18n="{{ $roleTranslationKey }}">{{ $role?->label() ?? 'Member' }}</span></x-ui.badge>
        </header>

        @if (session('status'))
            <x-ui.alert tone="success" role="status">{{ session('status') }}</x-ui.alert>
        @endif

        <section class="workspace-start-card" aria-labelledby="workspace-start-title">
            <div class="workspace-start-mark" aria-hidden="true"><x-ui.icon name="folder-kanban" size="22" /></div>
            <div class="workspace-start-copy">
                <p class="marketing-eyebrow"><span class="marketing-eyebrow-mark" aria-hidden="true"></span><span data-i18n="workspaceStartEyebrow">A practical place to begin</span></p>
                <h2 id="workspace-start-title" data-i18n="workspaceStartTitle">Keep project references together.</h2>
                <p data-i18n="workspaceStartBody">Add a project and its page URLs. FORMIQ saves these references for your team; it will not visit or scan them.</p>
                <div class="workspace-start-actions">
                    <a class="ui-button ui-button--primary ui-button--md" href="{{ route('projects.create') }}"><x-ui.icon name="plus" size="16" /><span data-i18n="addProject">Add project</span></a>
                    <a class="ui-button ui-button--secondary ui-button--md" href="{{ route('studio.index') }}"><span data-i18n="openDesignStudio">Open Design Studio</span><x-ui.icon name="arrow-up-right" size="15" class="is-directional" /></a>
                </div>
            </div>
            <div class="workspace-start-index" aria-hidden="true">F<span>/</span>02</div>
        </section>

        <div class="workspace-home-grid">
            <section class="grid content-start gap-4" aria-labelledby="recent-projects-title">
                <div class="workspace-section-heading">
                    <div><p class="app-section-label" data-i18n="projectsLabel">PROJECTS</p><h2 id="recent-projects-title" data-i18n="recentProjectsTitle">Recent projects</h2></div>
                    <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('projects.index') }}"><span data-i18n="viewAllProjects">View all</span></a>
                </div>

                @forelse ($projects as $project)
                    <a class="workspace-feature-row" href="{{ route('projects.show', $project) }}">
                        <span class="workspace-feature-icon"><x-ui.icon name="folder-kanban" size="19" /></span>
                        <span class="workspace-feature-copy"><strong>{{ $project->name }}</strong><span><bdi>{{ $project->pages_count }}</bdi> <span data-i18n="pageUrlReferences">page URL references</span></span></span>
                        <x-ui.badge><span data-i18n="{{ $project->status->value === 'active' ? 'projectActive' : 'projectArchived' }}">{{ $project->status->value === 'active' ? 'Active' : 'Archived' }}</span></x-ui.badge>
                    </a>
                @empty
                    <x-ui.empty-state
                        title="No projects yet"
                        title-key="noWorkspaceProjects"
                        description="Create a project to keep its name and page URLs in one workspace. No scan will run."
                        description-key="noWorkspaceProjectsHelp"
                        icon="folder-kanban"
                    >
                        <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('projects.create') }}"><span data-i18n="createFirstProject">Create the first project</span></a>
                    </x-ui.empty-state>
                @endforelse
            </section>

            <aside class="grid content-start gap-4">
                <section class="workspace-upcoming-card" aria-labelledby="workspace-access-title">
                    <div class="workspace-section-heading"><div><p class="app-section-label" data-i18n="accessLabel">ACCESS</p><h2 id="workspace-access-title" data-i18n="workspaceAccessTitle">Workspace access</h2></div><x-ui.icon name="users" size="18" class="text-ink-muted" /></div>
                    <p class="workspace-upcoming-description"><span data-i18n="yourRoleLabel">Your role is</span> <strong data-i18n="{{ $roleTranslationKey }}">{{ strtolower($role?->label() ?? 'member') }}</strong>.</p>
                    <a class="ui-button ui-button--secondary ui-button--sm mt-4" href="{{ route('team.index') }}"><span data-i18n="manageMembers">Manage members</span></a>
                </section>

                <section class="workspace-upcoming-card" aria-labelledby="workspace-activity-title">
                    <div class="workspace-section-heading"><div><p class="app-section-label" data-i18n="historyLabel">HISTORY</p><h2 id="workspace-activity-title" data-i18n="recentActivityTitle">Recent activity</h2></div><x-ui.icon name="history" size="18" class="text-ink-muted" /></div>
                    <div class="mt-3 grid gap-3">
                        @forelse ($activities as $activity)
                            @php([$activityKey, $activityLabel] = $eventLabels[$activity->event] ?? ['activityWorkspaceEvent', 'Workspace activity'])
                            <div class="border-s border-line ps-3">
                                <p class="m-0 text-small font-medium" data-i18n="{{ $activityKey }}">{{ $activityLabel }}</p>
                                <p class="m-0 mt-1 text-caption text-ink-muted">{{ $activity->created_at->diffForHumans() }} · {{ $activity->actor?->name ?? 'Former member' }}</p>
                            </div>
                        @empty
                            <p class="m-0 text-small text-ink-muted" data-i18n="workspaceChangesNotice">Workspace changes will appear here.</p>
                        @endforelse
                    </div>
                </section>
            </aside>
        </div>
    </div>
</x-layouts::app>
