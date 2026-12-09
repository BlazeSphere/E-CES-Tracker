<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Project;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Category::factory()->create(['name' => 'Outreach']);
        Project::factory()->create(['department' => 'SIT', 'project_name' => 'SIT Literacy Drive', 'impact_score' => 4.5]);
        Project::factory()->create(['department' => 'SE', 'project_name' => 'SE Bridge Repair', 'impact_score' => 4.0]);
    }

    public function test_admin_can_open_reports_scoped_to_their_department(): void
    {
        $this->actingAs(User::factory()->admin('SIT')->create())
            ->get(route('reports.index'))
            ->assertOk()
            ->assertViewHas('department', 'SIT')
            ->assertViewHas('stats', fn ($stats) => $stats['totalProjects'] === 1)
            ->assertViewHas('projects', fn ($projects) => $projects->pluck('department')->unique()->all() === ['SIT'])
            ->assertSee('SIT Literacy Drive')
            ->assertDontSee('SE Bridge Repair')
            ->assertSee('SIT Reports');
    }

    public function test_admin_cannot_widen_scope_with_a_department_parameter(): void
    {
        $this->actingAs(User::factory()->admin('SIT')->create())
            ->get(route('reports.index', ['department' => 'SE']))
            ->assertOk()
            ->assertViewHas('department', 'SIT')
            ->assertDontSee('SE Bridge Repair');
    }

    public function test_admin_sees_export_buttons_but_no_department_filter(): void
    {
        $this->actingAs(User::factory()->admin('SIT')->create())
            ->get(route('reports.index'))
            ->assertDontSee('All Departments')
            ->assertSee('Export PDF')
            ->assertSee('Export Excel');
    }

    public function test_admin_can_download_exports(): void
    {
        $admin = User::factory()->admin('SIT')->create();

        $this->actingAs($admin)->get(route('reports.excel'))->assertOk();
        $this->actingAs($admin)->get(route('reports.pdf'))->assertOk();
    }

    public function test_super_admin_sees_every_department(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('reports.index'))
            ->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['totalProjects'] === 2)
            ->assertSee('SIT Literacy Drive')
            ->assertSee('SE Bridge Repair')
            ->assertSee('System Reports')
            ->assertSee('All Departments')
            ->assertSee('Export PDF');
    }

    public function test_super_admin_can_filter_by_department(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('reports.index', ['department' => 'SE']))
            ->assertOk()
            ->assertSee('SE Bridge Repair')
            ->assertDontSee('SIT Literacy Drive');
    }

    public function test_admin_sidebar_links_to_reports(): void
    {
        $this->actingAs(User::factory()->admin('SIT')->create())
            ->get(route('dashboard'))
            ->assertSee(route('reports.index'));
    }

    public function test_school_chart_uses_each_schools_own_color(): void
    {
        Project::factory()->create(['department' => 'NEW']);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('reports.index'))
            ->assertOk()
            ->assertViewHas('distributionData', function ($rows) {
                $colors = $rows->pluck('color', 'label');

                return $colors['SIT'] === '#fb0a74'
                    && $colors['SE'] === '#2563eb'
                    && $colors['NEW'] === School::FALLBACK_COLOR;
            });
    }
}
