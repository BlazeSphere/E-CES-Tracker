<?php

namespace Tests\Feature;

use App\Models\AdoptedCommunity;
use App\Models\Project;
use App\Models\School;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class ProjectReportTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        School::factory()->create(['code' => 'SIT', 'name' => 'School of Information Technology']);
        $community = AdoptedCommunity::create(['name' => 'Barangay Pachoca', 'code' => 'PCH', 'address' => 'Calapan City']);

        $this->project = Project::factory()->create([
            'project_name' => 'SIT Health Fair',
            'department' => 'SIT',
            'adopted_community_id' => $community->id,
            'budget' => 12500,
        ]);
    }

    /** Render the report view for the request and return its HTML (PDF bytes aren't searchable). */
    private function reportHtml(User $user, Project $project): string
    {
        $data = null;
        View::composer('projects.report', function ($view) use (&$data) {
            $data ??= $view->getData();
        });

        $this->actingAs($user)->get(route('projects.report', $project))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertNotNull($data, 'Report view was not rendered.');

        return view('projects.report', $data)->render();
    }

    public function test_super_admin_gets_a_pdf_for_any_project(): void
    {
        $other = Project::factory()->create(['department' => 'SE']);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('projects.report', $other))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_can_print_own_department_project(): void
    {
        $this->actingAs(User::factory()->admin('SIT')->create())
            ->get(route('projects.report', $this->project))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_cannot_print_another_departments_project(): void
    {
        $this->actingAs(User::factory()->admin('SE')->create())
            ->get(route('projects.report', $this->project))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('projects.report', $this->project))->assertRedirect(route('login'));
    }

    public function test_inactive_user_is_sent_to_account_locked(): void
    {
        $this->actingAs(User::factory()->admin('SIT')->inactive()->create())
            ->get(route('projects.report', $this->project))
            ->assertRedirect('/account-locked');
    }

    public function test_archived_project_is_not_found(): void
    {
        $this->project->delete();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('projects.report', $this->project->id))
            ->assertNotFound();
    }

    public function test_report_shows_project_details_and_surveys(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        $survey = Survey::create([
            'project_id' => $this->project->id,
            'title' => 'Community Satisfaction 2026',
            'status' => 'active',
            'department' => 'SIT',
            'created_by' => $admin->id,
            'form_data' => json_encode([]),
        ]);
        $survey->questions()->create(['question_text' => 'Q1', 'type' => 'text', 'is_required' => true]);
        $survey->questions()->create(['question_text' => 'Q2', 'type' => 'text', 'is_required' => true]);

        $html = $this->reportHtml($admin, $this->project);

        $this->assertStringContainsString('SIT Health Fair', $html);
        $this->assertStringContainsString('School of Information Technology (SIT)', $html);
        $this->assertStringContainsString('Barangay Pachoca', $html);
        $this->assertStringContainsString('Php 12,500.00', $html);
        $this->assertStringContainsString('Community Satisfaction 2026', $html);
        $this->assertStringNotContainsString('No surveys attached', $html);
    }

    public function test_report_without_surveys_says_so(): void
    {
        $html = $this->reportHtml(User::factory()->superAdmin()->create(), $this->project);

        $this->assertStringContainsString('No surveys attached', $html);
    }
}
