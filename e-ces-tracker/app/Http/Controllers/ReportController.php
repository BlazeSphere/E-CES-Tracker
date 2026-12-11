<?php

namespace App\Http\Controllers;

use App\Exports\ProjectReportExport;
use App\Models\Category;
use App\Models\Project;
use App\Models\School;
use App\Models\SchoolTerm;
use App\Models\Survey;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    /**
     * Display a listing of the reports.
     */
    public function index(Request $request)
    {
        $seesAllDepartments = auth()->user()->seesAllDepartments();

        // Filter values echoed back into the filter bar
        $dateRange = $request->input('date_range');
        $category = $request->input('category');
        $department = $this->resolveDepartment($request);
        $includeArchived = $request->boolean('include_archived');
        $termId = $request->input('term');
        $terms = SchoolTerm::ordered();

        $schools = School::all();
        $categories = Category::orderBy('name')->get();

        // Stats
        $statsQuery = $this->applyFilters(Project::query(), $request);

        $stats = [
            'totalProjects' => $statsQuery->count(),
            // "Completed" = closed. Scoped by the survey's own department, same rule as projects.
            // Closed surveys of the projects the filters select, so this card follows
            // the same school, category, date range and "Include archived" as the rest.
            'completedSurveys' => Survey::where('status', 'closed')
                ->whereIn('project_id', $this->applyFilters(Project::query(), $request)->select('id'))
                ->count(),
            'totalVolunteers' => $statsQuery->sum('volunteers_count'),
            // Adopted communities reached by the filtered projects.
            'activeCommunities' => $this->applyFilters(Project::query(), $request)
                ->whereNotNull('adopted_community_id')
                ->distinct()
                ->count('adopted_community_id'),
        ];

        // Pie Chart: Group by category (Admin) or department (CES office)
        if ($seesAllDepartments) {
            $distributionQuery = Project::select('department as label', DB::raw('count(*) as count'))
                ->whereNotNull('department');
            $chartTitle = 'Project Distribution by School';
        } else {
            $distributionQuery = Project::select('category as label', DB::raw('count(*) as count'))
                ->whereNotNull('category');
            $chartTitle = 'Project Distribution by Category';
        }

        $distributionData = $this->applyFilters($distributionQuery, $request)->groupBy('label')->get();

        // Schools always keep their own color; categories use the chart's default palette.
        if ($seesAllDepartments) {
            $distributionData->each(fn ($row) => $row->color = School::colorFor($row->label));
        }

        // Bar Chart: Monthly counts for current year.
        // Grouped in PHP so the query stays database-agnostic (MySQL/Postgres/SQLite).
        $monthlyData = $this->applyFilters(Project::select('created_at')->whereYear('created_at', date('Y')), $request)
            ->get()
            ->groupBy(fn ($project) => $project->created_at->month)
            ->sortKeys()
            ->map(fn ($group, $monthNum) => [
                'month' => $group->first()->created_at->format('M'),
                'month_num' => $monthNum,
                'count' => $group->count(),
            ])
            ->values();

        // Table: top projects by impact score
        $projects = $this->applyFilters(Project::query(), $request)
            ->orderBy('impact_score', 'desc')
            ->take(5)
            ->get();

        return view('reports.index', compact(
            'stats',
            'distributionData',
            'monthlyData',
            'projects',
            'dateRange',
            'category',
            'department',
            'schools',
            'categories',
            'seesAllDepartments',
            'includeArchived',
            'terms',
            'termId',
            'chartTitle'
        ));
    }

    /**
     * Export the projects currently shown by the report filters to Excel.
     */
    public function downloadExcel(Request $request)
    {
        return Excel::download(
            new ProjectReportExport($this->exportProjects($request)),
            'projects-report-'.date('Y-m-d').'.xlsx'
        );
    }

    /**
     * Export the projects currently shown by the report filters to PDF.
     */
    public function downloadPDF(Request $request)
    {
        $projects = $this->exportProjects($request);

        return Pdf::loadView('reports.pdf', compact('projects'))
            ->download('projects-report-'.date('Y-m-d').'.pdf');
    }

    private function exportProjects(Request $request)
    {
        return $this->applyFilters(Project::query(), $request)
            ->with(['adoptedCommunity', 'schoolTerm'])
            ->latest()
            ->get();
    }

    /**
     * The one place report filters and department scoping are applied.
     * Used by the page and by both exports so they always agree.
     */
    private function applyFilters(Builder $query, Request $request): Builder
    {
        $category = $request->input('category');
        $dateRange = $request->input('date_range');
        $department = $this->resolveDepartment($request);

        $termId = $request->input('term');

        // Archived projects are left out unless the "Include archived" box is ticked. A past term's
        // Completed projects are archived when the next term starts, so picking a term always
        // includes its archived projects; otherwise its report would come out empty.
        if ($termId || $request->boolean('include_archived')) {
            $query->withTrashed();
        }

        $query->inTerm($termId);

        $query->when($category && $category !== 'All Projects', fn ($q) => $q->where('category', $category));

        $query->when($department && $department !== 'All Departments', fn ($q) => $q->where('department', $department));

        match ($dateRange) {
            'Last 30 Days' => $query->where('created_at', '>=', now()->subDays(30)),
            'Last Quarter' => $query->where('created_at', '>=', now()->subMonths(3)),
            'Current Year' => $query->whereYear('created_at', date('Y')),
            default => null,
        };

        return $query;
    }

    /**
     * CES office: the requested department (or all). Admin: always their own; ?department= is ignored.
     */
    private function resolveDepartment(Request $request): ?string
    {
        return auth()->user()->seesAllDepartments() ? $request->input('department') : auth()->user()->department;
    }
}
