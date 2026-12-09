<?php

namespace Tests\Feature;

use App\Models\Survey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompletedSurveysStatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The creator is from SE, but these surveys belong to SIT: the survey's own department must win.
        $seCreator = User::factory()->admin('SE')->create();

        $this->survey('SIT', 'closed', $seCreator);
        $this->survey('SIT', 'closed', $seCreator);
        $this->survey('SIT', 'active', $seCreator);
        $this->survey('SIT', 'draft', $seCreator);
        $this->survey('SE', 'closed', $seCreator);
    }

    private function survey(string $department, string $status, User $creator): void
    {
        Survey::create([
            'title' => "{$department} {$status} survey",
            'status' => $status,
            'department' => $department,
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
}
