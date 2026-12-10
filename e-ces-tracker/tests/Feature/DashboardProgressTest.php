<?php

namespace Tests\Feature;

use App\Models\AdoptedCommunity;
use App\Models\Project;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardProgressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(now()->year, 6, 15));
    }

    private function survey(Project $project, array $attributes = []): Survey
    {
        $survey = new Survey;
        // forceFill: created_at and the cached stats are not mass-assignable.
        $survey->forceFill($attributes + [
            'project_id' => $project->id, 'title' => 'S', 'department' => $project->department,
            'status' => 'active', 'form_data' => '[]', 'created_by' => $project->user_id,
        ])->save();

        return $survey;
    }

    public function test_new_this_month_counts_only_this_months_additions(): void
    {
        $lastMonth = now()->subMonth();
        Project::factory()->create(['status' => Project::STATUS_IN_PROGRESS, 'volunteers_count' => 10, 'created_at' => $lastMonth]);
        $new = Project::factory()->create(['status' => Project::STATUS_IN_PROGRESS, 'volunteers_count' => 4]);
        Project::factory()->create(['status' => Project::STATUS_PLANNED, 'volunteers_count' => 1]);
        $this->survey($new);
        $this->survey($new, ['created_at' => $lastMonth]);

        $this->actingAs(User::factory()->superAdmin()->create())->get('/dashboard')
            ->assertViewHas('activeProjectsCount', 2)
            ->assertViewHas('activeProjectsNew', 1)
            ->assertViewHas('surveysCount', 2)
            ->assertViewHas('surveysNew', 1);
    }

    public function test_respondents_count_this_months_responses_to_visible_surveys(): void
    {
        $sit = $this->survey(Project::factory()->create());
        $se = $this->survey(Project::factory()->create(['department' => 'SE']));
        $sit->responses()->make()->forceFill(['created_at' => now()->subMonth()])->save();
        $sit->responses()->create();
        $se->responses()->create();

        $this->actingAs(User::factory()->admin('SIT')->create())->get('/dashboard')
            ->assertViewHas('respondentsCount', 2)
            ->assertViewHas('respondentsNew', 1);

        $this->actingAs(User::factory()->superAdmin()->create())->get('/dashboard')
            ->assertViewHas('respondentsCount', 3)
            ->assertViewHas('respondentsNew', 2);
    }

    public function test_admin_communities_reached_this_month(): void
    {
        [$old, $new] = collect(['A', 'B'])->map(fn ($code) => AdoptedCommunity::create(['name' => $code, 'code' => $code, 'address' => 'Calapan City']))->all();
        Project::factory()->create(['adopted_community_id' => $old->id, 'created_at' => now()->subMonth()]);
        Project::factory()->create(['adopted_community_id' => $old->id]);
        Project::factory()->create(['adopted_community_id' => $new->id]);

        $this->actingAs(User::factory()->admin('SIT')->create())->get('/dashboard')
            ->assertViewHas('communitiesCount', 2)
            ->assertViewHas('communitiesNew', 1);
    }

    public function test_charts_use_real_data_scoped_to_the_admins_school(): void
    {
        Project::factory()->create(['status' => Project::STATUS_COMPLETED, 'completion_percentage' => 100, 'category' => 'Health', 'start_date' => now()->setDate(now()->year, 3, 1), 'beneficiaries_count' => 40, 'volunteers_count' => 5]);
        Project::factory()->create(['status' => Project::STATUS_IN_PROGRESS, 'completion_percentage' => 40, 'category' => 'Health']);
        Project::factory()->create(['status' => Project::STATUS_PLANNED, 'completion_percentage' => 0, 'category' => 'Outreach']);
        $se = Project::factory()->create(['department' => 'SE', 'status' => Project::STATUS_COMPLETED, 'completion_percentage' => 100]);
        $sit = Project::first();
        $this->survey($sit, ['respondents_count' => 3, 'satisfaction_score' => 4]);
        $this->survey($sit, ['respondents_count' => 1, 'satisfaction_score' => 2]);
        $this->survey($se, ['respondents_count' => 9, 'satisfaction_score' => 1]);

        $charts = $this->actingAs(User::factory()->admin('SIT')->create())->get('/dashboard')->viewData('charts');

        $this->assertSame([1, 1, 1], $charts['status']['counts']);
        $this->assertSame('category', $charts['progress']['by']);
        $this->assertSame(['Outreach', 'Health'], $charts['progress']['labels']);
        $this->assertEquals([0, 70], $charts['progress']['averages']);
        $this->assertEquals(3.5, $charts['responses']['satisfaction']); // (3×4 + 1×2) / 4, SE survey left out
        $this->assertSame(40, $charts['reach']['beneficiaries'][2]);
        $this->assertCount(12, $charts['reach']['labels']);
    }

    public function test_ces_office_sees_progress_by_school(): void
    {
        Project::factory()->create(['department' => 'SIT', 'completion_percentage' => 80]);
        Project::factory()->create(['department' => 'SE', 'completion_percentage' => 20]);

        $charts = $this->actingAs(User::factory()->cesStaff()->create())->get('/dashboard')->assertSee('Progress by School')->viewData('charts');

        $this->assertSame(['SE', 'SIT'], $charts['progress']['labels']);
        $this->assertNotNull($charts['progress']['colors']);
    }

    public function test_dashboard_has_no_hard_coded_trends(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())->get('/dashboard')
            ->assertDontSee('+5%')
            ->assertSee('No change this month');
    }
}
