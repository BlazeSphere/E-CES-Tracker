<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectArchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_archived_projects_are_listed_only_on_the_archived_tab(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        $active = Project::factory()->create(['department' => 'SIT', 'project_name' => 'Active Outreach']);
        $archived = Project::factory()->create(['department' => 'SIT', 'project_name' => 'Old Outreach']);
        $archived->delete();

        $this->actingAs($admin)->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Active Outreach')
            ->assertDontSee('Old Outreach');

        $this->actingAs($admin)->get(route('projects.index', ['archived' => 1]))
            ->assertOk()
            ->assertSee('Old Outreach')
            ->assertDontSee('Active Outreach')
            ->assertSee(route('projects.restore', $archived->id));
    }

    public function test_archived_tab_is_scoped_to_the_admins_department(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        Project::factory()->create(['department' => 'SE', 'project_name' => 'Other School Project'])->delete();

        $this->actingAs($admin)->get(route('projects.index', ['archived' => 1]))
            ->assertOk()
            ->assertDontSee('Other School Project')
            ->assertSee('No archived projects');
    }

    public function test_archive_and_restore_round_trip(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        $project = Project::factory()->create(['department' => 'SIT']);

        $this->actingAs($admin)->delete(route('projects.destroy', $project))->assertRedirect(route('projects.index'));
        $this->assertSoftDeleted($project);

        $this->actingAs($admin)->post(route('projects.restore', $project->id))->assertRedirect(route('projects.index'));
        $this->assertNotSoftDeleted($project);
    }

    public function test_admin_cannot_restore_another_departments_project(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        $project = Project::factory()->create(['department' => 'SE']);
        $project->delete();

        $this->actingAs($admin)->post(route('projects.restore', $project->id))->assertForbidden();
        $this->assertSoftDeleted($project);
    }
}
