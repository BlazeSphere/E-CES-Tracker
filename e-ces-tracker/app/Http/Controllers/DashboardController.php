<?php

namespace App\Http\Controllers;

use App\Models\AdoptedCommunity;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\School;
use App\Models\Survey;
use App\Models\SurveyResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $seesAll = $user->seesAllDepartments();
        $projectQuery = Project::visibleTo($user);
        $surveyQuery = Survey::visibleTo($user);
        $monthStart = now()->startOfMonth();
        $thisMonth = fn (Builder $query) => (clone $query)->where('created_at', '>=', $monthStart);
        // Responses to the user's surveys, online or encoded from paper.
        $responseQuery = SurveyResponse::whereIn('survey_id', (clone $surveyQuery)->select('id'));

        // Stat cards on both dashboards. Each "...New" is what was added this calendar month.
        $data = [
            'activeProjectsCount' => (clone $projectQuery)->where('status', Project::STATUS_IN_PROGRESS)->count(),
            'activeProjectsNew' => $thisMonth($projectQuery)->where('status', Project::STATUS_IN_PROGRESS)->count(),
            'respondentsCount' => (clone $responseQuery)->count(),
            'respondentsNew' => $thisMonth($responseQuery)->count(),
            'surveysCount' => (clone $surveyQuery)->count(),
            'surveysNew' => $thisMonth($surveyQuery)->count(),
            'charts' => [
                'status' => $this->statusChart($projectQuery),
                'progress' => $this->progressChart($projectQuery, $seesAll),
                'responses' => $this->responsesChart($surveyQuery),
                'reach' => $this->reachChart($projectQuery),
            ],
        ];

        if ($seesAll) {
            return view('dashboard', $data + [
                'communitiesCount' => AdoptedCommunity::count(),
                'communitiesNew' => AdoptedCommunity::where('created_at', '>=', $monthStart)->count(),
                'growthChart' => $this->growthChart($projectQuery, $surveyQuery),
                'projects' => (clone $projectQuery)->with(['user', 'adoptedCommunity'])->latest()->take(5)->get(),
                // The audit log is for the head of CES only.
                'auditLogs' => $user->isSuperAdmin() ? AuditLog::with('user')->latest()->take(5)->get() : null,
            ]);
        }

        $activeProjects = (clone $projectQuery)->where('status', Project::STATUS_IN_PROGRESS)->with('user')->latest()->get();
        // Adopted communities this department's projects reach, now and before this month.
        $reached = fn (Builder $query) => $query->whereNotNull('adopted_community_id')->distinct()->count('adopted_community_id');
        $communitiesCount = $reached(clone $projectQuery);

        return view('admin.dashboard', $data + [
            'communitiesCount' => $communitiesCount,
            'communitiesNew' => $communitiesCount - $reached((clone $projectQuery)->where('created_at', '<', $monthStart)),
            'activeProjectsList' => $activeProjects,
            // The view shows its person in charge ($latestProject->user, eager-loaded above).
            'latestProject' => $activeProjects->first(),
            'recentSurveys' => (clone $surveyQuery)->latest()->take(3)->get(),
        ]);
    }

    /**
     * Month labels for the current year, Jan → $lastMonth.
     */
    private function months(int $lastMonth): array
    {
        $months = range(1, $lastMonth);

        return [$months, array_map(fn ($m) => now()->startOfYear()->month($m)->format('M'), $months)];
    }

    /**
     * Projects and surveys created per month, Jan → current month.
     * Grouped in PHP so the query stays database-agnostic.
     */
    private function growthChart(Builder $projectQuery, Builder $surveyQuery): array
    {
        $perMonth = fn ($query) => (clone $query)->whereYear('created_at', now()->year)
            ->pluck('created_at')
            ->countBy(fn ($createdAt) => $createdAt->month);
        $projectsPerMonth = $perMonth($projectQuery);
        $surveysPerMonth = $perMonth($surveyQuery);
        [$months, $labels] = $this->months(now()->month);

        return [
            'labels' => $labels,
            'projects' => array_map(fn ($m) => $projectsPerMonth->get($m, 0), $months),
            'surveys' => array_map(fn ($m) => $surveysPerMonth->get($m, 0), $months),
        ];
    }

    /**
     * How many projects are in each status, in the order of Project::STATUSES.
     */
    private function statusChart(Builder $projectQuery): array
    {
        $counts = (clone $projectQuery)->pluck('status')->countBy();

        return [
            'labels' => Project::STATUSES,
            'counts' => array_map(fn ($status) => $counts->get($status, 0), Project::STATUSES),
        ];
    }

    /**
     * Average completion % per school (CES office) or per category (Admin), lowest first
     * so the ones falling behind are on top.
     */
    private function progressChart(Builder $projectQuery, bool $bySchool): array
    {
        $groupBy = $bySchool ? 'department' : 'category';
        $rows = (clone $projectQuery)->whereNotNull($groupBy)->get([$groupBy, 'completion_percentage'])
            ->groupBy($groupBy)
            ->map(fn ($projects) => round((float) $projects->avg('completion_percentage'), 1))
            ->sort();

        return [
            'by' => $bySchool ? 'school' : 'category',
            'labels' => $rows->keys()->values()->all(),
            'averages' => $rows->values()->all(),
            'colors' => $bySchool ? $rows->keys()->map(fn ($code) => School::colorFor($code))->values()->all() : null,
        ];
    }

    /**
     * Survey responses received per month, Jan → current month, plus the satisfaction average
     * weighted by each survey's number of respondents.
     */
    private function responsesChart(Builder $surveyQuery): array
    {
        $perMonth = SurveyResponse::whereIn('survey_id', (clone $surveyQuery)->select('id'))
            ->whereYear('created_at', now()->year)
            ->pluck('created_at')
            ->countBy(fn ($createdAt) => $createdAt->month);
        [$months, $labels] = $this->months(now()->month);

        $rated = (clone $surveyQuery)->where('respondents_count', '>', 0)->get(['respondents_count', 'satisfaction_score']);
        $respondents = $rated->sum('respondents_count');

        return [
            'labels' => $labels,
            'counts' => array_map(fn ($m) => $perMonth->get($m, 0), $months),
            'total' => $perMonth->sum(),
            'satisfaction' => $respondents > 0
                ? round($rated->sum(fn ($s) => $s->respondents_count * $s->satisfaction_score) / $respondents, 1)
                : null,
        ];
    }

    /**
     * Beneficiaries and volunteers per month of the current year, by each project's start date.
     * The whole year is shown, since planned projects start in later months.
     */
    private function reachChart(Builder $projectQuery): array
    {
        $projects = (clone $projectQuery)->whereYear('start_date', now()->year)
            ->get(['start_date', 'beneficiaries_count', 'volunteers_count'])
            ->groupBy(fn ($p) => Carbon::parse($p->start_date)->month);
        [$months, $labels] = $this->months(12);

        return [
            'labels' => $labels,
            'beneficiaries' => array_map(fn ($m) => (int) $projects->get($m)?->sum('beneficiaries_count'), $months),
            'volunteers' => array_map(fn ($m) => (int) $projects->get($m)?->sum('volunteers_count'), $months),
        ];
    }
}
