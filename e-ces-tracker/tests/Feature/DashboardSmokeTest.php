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

    public function test_latest_projects_rows_link_to_details_and_report(): void
    {
        $project = Project::factory()->create(['department' => 'SIT']);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/dashboard')
            ->assertSee(route('projects.index', ['view' => $project->id]), false)
            ->assertSee(route('projects.report', $project), false);
    }

    public function test_view_parameter_opens_the_projects_details_popup(): void
    {
        $project = Project::factory()->create(['department' => 'SIT', 'project_name' => 'Opened From Dashboard']);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('projects.index', ['view' => $project->id]))
            ->assertOk()
            ->assertViewHas('viewProject', fn ($p) => $p?->is($project))
            ->assertSee('x-init="openViewModal(', false);
    }

    public function test_view_parameter_ignores_another_departments_project(): void
    {
        $project = Project::factory()->create(['department' => 'SE']);

        $this->actingAs(User::factory()->admin('SIT')->create())
            ->get(route('projects.index', ['view' => $project->id]))
            ->assertOk()
            ->assertViewHas('viewProject', null)
            ->assertDontSee('x-init="openViewModal(', false);
    }

    public function test_admin_dashboard_buttons_link_somewhere_real(): void
    {
        $project = Project::factory()->create(['department' => 'SIT', 'status' => Project::STATUS_IN_PROGRESS]);

        $this->actingAs(User::factory()->admin('SIT')->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee(route('projects.index', ['create' => 1]), false)
            ->assertSee(route('projects.index', ['view' => $project->id]), false)
            ->assertSee(route('projects.index', ['edit' => $project->id]), false)
            ->assertSee(route('surveys.create'), false)
            ->assertSee('COMING SOON');
    }

    public function test_super_admin_quick_tools_link_to_their_pages(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/dashboard')
            ->assertSee(route('users.index', ['create' => 1]), false)
            ->assertSee(route('surveys.create'), false)
            ->assertSee(route('audit-logs.index'), false)
            ->assertSee(route('reports.index'), false);
    }

    public function test_edit_and_create_parameters_open_their_popups(): void
    {
        $project = Project::factory()->create(['department' => 'SIT']);
        $admin = User::factory()->admin('SIT')->create();

        $this->actingAs($admin)
            ->get(route('projects.index', ['edit' => $project->id]))
            ->assertSee('x-init="openEditModal(', false);

        $this->actingAs($admin)
            ->get(route('projects.index', ['create' => 1]))
            ->assertSee('x-init="isCreateModalOpen = true"', false);
    }

    public function test_create_parameter_opens_the_add_user_popup(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('users.index', ['create' => 1]))
            ->assertOk()
            ->assertSee('showAddUserModal: true', false);
    }

    public function test_admin_dashboard_shows_the_projects_real_person_in_charge(): void
    {
        $admin = User::factory()->admin('SIT')->create(['name' => 'Dashboard Viewer']);
        $lead = User::factory()->admin('SIT')->create(['name' => 'Maria Lead']);
        User::factory()->admin('SIT')->create(['name' => 'Unrelated Colleague']);
        Project::factory()->create(['department' => 'SIT', 'status' => Project::STATUS_IN_PROGRESS, 'user_id' => $lead->id]);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Person in Charge')
            ->assertSee('Maria Lead')
            ->assertDontSee('Unrelated Colleague')
            ->assertDontSee('Attendees/Members');
    }

    public function test_attendance_tracking_is_greyed_out_not_a_dead_link(): void
    {
        $this->actingAs(User::factory()->admin('SIT')->create())->get('/dashboard')
            ->assertOk()
            ->assertSee('title="Attendance (coming soon)"', false)
            ->assertSee('aria-disabled="true"', false)
            ->assertDontSee('href="#" title="Attendance Tracking"', false);
    }

    public function test_footer_has_no_dead_links_on_login_or_dashboard(): void
    {
        $pages = [
            $this->get('/login'),
            $this->actingAs(User::factory()->admin('SIT')->create())->get('/dashboard'),
        ];

        foreach ($pages as $page) {
            $page->assertOk()
                ->assertDontSee('href="#"', false)
                ->assertSee('title="LMS (coming soon)"', false)
                ->assertSee('title="Facebook (coming soon)"', false)
                ->assertSee('DWCC WEBSITE')
                ->assertDontSee('DCWW');
        }
    }

    public function test_support_center_is_greyed_out_for_both_roles(): void
    {
        foreach ([User::factory()->superAdmin()->create(), User::factory()->admin('SIT')->create()] as $user) {
            $this->actingAs($user)->get('/dashboard')
                ->assertOk()
                ->assertSee('title="Support (coming soon)"', false)
                ->assertDontSee('href="#" title="Support Center"', false);
        }
    }

    public function test_super_admin_sidebar_links_to_surveys(): void
    {
        // Sidebar links carry their label as the title attribute.
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('surveys.index'))
            ->assertOk()
            ->assertSee('title="Surveys"', false)
            ->assertSee(route('surveys.index'));
    }
}
