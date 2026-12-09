<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArchiveTest extends TestCase
{
    use RefreshDatabase;

    private function archived(array $attributes): Project
    {
        $project = Project::factory()->create($attributes);
        $project->delete();

        return $project;
    }

    public function test_archive_page_lists_only_archived_projects(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        Project::factory()->create(['department' => 'SIT', 'project_name' => 'Active Outreach']);
        $old = $this->archived(['department' => 'SIT', 'project_name' => 'Old Outreach']);

        $this->actingAs($admin)->get(route('archive.index'))
            ->assertOk()
            ->assertSee('Old Outreach')
            ->assertDontSee('Active Outreach')
            ->assertSee(route('archive.projects.restore', $old->id));
    }

    public function test_archive_page_is_scoped_to_the_admins_department(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        $this->archived(['department' => 'SE', 'project_name' => 'Other School Project']);

        $this->actingAs($admin)->get(route('archive.index'))
            ->assertOk()
            ->assertDontSee('Other School Project')
            ->assertSee('Nothing archived');

        // ?department= can't widen an Admin's view.
        $this->actingAs($admin)->get(route('archive.index', ['department' => 'SE']))
            ->assertDontSee('Other School Project');
    }

    public function test_super_admin_sees_every_school_and_can_filter(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $this->archived(['department' => 'SIT', 'project_name' => 'SIT Project']);
        $this->archived(['department' => 'SE', 'project_name' => 'SE Project']);

        $this->actingAs($superAdmin)->get(route('archive.index'))
            ->assertSee('SIT Project')
            ->assertSee('SE Project');

        $this->actingAs($superAdmin)->get(route('archive.index', ['department' => 'SE']))
            ->assertDontSee('SIT Project')
            ->assertSee('SE Project');
    }

    public function test_archive_search(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        $this->archived(['department' => 'SIT', 'project_name' => 'Mangrove Planting']);
        $this->archived(['department' => 'SIT', 'project_name' => 'Feeding Program']);

        $this->actingAs($admin)->get(route('archive.index', ['search' => 'mangrove']))
            ->assertSee('Mangrove Planting')
            ->assertDontSee('Feeding Program');
    }

    public function test_projects_page_no_longer_lists_archived_projects(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        $this->archived(['department' => 'SIT', 'project_name' => 'Old Outreach']);

        $this->actingAs($admin)->get(route('projects.index', ['archived' => 1]))
            ->assertOk()
            ->assertDontSee('Old Outreach');
    }

    public function test_archive_and_restore_round_trip(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        $project = Project::factory()->create(['department' => 'SIT']);

        $this->actingAs($admin)->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'))
            ->assertSessionHas('archived_link');
        $this->assertSoftDeleted($project);

        $this->actingAs($admin)->post(route('archive.projects.restore', $project->id))
            ->assertRedirect(route('archive.index'))
            ->assertSessionHas('restored_id', $project->id);
        $this->assertNotSoftDeleted($project);
    }

    public function test_archive_and_restore_are_written_to_the_audit_log(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        $project = Project::factory()->create(['department' => 'SIT', 'project_name' => 'Coastal Clean-up']);

        $this->actingAs($admin)->delete(route('projects.destroy', $project));
        $this->actingAs($admin)->post(route('archive.projects.restore', $project->id));

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'Project Archived',
            'description' => "Archived project #{$project->id}: Coastal Clean-up",
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'Project Restored',
            'description' => "Restored project #{$project->id}: Coastal Clean-up",
        ]);
    }

    public function test_admin_cannot_restore_another_departments_project(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        $project = $this->archived(['department' => 'SE']);

        $this->actingAs($admin)->post(route('archive.projects.restore', $project->id))->assertForbidden();
        $this->assertSoftDeleted($project);
    }

    public function test_restoring_a_project_that_is_not_archived_is_not_found(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        $project = Project::factory()->create(['department' => 'SIT']);

        $this->actingAs($admin)->post(route('archive.projects.restore', $project->id))->assertNotFound();
    }

    // --- Permanent delete -----------------------------------------------------

    /** An archived project with one survey, one question, one response and one answer. */
    private function archivedWithResponses(): array
    {
        $project = Project::factory()->create(['department' => 'SIT', 'project_name' => 'Coastal Clean-up']);
        $survey = Survey::create(['project_id' => $project->id, 'title' => 'Feedback', 'department' => 'SIT', 'status' => 'active', 'form_data' => '[]', 'created_by' => User::factory()->admin('SIT')->create()->id]);
        $question = $survey->questions()->create(['question_text' => 'Rate it', 'type' => 'scale', 'is_required' => true]);
        $response = $survey->responses()->create(['respondent_name' => null]);
        $response->answers()->create(['survey_question_id' => $question->id, 'value' => '5']);
        $survey->recalculateStats();
        $project->delete();

        return [$project, $survey, $question, $response];
    }

    public function test_super_admin_can_permanently_delete_an_archived_project(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        [$project, $survey, $question, $response] = $this->archivedWithResponses();

        $this->actingAs($superAdmin)
            ->delete(route('archive.projects.destroy', $project->id), ['confirm_name' => 'Coastal Clean-up'])
            ->assertRedirect(route('archive.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        $this->assertDatabaseMissing('surveys', ['id' => $survey->id]);
        $this->assertDatabaseMissing('survey_questions', ['id' => $question->id]);
        $this->assertDatabaseMissing('survey_responses', ['id' => $response->id]);
        $this->assertDatabaseCount('survey_answers', 0);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $superAdmin->id,
            'action' => 'Project Deleted',
            'description' => "Permanently deleted project #{$project->id}: Coastal Clean-up (1 survey, 1 response)",
        ]);
    }

    public function test_permanent_delete_needs_the_exact_project_name(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        [$project] = $this->archivedWithResponses();

        foreach ([[], ['confirm_name' => 'coastal clean-up'], ['confirm_name' => 'Coastal']] as $payload) {
            $this->actingAs($superAdmin)
                ->delete(route('archive.projects.destroy', $project->id), $payload)
                ->assertSessionHasErrors('confirm_name');
        }

        $this->assertSoftDeleted($project);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'Project Deleted']);
    }

    public function test_admin_cannot_permanently_delete(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        [$project] = $this->archivedWithResponses();

        $this->actingAs($admin)
            ->delete(route('archive.projects.destroy', $project->id), ['confirm_name' => 'Coastal Clean-up'])
            ->assertForbidden();

        $this->assertSoftDeleted($project);

        $this->actingAs($admin)->get(route('archive.index'))->assertDontSee('Delete permanently');
    }

    public function test_active_project_cannot_be_permanently_deleted(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $project = Project::factory()->create(['project_name' => 'Still Running']);

        $this->actingAs($superAdmin)
            ->delete(route('archive.projects.destroy', $project->id), ['confirm_name' => 'Still Running'])
            ->assertNotFound();

        $this->assertNotSoftDeleted($project);
    }

    public function test_sidebar_links_to_the_archive_for_both_roles(): void
    {
        foreach ([User::factory()->superAdmin()->create(), User::factory()->admin('SIT')->create()] as $user) {
            $this->actingAs($user)->get(route('dashboard'))
                ->assertOk()
                ->assertSee(route('archive.index'));
        }
    }
}
