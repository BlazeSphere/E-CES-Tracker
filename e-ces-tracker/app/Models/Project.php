<?php

namespace App\Models;

use App\Models\Concerns\BelongsToDepartment;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use BelongsToDepartment, HasFactory, SoftDeletes;

    public const STATUS_PLANNED = 'Planned';

    public const STATUS_IN_PROGRESS = 'In Progress';

    public const STATUS_COMPLETED = 'Completed';

    /** Every valid status, in workflow order. Drives dropdowns and validation. */
    public const STATUSES = [
        self::STATUS_PLANNED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
    ];

    protected $fillable = [
        'project_name',
        'description',
        'category',
        'department',
        'school_term_id',
        'status',
        'start_date',
        'end_date',
        'budget',
        'volunteers_count',
        'beneficiaries_count',
        'completion_percentage',
        'impact_score',
        'user_id',
        'adopted_community_id',
    ];

    /**
     * Free-text search over name, description, category, school code,
     * person in charge and adopted community.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        return $query->when($term !== '', function ($q) use ($term) {
            $like = "%{$term}%";
            $q->where(function ($sub) use ($like) {
                $sub->whereLike('project_name', $like)
                    ->orWhereLike('description', $like)
                    ->orWhereLike('category', $like)
                    ->orWhereLike('department', $like)
                    ->orWhereHas('user', fn ($u) => $u->whereLike('name', $like))
                    ->orWhereHas('adoptedCommunity', fn ($c) => $c->whereLike('name', $like));
            });
        });
    }

    public function adoptedCommunity(): BelongsTo
    {
        return $this->belongsTo(AdoptedCommunity::class);
    }

    public function surveys()
    {
        return $this->hasMany(Survey::class);
    }

    public function schoolTerm(): BelongsTo
    {
        return $this->belongsTo(SchoolTerm::class);
    }

    /** Projects of one term; a null/empty term means all terms. */
    public function scopeInTerm(Builder $query, $termId): Builder
    {
        return $query->when($termId, fn ($q) => $q->where('school_term_id', $termId));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
