<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompletedSurveysStatTest extends TestCase
{
    use RefreshDatabase;

    private Project $sitHealth;

    private Project $sitOldEducation;

    private Project $seHealth;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sitHealth = Project::factory()->create(['department' => 'SIT', 'category' => 'Health']);
        $this->sitOldEducation = Project::factory()->create(['department' => 'SIT', 'category' => 'Educational', 'created_at' => now()->subYears(2)]);
        $this->seHealth = Project::factory()->create(['department' => 'SE', 'category' => 'Health']);

        // The creator is from SE, but these surveys belong to SIT projects: the project decides.
        $seCreator = User::factory()->admin('SE')->create();

        $this->survey($this->sitHealth, 'closed', $seCreator);
        $this->survey($this->sitOldEducation, 'closed', $seCreator);
        $this->survey($this->sitHealth, 'active', $seCreator);
        $this->survey($this->sitHealth, 'draft', $seCreator);
        $this->survey($this->seHealth, 'closed', $seCreator);
    }

    private function survey(Project $project, string $status, User $creator): void
    {
        Survey::create([
            'project_id' => $project->id,
            'title' => "{$project->department} {$status} survey",
            'status' => $status,
            'department' => $project->department,
            'created_by' => $creator->id,
            'form_data' => json_encode([]),
        ]);
    }

    private function completedSurveys(User $user, array $query = []): int
    {
        return $this->actingAs($user)
            ->get(route('reports.index', $query))
            ->assertOk()
            ->viewData('stats')['completedSurveys'];
    }

    public function test_admin_counts_only_closed_surveys_of_their_department(): void
    {
        $this->assertSame(2, $this->completedSurveys(User::factory()->admin('SIT')->create()));
        $this->assertSame(1, $this->completedSurveys(User::factory()->admin('SE')->create()));
    }

    public function test_super_admin_counts_all_closed_surveys(): void
    {
        $this->assertSame(3, $this->completedSurveys(User::factory()->superAdmin()->create()));
    }

    public function test_super_admin_department_filter_applies(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->assertSame(2, $this->completedSurveys($superAdmin, ['department' => 'SIT']));
        $this->assertSame(3, $this->completedSurveys($superAdmin, ['department' => 'All Departments']));
    }

    public function test_category_filter_applies(): void
    {
        $admin = User::factory()->admin('SIT')->create();

        $this->assertSame(1, $this->completedSurveys($admin, ['category' => 'Health']));
        $this->assertSame(1, $this->completedSurveys($admin, ['category' => 'Educational']));
        $this->assertSame(2, $this->completedSurveys($admin, ['category' => 'All Projects']));
    }

    public function test_date_range_filter_applies(): void
    {
        // The old project's survey drops out, the same way the old project leaves "Total Projects".
        $this->assertSame(1, $this->completedSurveys(User::factory()->admin('SIT')->create(), ['date_range' => 'Current Year']));
    }

    public function test_archived_projects_surveys_count_only_when_included(): void
    {
        $this->sitHealth->delete();
        $admin = User::factory()->admin('SIT')->create();

        $this->assertSame(1, $this->completedSurveys($admin));
        $this->assertSame(2, $this->completedSurveys($admin, ['include_archived' => 1]));
    }
}
