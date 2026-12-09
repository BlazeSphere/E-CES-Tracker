<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SurveyResponseTest extends TestCase
{
    use RefreshDatabase;

    private Survey $survey;

    private SurveyQuestion $rating;

    private SurveyQuestion $choice;

    private SurveyQuestion $comment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->survey = $this->makeSurvey('SIT', 'active');
        [$this->rating, $this->choice, $this->comment] = $this->survey->questions->all();
    }

    private function makeSurvey(string $department, string $status): Survey
    {
        $survey = Survey::create([
            'project_id' => Project::factory()->create(['department' => $department, 'project_name' => 'Coastal Clean-up'])->id,
            'title' => 'Participant Feedback',
            'status' => $status,
            'department' => $department,
            'created_by' => User::factory()->admin($department)->create()->id,
            'form_data' => json_encode([]),
        ]);

        $survey->questions()->createMany([
            ['question_text' => 'How helpful was it?', 'type' => 'scale', 'is_required' => true],
            ['question_text' => 'Best part?', 'type' => 'multiple_choice', 'is_required' => false, 'choices' => ['Seminar', 'Hands-on']],
            ['question_text' => 'Suggestions?', 'type' => 'text', 'is_required' => false],
        ]);

        return $survey->load('questions');
    }

    private function answers(int $rating = 5, ?string $choice = 'Seminar', ?string $comment = null): array
    {
        return array_filter([
            $this->rating->id => $rating,
            $this->choice->id => $choice,
            $this->comment->id => $comment,
        ], fn ($v) => $v !== null);
    }

    private function submit(array $payload, ?Survey $survey = null)
    {
        $survey ??= $this->survey;

        return $this->post(route('surveys.public.store', $survey->public_token), $payload);
    }

    // --- Public form ---------------------------------------------------------

    public function test_surveys_get_an_unguessable_token(): void
    {
        $this->assertSame(32, strlen($this->survey->public_token));
    }

    public function test_guest_sees_the_form_for_an_active_survey(): void
    {
        $this->get(route('surveys.public.show', $this->survey->public_token))
            ->assertOk()
            ->assertSee('Participant Feedback')
            ->assertSee('Coastal Clean-up')
            ->assertSee('How helpful was it?')
            ->assertSee('Name (optional)');
    }

    public function test_unknown_token_is_not_found(): void
    {
        $this->get(route('surveys.public.show', 'nope'))->assertNotFound();
        $this->post(route('surveys.public.store', 'nope'), [])->assertNotFound();
    }

    public function test_guest_can_submit_an_anonymous_response(): void
    {
        $this->submit(['answers' => $this->answers(4, 'Hands-on', 'More please')])
            ->assertRedirect(route('surveys.public.thanks', $this->survey->public_token))
            ->assertCookie('survey_answered_'.$this->survey->id);

        $response = $this->survey->responses()->with('answers')->sole();
        $this->assertNull($response->respondent_name);
        $this->assertNull($response->encoded_by);
        $this->assertEqualsCanonicalizing(['4', 'Hands-on', 'More please'], $response->answers->pluck('value')->all());
    }

    public function test_respondent_name_is_stored_when_given(): void
    {
        $this->submit(['respondent_name' => 'Maria Santos', 'answers' => $this->answers()]);

        $this->assertSame('Maria Santos', $this->survey->responses()->sole()->respondent_name);
    }

    public function test_draft_and_closed_surveys_reject_responses(): void
    {
        foreach (['draft', 'closed'] as $status) {
            $survey = $this->makeSurvey('SIT', $status);

            $this->get(route('surveys.public.show', $survey->public_token))
                ->assertOk()
                ->assertSee("This survey isn't accepting responses");

            $this->submit(['answers' => [$survey->questions[0]->id => 5]], $survey)
                ->assertSee("This survey isn't accepting responses");

            $this->assertSame(0, $survey->responses()->count());
        }
    }

    public function test_required_question_must_be_answered(): void
    {
        $this->submit(['answers' => [$this->choice->id => 'Seminar']])
            ->assertSessionHasErrors("answers.{$this->rating->id}");

        $this->assertSame(0, $this->survey->responses()->count());
    }

    public function test_scale_answer_must_be_between_one_and_five(): void
    {
        $this->submit(['answers' => $this->answers(6)])->assertSessionHasErrors("answers.{$this->rating->id}");
        $this->submit(['answers' => $this->answers(0)])->assertSessionHasErrors("answers.{$this->rating->id}");
    }

    public function test_choice_must_be_one_of_the_options(): void
    {
        $this->submit(['answers' => $this->answers(5, 'Something else')])
            ->assertSessionHasErrors("answers.{$this->choice->id}");
    }

    public function test_device_that_already_answered_sees_a_notice(): void
    {
        $cookie = 'survey_answered_'.$this->survey->id;

        $this->withCookie($cookie, '1')
            ->get(route('surveys.public.show', $this->survey->public_token))
            ->assertSee("You've already answered this survey");

        $this->withCookie($cookie, '1')
            ->post(route('surveys.public.store', $this->survey->public_token), ['answers' => $this->answers()])
            ->assertSee("You've already answered this survey");

        $this->assertSame(0, $this->survey->responses()->count());
    }

    public function test_submissions_are_rate_limited(): void
    {
        foreach (range(1, 10) as $i) {
            $this->submit(['answers' => $this->answers()])->assertRedirect();
        }

        $this->submit(['answers' => $this->answers()])->assertTooManyRequests();
    }

    // --- Stats ---------------------------------------------------------------

    public function test_stats_follow_real_responses(): void
    {
        $this->submit(['answers' => $this->answers(5)]);
        $this->submit(['answers' => $this->answers(2)]);

        $this->survey->refresh();
        $this->assertSame(2, $this->survey->respondents_count);
        $this->assertEquals(3.5, $this->survey->satisfaction_score);
    }

    public function test_deleting_a_response_recalculates_stats(): void
    {
        $this->submit(['answers' => $this->answers(5)]);
        $this->submit(['answers' => $this->answers(1)]);
        $low = $this->survey->responses()->latest('id')->first();

        $this->actingAs(User::factory()->admin('SIT')->create())
            ->delete(route('surveys.responses.destroy', [$this->survey, $low]))
            ->assertRedirect(route('surveys.show', $this->survey));

        $this->survey->refresh();
        $this->assertSame(1, $this->survey->respondents_count);
        $this->assertEquals(5, $this->survey->satisfaction_score);
    }

    // --- Staff ---------------------------------------------------------------

    public function test_staff_can_encode_a_paper_response_even_after_answering_online(): void
    {
        $admin = User::factory()->admin('SIT')->create();

        $this->actingAs($admin)
            ->withCookie('survey_answered_'.$this->survey->id, '1')
            ->post(route('surveys.encode.store', $this->survey), ['respondent_name' => 'Lola Ising', 'answers' => $this->answers(4)])
            ->assertRedirect(route('surveys.encode', $this->survey));

        $response = $this->survey->responses()->sole();
        $this->assertSame($admin->id, $response->encoded_by);
        $this->assertSame(1, $this->survey->refresh()->respondents_count);
    }

    public function test_staff_can_encode_for_a_closed_survey_but_not_a_draft(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        $closed = $this->makeSurvey('SIT', 'closed');
        $draft = $this->makeSurvey('SIT', 'draft');

        $this->actingAs($admin)->get(route('surveys.encode', $closed))->assertOk();
        $this->actingAs($admin)->get(route('surveys.encode', $draft))->assertForbidden();
    }

    public function test_admin_cannot_encode_or_delete_for_another_department(): void
    {
        $this->submit(['answers' => $this->answers()]);
        $response = $this->survey->responses()->sole();
        $outsider = User::factory()->admin('SE')->create();

        $this->actingAs($outsider)->get(route('surveys.encode', $this->survey))->assertForbidden();
        $this->actingAs($outsider)->post(route('surveys.encode.store', $this->survey), ['answers' => $this->answers()])->assertForbidden();
        $this->actingAs($outsider)->delete(route('surveys.responses.destroy', [$this->survey, $response]))->assertForbidden();

        $this->assertSame(1, $this->survey->responses()->count());
    }

    public function test_response_must_belong_to_the_survey_in_the_url(): void
    {
        $other = $this->makeSurvey('SIT', 'active');
        $this->submit(['answers' => [$other->questions[0]->id => 3]], $other);
        $foreign = $other->responses()->sole();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->delete(route('surveys.responses.destroy', [$this->survey, $foreign]))
            ->assertNotFound();
    }

    public function test_guests_cannot_reach_staff_routes(): void
    {
        $this->get(route('surveys.encode', $this->survey))->assertRedirect(route('login'));
    }

    public function test_show_page_lists_results_and_responses(): void
    {
        $this->submit(['respondent_name' => 'Maria Santos', 'answers' => $this->answers(4, 'Hands-on', 'Bring more volunteers')]);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('surveys.show', $this->survey))
            ->assertOk()
            ->assertSee(route('surveys.public.show', $this->survey->public_token))
            ->assertSee('Average:')
            ->assertSee('Bring more volunteers')
            ->assertSee('Maria Santos');
    }

    // --- Archived project ----------------------------------------------------

    public function test_archived_projects_survey_stops_taking_public_responses(): void
    {
        $this->survey->project->delete();

        $this->get(route('surveys.public.show', $this->survey->public_token))
            ->assertOk()
            ->assertSee("This survey isn't accepting responses");

        $this->submit(['answers' => $this->answers()])
            ->assertSee("This survey isn't accepting responses");

        $this->assertSame(0, $this->survey->responses()->count());
    }

    public function test_restoring_the_project_reopens_the_public_link(): void
    {
        $project = $this->survey->project;
        $project->delete();
        $project->restore();

        $this->submit(['answers' => $this->answers()])
            ->assertRedirect(route('surveys.public.thanks', $this->survey->public_token));

        $this->assertSame(1, $this->survey->responses()->count());
    }

    public function test_archived_projects_survey_cannot_be_encoded(): void
    {
        $this->survey->project->delete();
        $admin = User::factory()->admin('SIT')->create();

        $this->actingAs($admin)->get(route('surveys.encode', $this->survey))->assertForbidden();
        $this->actingAs($admin)->post(route('surveys.encode.store', $this->survey), ['answers' => $this->answers()])->assertForbidden();
        $this->assertSame(0, $this->survey->responses()->count());
    }

    public function test_survey_pages_still_name_an_archived_project(): void
    {
        $this->survey->project->delete();
        $admin = User::factory()->admin('SIT')->create();

        $this->actingAs($admin)->get(route('surveys.show', $this->survey))
            ->assertOk()
            ->assertSee('Coastal Clean-up')
            ->assertSee('project is <strong>archived</strong>', false)
            ->assertDontSee(route('surveys.encode', $this->survey));

        $this->actingAs($admin)->get(route('surveys.index'))
            ->assertOk()
            ->assertSee('Coastal Clean-up')
            ->assertSee('Archived');
    }
}
