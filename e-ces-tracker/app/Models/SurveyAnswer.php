<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One answer to one question. `value` holds the free text, the rating (1-5)
 * or the chosen option, depending on the question type.
 */
class SurveyAnswer extends Model
{
    protected $fillable = [
        'survey_question_id',
        'value',
    ];

    public function response(): BelongsTo
    {
        return $this->belongsTo(SurveyResponse::class, 'survey_response_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(SurveyQuestion::class, 'survey_question_id');
    }
}
