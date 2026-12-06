<?php

namespace App\Exports;

use App\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class ProjectReportExport implements FromView, ShouldAutoSize
{
    /**
     * @param  Collection<int, Project>  $projects  Already filtered and scoped by ReportController.
     */
    public function __construct(public Collection $projects) {}

    public function view(): View
    {
        return view('exports.projects', ['projects' => $this->projects]);
    }
}
