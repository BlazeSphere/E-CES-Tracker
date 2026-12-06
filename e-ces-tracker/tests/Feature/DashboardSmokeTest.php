<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_super_admin_sees_global_dashboard(): void
    {
        Project::factory()->create(['department' => 'SIT']);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertViewIs('dashboard');
    }

    public function test_admin_sees_department_dashboard(): void
    {
        Project::factory()->create(['department' => 'SIT']);

        $this->actingAs(User::factory()->admin('SIT')->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertViewIs('admin.dashboard');
    }

    public function test_inactive_user_is_sent_to_account_locked(): void
    {
        $this->actingAs(User::factory()->admin('SIT')->inactive()->create())
            ->get('/dashboard')
            ->assertRedirect(route('account.locked'));
    }
}
