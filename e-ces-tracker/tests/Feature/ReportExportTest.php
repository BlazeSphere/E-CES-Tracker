<?php

namespace Tests\Feature;

use App\Exports\ProjectReportExport;
use App\Models\AdoptedCommunity;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $community = AdoptedCommunity::create(['name' => 'Barangay Pachoca', 'code' => 'PCH', 'address' => 'Calapan City']);

        Project::factory()->create(['project_name' => 'SIT Health Fair', 'department' => 'SIT', 'category' => 'Health', 'adopted_community_id' => $community->id]);
        Project::factory()->create(['project_name' => 'SIT Coding Camp', 'department' => 'SIT', 'category' => 'Educational']);
        Project::factory()->create(['project_name' => 'SE Bridge Repair', 'department' => 'SE', 'category' => 'Health']);
        Project::factory()->create(['project_name' => 'Old SIT Drive', 'department' => 'SIT', 'category' => 'Health', 'created_at' => now()->subYears(2)]);
    }

    /** Names of the projects handed to the Excel export for the given request. */
    private function excelNames(User $user, array $query = []): array
    {
        Excel::fake();

        $this->actingAs($user)->get(route('reports.excel', $query))->assertOk();

        $names = [];
        Excel::assertDownloaded('projects-report-'.date('Y-m-d').'.xlsx', function (ProjectReportExport $export) use (&$names) {
            $names = $export->projects->pluck('project_name')->sort()->values()->all();

            return true;
        });

        return $names;
    }

    /** Names of the projects rendered into the PDF view for the given request. */
    private function pdfNames(User $user, array $query = []): array
    {
        $captured = collect();
        View::composer('reports.pdf', function ($view) use (&$captured) {
            $captured = $view->getData()['projects'];
        });

        $this->actingAs($user)->get(route('reports.pdf', $query))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        return $captured->pluck('project_name')->sort()->values()->all();
    }

    public function test_admin_excel_export_contains_only_their_department(): void
    {
        $names = $this->excelNames(User::factory()->admin('SIT')->create());

        $this->assertSame(['Old SIT Drive', 'SIT Coding Camp', 'SIT Health Fair'], $names);
    }

    public function test_admin_cannot_export_another_department_via_query_string(): void
    {
        $names = $this->excelNames(User::factory()->admin('SIT')->create(), ['department' => 'SE']);

        $this->assertNotContains('SE Bridge Repair', $names);
    }

    public function test_admin_pdf_export_contains_only_their_department(): void
    {
        $names = $this->pdfNames(User::factory()->admin('SIT')->create());

        $this->assertSame(['Old SIT Drive', 'SIT Coding Camp', 'SIT Health Fair'], $names);
    }

    public function test_category_filter_is_applied_to_exports(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->assertSame(['Old SIT Drive', 'SE Bridge Repair', 'SIT Health Fair'], $this->excelNames($superAdmin, ['category' => 'Health']));
        $this->assertSame(['Old SIT Drive', 'SE Bridge Repair', 'SIT Health Fair'], $this->pdfNames($superAdmin, ['category' => 'Health']));
    }

    public function test_date_range_and_department_filters_combine(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $names = $this->excelNames($superAdmin, ['department' => 'SIT', 'category' => 'Health', 'date_range' => 'Current Year']);

        $this->assertSame(['SIT Health Fair'], $names);
    }

    public function test_super_admin_unfiltered_export_contains_everything(): void
    {
        $this->assertCount(4, $this->excelNames(User::factory()->superAdmin()->create()));
    }

    public function test_exports_show_the_adopted_community_name(): void
    {
        $excelHtml = view('exports.projects', [
            'projects' => Project::with('adoptedCommunity')->where('project_name', 'SIT Health Fair')->get(),
        ])->render();
        $this->assertStringContainsString('Barangay Pachoca', $excelHtml);

        $pdfHtml = view('reports.pdf', [
            'projects' => Project::with('adoptedCommunity')->whereIn('project_name', ['SIT Health Fair', 'SIT Coding Camp'])->get(),
        ])->render();
        $this->assertStringContainsString('Barangay Pachoca', $pdfHtml);
        $this->assertStringContainsString('N/A', $pdfHtml);
    }

    public function test_export_buttons_carry_the_current_filters(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('reports.index', ['category' => 'Health', 'date_range' => 'Current Year']))
            ->assertSee(e(route('reports.pdf', ['category' => 'Health', 'date_range' => 'Current Year'])), false)
            ->assertSee(e(route('reports.excel', ['category' => 'Health', 'date_range' => 'Current Year'])), false);
    }
}
