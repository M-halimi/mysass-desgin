<?php

use App\Models\MarketplaceAdminActivity;
use App\Models\PlatformSecurityEvent;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceActivity;
use App\Models\WorkspaceMembership;

function configurePlatformAdmin(User $user): void
{
    config(['admin.platform_emails' => [strtolower($user->email)]]);
}

test('the control center and its subpages require a configured verified administrator', function () {
    $user = User::factory()->create();
    config(['admin.platform_emails' => []]);

    $this->actingAs($user)->get(route('admin.index'))->assertForbidden();
    config(['admin.platform_emails' => [strtolower($user->email)]]);

    $this->actingAs($user)->get(route('admin.index'))->assertOk();
    $this->get(route('admin.activity'))->assertOk();
    $this->get(route('admin.security-events.index'))->assertOk();
    $this->get(route('admin.users.index'))->assertOk();
    $this->get(route('admin.workspaces.index'))->assertOk();
    $this->get(route('admin.platform'))->assertOk();
    $this->get(route('admin.failed-jobs.index'))->assertOk();

    $unverified = User::factory()->unverified()->create();
    config(['admin.platform_emails' => [strtolower($unverified->email)]]);
    $this->actingAs($unverified)->get(route('admin.index'))->assertRedirect(route('verification.notice'));
});

test('overview displays exact counts from current database records', function () {
    $administrator = User::factory()->create();
    configurePlatformAdmin($administrator);
    User::factory()->create();
    $workspace = Workspace::factory()->create();
    WorkspaceActivity::query()->create([
        'workspace_id' => $workspace->getKey(),
        'actor_user_id' => $administrator->getKey(),
        'event' => 'workspace.created',
    ]);
    MarketplaceAdminActivity::query()->create([
        'actor_user_id' => $administrator->getKey(),
        'event' => 'product.created',
        'metadata' => ['slug' => 'actual-record'],
    ]);

    $this->actingAs($administrator)
        ->get(route('admin.index'))
        ->assertOk()
        ->assertSee('data-stat="users">2', false)
        ->assertSee('data-stat="workspaces">1', false)
        ->assertSee('data-stat="workspace_events">1', false)
        ->assertSee('data-stat="marketplace_events">1', false)
        ->assertSee('No estimated revenue or synthetic activity is shown.');
});

test('activity page combines persisted sources and supports source and search filters', function () {
    $administrator = User::factory()->create(['name' => 'Platform Operator']);
    configurePlatformAdmin($administrator);
    $workspace = Workspace::factory()->create(['name' => 'North Studio']);
    WorkspaceActivity::query()->create([
        'workspace_id' => $workspace->getKey(),
        'actor_user_id' => $administrator->getKey(),
        'event' => 'project.created',
    ]);
    MarketplaceAdminActivity::query()->create([
        'actor_user_id' => $administrator->getKey(),
        'event' => 'category.updated',
    ]);

    $this->actingAs($administrator)
        ->get(route('admin.activity'))
        ->assertOk()
        ->assertSee('Project Created')
        ->assertSee('Category Updated')
        ->assertSee('North Studio');

    $this->get(route('admin.activity', ['source' => 'workspace', 'q' => 'North']))
        ->assertOk()
        ->assertSee('Project Created')
        ->assertDontSee('Category Updated');

    $this->get(route('admin.activity', ['source' => 'invalid']))->assertSessionHasErrors('source');
});

