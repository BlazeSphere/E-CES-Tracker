<?php

namespace App\Http\Controllers;

use App\Exports\ProjectReportExport;
use App\Models\Category;
use App\Models\Community;
use App\Models\Project;
use App\Models\School;
use App\Models\Survey;
use Barryvdh\DomPDF\Facade\Pdf;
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
        $user = auth()->user();
        $isSuperAdmin = $user->role === 0; // Using raw 0 per instruction, but User::ROLE_SUPER_ADMIN is also 0

        // 1. Capture filters
        $dateRange = $request->input('date_range');
        $category = $request->input('category');
        $department = $request->input('department');

        // If not super admin, force their own department
        if (! $isSuperAdmin) {
            $department = $user->department;
        }

        // Fetch all schools for the filter dropdown
        $schools = School::all();
        $categories = Category::orderBy('name')->get();

        // Helper to apply filters to a query
        $applyFilters = function ($query) use ($dateRange, $category, $department) {
            $query->when($category && $category !== 'All Projects', function ($q) use ($category) {
                return $q->where('category', $category);
            });

            // If Super Admin, they can filter by any department or see all
            // If not Super Admin, they are restricted to their own department (set above)
            $query->when($department && $department !== 'All Departments', function ($q) use ($department) {
                return $q->where('department', $department);
            });

            if ($dateRange) {
                if ($dateRange === 'Last 30 Days') {
                    $query->where('created_at', '>=', now()->subDays(30));
                } elseif ($dateRange === 'Last Quarter') {
                    $query->where('created_at', '>=', now()->subMonths(3));
                } elseif ($dateRange === 'Current Year') {
                    $query->whereYear('created_at', date('Y'));
                }
            }

            return $query;
        };

        // 2. Stats
        $statsQuery = Project::query();
        $applyFilters($statsQuery);

        $stats = [
            'totalProjects' => $statsQuery->count(),
            'completedSurveys' => Survey::when(! $isSuperAdmin, function ($q) use ($user) {
                return $q->whereHas('creator', function ($sq) use ($user) {
                    $sq->where('department', $user->department);
                });
            })->count(),
            'totalVolunteers' => $statsQuery->sum('volunteers_count'),
            'activeCommunities' => Community::when(! $isSuperAdmin, function ($q) use ($user) {
                return $q->whereHas('projects', function ($pq) use ($user) {
                    $pq->where('department', $user->department);
                });
            })->count(),
        ];

        // 3. Pie Chart: Group by category (Admin) or department (Super Admin)
        if ($isSuperAdmin) {
            $distributionQuery = Project::select('department as label', DB::raw('count(*) as count'))
                ->whereNotNull('department');
            $chartTitle = 'Project Distribution by School';
        } else {
            $distributionQuery = Project::select('category as label', DB::raw('count(*) as count'))
                ->whereNotNull('category');
            $chartTitle = 'Project Distribution by Category';
        }

        $applyFilters($distributionQuery);
        $distributionData = $distributionQuery->groupBy('label')->get();

        // 4. Bar Chart: Monthly counts for current year
        // Grouped in PHP so the query stays database-agnostic (MySQL/Postgres/SQLite).
        $monthlyQuery = Project::select('created_at')->whereYear('created_at', date('Y'));
        $applyFilters($monthlyQuery);
        $monthlyData = $monthlyQuery->get()
            ->groupBy(fn ($project) => $project->created_at->month)
            ->sortKeys()
            ->map(fn ($group, $monthNum) => [
                'month' => $group->first()->created_at->format('M'),
                'month_num' => $monthNum,
                'count' => $group->count(),
            ])
            ->values();

        // 5. Table: Projects ordered by impact score (respecting filters)
        $projectsQuery = Project::query();
        $applyFilters($projectsQuery);
        $projects = $projectsQuery->orderBy('impact_score', 'desc')->take(5)->get();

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
            'isSuperAdmin',
            'chartTitle'
        ));
    }

    /**
     * Export projects to Excel.
     */
    public function downloadExcel()
    {
        return Excel::download(new ProjectReportExport, 'projects-report-'.date('Y-m-d').'.xlsx');
    }

    /**
     * Export projects to PDF.
     */
    public function downloadPDF()
    {
        $projects = Project::with(['events.community'])->latest()->get();

        $pdf = Pdf::loadView('reports.pdf', compact('projects'));

        return $pdf->download('projects-report-'.date('Y-m-d').'.pdf');
    }
}
