<?php

namespace App\Http\Controllers;

use App\Models\AdoptedCommunity;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\School;
use App\Models\SchoolTerm;
use App\Models\Survey;
use App\Models\SurveyResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $seesAll = $user->seesAllDepartments();

        // Term picker: defaults to the current term; ?term=all shows every term.
        $terms = SchoolTerm::ordered();
        $term = $request->input('term') === 'all'
            ? null
            : ($terms->firstWhere('id', $request->integer('term')) ?? $terms->firstWhere('is_current', true));

        // A term's Completed projects are archived when the next term starts, so a term view
        // counts its archived projects too. "All terms" keeps archived projects out, as before.
        $projectQuery = Project::visibleTo($user)
            ->when($term, fn ($q) => $q->withTrashed()->where('school_term_id', $term->id));
        $surveyQuery = Survey::visibleTo($user)->inTerm($term?->id);

        // Months the charts cover: the term's months, or Jan → now (Jan → Dec for reach) of this year.
        $from = $term ? $term->starts_on->copy()->startOfMonth() : now()->startOfYear();
        $until = $term ? $term->ends_on->copy()->endOfMonth() : now()->endOfMonth();
        $reachUntil = $term ? $until : now()->endOfYear();

        $monthStart = now()->startOfMonth();
        $thisMonth = fn (Builder $query) => (clone $query)->where('created_at', '>=', $monthStart);
        // Responses to the user's surveys, online or encoded from paper.
        $responseQuery = SurveyResponse::whereIn('survey_id', (clone $surveyQuery)->select('id'));

        // Stat cards on both dashboards. Each "...New" is what was added this calendar month.
        $data = [
            'terms' => $terms,
            'term' => $term,
            'activeProjectsCount' => (clone $projectQuery)->where('status', Project::STATUS_IN_PROGRESS)->count(),
            'activeProjectsNew' => $thisMonth($projectQuery)->where('status', Project::STATUS_IN_PROGRESS)->count(),
            'respondentsCount' => (clone $responseQuery)->count(),
            'respondentsNew' => $thisMonth($responseQuery)->count(),
            'surveysCount' => (clone $surveyQuery)->count(),
            'surveysNew' => $thisMonth($surveyQuery)->count(),
            'charts' => [
                'period' => $term ? $term->label : (string) now()->year,
                'status' => $this->statusChart($projectQuery),
                'progress' => $this->progressChart($projectQuery, $seesAll),
                'responses' => $this->responsesChart($responseQuery, $surveyQuery, $from, $until),
                'reach' => $this->reachChart($projectQuery, $from, $reachUntil),
            ],
        ];

        // Lists and tables show live projects only; archived ones live on the Archive page.
        $liveProjects = (clone $projectQuery)->withoutTrashed();

        if ($seesAll) {
            return view('dashboard', $data + [
                'communitiesCount' => AdoptedCommunity::count(),
                'communitiesNew' => AdoptedCommunity::where('created_at', '>=', $monthStart)->count(),
                'growthChart' => $this->growthChart($projectQuery, $surveyQuery, $from, $until),
                'projects' => $liveProjects->with(['user', 'adoptedCommunity'])->latest()->take(5)->get(),
                // The audit log is for the head of CES only.
                'auditLogs' => $user->isSuperAdmin() ? AuditLog::with('user')->latest()->take(5)->get() : null,
            ]);
        }

        $activeProjects = (clone $liveProjects)->where('status', Project::STATUS_IN_PROGRESS)->with('user')->latest()->get();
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
     * One entry per month from $from to $until: keys 'Y-m' and labels 'M'
     * ('M Y' when the range crosses a year).
     *
     * @return array{0: string[], 1: string[]}
     */
    private function months(Carbon $from, Carbon $until): array
    {
        $keys = $labels = [];
        $crossesYear = $from->year !== $until->year;

        for ($month = $from->copy()->startOfMonth(); $month->lte($until); $month->addMonth()) {
            $keys[] = $month->format('Y-m');
            $labels[] = $month->format($crossesYear ? 'M Y' : 'M');
        }

        return [$keys, $labels];
    }

    /**
     * Count rows per month of a date column, inside the range. Grouped in PHP so the
     * query stays database-agnostic.
     */
    private function perMonth(Builder $query, string $column, Carbon $from, Carbon $until): array
    {
        $counts = (clone $query)->whereBetween($column, [$from, $until])
            ->pluck($column)
            ->countBy(fn ($date) => Carbon::parse($date)->format('Y-m'));
        [$keys] = $this->months($from, $until);

        return array_map(fn ($key) => $counts->get($key, 0), $keys);
    }

    /**
     * Projects and surveys created per month.
     */
    private function growthChart(Builder $projectQuery, Builder $surveyQuery, Carbon $from, Carbon $until): array
    {
        return [
            'labels' => $this->months($from, $until)[1],
            'projects' => $this->perMonth($projectQuery, 'created_at', $from, $until),
            'surveys' => $this->perMonth($surveyQuery, 'created_at', $from, $until),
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
     * Survey responses received per month, plus the satisfaction average weighted by
     * each survey's number of respondents.
     */
    private function responsesChart(Builder $responseQuery, Builder $surveyQuery, Carbon $from, Carbon $until): array
    {
        $counts = $this->perMonth($responseQuery, 'created_at', $from, $until);

        $rated = (clone $surveyQuery)->where('respondents_count', '>', 0)->get(['respondents_count', 'satisfaction_score']);
        $respondents = $rated->sum('respondents_count');

        return [
            'labels' => $this->months($from, $until)[1],
            'counts' => $counts,
            'total' => array_sum($counts),
            'satisfaction' => $respondents > 0
                ? round($rated->sum(fn ($s) => $s->respondents_count * $s->satisfaction_score) / $respondents, 1)
                : null,
        ];
    }

    /**
     * Beneficiaries and volunteers per month, by each project's start date.
     */
    private function reachChart(Builder $projectQuery, Carbon $from, Carbon $until): array
    {
        [$keys, $labels] = $this->months($from, $until);
        $projects = (clone $projectQuery)->whereBetween('start_date', [$from->toDateString(), $until->toDateString()])
            ->get(['start_date', 'beneficiaries_count', 'volunteers_count'])
            ->groupBy(fn ($p) => Carbon::parse($p->start_date)->format('Y-m'));

        return [
            'labels' => $labels,
            'beneficiaries' => array_map(fn ($key) => (int) $projects->get($key)?->sum('beneficiaries_count'), $keys),
            'volunteers' => array_map(fn ($key) => (int) $projects->get($key)?->sum('volunteers_count'), $keys),
        ];
    }
}
