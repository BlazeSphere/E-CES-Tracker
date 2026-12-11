<?php

namespace Database\Seeders;

use App\Models\AdoptedCommunity;
use App\Models\Category;
use App\Models\Project;
use App\Models\School;
use App\Models\SchoolTerm;
use App\Models\Survey;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Presentation demo data: 50 projects spread over every school, category,
 * status, adopted community and month of the current year, plus surveys.
 */
class ProjectSeeder extends Seeder
{
    private const PROJECT_COUNT = 50;

    /** Activity names per category. Categories missing here fall back to a generic activity. */
    private const ACTIVITIES = [
        'Outreach' => ['Feeding Program', 'Relief Goods Distribution', 'Gift-Giving Drive', 'Blood Donation Drive'],
        'Environmental' => ['Tree Planting', 'Coastal Clean-up', 'Mangrove Rehabilitation', 'Waste Segregation Seminar'],
        'Educational' => ['Literacy Drive', 'Computer Literacy Training', 'Financial Literacy Seminar', 'Tutorial Program'],
        'Health' => ['Medical Mission', 'Dental Mission', 'Nutrition Seminar', 'Wellness Caravan'],
    ];

    public function run(): void
    {
        $superAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->first();
        $schoolCodes = School::orderBy('id')->pluck('code')->all();
        $categories = Category::orderBy('id')->pluck('name')->all();
        $communities = AdoptedCommunity::orderBy('id')->get();
        $terms = SchoolTerm::orderBy('starts_on')->get();

        if (! $superAdmin || empty($schoolCodes) || empty($categories)) {
            return;
        }

        // Fixed seed: the same numbers every time you re-seed for the presentation.
        mt_srand(2026);

        $leads = User::whereNotNull('department')->get()->keyBy('department');
        $yearStart = now()->startOfYear();
        $daysSoFar = (int) $yearStart->diffInDays(now());

        for ($i = 0; $i < self::PROJECT_COUNT; $i++) {
            $department = $schoolCodes[$i % count($schoolCodes)];
            $category = $categories[$i % count($categories)];
            $activities = self::ACTIVITIES[$category] ?? ["{$category} Activity"];
            $activity = $activities[intdiv($i, count($categories)) % count($activities)];
            $community = $communities->isNotEmpty() ? $communities[$i % $communities->count()] : null;
            $status = $this->pickStatus();

            $createdAt = $yearStart->copy()->addDays(mt_rand(0, max(0, $daysSoFar - 1)));
            [$startDate, $endDate] = $this->datesFor($status, $createdAt);

            $project = Project::create([
                'project_name' => $community ? "{$activity} in {$community->name}" : $activity,
                'description' => "A {$department} community extension activity: ".strtolower($activity)
                    .($community ? " for the residents of {$community->name}." : '.'),
                'category' => $category,
                'department' => $department,
                'status' => $status,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'budget' => mt_rand(10, 160) * 500,
                'volunteers_count' => $status === Project::STATUS_PLANNED ? 0 : mt_rand(8, 60),
                'beneficiaries_count' => $status === Project::STATUS_PLANNED ? 0 : mt_rand(40, 450),
                'completion_percentage' => match ($status) {
                    Project::STATUS_COMPLETED => 100,
                    Project::STATUS_IN_PROGRESS => mt_rand(20, 90),
                    default => 0,
                },
                'impact_score' => match ($status) {
                    Project::STATUS_COMPLETED => mt_rand(35, 50) / 10,
                    Project::STATUS_IN_PROGRESS => mt_rand(25, 45) / 10,
                    default => 0,
                },
                'user_id' => ($leads[$department] ?? $superAdmin)->id,
                'adopted_community_id' => $community?->id,
                // The term the project was proposed in.
                'school_term_id' => $terms->first(fn ($t) => $createdAt->between($t->starts_on, $t->ends_on->copy()->endOfDay()))?->id,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            $this->seedSurveyFor($project, $leads[$department]->id ?? $superAdmin->id);
        }

        $this->archiveEndedTerms();
    }

    /**
     * Same rule as "Set as current" in Settings: the current term's start archived the
     * Completed projects of every earlier term.
     */
    private function archiveEndedTerms(): void
    {
        $current = SchoolTerm::current();

        if (! $current) {
            return;
        }

        Project::where('status', Project::STATUS_COMPLETED)
            ->whereIn('school_term_id', SchoolTerm::where('starts_on', '<', $current->starts_on)->select('id'))
            ->update(['deleted_at' => $current->starts_on]);
    }

    /** Roughly 40% completed, 35% in progress, 25% planned. */
    private function pickStatus(): string
    {
        $roll = mt_rand(1, 100);

        return match (true) {
            $roll <= 40 => Project::STATUS_COMPLETED,
            $roll <= 75 => Project::STATUS_IN_PROGRESS,
            default => Project::STATUS_PLANNED,
        };
    }

    /**
     * Completed and ongoing projects start a few days after they were proposed (never in the
     * future), so their reach spreads over the whole year. Completed ones have ended; ongoing
     * ones run past today; planned ones start later.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function datesFor(string $status, Carbon $createdAt): array
    {
        $startedBy = fn () => $createdAt->copy()->addDays(mt_rand(3, 14))->min(now()->subDay());

        return match ($status) {
            Project::STATUS_COMPLETED => [$start = $startedBy(), $start->copy()->addDays(mt_rand(1, 5))->min(now())],
            Project::STATUS_IN_PROGRESS => [$startedBy(), now()->addDays(mt_rand(5, 60))],
            default => [$start = now()->addDays(mt_rand(10, 60)), $start->copy()->addDays(mt_rand(1, 5))],
        };
    }

    /**
     * Completed projects get a closed evaluation, most ongoing ones an active survey,
     * and some planned ones a draft — so every survey status shows up in the demo.
     */
    private function seedSurveyFor(Project $project, int $creatorId): void
    {
        $status = match ($project->status) {
            Project::STATUS_COMPLETED => 'closed',
            Project::STATUS_IN_PROGRESS => mt_rand(1, 100) <= 60 ? 'active' : null,
            default => mt_rand(1, 100) <= 30 ? 'draft' : null,
        };

        if ($status === null) {
            return;
        }

        $survey = Survey::create([
            'project_id' => $project->id,
            'title' => ($status === 'closed' ? 'Post-Activity Evaluation: ' : 'Participant Feedback: ').$project->project_name,
            'description' => "Feedback from participants of {$project->project_name}.",
            'status' => $status,
            'department' => $project->department,
            'form_data' => json_encode([]),
            'created_by' => $creatorId,
            'created_at' => $project->created_at,
            'updated_at' => $project->created_at,
        ]);

        $survey->questions()->createMany([
            ['question_text' => 'How helpful was this activity for your community?', 'type' => 'scale', 'is_required' => true],
            ['question_text' => 'Which part of the activity helped you most?', 'type' => 'multiple_choice', 'is_required' => false, 'choices' => ['Seminar / talk', 'Hands-on activity', 'Distribution of goods', 'Consultation']],
            ['question_text' => 'Any suggestions for the next activity?', 'type' => 'text', 'is_required' => false],
        ]);

        if ($status !== 'draft') {
            $this->seedResponsesFor($survey, $creatorId);
        }
    }

    private const SAMPLE_NAMES = ['Maria Santos', 'Jose Reyes', 'Ana Cruz', 'Pedro Garcia', 'Liza Mendoza', 'Carlo Bautista'];

    private const SAMPLE_SUGGESTIONS = [
        'More activities like this, please.',
        'Hold it on a weekend so more people can join.',
        'Bring more volunteers next time.',
        'Thank you to the students and teachers!',
        'Longer sessions would help.',
    ];

    /**
     * Sample answers so results pages and stats have real data: mostly online and
     * anonymous, some with a name, about one in five encoded from paper by staff.
     * Each response is dated while the survey was open: from the project's start until
     * two weeks after it ended (closed surveys), or until today (active ones).
     */
    private function seedResponsesFor(Survey $survey, int $encoderId): void
    {
        [$rating, $choice, $suggestion] = $survey->questions()->orderBy('id')->get()->all();
        $project = $survey->project;
        $opened = Carbon::parse($project->start_date);
        $closed = $survey->status === 'closed' ? Carbon::parse($project->end_date)->addDays(14)->min(now()) : now();
        $window = max(0, (int) $opened->diffInMinutes($closed));

        foreach (range(1, mt_rand(8, 30)) as $i) {
            $answeredAt = $opened->copy()->addMinutes(mt_rand(0, $window));
            $response = $survey->responses()->make([
                'respondent_name' => mt_rand(1, 100) <= 30 ? self::SAMPLE_NAMES[array_rand(self::SAMPLE_NAMES)] : null,
                'encoded_by' => mt_rand(1, 100) <= 20 ? $encoderId : null,
            ]);
            $response->forceFill(['created_at' => $answeredAt, 'updated_at' => $answeredAt])->save();

            $answers = [
                ['survey_question_id' => $rating->id, 'value' => (string) (mt_rand(1, 100) <= 75 ? mt_rand(4, 5) : mt_rand(2, 3))],
                ['survey_question_id' => $choice->id, 'value' => $choice->choices[array_rand($choice->choices)]],
            ];
            if (mt_rand(1, 100) <= 35) {
                $answers[] = ['survey_question_id' => $suggestion->id, 'value' => self::SAMPLE_SUGGESTIONS[array_rand(self::SAMPLE_SUGGESTIONS)]];
            }

            $response->answers()->createMany($answers);
        }

        $survey->recalculateStats();
    }
}
