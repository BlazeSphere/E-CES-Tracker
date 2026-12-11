<?php

namespace App\Models;

use App\Models\Concerns\BelongsToDepartment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Survey extends Model
{
    use BelongsToDepartment;

    protected $fillable = [
        'project_id',
        'event_id',
        'title',
        'description',
        'status',
        'department',
        'respondents_count',
        'satisfaction_score',
        'form_data',
        'created_by',
    ];

    protected static function booted(): void
    {
        // Unguessable share link, so /s/1, /s/2... can't be walked.
        static::creating(function (Survey $survey) {
            $survey->public_token ??= Str::random(32);
        });
    }

    /** Includes archived projects, so a survey keeps showing which project it belongs to. */
    public function project()
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    /**
     * Surveys of one term. A survey has no term of its own: it inherits its project's
     * (archived projects included). A null/empty term means all terms.
     */
    public function scopeInTerm(Builder $query, $termId): Builder
    {
        return $query->when($termId, fn ($q) => $q->whereHas('project', fn ($p) => $p->withTrashed()->where('school_term_id', $termId)));
    }

    public function projectIsArchived(): bool
    {
        return (bool) $this->project?->trashed();
    }

    public function questions()
    {
        return $this->hasMany(SurveyQuestion::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class);
    }

    public function answers(): HasManyThrough
    {
        return $this->hasManyThrough(SurveyAnswer::class, SurveyResponse::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isAcceptingResponses(): bool
    {
        // An archived project's surveys stop collecting answers until the project is restored.
        return $this->status === 'active' && ! $this->projectIsArchived();
    }

    /**
     * Refresh the cached stats shown on dashboards and lists:
     * response count, and the average of every 1-5 scale answer.
     */
    public function recalculateStats(): void
    {
        $ratings = $this->answers()
            ->whereHas('question', fn ($q) => $q->where('type', 'scale'))
            ->pluck('value');

        $this->forceFill([
            'respondents_count' => $this->responses()->count(),
            'satisfaction_score' => $ratings->isEmpty() ? 0 : round($ratings->avg(), 2),
        ])->save();
    }

    /**
     * Aggregated answers per question id:
     * scale → count, average, distribution [1..5 => n];
     * multiple_choice → count, counts [choice => n];
     * text → count, answers [string, ...].
     *
     * @return Collection<int, array>
     */
    public function results(): Collection
    {
        $answers = $this->answers()->get(['survey_answers.survey_question_id', 'survey_answers.value'])
            ->groupBy('survey_question_id');

        return $this->questions->mapWithKeys(function (SurveyQuestion $question) use ($answers) {
            $values = ($answers[$question->id] ?? collect())->pluck('value');

            $result = match ($question->type) {
                'scale' => [
                    'average' => $values->isEmpty() ? null : round($values->avg(), 2),
                    'distribution' => collect(range(1, 5))->mapWithKeys(fn ($n) => [$n => $values->filter(fn ($v) => (int) $v === $n)->count()])->all(),
                ],
                'multiple_choice' => [
                    'counts' => collect($question->choices ?? [])->mapWithKeys(fn ($c) => [$c => $values->filter(fn ($v) => $v === $c)->count()])->all(),
                ],
                default => ['answers' => $values->all()],
            };

            return [$question->id => ['count' => $values->count()] + $result];
        });
    }
}