test('users and workspaces can be searched and inspected with their real memberships', function () {
    $administrator = User::factory()->create();
    configurePlatformAdmin($administrator);
    $member = User::factory()->create(['name' => 'Amina Designer', 'email' => 'amina@example.test']);
    $workspace = Workspace::factory()->create(['name' => 'Amina Workspace', 'slug' => 'amina-workspace']);
    WorkspaceMembership::query()->create([
        'workspace_id' => $workspace->getKey(),
        'user_id' => $member->getKey(),
        'role' => 'designer',
        'joined_at' => now(),
    ]);

    $this->actingAs($administrator)
        ->get(route('admin.users.index', ['q' => 'amina@example.test']))
        ->assertOk()
        ->assertSee('Amina Designer');

    $this->get(route('admin.users.show', $member))
        ->assertOk()
        ->assertSee('Amina Workspace')
        ->assertSee('Designer');

    $this->get(route('admin.workspaces.index', ['q' => 'amina-workspace']))
        ->assertOk()
        ->assertSee('Amina Workspace');

    $this->get(route('admin.workspaces.show', $workspace))
        ->assertOk()
        ->assertSee('Amina Designer')
        ->assertSee('Workspace members');
});

test('admin can update and remove member roles while preserving workspace owners and logging actions', function () {
    $administrator = User::factory()->create();
    configurePlatformAdmin($administrator);
    $workspace = Workspace::factory()->create();
    $owner = User::factory()->create();
    $member = User::factory()->create(['current_workspace_id' => $workspace->getKey()]);
    $ownerMembership = WorkspaceMembership::query()->create([
        'workspace_id' => $workspace->getKey(),
        'user_id' => $owner->getKey(),
        'role' => 'owner',
        'joined_at' => now(),
    ]);
    $membership = WorkspaceMembership::query()->create([
        'workspace_id' => $workspace->getKey(),
        'user_id' => $member->getKey(),
        'role' => 'designer',
        'joined_at' => now(),
    ]);

    $this->actingAs($administrator)
        ->patch(route('admin.permissions.members.update', $membership), ['role' => 'developer'])
        ->assertRedirect();
    expect($membership->refresh()->role->value)->toBe('developer')
        ->and(WorkspaceActivity::query()->where('event', 'membership.admin_role_changed')->count())->toBe(1)
        ->and(PlatformSecurityEvent::query()->where('event', 'admin.workspace_membership.role_changed')->sole()->metadata)->toBe([
            'previous_role' => 'designer',
            'new_role' => 'developer',
        ]);
    $this->get(route('admin.index'))->assertOk()->assertSee('data-stat="security_events">1', false);

    $this->patch(route('admin.permissions.members.update', $membership), ['role' => 'owner'])
        ->assertSessionHasErrors('role');

    $this->delete(route('admin.permissions.members.destroy', $membership))->assertRedirect();
    expect(WorkspaceMembership::query()->whereKey($membership->getKey())->exists())->toBeFalse()
        ->and($member->refresh()->current_workspace_id)->toBeNull()
        ->and(WorkspaceActivity::query()->where('event', 'membership.admin_removed')->count())->toBe(1)
        ->and(PlatformSecurityEvent::query()->where('event', 'admin.workspace_membership.removed')->sole()->metadata)->toBe(['removed_role' => 'developer']);

    $this->patch(route('admin.permissions.members.update', $ownerMembership), ['role' => 'administrator'])
        ->assertSessionHasErrors('role');
    $this->delete(route('admin.permissions.members.destroy', $ownerMembership))
        ->assertSessionHasErrors('membership');
    expect($ownerMembership->refresh()->role->value)->toBe('owner');
});

test('permissions page filters existing role assignments and is unavailable to ordinary users', function () {
    $administrator = User::factory()->create();
    configurePlatformAdmin($administrator);
    $workspace = Workspace::factory()->create(['name' => 'Security Review']);
    $member = User::factory()->create(['name' => 'Review Designer']);
    $membership = WorkspaceMembership::query()->create([
        'workspace_id' => $workspace->getKey(),
        'user_id' => $member->getKey(),
        'role' => 'designer',
        'joined_at' => now(),
    ]);

    $this->actingAs($administrator)
        ->get(route('admin.permissions.index', ['role' => 'designer', 'q' => 'Security']))
        ->assertOk()
        ->assertSee('Review Designer')
        ->assertSee('Security Review');

    $ordinaryUser = User::factory()->create();
    $this->actingAs($ordinaryUser)
        ->patch(route('admin.permissions.members.update', $membership), ['role' => 'administrator'])
        ->assertForbidden();
    expect($membership->refresh()->role->value)->toBe('designer');
});

