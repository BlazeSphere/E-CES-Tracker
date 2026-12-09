<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\School;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->superAdmin()->create();
    }

    public function test_renaming_a_school_code_moves_its_users_projects_and_surveys(): void
    {
        $school = School::factory()->create(['code' => 'SIT', 'name' => 'School of IT']);
        $admin = User::factory()->admin('SIT')->create();
        $project = Project::factory()->create(['department' => 'SIT']);
        $archived = Project::factory()->create(['department' => 'SIT']);
        $archived->delete();
        $survey = Survey::create(['project_id' => $project->id, 'title' => 'S', 'department' => 'SIT', 'status' => 'draft', 'form_data' => '[]', 'created_by' => $admin->id]);
        $other = Project::factory()->create(['department' => 'SE']);

        $this->actingAs($this->superAdmin)
            ->post(route('settings.school.store'), ['id' => $school->id, 'name' => 'School of Computing', 'code' => 'CCS'])
            ->assertRedirect(route('settings.index', ['tab' => 'schools']));

        $this->assertSame('CCS', $school->fresh()->code);
        $this->assertSame('CCS', $admin->fresh()->department);
        $this->assertSame('CCS', $project->fresh()->department);
        $this->assertSame('CCS', Project::withTrashed()->find($archived->id)->department);
        $this->assertSame('CCS', $survey->fresh()->department);
        $this->assertSame('SE', $other->fresh()->department);

        // The Admin still sees their school's projects after the rename.
        $this->assertSame([$project->id], Project::visibleTo($admin->fresh())->pluck('id')->all());
    }

    public function test_creating_a_school_still_works(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('settings.school.store'), ['name' => 'School of Nursing', 'code' => 'SON'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('schools', ['code' => 'SON']);
    }

    public function test_school_in_use_cannot_be_deleted(): void
    {
        $school = School::factory()->create(['code' => 'SIT']);
        User::factory()->admin('SIT')->create();
        Project::factory()->count(2)->create(['department' => 'SIT']);

        $this->actingAs($this->superAdmin)
            ->delete(route('settings.school.destroy', $school))
            ->assertSessionHasErrors(['school' => 'Cannot delete "SIT": used by 1 user and 2 projects.']);

        $this->assertModelExists($school);
    }

    public function test_school_used_only_by_an_archived_project_cannot_be_deleted(): void
    {
        $school = School::factory()->create(['code' => 'SIT']);
        Project::factory()->create(['department' => 'SIT'])->delete();

        $this->actingAs($this->superAdmin)
            ->delete(route('settings.school.destroy', $school))
            ->assertSessionHasErrors('school');

        $this->assertModelExists($school);
    }

    public function test_unused_school_can_be_deleted(): void
    {
        $school = School::factory()->create(['code' => 'SIT']);

        $this->actingAs($this->superAdmin)
            ->delete(route('settings.school.destroy', $school))
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($school);
    }
}
