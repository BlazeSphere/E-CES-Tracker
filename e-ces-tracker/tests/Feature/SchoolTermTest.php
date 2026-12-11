<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Project;
use App\Models\SchoolTerm;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolTermTest extends TestCase
{
    use RefreshDatabase;

    private function termPayload(array $overrides = []): array
    {
        return $overrides + ['start_year' => 2025, 'semester' => 'A', 'starts_on' => '2025-08-01', 'ends_on' => '2025-12-31'];
    }

    private function survey(Project $project): Survey
    {
        return Survey::create(['project_id' => $project->id, 'title' => 'S', 'department' => $project->department, 'status' => 'active', 'form_data' => '[]', 'created_by' => $project->user_id]);
    }

    public function test_code_and_label(): void
    {
        $this->assertSame('2526-A', SchoolTerm::codeFor(2025, 'A'));
        $this->assertSame('9900-B', SchoolTerm::codeFor(2099, 'B'));

        $term = SchoolTerm::factory()->term(2025, 'B')->make();
        $this->assertSame('2526-B (Second Sem)', $term->label);
        $this->assertSame('2025-2026', $term->school_year);
    }

    public function test_ces_office_creates_terms_and_the_first_becomes_current(): void
    {
        $this->actingAs(User::factory()->cesStaff()->create())
            ->post(route('settings.term.store'), $this->termPayload())
            ->assertSessionHasNoErrors();

        $term = SchoolTerm::sole();
        $this->assertSame('2526-A', $term->code);
        $this->assertTrue($term->is_current);
    }

    public function test_admin_cannot_manage_terms(): void
    {
        $this->actingAs(User::factory()->admin('SIT')->create())
            ->post(route('settings.term.store'), $this->termPayload())
            ->assertForbidden();
    }

    public function test_duplicate_and_overlapping_terms_are_rejected(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        SchoolTerm::factory()->term(2025, 'A')->create();

        $this->actingAs($superAdmin)->post(route('settings.term.store'), $this->termPayload(['starts_on' => '2027-01-01', 'ends_on' => '2027-02-01']))
            ->assertSessionHasErrors('term');
        $this->actingAs($superAdmin)->post(route('settings.term.store'), $this->termPayload(['semester' => 'B', 'starts_on' => '2025-12-01', 'ends_on' => '2026-05-31']))
            ->assertSessionHasErrors('term');
        $this->assertSame(1, SchoolTerm::count());
    }

    public function test_saving_a_term_adopts_projects_without_a_term_in_its_dates(): void
    {
        $inside = Project::factory()->create(['start_date' => '2025-09-15']);
        $noStartDate = Project::factory()->create(['start_date' => null, 'created_at' => '2025-10-01']);
        $outside = Project::factory()->create(['start_date' => '2026-02-01']);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->post(route('settings.term.store'), $this->termPayload());

        $term = SchoolTerm::sole();
        $this->assertSame($term->id, $inside->fresh()->school_term_id);
        $this->assertSame($term->id, $noStartDate->fresh()->school_term_id);
        $this->assertNull($outside->fresh()->school_term_id);
    }

    public function test_setting_a_new_current_term_archives_completed_projects_of_earlier_terms(): void
    {
        $old = SchoolTerm::factory()->term(2025, 'A')->current()->create();
        $new = SchoolTerm::factory()->term(2025, 'B')->create();
        $done = Project::factory()->create(['school_term_id' => $old->id, 'status' => Project::STATUS_COMPLETED]);
        $ongoing = Project::factory()->create(['school_term_id' => $old->id, 'status' => Project::STATUS_IN_PROGRESS]);
        $newDone = Project::factory()->create(['school_term_id' => $new->id, 'status' => Project::STATUS_COMPLETED]);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->post(route('settings.term.current', $new))
            ->assertSessionHasNoErrors();

        $this->assertTrue($new->fresh()->is_current);
        $this->assertFalse($old->fresh()->is_current);
        $this->assertSoftDeleted($done);
        $this->assertNotSoftDeleted($ongoing); // unfinished: keeps its term, stays active
        $this->assertSame($old->id, $ongoing->fresh()->school_term_id);
        $this->assertNotSoftDeleted($newDone);
        $this->assertTrue(AuditLog::where('action', 'Term Changed')->exists());
    }

    public function test_term_in_use_or_current_cannot_be_deleted(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $current = SchoolTerm::factory()->term(2025, 'A')->current()->create();
        $used = SchoolTerm::factory()->term(2025, 'B')->create();
        $unused = SchoolTerm::factory()->term(2026, 'A')->create();
        Project::factory()->create(['school_term_id' => $used->id])->delete(); // archived still counts

        $this->actingAs($superAdmin)->delete(route('settings.term.destroy', $current))->assertSessionHasErrors('term');
        $this->actingAs($superAdmin)->delete(route('settings.term.destroy', $used))->assertSessionHasErrors('term');
        $this->actingAs($superAdmin)->delete(route('settings.term.destroy', $unused))->assertSessionHasNoErrors();

        $this->assertModelExists($current);
        $this->assertModelExists($used);
        $this->assertModelMissing($unused);
    }

    public function test_projects_surveys_and_archive_filter_by_term(): void
    {
        [$a, $b] = [SchoolTerm::factory()->term(2025, 'A')->create(), SchoolTerm::factory()->term(2025, 'B')->create()];
        $inA = Project::factory()->create(['school_term_id' => $a->id, 'project_name' => 'Alpha Drive']);
        $inB = Project::factory()->create(['school_term_id' => $b->id, 'project_name' => 'Bravo Drive']);
        $archivedA = Project::factory()->create(['school_term_id' => $a->id, 'project_name' => 'Charlie Drive']);
        $archivedA->delete();
        $this->survey($inA);
        $this->survey($inB);
        $user = User::factory()->superAdmin()->create();

        $projects = $this->actingAs($user)->get(route('projects.index', ['term' => $a->id]))->viewData('projects');
        $this->assertSame([$inA->id], $projects->pluck('id')->all());

        $surveys = $this->actingAs($user)->get(route('surveys.index', ['term' => $b->id]))->viewData('surveys');
        $this->assertSame([$inB->id], $surveys->pluck('project_id')->all());

        $archived = $this->actingAs($user)->get(route('archive.index', ['term' => $b->id]))->viewData('projects');
        $this->assertCount(0, $archived);
    }

    public function test_reports_for_a_term_include_its_archived_projects(): void
    {
        $term = SchoolTerm::factory()->create();
        Project::factory()->create(['school_term_id' => $term->id]);
        Project::factory()->create(['school_term_id' => $term->id])->delete();
        Project::factory()->create();

        $stats = $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('reports.index', ['term' => $term->id]))
            ->viewData('stats');

        $this->assertSame(2, $stats['totalProjects']);
    }

    public function test_dashboard_defaults_to_the_current_term(): void
    {
        $current = SchoolTerm::factory()->term(2026, 'A')->current()->create();
        $past = SchoolTerm::factory()->term(2025, 'B')->create();
        Project::factory()->create(['school_term_id' => $current->id, 'status' => Project::STATUS_IN_PROGRESS]);
        Project::factory()->create(['school_term_id' => $past->id, 'status' => Project::STATUS_IN_PROGRESS]);
        $user = User::factory()->admin('SIT')->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertViewHas('term', fn ($term) => $term->is($current))
            ->assertViewHas('activeProjectsCount', 1);

        $this->actingAs($user)->get('/dashboard?term=all')
            ->assertViewHas('term', null)
            ->assertViewHas('activeProjectsCount', 2);
    }

    public function test_project_needs_a_term(): void
    {
        $admin = User::factory()->admin('SIT')->create();
        Category::factory()->create(['name' => 'Outreach']);

        $this->actingAs($admin)->post(route('projects.store'), [
            'project_name' => 'X', 'description' => 'Y', 'category' => 'Outreach',
            'status' => Project::STATUS_PLANNED, 'user_id' => $admin->id,
        ])->assertSessionHasErrors('school_term_id');
    }
}
