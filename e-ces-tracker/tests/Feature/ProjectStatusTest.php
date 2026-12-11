<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Project;
use App\Models\SchoolTerm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectStatusTest extends TestCase
{
    use RefreshDatabase;

    private function oneOfEachStatus(): void
    {
        foreach (Project::STATUSES as $status) {
            Project::factory()->create(['department' => 'SIT', 'status' => $status]);
        }
    }

    public function test_dashboard_counts_in_progress_projects_as_active(): void
    {
        $this->oneOfEachStatus();

        $this->actingAs(User::factory()->admin('SIT')->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('activeProjectsCount', 1)
            ->assertViewHas('activeProjectsList', fn ($list) => $list->count() === 1
                && $list->first()->status === Project::STATUS_IN_PROGRESS);
    }

    public function test_project_stat_cards_count_each_status(): void
    {
        $this->oneOfEachStatus();

        $this->actingAs(User::factory()->admin('SIT')->create())
            ->get('/projects')
            ->assertOk()
            ->assertViewHas('stats', [
                'total' => 3,
                'completed' => 1,
                'ongoing' => 1,
                'pending' => 1,
            ]);
    }

    public function test_status_filter_dropdown_lists_every_status(): void
    {
        $response = $this->actingAs(User::factory()->admin('SIT')->create())->get('/projects');

        foreach (Project::STATUSES as $status) {
            $response->assertSee('value="'.$status.'"', false);
        }
    }

    public function test_store_rejects_an_unknown_status(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        Category::factory()->create(['name' => 'Environmental']);

        $this->actingAs($admin)
            ->post('/projects', [
                'project_name' => 'Tree Planting',
                'description' => 'Planting trees.',
                'category' => 'Environmental',
                'status' => 'ongoing',
                'user_id' => $admin->id,
            ])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_store_accepts_a_valid_status(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        Category::factory()->create(['name' => 'Environmental']);

        $this->actingAs($admin)
            ->post('/projects', [
                'project_name' => 'Tree Planting',
                'description' => 'Planting trees.',
                'category' => 'Environmental',
                'status' => Project::STATUS_IN_PROGRESS,
                'user_id' => $admin->id,
                'school_term_id' => SchoolTerm::factory()->create()->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('projects', ['status' => Project::STATUS_IN_PROGRESS]);
    }
}
