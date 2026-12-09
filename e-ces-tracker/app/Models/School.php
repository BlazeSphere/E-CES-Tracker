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

    /**
     * School colors, keyed by school code, softened to pastels so banners and charts
     * aren't harsh. Each stays recognizably its school's hue (SIT pink from #fb0a74, etc.).
     */
    public const COLORS = [
        'SIT' => '#f9a8d4',   // Pink
        'SE' => '#93c5fd',    // Blue
        'SBHTM' => '#fde68a', // Yellow
        'SAFA' => '#c99393',  // Maroon (muted, darker than SAS)
        'SAS' => '#fca5a5',   // Red
        'SCJE' => '#a5b4fc',  // Navy blue (periwinkle, distinct from SE)
        'SOA' => '#fdba8c',   // Reddish orange
        'SOE' => '#86efac',   // Green
    ];

    /** Neutral gray for a school added in Settings that has no assigned color yet. */
    public const FALLBACK_COLOR = '#9ca3af';

    public static function colorFor(?string $code): string
    {
        return self::COLORS[$code] ?? self::FALLBACK_COLOR;
    }
}
