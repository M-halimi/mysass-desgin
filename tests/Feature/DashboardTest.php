<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee($user->fresh()->currentWorkspace->name)
            ->assertSee('Keep project references together.')
            ->assertSee('No scan will run.')
            ->assertSee('data-i18n="workspaceStartTitle"', false)
            ->assertSee('data-i18n="noWorkspaceProjects"', false)
            ->assertSee('Recent projects')
            ->assertSee('No projects yet')
            ->assertSee('No scan will run');
    }
}
