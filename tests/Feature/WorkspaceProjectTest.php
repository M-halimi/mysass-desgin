<?php

use App\Actions\Workspaces\CreatePersonalWorkspace;
use App\Actions\Workspaces\CreateWorkspace;
use App\Actions\Workspaces\DeleteUserAccount;
use App\Enums\ProjectStatus;
use App\Enums\WorkspaceRole;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

test('a user can create and switch between workspaces', function () {
    $user = User::factory()->create();
    $personal = app(CreatePersonalWorkspace::class)->handle($user);
    $team = app(CreateWorkspace::class)->handle($user, 'FORMIQ Product Team');

    expect($user->fresh()->current_workspace_id)->toBe($team->getKey())
        ->and($team->roleFor($user))->toBe(WorkspaceRole::Owner);

    $this->actingAs($user)
        ->get(route('team.index'))
        ->assertOk()
        ->assertSee('Workspace members');
    $this->get(route('projects.create'))->assertOk()->assertSee('This form does not visit the site');
    $this->get(route('workspaces.create'))->assertOk()->assertSee('Create a team workspace');

    $this->actingAs($user)
        ->post(route('workspaces.switch'), ['workspace_id' => $personal->getKey()])
        ->assertRedirect(route('dashboard'));

    expect($user->fresh()->current_workspace_id)->toBe($personal->getKey());
});

test('workspace invitations store only a token hash and can be accepted by the invited account', function () {
    $owner = User::factory()->create();
    $workspace = app(CreatePersonalWorkspace::class)->handle($owner);
    $email = 'invite-'.Str::uuid().'@example.test';

    $this->actingAs($owner)
        ->post(route('team.invitations.store'), [
            'email' => $email,
            'role' => WorkspaceRole::Designer->value,
        ])
        ->assertRedirect(route('team.index'));

    $inviteUrl = session('invitation_url');
    expect($inviteUrl)->toBeString();
    preg_match('/\/invitations\/([A-Za-z0-9]{64})$/', $inviteUrl, $matches);
    $token = $matches[1] ?? null;
    expect($token)->toBeString();

    $invitation = $workspace->invitations()->where('email', $email)->firstOrFail();
    expect($invitation->token_hash)->toBe(hash('sha256', $token))
        ->and($invitation->token_hash)->not->toBe($token);

    $invitee = User::factory()->create(['email' => $email]);
    app(CreatePersonalWorkspace::class)->handle($invitee);

    $this->actingAs($invitee)
        ->get(route('invitations.show', ['token' => $token]))
        ->assertOk()
        ->assertSee($workspace->name);

    $this->post(route('invitations.accept', ['token' => $token]))
        ->assertRedirect(route('dashboard'));

    $this->assertDatabaseHas('workspace_memberships', [
        'workspace_id' => $workspace->getKey(),
        'user_id' => $invitee->getKey(),
        'role' => WorkspaceRole::Designer->value,
    ]);
    $this->assertNotNull($invitation->fresh()->accepted_at);
    expect($invitee->fresh()->current_workspace_id)->toBe($workspace->getKey());
});

test('projects and page URLs are saved only within the active workspace', function () {
    $owner = User::factory()->create();
    $workspace = app(CreatePersonalWorkspace::class)->handle($owner);

    $response = $this->actingAs($owner)->post(route('projects.store'), [
        'name' => 'Public site',
        'url' => 'HTTPS://Example.COM:443/about/',
        'label' => 'About page',
    ]);

    $response->assertRedirect();
    $response->assertSessionHasNoErrors();
    $project = Project::query()->where('workspace_id', $workspace->getKey())->firstOrFail();

    $response->assertRedirect(route('projects.show', $project))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('project_pages', [
        'workspace_id' => $workspace->getKey(),
        'project_id' => $project->getKey(),
        'url' => 'https://example.com/about/',
        'label' => 'About page',
        'url_hash' => hash('sha256', 'https://example.com/about/'),
    ]);

    $this->get(route('projects.show', $project))
        ->assertOk()
        ->assertSee('No site has been visited or scanned.')
        ->assertSee('https://example.com/about/');

    $this->post(route('projects.pages.store', $project), [
        'url' => 'https://example.com/contact',
        'label' => 'Contact',
    ])->assertRedirect(route('projects.show', $project));

    $newPage = $project->pages()->where('url', 'https://example.com/contact')->firstOrFail();
    $this->delete(route('projects.pages.destroy', [$project, $newPage]))
        ->assertRedirect(route('projects.show', $project));
});

test('projects can be renamed, archived, restored, and deleted by workspace owners', function () {
    $owner = User::factory()->create();
    $workspace = app(CreatePersonalWorkspace::class)->handle($owner);
    $project = $workspace->projects()->create([
        'created_by_user_id' => $owner->getKey(),
        'name' => 'Draft project',
        'status' => ProjectStatus::Active,
    ]);

    $this->actingAs($owner)
        ->put(route('projects.update', $project), ['name' => 'Updated project'])
        ->assertRedirect(route('projects.show', $project));

    $this->post(route('projects.archive', $project))
        ->assertRedirect(route('projects.index'));
    $this->get(route('projects.index', ['status' => 'archived']))
        ->assertOk()
        ->assertSee('Updated project');

    $this->post(route('projects.restore', $project))
        ->assertRedirect(route('projects.index'));
    $this->delete(route('projects.destroy', $project))
        ->assertRedirect(route('projects.index'));

    $this->assertSoftDeleted('projects', ['id' => $project->getKey()]);
});

