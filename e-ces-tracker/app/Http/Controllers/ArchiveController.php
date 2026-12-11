<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Project;
use App\Models\School;
use App\Models\SchoolTerm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * The Archive page: archived (soft-deleted) projects, scoped by department like every project list.
 */
class ArchiveController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $search = $request->get('search');
        $department = $user->seesAllDepartments() ? $request->get('department') : null;
        $category = $request->get('category');
        $termId = $request->get('term');

        $projects = Project::onlyTrashed()
            ->visibleTo($user)
            ->search($search)
            ->inTerm($termId)
            ->when($department, fn ($q) => $q->where('department', $department))
            ->when($category, fn ($q) => $q->where('category', $category))
            ->with(['user:id,name', 'schoolTerm:id,code'])
            ->withCount('surveys')
            ->withSum('surveys', 'respondents_count')
            ->orderByDesc('deleted_at')
            ->paginate(15)
            ->appends($request->query());

        return view('archive.index', [
            'projects' => $projects,
            'search' => $search,
            'department' => $department,
            'category' => $category,
            'schools' => School::orderBy('code')->get(),
            'categories' => Category::orderBy('name')->get(),
            'terms' => SchoolTerm::ordered(),
            'termId' => $termId,
        ]);
    }

    public function restore(int $id)
    {
        $project = $this->findArchived($id);
        $project->restore();
        AuditLog::record('Project Restored', "Restored project #{$project->id}: {$project->project_name}");

        return redirect()->route('archive.index')
            ->with('success', "\u{201C}{$project->project_name}\u{201D} restored to Projects.")
            ->with('restored_id', $project->id);
    }

    /**
     * Super Admin only (role:0 route). Deletes an archived project for good, together with its
     * surveys, questions, responses and answers (database cascade). The project name must be typed
     * back as confirmation, so a stray request can't delete anything.
     */
    public function destroy(Request $request, int $id)
    {
        $project = $this->findArchived($id);

        $request->validate(
            ['confirm_name' => ['required', 'string', Rule::in([$project->project_name])]],
            ['confirm_name.in' => 'Type the project name exactly to confirm.'],
        );

        $surveys = $project->surveys()->count();
        $responses = (int) $project->surveys()->sum('respondents_count');

        DB::transaction(function () use ($project, $surveys, $responses) {
            AuditLog::record(
                'Project Deleted',
                "Permanently deleted project #{$project->id}: {$project->project_name} ({$surveys} ".str('survey')->plural($surveys).", {$responses} ".str('response')->plural($responses).')'
            );
            $project->forceDelete();
        });

        return redirect()->route('archive.index')->with('success', "\u{201C}{$project->project_name}\u{201D} permanently deleted.");
    }

    /** An archived project the current user may manage; 404 if it isn't archived. */
    private function findArchived(int $id): Project
    {
        $project = Project::onlyTrashed()->findOrFail($id);
        abort_unless(Auth::user()->canAccessDepartment($project->department), 403, 'Unauthorized access to project.');

        return $project;
    }
}