test('bulk permission actions cap selections, roll back owner-containing batches, and repair workspace pointers', function () {
    $administrator = User::factory()->create();
    configurePlatformAdmin($administrator);
    $workspace = Workspace::factory()->create();
    $owner = User::factory()->create();
    $firstMember = User::factory()->create(['current_workspace_id' => $workspace->getKey()]);
    $secondMember = User::factory()->create(['current_workspace_id' => $workspace->getKey()]);
    $ownerMembership = WorkspaceMembership::query()->create([
        'workspace_id' => $workspace->getKey(),
        'user_id' => $owner->getKey(),
        'role' => 'owner',
        'joined_at' => now(),
    ]);
    $firstMembership = WorkspaceMembership::query()->create([
        'workspace_id' => $workspace->getKey(),
        'user_id' => $firstMember->getKey(),
        'role' => 'designer',
        'joined_at' => now(),
    ]);
    $secondMembership = WorkspaceMembership::query()->create([
        'workspace_id' => $workspace->getKey(),
        'user_id' => $secondMember->getKey(),
        'role' => 'designer',
        'joined_at' => now(),
    ]);

    $this->actingAs($administrator)
        ->post(route('admin.permissions.members.bulk'), [
            'action' => 'remove',
            'membership_ids' => [$ownerMembership->getKey(), $firstMembership->getKey()],
        ])
        ->assertSessionHasErrors('membership_ids');
    expect(WorkspaceMembership::query()->whereKey($firstMembership->getKey())->exists())->toBeTrue()
        ->and(WorkspaceActivity::query()->count())->toBe(0);

    $this->post(route('admin.permissions.members.bulk'), [
        'action' => 'change_role',
        'role' => 'developer',
        'membership_ids' => [$firstMembership->getKey(), $secondMembership->getKey()],
    ])->assertRedirect();
    expect($firstMembership->refresh()->role->value)->toBe('developer')
        ->and($secondMembership->refresh()->role->value)->toBe('developer')
        ->and(WorkspaceActivity::query()->where('event', 'membership.admin_role_changed')->count())->toBe(2)
        ->and(PlatformSecurityEvent::query()->where('event', 'admin.workspace_membership.role_changed')->count())->toBe(2);

    $this->post(route('admin.permissions.members.bulk'), [
        'action' => 'remove',
        'membership_ids' => [$firstMembership->getKey(), $secondMembership->getKey()],
    ])->assertRedirect();
    expect(WorkspaceMembership::query()->whereIn('id', [$firstMembership->getKey(), $secondMembership->getKey()])->count())->toBe(0)
        ->and($firstMember->refresh()->current_workspace_id)->toBeNull()
        ->and($secondMember->refresh()->current_workspace_id)->toBeNull()
        ->and(WorkspaceActivity::query()->where('event', 'membership.admin_removed')->count())->toBe(2)
        ->and(PlatformSecurityEvent::query()->where('event', 'admin.workspace_membership.removed')->count())->toBe(2);

    $tooManyIds = range(1, 51);
    $this->post(route('admin.permissions.members.bulk'), ['action' => 'remove', 'membership_ids' => $tooManyIds])
        ->assertSessionHasErrors('membership_ids');
    expect(WorkspaceMembership::query()->whereKey($ownerMembership->getKey())->exists())->toBeTrue();
});

test('admin views preserve locale direction for Arabic users', function () {
    $administrator = User::factory()->create(['locale' => 'ar']);
    configurePlatformAdmin($administrator);

    $this->actingAs($administrator)
        ->get(route('admin.index'))
        ->assertOk()
        ->assertSee('lang="ar"', false)
        ->assertSee('dir="rtl"', false)
        ->assertSee('مركز إدارة المنصة');
});
