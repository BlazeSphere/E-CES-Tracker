<?php

namespace App\Models;

use App\Models\Concerns\BelongsToDepartment;
use Illuminate\Database\Eloquent\Model;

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

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function questions()
    {
        return $this->hasMany(SurveyQuestion::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
