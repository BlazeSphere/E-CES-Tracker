<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use RuntimeException;
use Tests\TestCase;

class SurveyPagesTest extends TestCase
{
    use RefreshDatabase;

    private function makeSurvey(string $department = 'SIT'): Survey
    {
        $creator = User::factory()->admin($department)->create(['name' => 'Survey Creator']);

        $survey = Survey::create([
            'project_id' => Project::factory()->create(['department' => $department, 'project_name' => 'Coastal Clean-up'])->id,
            'title' => 'Community Satisfaction 2026',
            'description' => 'How did we do?',
            'status' => 'draft',
            'department' => $department,
            'created_by' => $creator->id,
            'form_data' => json_encode([]),
        ]);

        $survey->questions()->create([
            'question_text' => 'Which activity helped most?',
            'type' => 'multiple_choice',
            'is_required' => true,
            'choices' => ['Clean-up', 'Seminar'],
        ]);

        return $survey;
    }

    public function test_department_admin_sees_the_survey_with_its_questions(): void
    {
        $survey = $this->makeSurvey('SIT');

        $this->actingAs(User::factory()->admin('SIT')->create())
            ->get(route('surveys.show', $survey))
            ->assertOk()
            ->assertSee('Community Satisfaction 2026')
            ->assertSee('Coastal Clean-up')
            ->assertSee('Survey Creator')
            ->assertSee('Which activity helped most?')
            ->assertSee('Seminar');
    }

    public function test_department_admin_can_open_the_edit_page(): void
    {
        $survey = $this->makeSurvey('SIT');

        $this->actingAs(User::factory()->admin('SIT')->create())
            ->get(route('surveys.edit', $survey))
            ->assertOk()
            ->assertSee('value="Community Satisfaction 2026"', false);
    }

    public function test_super_admin_can_view_any_survey(): void
    {
        $survey = $this->makeSurvey('SE');

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('surveys.show', $survey))
            ->assertOk();
    }

    public function test_admin_from_another_department_is_forbidden(): void
    {
        $survey = $this->makeSurvey('SE');
        $sitAdmin = User::factory()->admin('SIT')->create();

        $this->actingAs($sitAdmin)->get(route('surveys.show', $survey))->assertForbidden();
        $this->actingAs($sitAdmin)->get(route('surveys.edit', $survey))->assertForbidden();
        $this->actingAs($sitAdmin)
            ->put(route('surveys.update', $survey), ['title' => 'Hacked', 'status' => 'closed'])
            ->assertForbidden();

        $this->assertSame('Community Satisfaction 2026', $survey->fresh()->title);
    }

    public function test_update_saves_and_returns_to_the_survey(): void
    {
        $survey = $this->makeSurvey('SIT');

        $this->actingAs(User::factory()->admin('SIT')->create())
            ->put(route('surveys.update', $survey), [
                'title' => 'Community Satisfaction 2026 (Final)',
                'description' => 'Updated.',
                'status' => 'active',
            ])
            ->assertRedirect(route('surveys.show', $survey))
            ->assertSessionHas('success');

        $survey->refresh();
        $this->assertSame('Community Satisfaction 2026 (Final)', $survey->title);
        $this->assertSame('active', $survey->status);
    }

    public function test_update_rejects_an_unknown_status(): void
    {
        $survey = $this->makeSurvey('SIT');

        $this->actingAs(User::factory()->admin('SIT')->create())
            ->put(route('surveys.update', $survey), ['title' => 'X', 'status' => 'archived'])
            ->assertSessionHasErrors('status');
    }

    public function test_list_button_says_view_not_view_results(): void
    {
        $this->makeSurvey('SIT');

        $this->actingAs(User::factory()->admin('SIT')->create())
            ->get(route('surveys.index'))
            ->assertOk()
            ->assertSee('title="View"', false)
            ->assertDontSee('View Results');
    }

    private function storePayload(Project $project): array
    {
        return [
            'project_id' => $project->id,
            'title' => 'Feedback',
            'description' => null,
            'status' => 'draft',
            'questions' => [['question_text' => 'How was it?', 'type' => 'scale', 'is_required' => '1']],
        ];
    }

    public function test_survey_created_by_super_admin_takes_the_projects_department(): void
    {
        $project = Project::factory()->create(['department' => 'SIT']);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->post(route('surveys.store'), $this->storePayload($project))
            ->assertRedirect(route('surveys.index'));

        $survey = Survey::sole();
        $this->assertSame('SIT', $survey->department);

        // ...so the SIT admin can see it.
        $this->actingAs(User::factory()->admin('SIT')->create())
            ->get(route('surveys.show', $survey))
            ->assertOk();
    }

    public function test_admin_cannot_attach_a_survey_to_another_departments_project(): void
    {
        $project = Project::factory()->create(['department' => 'SE']);

        $this->actingAs(User::factory()->admin('SIT')->create())
            ->post(route('surveys.store'), $this->storePayload($project))
            ->assertNotFound();

        $this->assertSame(0, Survey::count());
    }

    public function test_failed_save_shows_a_plain_message_and_logs_the_real_error(): void
    {
        Exceptions::fake();
        Survey::creating(fn () => throw new RuntimeException('SQLSTATE[23502]: secret table details'));

        $project = Project::factory()->create(['department' => 'SIT']);
        $admin = User::factory()->admin('SIT')->create();

        $this->actingAs($admin)
            ->from(route('surveys.create'))
            ->post(route('surveys.store'), $this->storePayload($project))
            ->assertRedirect(route('surveys.create'))
            ->assertSessionHasErrors(['error' => 'The survey could not be saved. Please try again. If it keeps happening, contact the CES office.']);

        Exceptions::assertReported(fn (RuntimeException $e) => str_contains($e->getMessage(), 'SQLSTATE'));
        $this->assertSame(0, Survey::count());

        // Back on the builder, the message shows without the database details.
        $this->actingAs($admin)
            ->from(route('surveys.create'))
            ->followingRedirects()
            ->post(route('surveys.store'), $this->storePayload($project))
            ->assertSee('The survey could not be saved.')
            ->assertDontSee('SQLSTATE');
    }

    public function test_builder_shows_question_errors(): void
    {
        $project = Project::factory()->create(['department' => 'SIT']);
        $admin = User::factory()->admin('SIT')->create();
        $payload = ['questions' => [['question_text' => '', 'type' => 'scale']]] + $this->storePayload($project);

        $this->actingAs($admin)
            ->from(route('surveys.create'))
            ->post(route('surveys.store'), $payload)
            ->assertSessionHasErrors('questions.0.question_text');

        $this->actingAs($admin)
            ->from(route('surveys.create'))
            ->followingRedirects()
            ->post(route('surveys.store'), $payload)
            ->assertSee('role="alert"', false)
            ->assertSee('The question text field is required.');
    }
}
