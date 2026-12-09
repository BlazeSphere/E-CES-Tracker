<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Surveys created by a Super Admin used to get the creator's department, which is
 * null, so department Admins never saw them. Give them their project's department.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('surveys')
            ->whereNull('department')
            ->whereNotNull('project_id')
            ->orderBy('id')
            ->get(['id', 'project_id'])
            ->each(function ($survey) {
                $department = DB::table('projects')->where('id', $survey->project_id)->value('department');

                if ($department !== null) {
                    DB::table('surveys')->where('id', $survey->id)->update(['department' => $department]);
                }
            });
    }

    public function down(): void
    {
        // Data repair only; nothing to undo.
    }
};
