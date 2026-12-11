<?php

namespace App\Http\Controllers;

use App\Models\AdoptedCommunity;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Project;
use App\Models\School;
use App\Models\SchoolTerm;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    /**
     * Display a listing of the settings.
     */
    public function index()
    {
        return view('settings.index', [
            'schools' => School::all(),
            'communities' => AdoptedCommunity::all(),
            'categories' => Category::withCount(['projects' => fn ($q) => $q->withTrashed()])->orderBy('name')->get(),
            'terms' => SchoolTerm::withCount(['projects' => fn ($q) => $q->withTrashed()])
                ->orderByDesc('start_year')->orderByDesc('semester')->get()
                // How many projects "Set as current" would archive, shown in its confirmation.
                ->each(fn (SchoolTerm $term) => $term->archivable_count = $this->archivableBefore($term)->count()),
        ]);
    }

    /**
     * Store or update a school term. The code (2526-A) is built from the year and semester.
     * Projects without a term whose start date (or, without one, created date) falls inside
     * the term's dates are assigned to it. The first term ever saved becomes current.
     */
    public function storeTerm(Request $request)
    {
        $validated = $request->validate([
            'id' => 'nullable|exists:school_terms,id',
            'start_year' => 'required|integer|min:2000|max:2098',
            'semester' => ['required', Rule::in(array_keys(SchoolTerm::SEMESTERS))],
            'starts_on' => 'required|date',
            'ends_on' => 'required|date|after:starts_on',
        ]);

        $code = SchoolTerm::codeFor($validated['start_year'], $validated['semester']);
        $id = $validated['id'] ?? null;

        if (SchoolTerm::where('code', $code)->whereKeyNot($id)->exists()) {
            return $this->termError("{$code} already exists.");
        }

        $overlap = SchoolTerm::whereKeyNot($id)
            ->where('starts_on', '<=', $validated['ends_on'])
            ->where('ends_on', '>=', $validated['starts_on'])
            ->first();
        if ($overlap) {
            return $this->termError("Its dates overlap {$overlap->code}.");
        }

        DB::transaction(function () use ($validated, $code, $id) {
            $term = SchoolTerm::updateOrCreate(['id' => $id], [
                'code' => $code,
                'start_year' => $validated['start_year'],
                'semester' => $validated['semester'],
                'starts_on' => $validated['starts_on'],
                'ends_on' => $validated['ends_on'],
            ]);

            if (! SchoolTerm::where('is_current', true)->exists()) {
                $term->update(['is_current' => true]);
            }

            [$from, $to] = [$term->starts_on->toDateString(), $term->ends_on->toDateString()];
            Project::withTrashed()->whereNull('school_term_id')
                ->where(fn ($q) => $q->whereBetween('start_date', [$from, $to])
                    ->orWhere(fn ($q) => $q->whereNull('start_date')->whereBetween('created_at', [$from, $term->ends_on->endOfDay()])))
                ->update(['school_term_id' => $term->id]);
        });

        return redirect()->route('settings.index', ['tab' => 'terms'])->with('success', "Term {$code} saved.");
    }

    /**
     * Make a term current. Its start marks the end of every earlier term, so their Completed
     * projects are archived now. Unfinished ones keep their term and stay active.
     */
    public function setCurrentTerm(SchoolTerm $term)
    {
        $archived = DB::transaction(function () use ($term) {
            SchoolTerm::where('is_current', true)->update(['is_current' => false]);
            $term->update(['is_current' => true]);

            $archived = $this->archivableBefore($term)->get();
            $archived->each->delete();

            AuditLog::record('Term Changed', "Set {$term->code} as the current term; archived {$archived->count()} completed "
                .str('project')->plural($archived->count()).' of earlier terms');

            return $archived->count();
        });

        return redirect()->route('settings.index', ['tab' => 'terms'])
            ->with('success', "{$term->code} is now the current term. {$archived} completed ".str('project')->plural($archived).' archived.');
    }

    /**
     * Delete a term, unless it is current or a project (archived included) uses it.
     */
    public function destroyTerm(SchoolTerm $term)
    {
        $inUse = $term->projects()->withTrashed()->count();

        if ($term->is_current || $inUse > 0) {
            return $this->termError($term->is_current
                ? "Cannot delete {$term->code}: it is the current term."
                : "Cannot delete {$term->code}: used by {$inUse} ".str('project')->plural($inUse).'.');
        }

        $term->delete();

        return redirect()->route('settings.index', ['tab' => 'terms'])->with('success', "Term {$term->code} deleted.");
    }

    /** Completed, not yet archived projects of terms that start before $term. */
    private function archivableBefore(SchoolTerm $term)
    {
        return Project::where('status', Project::STATUS_COMPLETED)
            ->whereIn('school_term_id', SchoolTerm::where('starts_on', '<', $term->starts_on)->select('id'));
    }

    private function termError(string $message)
    {
        return redirect()->route('settings.index', ['tab' => 'terms'])->withInput()->withErrors(['term' => $message]);
    }

    /**
     * Store or rename a category. A rename also updates every project
     * that uses the old name, in the same transaction.
     */
    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'id' => 'nullable|exists:categories,id',
            'name' => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($request->id)],
        ]);

        DB::transaction(function () use ($validated) {
            $category = Category::find($validated['id'] ?? null);

            if (! $category) {
                Category::create(['name' => $validated['name']]);

                return;
            }

            $oldName = $category->name;
            $category->update(['name' => $validated['name']]);

            Project::withTrashed()
                ->where('category', $oldName)
                ->update(['category' => $validated['name']]);
        });

        return redirect()->route('settings.index', ['tab' => 'categories'])->with('success', 'Category saved successfully!');
    }

    /**
     * Delete a category, unless a project (including archived ones) still uses it.
     */
    public function destroyCategory(Category $category)
    {
        $inUse = Project::withTrashed()->where('category', $category->name)->count();

        if ($inUse > 0) {
            return redirect()->route('settings.index', ['tab' => 'categories'])
                ->withErrors(['category' => "Cannot delete \"{$category->name}\": used by {$inUse} ".str('project')->plural($inUse).'.']);
        }

        $category->delete();

        return redirect()->route('settings.index', ['tab' => 'categories'])->with('success', 'Category deleted successfully!');
    }

    /**
     * Store or update a school.
     */
    public function storeSchool(Request $request)
    {
        $validated = $request->validate([
            'id' => 'nullable|exists:schools,id',
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:schools,code,'.$request->id,
            'description' => 'nullable|string',
        ]);

        // Users, projects and surveys store the school *code*, so a code change moves them too.
        DB::transaction(function () use ($validated) {
            $school = School::find($validated['id'] ?? null);

            if (! $school) {
                School::create($validated);

                return;
            }

            $oldCode = $school->code;
            $school->update($validated);

            if ($oldCode !== $school->code) {
                $new = ['department' => $school->code];
                User::where('department', $oldCode)->update($new);
                Project::withTrashed()->where('department', $oldCode)->update($new);
                Survey::where('department', $oldCode)->update($new);
            }
        });

        return redirect()->route('settings.index', ['tab' => 'schools'])->with('success', 'School saved successfully!');
    }

    /**
     * Store or update a community.
     */
    public function storeCommunity(Request $request)
    {
        $validated = $request->validate([
            'id' => 'nullable|exists:adopted_communities,id',
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:adopted_communities,code,'.$request->id,
            'address' => 'required|string|max:255',
        ]);

        AdoptedCommunity::updateOrCreate(
            ['id' => $request->id],
            $validated
        );

        return redirect()->route('settings.index')->with('success', 'Community saved successfully!');
    }

    /**
     * Delete a school, unless a user, project (including archived ones) or survey still uses its code.
     */
    public function destroySchool(School $school)
    {
        $usage = collect([
            'user' => User::where('department', $school->code)->count(),
            'project' => Project::withTrashed()->where('department', $school->code)->count(),
            'survey' => Survey::where('department', $school->code)->count(),
        ])->filter();

        if ($usage->isNotEmpty()) {
            $parts = $usage->map(fn ($count, $noun) => $count.' '.str($noun)->plural($count))->values();

            return redirect()->route('settings.index', ['tab' => 'schools'])
                ->withErrors(['school' => "Cannot delete \"{$school->code}\": used by {$parts->join(', ', ' and ')}."]);
        }

        $school->delete();

        return redirect()->route('settings.index', ['tab' => 'schools'])->with('success', 'School deleted successfully!');
    }

    /**
     * Delete a community.
     */
    public function destroyCommunity(AdoptedCommunity $community)
    {
        $community->delete();

        return redirect()->route('settings.index')->with('success', 'Community deleted successfully!');
    }
}
