<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Project;
use App\Models\School;
use App\Models\SchoolTerm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectDepartmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        School::factory()->create(['code' => 'SIT']);
        School::factory()->create(['code' => 'SE']);
        Category::factory()->create(['name' => 'Outreach']);
        $this->term = SchoolTerm::factory()->current()->create();
    }

    private SchoolTerm $term;

    private function payload(User $lead, array $overrides = []): array
    {
        return array_merge([
            'project_name' => 'Coastal Clean-up',
            'description' => 'Cleaning the coast.',
            'category' => 'Outreach',
            'status' => Project::STATUS_PLANNED,
            'user_id' => $lead->id,
            'school_term_id' => $this->term->id,
        ], $overrides);
    }

    public function test_super_admin_must_pick_a_school(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->post('/projects', $this->payload($superAdmin))
            ->assertSessionHasErrors('department');

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_super_admin_cannot_pick_an_unknown_school(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->post('/projects', $this->payload($superAdmin, ['department' => 'NOPE']))
            ->assertSessionHasErrors('department');
    }

    public function test_super_admin_choice_of_school_is_saved(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->post('/projects', $this->payload($superAdmin, ['department' => 'SE']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('projects', ['project_name' => 'Coastal Clean-up', 'department' => 'SE']);
    }

    public function test_super_admin_can_move_a_project_to_another_school(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $project = Project::factory()->create(['department' => 'SIT']);

        $this->actingAs($superAdmin)
            ->put("/projects/{$project->id}", $this->payload($superAdmin, ['department' => 'SE']))
            ->assertSessionHasNoErrors();

        $this->assertSame('SE', $project->fresh()->department);
    }

    public function test_admin_is_always_locked_to_their_own_department_on_create(): void
    {
        $admin = User::factory()->admin('SIT')->create();

        $this->actingAs($admin)
            ->post('/projects', $this->payload($admin, ['department' => 'SE']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('projects', ['project_name' => 'Coastal Clean-up', 'department' => 'SIT']);
    }

    public function test_admin_cannot_move_their_project_to_another_department(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        $project = Project::factory()->create(['department' => 'SIT']);

        $this->actingAs($admin)
            ->put("/projects/{$project->id}", $this->payload($admin, ['department' => 'SE']))
            ->assertSessionHasNoErrors();

        $this->assertSame('SIT', $project->fresh()->department);
    }

    public function test_admin_cannot_update_another_departments_project(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        $project = Project::factory()->create(['department' => 'SE']);

        $this->actingAs($admin)
            ->put("/projects/{$project->id}", $this->payload($admin))
            ->assertForbidden();
    }

    public function test_super_admin_sees_every_user_as_lead_organizer_option(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        User::factory()->admin('SIT')->create(['name' => 'Sit Person']);
        User::factory()->admin('SE')->create(['name' => 'Se Person']);

        $this->actingAs($superAdmin)->get('/projects')
            ->assertOk()
            ->assertViewHas('users', fn ($users) => $users->count() === 3);
    }

    public function test_school_dropdown_is_shown_only_to_super_admin(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())->get('/projects')
            ->assertSee('Select a school...');

        $this->actingAs(User::factory()->admin('SIT')->create())->get('/projects')
            ->assertDontSee('Select a school...');
    }

    public function test_removed_project_pages_are_not_served(): void
    {
        $project = Project::factory()->create(['department' => 'SIT']);
        $superAdmin = User::factory()->superAdmin()->create();

        // /projects/{project} only accepts PUT/DELETE now, so GET gets 405.
        $this->actingAs($superAdmin)->get('/projects/create')->assertMethodNotAllowed();
        $this->actingAs($superAdmin)->get("/projects/{$project->id}/edit")->assertNotFound();
        $this->actingAs($superAdmin)->get("/projects/{$project->id}")->assertMethodNotAllowed();
    }

    public function test_blank_budget_is_saved_as_zero(): void
    {
        // The form sends an empty budget field; it must not hit the NOT NULL column as null.
        $admin = User::factory()->admin('SIT')->create();

        $this->actingAs($admin)
            ->post('/projects', $this->payload($admin, ['budget' => '']))
            ->assertSessionHasNoErrors();

        $project = Project::sole();
        $this->assertEquals(0, $project->budget);

        $this->actingAs($admin)
            ->put("/projects/{$project->id}", $this->payload($admin, ['budget' => '']))
            ->assertSessionHasNoErrors();

        $this->assertEquals(0, $project->fresh()->budget);
    }

    public function test_admin_must_pick_a_person_in_charge_from_their_department(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        $outsider = User::factory()->admin('SE')->create();
        $superAdmin = User::factory()->superAdmin()->create();

        foreach ([$outsider, $superAdmin] as $lead) {
            $this->actingAs($admin)
                ->post('/projects', $this->payload($lead))
                ->assertSessionHasErrors(['user_id' => 'Pick a person in charge from your department.']);
        }
        $this->assertDatabaseCount('projects', 0);

        $project = Project::factory()->create(['department' => 'SIT', 'user_id' => $admin->id]);

        $this->actingAs($admin)
            ->put("/projects/{$project->id}", $this->payload($outsider))
            ->assertSessionHasErrors('user_id');
        $this->assertSame($admin->id, $project->fresh()->user_id);
    }

    public function test_super_admin_may_pick_anyone_as_person_in_charge(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $seLead = User::factory()->admin('SE')->create();

        $this->actingAs($superAdmin)
            ->post('/projects', $this->payload($seLead, ['department' => 'SIT']))
            ->assertSessionHasNoErrors();

        $this->assertSame($seLead->id, Project::sole()->user_id);
    }
}
