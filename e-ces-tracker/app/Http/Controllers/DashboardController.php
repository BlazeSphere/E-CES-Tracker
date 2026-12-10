<?php

namespace App\Http\Controllers;

use App\Models\AdoptedCommunity;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\Survey;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $projectQuery = Project::visibleTo($user);
        $surveyQuery = Survey::visibleTo($user);

        // Stat cards shown on both dashboards.
        $data = [
            'activeProjectsCount' => (clone $projectQuery)->where('status', Project::STATUS_IN_PROGRESS)->count(),
            'volunteersCount' => (clone $projectQuery)->sum('volunteers_count'),
        ];

        if ($user->seesAllDepartments()) {
            return view('dashboard', $data + [
                'communitiesCount' => AdoptedCommunity::count(),
                'surveysCount' => (clone $surveyQuery)->count(),
                'growthChart' => $this->growthChart($projectQuery, $surveyQuery),
                'projects' => (clone $projectQuery)->with(['user', 'adoptedCommunity'])->latest()->take(5)->get(),
                // The audit log is for the head of CES only.
                'auditLogs' => $user->isSuperAdmin() ? AuditLog::with('user')->latest()->take(5)->get() : null,
            ]);
        }

        $activeProjects = (clone $projectQuery)->where('status', Project::STATUS_IN_PROGRESS)->with('user')->latest()->get();
        $latestProject = $activeProjects->first();

        return view('admin.dashboard', $data + [
            // Adopted communities this department's projects reach.
            'communitiesCount' => (clone $projectQuery)->whereNotNull('adopted_community_id')->distinct()->count('adopted_community_id'),
            'activeProjectsList' => $activeProjects,
            // The view shows its person in charge ($latestProject->user, eager-loaded above).
            'latestProject' => $latestProject,
            'recentSurveys' => (clone $surveyQuery)->latest()->take(3)->get(),
        ]);
    }

    /**
     * Projects and surveys created per month, Jan → current month.
     * Grouped in PHP so the query stays database-agnostic.
     */
    private function growthChart($projectQuery, $surveyQuery): array
    {
        $perMonth = fn ($query) => (clone $query)->whereYear('created_at', now()->year)
            ->pluck('created_at')
            ->countBy(fn ($createdAt) => $createdAt->month);
        $projectsPerMonth = $perMonth($projectQuery);
        $surveysPerMonth = $perMonth($surveyQuery);
        $months = range(1, now()->month);

        return [
            'labels' => array_map(fn ($m) => now()->startOfYear()->month($m)->format('M'), $months),
            'projects' => array_map(fn ($m) => $projectsPerMonth->get($m, 0), $months),
            'surveys' => array_map(fn ($m) => $surveysPerMonth->get($m, 0), $months),
        ];
    }
}