test('project registration rejects credentialed and private address URLs without creating a project', function () {
    $owner = User::factory()->create();
    app(CreatePersonalWorkspace::class)->handle($owner);
    $this->actingAs($owner);

    foreach ([
        'https://user:secret@example.com/private',
        'http://127.0.0.1/admin',
        'http://localhost/',
        'https://example.com:0/',
        'https://example.com:65536/',
        'javascript:alert(1)',
    ] as $url) {
        $this->post(route('projects.store'), [
            'name' => 'Rejected project',
            'url' => $url,
        ])->assertSessionHasErrors('url');
    }

    $this->assertDatabaseMissing('projects', ['name' => 'Rejected project']);
});

test('project policies prevent cross-workspace reads and viewer writes', function () {
    $owner = User::factory()->create();
    $workspace = app(CreatePersonalWorkspace::class)->handle($owner);
    $project = $workspace->projects()->create([
        'created_by_user_id' => $owner->getKey(),
        'name' => 'Private project',
        'status' => ProjectStatus::Active,
    ]);

    $otherUser = User::factory()->create();
    $otherWorkspace = app(CreatePersonalWorkspace::class)->handle($otherUser);

    $this->actingAs($otherUser)
        ->get(route('projects.show', $project))
        ->assertNotFound();

    $viewer = User::factory()->create();
    $viewerWorkspace = app(CreatePersonalWorkspace::class)->handle($viewer);
    $workspace->memberships()->create([
        'user_id' => $viewer->getKey(),
        'role' => WorkspaceRole::ClientViewer,
        'joined_at' => now(),
    ]);
    $viewer->forceFill(['current_workspace_id' => $workspace->getKey()])->save();

    $this->actingAs($viewer)
        ->get(route('projects.show', $project))
        ->assertOk();

    $this->post(route('projects.store'), [
        'name' => 'Viewer attempt',
        'url' => 'https://example.com',
    ])->assertForbidden();

    expect($otherWorkspace->getKey())->not->toBe($workspace->getKey());
});

test('users can persist only supported locale and theme preferences', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patchJson(route('preferences.update'), [
            'locale' => 'ar',
            'theme' => 'dark',
        ])
        ->assertOk()
        ->assertJson(['locale' => 'ar', 'theme' => 'dark']);

    expect($user->fresh()->locale)->toBe('ar')
        ->and($user->fresh()->theme)->toBe('dark');

    $this->patchJson(route('preferences.update'), [
        'locale' => 'xx',
        'theme' => 'system',
    ])->assertUnprocessable();
});

test('a workspace administrator cannot grant an owner or administrator role', function () {
    $owner = User::factory()->create();
    $workspace = app(CreatePersonalWorkspace::class)->handle($owner);
    $admin = User::factory()->create();
    app(CreatePersonalWorkspace::class)->handle($admin);
    $workspace->memberships()->create([
        'user_id' => $admin->getKey(),
        'role' => WorkspaceRole::Administrator,
        'joined_at' => now(),
    ]);
    $admin->forceFill(['current_workspace_id' => $workspace->getKey()])->save();

    $this->actingAs($admin)
        ->post(route('team.invitations.store'), [
            'email' => 'new-admin-'.Str::uuid().'@example.test',
            'role' => WorkspaceRole::Administrator->value,
        ])
        ->assertSessionHasErrors('role');

    $this->assertDatabaseCount('workspace_invitations', 0);
});

test('ownership transfer preserves a shared workspace when the former owner deletes their account', function () {
    $owner = User::factory()->create();
    $workspace = app(CreatePersonalWorkspace::class)->handle($owner);
    $member = User::factory()->create();
    app(CreatePersonalWorkspace::class)->handle($member);
    $membership = $workspace->memberships()->create([
        'user_id' => $member->getKey(),
        'role' => WorkspaceRole::Designer,
        'joined_at' => now(),
    ]);

    $this->actingAs($owner)
        ->post(route('team.members.transfer-ownership', $membership))
        ->assertRedirect(route('team.index'));

    expect($workspace->roleFor($member))->toBe(WorkspaceRole::Owner)
        ->and($workspace->roleFor($owner))->toBe(WorkspaceRole::Administrator);

    app(DeleteUserAccount::class)->handle($owner);

    $this->assertDatabaseMissing('users', ['id' => $owner->getKey()]);
    $this->assertDatabaseHas('workspaces', ['id' => $workspace->getKey()]);
    $this->assertDatabaseHas('workspace_memberships', [
        'workspace_id' => $workspace->getKey(),
        'user_id' => $member->getKey(),
        'role' => WorkspaceRole::Owner->value,
    ]);
});

test('an owner cannot delete their account while a shared workspace has no replacement owner', function () {
    $owner = User::factory()->create();
    $workspace = app(CreatePersonalWorkspace::class)->handle($owner);
    $member = User::factory()->create();
    app(CreatePersonalWorkspace::class)->handle($member);
    $workspace->memberships()->create([
        'user_id' => $member->getKey(),
        'role' => WorkspaceRole::Designer,
        'joined_at' => now(),
    ]);

    try {
        app(DeleteUserAccount::class)->handle($owner);
        $this->fail('Expected shared-workspace ownership to block account deletion.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('account');
    }

    $this->assertDatabaseHas('users', ['id' => $owner->getKey()]);
    $this->assertDatabaseHas('workspaces', ['id' => $workspace->getKey()]);
});

test('deleting an account removes its solo workspace and user row', function () {
    $user = User::factory()->create();
    $workspace = app(CreatePersonalWorkspace::class)->handle($user);

    app(DeleteUserAccount::class)->handle($user);

    $this->assertDatabaseMissing('workspace_memberships', ['user_id' => $user->getKey()]);
    $this->assertDatabaseMissing('workspaces', ['id' => $workspace->getKey()]);
    $this->assertDatabaseMissing('users', ['id' => $user->getKey()]);
});
