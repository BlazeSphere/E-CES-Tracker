<?php

namespace Database\Factories;

use App\Models\SchoolTerm;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolTerm>
 */
class SchoolTermFactory extends Factory
{
    /** Default: First Sem of 2026-2027 (Aug–Dec 2026). */
    public function definition(): array
    {
        return [
            'code' => SchoolTerm::codeFor(2026, 'A'),
            'start_year' => 2026,
            'semester' => 'A',
            'starts_on' => '2026-08-01',
            'ends_on' => '2026-12-31',
            'is_current' => false,
        ];
    }

    /** Any term: 'A' runs Aug–Dec of $startYear, 'B' runs Jan–Jul of the next year. */
    public function term(int $startYear, string $semester): static
    {
        return $this->state(fn () => [
            'code' => SchoolTerm::codeFor($startYear, $semester),
            'start_year' => $startYear,
            'semester' => $semester,
            'starts_on' => $semester === 'A' ? "{$startYear}-08-01" : ($startYear + 1).'-01-01',
            'ends_on' => $semester === 'A' ? "{$startYear}-12-31" : ($startYear + 1).'-07-31',
        ]);
    }

    public function current(): static
    {
        return $this->state(fn () => ['is_current' => true]);
    }
}
