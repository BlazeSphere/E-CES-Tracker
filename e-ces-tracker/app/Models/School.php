<?php

namespace App\Models;

use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'code', 'description'])]
class School extends Model
{
    /** @use HasFactory<SchoolFactory> */
    use HasFactory;

    /** Official school colors, keyed by school code. Used wherever schools are color-coded. */
    public const COLORS = [
        'SIT' => '#fb0a74',   // Pink
        'SE' => '#2563eb',    // Blue
        'SBHTM' => '#facc15', // Yellow
        'SAFA' => '#7f1d1d',  // Dark maroon
        'SAS' => '#dc2626',   // Red
        'SCJE' => '#1e3a8a',  // Navy blue
        'SOA' => '#f4511e',   // Reddish orange
        'SOE' => '#16a34a',   // Green
    ];

    /** Neutral gray for a school added in Settings that has no assigned color yet. */
    public const FALLBACK_COLOR = '#9ca3af';

    public static function colorFor(?string $code): string
    {
        return self::COLORS[$code] ?? self::FALLBACK_COLOR;
    }
}
