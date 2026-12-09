<?php

namespace App\Http\Controllers;

use App\Models\AdoptedCommunity;
use App\Models\Category;
use App\Models\Project;
use App\Models\School;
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
        ]);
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
