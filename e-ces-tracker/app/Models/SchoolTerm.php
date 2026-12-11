<?php

namespace App\Models;

use Database\Factories\SchoolTermFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A semester, managed on the Settings page. Code format: 2526-A (First Sem of 2025-2026),
 * 2526-B (Second Sem). One term is current: new projects default to it.
 */
#[Fillable(['code', 'start_year', 'semester', 'starts_on', 'ends_on', 'is_current'])]
class SchoolTerm extends Model
{
    /** @use HasFactory<SchoolTermFactory> */
    use HasFactory;

    const SEMESTERS = ['A' => 'First Sem', 'B' => 'Second Sem'];

    /** 2025 + 'A' → '2526-A' */
    public static function codeFor(int $startYear, string $semester): string
    {
        return sprintf('%02d%02d-%s', $startYear % 100, ($startYear + 1) % 100, $semester);
    }

    public static function current(): ?self
    {
        return self::where('is_current', true)->first();
    }

    /** Newest first: the order every term dropdown uses. */
    public static function ordered()
    {
        return self::orderByDesc('start_year')->orderByDesc('semester')->get();
    }

    /** "2526-A (First Sem)" */
    public function getLabelAttribute(): string
    {
        return "{$this->code} (".self::SEMESTERS[$this->semester].')';
    }

    /** "2025-2026" */
    public function getSchoolYearAttribute(): string
    {
        return $this->start_year.'-'.($this->start_year + 1);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    protected function casts(): array
    {
        return [
            'start_year' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_current' => 'boolean',
        ];
    }
}
