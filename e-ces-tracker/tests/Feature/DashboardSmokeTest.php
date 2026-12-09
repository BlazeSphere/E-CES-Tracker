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

    public function test_growth_chart_counts_projects_and_surveys_per_month_this_year(): void
    {
        $this->travelTo(now()->setDate(now()->year, 6, 15));

        Project::factory()->create(['department' => 'SIT', 'created_at' => now()->setDate(now()->year, 2, 10)]);
        Project::factory()->count(2)->create(['department' => 'SIT', 'created_at' => now()->setDate(now()->year, 5, 3)]);
        Project::factory()->create(['department' => 'SE', 'created_at' => now()->setDate(now()->year, 5, 3)]);
        Project::factory()->create(['department' => 'SIT', 'created_at' => now()->subYear()]);

        $response = $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('new Chart(canvas', false);

        $chart = $response->viewData('growthChart');
        $this->assertSame(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'], $chart['labels']);
        $this->assertSame([0, 1, 0, 0, 3, 0], $chart['projects']);
        $this->assertSame([0, 0, 0, 0, 0, 0], $chart['surveys']);
    }

    public function test_inactive_user_is_sent_to_account_locked(): void
    {
        $this->actingAs(User::factory()->admin('SIT')->inactive()->create())
            ->get('/dashboard')
            ->assertRedirect(route('account.locked'));
    }
}
