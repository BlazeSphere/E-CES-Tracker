<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Project;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The Archive page: archived (soft-deleted) projects, scoped by department like every project list.
 */
class ArchiveController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $search = $request->get('search');
        $department = $user->isSuperAdmin() ? $request->get('department') : null;
        $category = $request->get('category');

        $projects = Project::onlyTrashed()
            ->visibleTo($user)
            ->search($search)
            ->when($department, fn ($q) => $q->where('department', $department))
            ->when($category, fn ($q) => $q->where('category', $category))
            ->with('user:id,name')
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

    /** An archived project the current user may manage; 404 if it isn't archived. */
    private function findArchived(int $id): Project
    {
        $project = Project::onlyTrashed()->findOrFail($id);
        abort_unless(Auth::user()->canAccessDepartment($project->department), 403, 'Unauthorized access to project.');

        return $project;
    }
}
