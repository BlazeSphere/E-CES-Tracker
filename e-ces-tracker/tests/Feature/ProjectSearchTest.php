<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_suggestions_match_name_case_insensitively(): void
    {
        $user = User::factory()->superAdmin()->create();
        Project::factory()->create(['project_name' => 'Waste Segregation Seminar', 'department' => 'SIT']);
        Project::factory()->create(['project_name' => 'Relief Goods Distribution', 'description' => 'Food packs', 'department' => 'SIT']);

        $this->actingAs($user)
            ->getJson(route('projects.suggest', ['q' => 'waste']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Waste Segregation Seminar');
    }

    public function test_suggestions_match_person_in_charge(): void
    {
        $user = User::factory()->superAdmin()->create();
        $joel = User::factory()->admin('SIT')->create(['name' => 'Joel Macaraeg']);
        Project::factory()->create(['project_name' => 'Tree Planting', 'user_id' => $joel->id, 'department' => 'SIT']);

        $this->actingAs($user)
            ->getJson(route('projects.suggest', ['q' => 'macaraeg']))
            ->assertOk()
            ->assertJsonPath('0.name', 'Tree Planting')
            ->assertJsonPath('0.person', 'Joel Macaraeg');
    }

    public function test_suggestions_are_department_scoped(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        Project::factory()->create(['project_name' => 'Clean-up Drive SIT', 'department' => 'SIT']);
        Project::factory()->create(['project_name' => 'Clean-up Drive SE', 'department' => 'SE']);

        $this->actingAs($admin)
            ->getJson(route('projects.suggest', ['q' => 'clean-up']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Clean-up Drive SIT');
    }

    public function test_short_query_returns_nothing(): void
    {
        $user = User::factory()->superAdmin()->create();
        Project::factory()->create(['project_name' => 'A project']);

        $this->actingAs($user)->getJson(route('projects.suggest', ['q' => 'a']))->assertOk()->assertExactJson([]);
    }

    public function test_suggest_requires_login(): void
    {
        $this->get(route('projects.suggest', ['q' => 'waste']))->assertRedirect(route('login'));
    }

    public function test_index_search_filters_projects(): void
    {
        $user = User::factory()->superAdmin()->create();
        Project::factory()->create(['project_name' => 'Waste Segregation Seminar']);
        Project::factory()->create(['project_name' => 'Relief Goods Distribution', 'description' => 'Food packs']);

        $this->actingAs($user)
            ->get(route('projects.index', ['search' => 'WASTE']))
            ->assertOk()
            ->assertSee('Waste Segregation Seminar')
            ->assertDontSee('Relief Goods Distribution');
    }

    public function test_status_and_school_filters_narrow_the_list(): void
    {
        Project::factory()->create(['project_name' => 'SIT Planned Drive', 'department' => 'SIT', 'status' => Project::STATUS_PLANNED]);
        Project::factory()->create(['project_name' => 'SIT Finished Drive', 'department' => 'SIT', 'status' => Project::STATUS_COMPLETED]);
        Project::factory()->create(['project_name' => 'SE Planned Drive', 'department' => 'SE', 'status' => Project::STATUS_PLANNED]);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('projects.index', ['status' => Project::STATUS_PLANNED, 'department' => 'SIT']))
            ->assertOk()
            ->assertSee('SIT Planned Drive')
            ->assertDontSee('SIT Finished Drive')
            ->assertDontSee('SE Planned Drive');
    }

    public function test_both_filter_dropdowns_apply_as_soon_as_they_change(): void
    {
        $html = $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('projects.index'))
            ->getContent();

        $this->assertMatchesRegularExpression('/<select name="status" onchange="this.form.submit\(\)"/', $html);
        $this->assertMatchesRegularExpression('/<select name="department" onchange="this.form.submit\(\)"/', $html);
    }
}
