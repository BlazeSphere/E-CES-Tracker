<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\SchoolTerm;
use App\Models\Survey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SurveyController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $termId = $request->get('term');
        // A survey's term is its project's term.
        $query = Survey::visibleTo($user)->inTerm($termId)->with(['creator', 'project.schoolTerm']);

        if ($request->has('project_id') && $request->project_id != '') {
            $query->where('project_id', $request->project_id);
        }

        $surveys = $query->withCount('questions')->latest()->paginate(10)->appends($request->all());

        // Projects for the filter dropdown, narrowed to the chosen term.
        $projects = Project::visibleTo($user)->inTerm($termId)->get();
        $selectedProject = $request->project_id;
        $terms = SchoolTerm::ordered();

        return view('surveys.index', compact('surveys', 'projects', 'selectedProject', 'terms', 'termId'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $projects = Project::visibleTo(Auth::user())->with('schoolTerm')->latest()->get();

        return view('surveys.create', compact('projects'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:draft,active,closed',
            'questions' => 'required|array|min:1',
            'questions.*.question_text' => 'required|string|max:255',
            'questions.*.type' => 'required|in:text,scale,multiple_choice',
            'questions.*.is_required' => 'nullable',
            'questions.*.choices' => 'nullable|array',
            'questions.*.choices.*' => 'nullable|string|max:255',
        ], [], [
            // Readable names for the error banner instead of "questions.0.question_text".
            'questions' => 'questions',
            'questions.*.question_text' => 'question text',
            'questions.*.type' => 'question type',
            'questions.*.choices.*' => 'choice',
        ]);

        // Admins may only attach surveys to their own department's projects.
        // The survey inherits the project's department, so it is visible to that
        // department even when a Super Admin (who has no department) created it.
        $project = Project::visibleTo(Auth::user())->findOrFail($validated['project_id']);

        try {
            DB::transaction(function () use ($validated, $project) {
                $survey = Survey::create([
                    'project_id' => $project->id,
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                    'status' => $validated['status'],
                    'department' => $project->department,
                    'created_by' => auth()->id(),
                    'form_data' => json_encode([]),
                ]);

                foreach ($validated['questions'] as $questionData) {
                    $survey->questions()->create([
                        'question_text' => $questionData['question_text'],
                        'type' => $questionData['type'],
                        'is_required' => isset($questionData['is_required']) ? filter_var($questionData['is_required'], FILTER_VALIDATE_BOOLEAN) : false,
                        'choices' => $questionData['type'] === 'multiple_choice' ? ($questionData['choices'] ?? []) : null,
                    ]);
                }
            });

            return redirect()->route('surveys.index')->with('success', 'Survey built and saved successfully!');

        } catch (\Throwable $e) {
            // Log the real cause for the developers; never show database details to the user.
            report($e);

            return back()->withErrors(['error' => 'The survey could not be saved. Please try again. If it keeps happening, contact the CES office.'])->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Survey $survey)
    {
        $this->authorizeSurvey($survey);
        $survey->load(['questions', 'project', 'creator']);

        $results = $survey->results();
        $responses = $survey->responses()
            ->with(['answers', 'encoder'])
            ->latest()
            ->paginate(20);

        return view('surveys.show', compact('survey', 'results', 'responses'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Survey $survey)
    {
        $this->authorizeSurvey($survey);

        return view('surveys.edit', compact('survey'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Survey $survey)
    {
        $this->authorizeSurvey($survey);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:draft,active,closed',
        ]);

        $survey->update($validated);

        return redirect()->route('surveys.show', $survey)->with('success', 'Survey updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Survey $survey)
    {
        $this->authorizeSurvey($survey);

        $survey->delete();

        return redirect()->route('surveys.index')->with('success', 'Survey deleted successfully.');
    }

    /**
     * Admins may only touch surveys from their own department.
     */
    protected function authorizeSurvey(Survey $survey): void
    {
        abort_unless(Auth::user()->canAccessDepartment($survey->department), 403);
    }
}
