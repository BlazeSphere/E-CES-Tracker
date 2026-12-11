<?php

namespace App\Http\Controllers;

use App\Models\AdoptedCommunity;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Project;
use App\Models\School;
use App\Models\SchoolTerm;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Project::visibleTo($user);

        // Capture filters from request
        $search = $request->get('search');
        $status = $request->get('status');
        $department = $request->get('department');
        $termId = $request->get('term');

        // Apply Filters
        $query->search($search)
            ->inTerm($termId)
            ->when($status, function ($q) use ($status) {
                $q->where('status', $status);
            })
            ->when($department, function ($q) use ($department) {
                $q->where('department', $department);
            });

        // Fetch counts for stat cards based on filtered query
        $stats = [
            'total' => (clone $query)->count(),
            'completed' => (clone $query)->where('status', Project::STATUS_COMPLETED)->count(),
            'ongoing' => (clone $query)->where('status', Project::STATUS_IN_PROGRESS)->count(),
            'pending' => (clone $query)->where('status', Project::STATUS_PLANNED)->count(),
        ];

        $projects = $query->with(['user', 'adoptedCommunity', 'schoolTerm'])->latest()->paginate(9)->appends($request->all());
        // Lead organizer options: the CES office (no department) can pick anyone.
        $users = $user->seesAllDepartments()
            ? User::orderBy('name')->get()
            : User::where('department', $user->department)->orderBy('name')->get();
        $schools = School::all();
        $communities = AdoptedCommunity::all();
        $categories = Category::orderBy('name')->get();
        $terms = SchoolTerm::ordered();

        // Deep links from the dashboards: ?view={id} opens the details pop-up, ?edit={id}
        // the edit pop-up, ?create=1 the new-project pop-up. Works even when the project
        // isn't on the current page; ids outside the user's department are ignored.
        $openProject = fn (string $key) => $request->filled($key)
            ? Project::visibleTo($user)->with(['user', 'adoptedCommunity', 'schoolTerm'])->find($request->integer($key))
            : null;
        $viewProject = $openProject('view');
        $editProject = $openProject('edit');
        $openCreate = $request->boolean('create');

        return view('projects.index', compact('projects', 'stats', 'users', 'schools', 'communities', 'categories', 'terms', 'termId', 'search', 'status', 'department', 'viewProject', 'editProject', 'openCreate'));
    }

    /**
     * Autocomplete suggestions for the project search boxes (JSON).
     */
    public function suggest(Request $request)
    {
        $term = trim((string) $request->get('q'));

        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $projects = Project::visibleTo(Auth::user())
            ->search($term)
            ->with(['user:id,name', 'adoptedCommunity:id,name'])
            ->orderBy('project_name')
            ->limit(8)
            ->get();

        return response()->json($projects->map(fn (Project $p) => [
            'id' => $p->id,
            'name' => $p->project_name,
            'status' => $p->status,
            'department' => $p->department,
            'department_color' => School::colorFor($p->department),
            'category' => $p->category,
            'person' => $p->user?->name,
            'community' => $p->adoptedCommunity?->name,
            'url' => route('projects.index', ['search' => $p->project_name]),
        ]));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'project_name' => 'required|string|max:255',
            'description' => 'required|string',
            'category' => 'required|string|exists:categories,name',
            'status' => ['required', Rule::in(Project::STATUSES)],
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'budget' => 'nullable|numeric|min:0',
            'user_id' => $this->personInChargeRule(),
            'adopted_community_id' => 'nullable|exists:adopted_communities,id',
            'school_term_id' => 'required|exists:school_terms,id',
            ...$this->departmentRules(),
        ], ['user_id.exists' => 'Pick a person in charge from your department.', 'school_term_id.required' => 'Pick a school term. Terms are added in Settings.']);

        $validated['department'] = $this->resolveDepartment($validated);
        $validated['budget'] ??= 0; // Optional in the form, but the column is NOT NULL.

        Project::create($validated);

        return redirect()->route('projects.index')->with('success', 'Project created successfully.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Project $project)
    {
        $this->authorizeAccess($project);

        $validated = $request->validate([
            'project_name' => 'required|string|max:255',
            'description' => 'required|string',
            'category' => 'required|string|exists:categories,name',
            'status' => ['required', Rule::in(Project::STATUSES)],
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'budget' => 'nullable|numeric|min:0',
            'user_id' => $this->personInChargeRule(),
            'adopted_community_id' => 'nullable|exists:adopted_communities,id',
            'school_term_id' => 'required|exists:school_terms,id',
            ...$this->departmentRules(),
        ], ['user_id.exists' => 'Pick a person in charge from your department.', 'school_term_id.required' => 'Pick a school term. Terms are added in Settings.']);

        $validated['department'] = $this->resolveDepartment($validated);
        $validated['budget'] ??= 0; // Optional in the form, but the column is NOT NULL.

        $project->update($validated);

        return redirect()->route('projects.index')->with('success', 'Project updated successfully.');
    }

    /**
     * Remove the specified resource from storage. (Archive/Soft Delete)
     */
    public function destroy(Project $project)
    {
        $this->authorizeAccess($project);
        $project->delete();
        AuditLog::record('Project Archived', "Archived project #{$project->id}: {$project->project_name}");

        // Restoring happens on the Archive page (ArchiveController).
        return redirect()->route('projects.index')
            ->with('success', 'Project archived.')
            ->with('archived_link', true);
    }

    /**
     * Printable single-project report, streamed as an A4 PDF.
     * Archived projects 404 through route-model binding.
     */
    public function report(Project $project)
    {
        $this->authorizeAccess($project);

        $project->load(['user', 'adoptedCommunity', 'surveys' => fn ($q) => $q->withCount('questions')]);
        $school = School::where('code', $project->department)->first();

        return Pdf::loadView('projects.report', compact('project', 'school'))
            ->setPaper('a4')
            ->stream('project-report-'.$project->id.'.pdf');
    }

    /**
     * The CES office must pick a school. For Admins the field is ignored.
     */
    protected function departmentRules(): array
    {
        return Auth::user()->seesAllDepartments()
            ? ['department' => 'required|string|exists:schools,code']
            : [];
    }

    /**
     * Person in charge. An Admin may only pick someone from their own department,
     * the same people the dropdown offers them. The CES office may pick anyone.
     */
    protected function personInChargeRule(): array
    {
        $user = Auth::user();

        return ['required', $user->seesAllDepartments()
            ? Rule::exists('users', 'id')
            : Rule::exists('users', 'id')->where('department', $user->department)];
    }

    /**
     * CES office: the chosen school. Admin: always their own department.
     */
    protected function resolveDepartment(array $validated): ?string
    {
        return Auth::user()->seesAllDepartments()
            ? $validated['department']
            : Auth::user()->department;
    }

    /**
     * Internal helper to authorize department-level access.
     */
    protected function authorizeAccess(Project $project)
    {
        abort_unless(Auth::user()->canAccessDepartment($project->department), 403, 'Unauthorized access to project.');
    }
}
