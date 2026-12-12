<?php

use App\Models\PlatformSecurityEvent;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Admin\PlatformSecurityLogger;

test('administrative security events are searchable by allowlisted administrators only', function () {
    $administrator = User::factory()->create(['name' => 'Security Operator']);
    $workspace = Workspace::factory()->create(['name' => 'North Design Team']);
    config(['admin.platform_emails' => [strtolower($administrator->email)]]);
    $event = app(PlatformSecurityLogger::class)->record(
        $administrator,
        'admin.workspace_membership.role_changed',
        'App\\Models\\WorkspaceMembership',
        17,
        (int) $workspace->getKey(),
        ['previous_role' => 'designer', 'new_role' => 'developer'],
    );

    $this->actingAs($administrator)
        ->get(route('admin.security-events.index', ['q' => 'North Design Team']))
        ->assertOk()
        ->assertSee('Workspace Membership Role Changed')
        ->assertSee('Security Operator')
        ->assertSee('North Design Team')
        ->assertSee('previous_role')
        ->assertSee('developer');

    $ordinaryUser = User::factory()->create();
    $this->actingAs($ordinaryUser)->get(route('admin.security-events.index'))->assertForbidden();

    expect(fn () => $event->update(['metadata' => ['new_role' => 'owner']]))->toThrow(LogicException::class)
        ->and(fn () => $event->delete())->toThrow(LogicException::class)
        ->and(PlatformSecurityEvent::query()->sole()->metadata['new_role'])->toBe('developer');
});

test('security event metadata rejects keys that commonly contain secrets or private content', function () {
    $administrator = User::factory()->create();

    expect(fn () => app(PlatformSecurityLogger::class)->record(
        $administrator,
        'admin.invalid.example',
        metadata: ['password' => 'do-not-store'],
    ))->toThrow(InvalidArgumentException::class)
        ->and(PlatformSecurityEvent::query()->count())->toBe(0);
});
