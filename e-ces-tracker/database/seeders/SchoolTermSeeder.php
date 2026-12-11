<?php

namespace Database\Seeders;

use App\Models\SchoolTerm;
use Illuminate\Database\Seeder;

/**
 * Demo school terms around the current date: First Sem runs August to December,
 * Second Sem January to July. The term that contains today is current.
 */
class SchoolTermSeeder extends Seeder
{
    public function run(): void
    {
        // School year that started last August (or the one before, before August).
        $thisYear = now()->month >= 8 ? now()->year : now()->year - 1;

        foreach ([[$thisYear - 1, 'B'], [$thisYear, 'A'], [$thisYear, 'B']] as [$startYear, $semester]) {
            [$starts, $ends] = $semester === 'A'
                ? ["{$startYear}-08-01", "{$startYear}-12-31"]
                : [($startYear + 1).'-01-01', ($startYear + 1).'-07-31'];

            SchoolTerm::updateOrCreate(['code' => SchoolTerm::codeFor($startYear, $semester)], [
                'start_year' => $startYear,
                'semester' => $semester,
                'starts_on' => $starts,
                'ends_on' => $ends,
                'is_current' => now()->between($starts, "{$ends} 23:59:59"),
            ]);
        }
    }
}
