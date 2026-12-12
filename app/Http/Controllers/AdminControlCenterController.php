<?php

namespace App\Http\Controllers;

use App\Enums\WorkspaceRole;
use App\Models\DesignSystem;
use App\Models\MarketplaceAdminActivity;
use App\Models\MarketplaceProduct;
use App\Models\PlatformAdminActivity;
use App\Models\PlatformFeatureFlag;
use App\Models\PlatformSecurityEvent;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceActivity;
use App\Models\WorkspaceMembership;
use App\Support\Admin\PlatformSecurityLogger;
use App\Support\FeatureFlags\FeatureFlagManager;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminControlCenterController extends Controller
{
    public function __construct(private readonly PlatformSecurityLogger $securityLogger) {}

    public function index(): View
    {
        $stats = [
            'users' => User::query()->count(),
            'verified_users' => User::query()->whereNotNull('email_verified_at')->count(),
            'workspaces' => Workspace::query()->count(),
            'projects' => Project::query()->count(),
            'design_systems' => DesignSystem::query()->count(),
            'marketplace_products' => MarketplaceProduct::query()->count(),
            'published_products' => MarketplaceProduct::query()->where('status', 'published')->count(),
            'workspace_events' => DB::table('workspace_activities')->count(),
            'marketplace_events' => MarketplaceAdminActivity::query()->count(),
            'platform_events' => PlatformAdminActivity::query()->count(),
            'security_events' => PlatformSecurityEvent::query()->count(),
        ];

        $recentActivity = $this->activityQuery()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('admin.index', compact('stats', 'recentActivity'));
    }

    public function activity(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', 'in:workspace,marketplace,platform'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $activities = $this->activityQuery()
            ->when(isset($filters['source']), fn (Builder $query) => $query->where('source', $filters['source']))
            ->when(isset($filters['from']), fn (Builder $query) => $query->whereDate('created_at', '>=', $filters['from']))
            ->when(isset($filters['to']), fn (Builder $query) => $query->whereDate('created_at', '<=', $filters['to']))
            ->when(isset($filters['q']) && trim($filters['q']) !== '', function (Builder $query) use ($filters): void {
                $term = str_replace(['%', '_'], ['\\%', '\\_'], trim($filters['q']));
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('event', 'like', '%'.$term.'%')
                        ->orWhere('actor_name', 'like', '%'.$term.'%')
                        ->orWhere('context_name', 'like', '%'.$term.'%');
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.activity', compact('activities', 'filters'));
    }

    public function securityEvents(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $term = trim((string) ($filters['q'] ?? ''));
        $events = PlatformSecurityEvent::query()
            ->with(['actor:id,name', 'workspace:id,name'])
            ->when($term !== '', function ($query) use ($term): void {
                $escaped = str_replace(['%', '_'], ['\\%', '\\_'], $term);
                $query->where(function ($query) use ($escaped, $term): void {
                    $query->where('event', 'like', '%'.$escaped.'%')
                        ->orWhere('subject_type', 'like', '%'.$escaped.'%')
                        ->orWhereHas('actor', fn ($actor) => $actor->where('name', 'like', '%'.$escaped.'%'))
                        ->orWhereHas('workspace', fn ($workspace) => $workspace->where('name', 'like', '%'.$escaped.'%'));

                    if (ctype_digit($term)) {
                        $query->orWhere('subject_id', (int) $term);
                    }
                });
            })
            ->when(isset($filters['from']), fn ($query) => $query->whereDate('created_at', '>=', $filters['from']))
            ->when(isset($filters['to']), fn ($query) => $query->whereDate('created_at', '<=', $filters['to']))
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.security-events', compact('events', 'filters'));
    }

    public function users(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'verification' => ['nullable', 'in:verified,unverified'],
            'sort' => ['nullable', 'in:newest,name,workspaces'],
        ]);

        $sort = $filters['sort'] ?? 'newest';
        $users = User::query()
            ->with('currentWorkspace:id,name')
            ->withCount('workspaces')
            ->when(isset($filters['q']) && trim($filters['q']) !== '', function ($query) use ($filters): void {
                $term = str_replace(['%', '_'], ['\\%', '\\_'], trim($filters['q']));
                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', '%'.$term.'%')
                        ->orWhere('email', 'like', '%'.$term.'%');
                });
            })
            ->when(($filters['verification'] ?? null) === 'verified', fn ($query) => $query->whereNotNull('email_verified_at'))
            ->when(($filters['verification'] ?? null) === 'unverified', fn ($query) => $query->whereNull('email_verified_at'))
            ->when($sort === 'name', fn ($query) => $query->orderBy('name')->orderBy('id'))
            ->when($sort === 'workspaces', fn ($query) => $query->orderByDesc('workspaces_count')->orderBy('id'))
            ->when($sort === 'newest', fn ($query) => $query->latest('created_at')->orderByDesc('id'))
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'filters'));
    }

    public function showUser(User $user): View
    {
        $user->load(['currentWorkspace:id,name', 'memberships.workspace:id,name,slug']);

        return view('admin.users.show', [
            'user' => $user,
            'createdProjects' => Project::query()->where('created_by_user_id', $user->getKey())->count(),
            'createdDesignSystems' => DesignSystem::query()->where('created_by_user_id', $user->getKey())->count(),
        ]);
    }

    public function workspaces(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'in:newest,name,members,projects'],
        ]);

        $sort = $filters['sort'] ?? 'newest';
        $workspaces = Workspace::query()
            ->with('creator:id,name,email')
            ->withCount(['memberships', 'projects', 'designSystems'])
            ->when(isset($filters['q']) && trim($filters['q']) !== '', function ($query) use ($filters): void {
                $term = str_replace(['%', '_'], ['\\%', '\\_'], trim($filters['q']));
                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', '%'.$term.'%')
                        ->orWhere('slug', 'like', '%'.$term.'%');
                });
            })
            ->when($sort === 'name', fn ($query) => $query->orderBy('name')->orderBy('id'))
            ->when($sort === 'members', fn ($query) => $query->orderByDesc('memberships_count')->orderBy('id'))
            ->when($sort === 'projects', fn ($query) => $query->orderByDesc('projects_count')->orderBy('id'))
            ->when($sort === 'newest', fn ($query) => $query->latest('created_at')->orderByDesc('id'))
            ->paginate(25)
            ->withQueryString();

        return view('admin.workspaces.index', compact('workspaces', 'filters'));
    }

    public function showWorkspace(Workspace $workspace): View
    {
        $workspace->load([
            'creator:id,name,email',
            'memberships.user:id,name,email',
            'activities' => fn ($query) => $query->with('actor:id,name')->latest('created_at')->limit(20),
        ])->loadCount(['memberships', 'projects', 'designSystems']);

        return view('admin.workspaces.show', [
            'workspace' => $workspace,
            'projects' => $workspace->projects()->with('creator:id,name')->latest()->limit(10)->get(),
            'designSystems' => $workspace->designSystems()->with('creator:id,name')->latest()->limit(10)->get(),
        ]);
    }

    public function permissions(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(array_map(static fn (WorkspaceRole $role): string => $role->value, WorkspaceRole::cases()))],
        ]);

        $memberships = WorkspaceMembership::query()
            ->with(['user:id,name,email,current_workspace_id', 'workspace:id,name,slug'])
            ->when(isset($filters['role']), fn ($query) => $query->where('role', $filters['role']))
            ->when(isset($filters['q']) && trim($filters['q']) !== '', function ($query) use ($filters): void {
                $term = str_replace(['%', '_'], ['\\%', '\\_'], trim($filters['q']));
                $query->where(function ($query) use ($term): void {
                    $query->whereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%'))
                        ->orWhereHas('workspace', fn ($workspaceQuery) => $workspaceQuery->where('name', 'like', '%'.$term.'%')->orWhere('slug', 'like', '%'.$term.'%'));
                });
            })
            ->latest('joined_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $editableRoles = array_values(array_filter(
            WorkspaceRole::cases(),
            static fn (WorkspaceRole $role): bool => $role !== WorkspaceRole::Owner,
        ));

        return view('admin.permissions.index', compact('memberships', 'filters', 'editableRoles'));
    }

    public function updateMembershipRole(Request $request, WorkspaceMembership $membership): RedirectResponse
    {
        Gate::authorize('access-admin');
        $validRoles = array_values(array_filter(
            WorkspaceRole::cases(),
            static fn (WorkspaceRole $role): bool => $role !== WorkspaceRole::Owner,
        ));
        $data = $request->validate([
            'role' => ['required', Rule::in(array_map(static fn (WorkspaceRole $role): string => $role->value, $validRoles))],
        ]);

        DB::transaction(function () use ($request, $membership, $data): void {
            $lockedMembership = WorkspaceMembership::query()->whereKey($membership->getKey())->lockForUpdate()->firstOrFail();
            $previousRole = (string) $lockedMembership->getRawOriginal('role');
            if ($previousRole === WorkspaceRole::Owner->value) {
                throw ValidationException::withMessages(['role' => __('admin.owner_role_requires_transfer')]);
            }

            if ($previousRole === $data['role']) {
                return;
            }

            $lockedMembership->update(['role' => $data['role']]);
            WorkspaceActivity::query()->create([
                'workspace_id' => $lockedMembership->workspace_id,
                'actor_user_id' => $request->user()->getKey(),
                'event' => 'membership.admin_role_changed',
                'subject_type' => WorkspaceMembership::class,
                'subject_id' => $lockedMembership->getKey(),
            ]);
            $this->securityLogger->record(
                $request->user(),
                'admin.workspace_membership.role_changed',
                WorkspaceMembership::class,
                (int) $lockedMembership->getKey(),
                (int) $lockedMembership->workspace_id,
                ['previous_role' => $previousRole, 'new_role' => $data['role']],
            );
        });

        return back()->with('status', __('admin.role_updated'));
    }

    public function removeMembership(Request $request, WorkspaceMembership $membership): RedirectResponse
    {
        Gate::authorize('access-admin');
        DB::transaction(function () use ($request, $membership): void {
            $lockedMembership = WorkspaceMembership::query()
                ->with('user')
                ->whereKey($membership->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ((string) $lockedMembership->getRawOriginal('role') === WorkspaceRole::Owner->value) {
                throw ValidationException::withMessages(['membership' => __('admin.owner_membership_protected')]);
            }

            WorkspaceActivity::query()->create([
                'workspace_id' => $lockedMembership->workspace_id,
                'actor_user_id' => $request->user()->getKey(),
                'event' => 'membership.admin_removed',
                'subject_type' => WorkspaceMembership::class,
                'subject_id' => $lockedMembership->getKey(),
            ]);
            $this->securityLogger->record(
                $request->user(),
                'admin.workspace_membership.removed',
                WorkspaceMembership::class,
                (int) $lockedMembership->getKey(),
                (int) $lockedMembership->workspace_id,
                ['removed_role' => (string) $lockedMembership->getRawOriginal('role')],
            );

            if ($lockedMembership->user->current_workspace_id === $lockedMembership->workspace_id) {
                $nextWorkspaceId = $lockedMembership->user->memberships()
                    ->where('id', '!=', $lockedMembership->getKey())
                    ->orderBy('id')
                    ->value('workspace_id');
                $lockedMembership->user->forceFill(['current_workspace_id' => $nextWorkspaceId])->save();
            }

            $lockedMembership->delete();
        });

        return back()->with('status', __('admin.membership_removed'));
    }

    public function bulkUpdateMemberships(Request $request): RedirectResponse
    {
        Gate::authorize('access-admin');
        $validRoles = array_values(array_filter(
            WorkspaceRole::cases(),
            static fn (WorkspaceRole $role): bool => $role !== WorkspaceRole::Owner,
        ));
        $validRoleValues = array_map(static fn (WorkspaceRole $role): string => $role->value, $validRoles);
        $data = $request->validate([
            'action' => ['required', Rule::in(['change_role', 'remove'])],
            'membership_ids' => ['required', 'array', 'min:1', 'max:50'],
            'membership_ids.*' => ['required', 'integer', 'distinct', 'exists:workspace_memberships,id'],
            'role' => ['nullable', 'required_if:action,change_role', Rule::in($validRoleValues)],
        ]);

        DB::transaction(function () use ($request, $data): void {
            $memberships = WorkspaceMembership::query()
                ->with('user')
                ->whereIn('id', $data['membership_ids'])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($memberships->count() !== count($data['membership_ids'])) {
                throw ValidationException::withMessages(['membership_ids' => __('admin.memberships_changed_retry')]);
            }

            foreach ($memberships as $membership) {
                if ((string) $membership->getRawOriginal('role') === WorkspaceRole::Owner->value) {
                    throw ValidationException::withMessages(['membership_ids' => __('admin.owner_bulk_protected')]);
                }
            }

            foreach ($memberships as $membership) {
                if ($data['action'] === 'change_role') {
                    $currentRole = (string) $membership->getRawOriginal('role');
                    if ($currentRole === $data['role']) {
                        continue;
                    }

                    $membership->update(['role' => $data['role']]);
                    WorkspaceActivity::query()->create([
                        'workspace_id' => $membership->workspace_id,
                        'actor_user_id' => $request->user()->getKey(),
                        'event' => 'membership.admin_role_changed',
                        'subject_type' => WorkspaceMembership::class,
                        'subject_id' => $membership->getKey(),
                    ]);
                    $this->securityLogger->record(
                        $request->user(),
                        'admin.workspace_membership.role_changed',
                        WorkspaceMembership::class,
                        (int) $membership->getKey(),
                        (int) $membership->workspace_id,
                        ['previous_role' => $currentRole, 'new_role' => $data['role']],
                    );

                    continue;
                }

                WorkspaceActivity::query()->create([
                    'workspace_id' => $membership->workspace_id,
                    'actor_user_id' => $request->user()->getKey(),
                    'event' => 'membership.admin_removed',
                    'subject_type' => WorkspaceMembership::class,
                    'subject_id' => $membership->getKey(),
                ]);
                $this->securityLogger->record(
                    $request->user(),
                    'admin.workspace_membership.removed',
                    WorkspaceMembership::class,
                    (int) $membership->getKey(),
                    (int) $membership->workspace_id,
                    ['removed_role' => (string) $membership->getRawOriginal('role')],
                );

                if ($membership->user->current_workspace_id === $membership->workspace_id) {
                    $nextWorkspaceId = $membership->user->memberships()
                        ->where('id', '!=', $membership->getKey())
                        ->orderBy('id')
                        ->value('workspace_id');
                    $membership->user->forceFill(['current_workspace_id' => $nextWorkspaceId])->save();
                }

                $membership->delete();
            }
        });

        return back()->with('status', __('admin.bulk_action_complete'));
    }

    public function platform(FeatureFlagManager $featureFlags): View
    {
        $queueConnection = (string) config('queue.default', 'sync');
        $queue = config('queue.connections.'.$queueConnection, []);
        $runtime = [
            'environment' => app()->environment(),
            'debug' => (bool) config('app.debug'),
            'queue_connection' => $queueConnection,
            'queue_driver' => is_array($queue) ? (string) ($queue['driver'] ?? 'unknown') : 'unknown',
            'queue_name' => is_array($queue) ? (string) ($queue['queue'] ?? 'default') : 'default',
            'mail_driver' => (string) config('mail.default', 'unknown'),
            'storage_disk' => (string) config('filesystems.default', 'local'),
            'failed_jobs' => DB::table('failed_jobs')->count(),
        ];
        $credentials = [
            'postmark' => filled(config('services.postmark.key')),
            'resend' => filled(config('services.resend.key')),
            'aws_ses' => filled(config('services.ses.key')) && filled(config('services.ses.secret')),
        ];
        $flags = $featureFlags->all();

        return view('admin.platform', compact('runtime', 'credentials', 'flags'));
    }

    public function updateFeature(Request $request, FeatureFlagManager $featureFlags, string $key): RedirectResponse
    {
        Gate::authorize('access-admin');
        abort_unless($featureFlags->mutable($key), 404);

        $data = $request->validate(['enabled' => ['required', 'boolean']]);
        DB::transaction(function () use ($request, $key, $data): void {
            $flag = PlatformFeatureFlag::query()->where('key', $key)->lockForUpdate()->firstOrFail();
            $previous = (bool) $flag->enabled;
            $enabled = (bool) $data['enabled'];
            if ($previous === $enabled) {
                return;
            }

            $flag->update(['enabled' => $enabled, 'updated_by_user_id' => $request->user()->getKey()]);
            PlatformAdminActivity::query()->create([
                'actor_user_id' => $request->user()->getKey(),
                'event' => 'feature_flag.updated',
                'subject_type' => 'platform_feature_flag',
                'subject_id' => $flag->getKey(),
                'metadata' => ['key' => $key, 'previous' => $previous, 'enabled' => $enabled],
            ]);
            $this->securityLogger->record(
                $request->user(),
                'admin.feature_flag.updated',
                PlatformFeatureFlag::class,
                (int) $flag->getKey(),
                metadata: ['key' => $key, 'previous' => $previous, 'enabled' => $enabled],
            );
        });

        $featureFlags->forget($key);

        return back()->with('status', __('admin.feature_updated'));
    }

    public function failedJobs(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'queue' => ['nullable', 'string', 'max:100'],
        ]);
        $failedJobs = DB::table('failed_jobs')
            ->select(['id', 'uuid', 'connection', 'queue', 'failed_at'])
            ->when(isset($filters['q']) && trim($filters['q']) !== '', function (Builder $query) use ($filters): void {
                $term = str_replace(['%', '_'], ['\\%', '\\_'], trim($filters['q']));
                $query->where('uuid', 'like', '%'.$term.'%');
            })
            ->when(isset($filters['queue']) && trim($filters['queue']) !== '', fn (Builder $query) => $query->where('queue', $filters['queue']))
            ->latest('failed_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.failed-jobs', compact('failedJobs', 'filters'));
    }

    private function activityQuery(): Builder
    {
        $workspaceEvents = DB::table('workspace_activities as activity')
            ->leftJoin('users as actor', 'actor.id', '=', 'activity.actor_user_id')
            ->leftJoin('workspaces as workspace', 'workspace.id', '=', 'activity.workspace_id')
            ->selectRaw("'workspace' as source, activity.id, activity.event, actor.name as actor_name, workspace.name as context_name, activity.created_at");

        $marketplaceEvents = DB::table('marketplace_admin_activities as activity')
            ->leftJoin('users as actor', 'actor.id', '=', 'activity.actor_user_id')
            ->leftJoin('marketplace_products as product', 'product.id', '=', 'activity.product_id')
            ->leftJoin('marketplace_categories as category', 'category.id', '=', 'activity.category_id')
            ->selectRaw("'marketplace' as source, activity.id, activity.event, actor.name as actor_name, COALESCE(product.name, category.name, 'Marketplace') as context_name, activity.created_at");

        $platformEvents = DB::table('platform_admin_activities as activity')
            ->leftJoin('users as actor', 'actor.id', '=', 'activity.actor_user_id')
            ->selectRaw("'platform' as source, activity.id, activity.event, actor.name as actor_name, COALESCE(activity.subject_type, 'Platform') as context_name, activity.created_at");

        return DB::query()->fromSub($workspaceEvents->unionAll($marketplaceEvents)->unionAll($platformEvents), 'platform_activity');
    }
}
