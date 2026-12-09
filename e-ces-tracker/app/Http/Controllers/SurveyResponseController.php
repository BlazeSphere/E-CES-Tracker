<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use App\Models\SurveyResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Collecting answers: the public form reached through a survey's share link,
 * staff encoding of paper forms, and deleting a single bad response.
 */
class SurveyResponseController extends Controller
{
    /** Remembers on this device that the survey was answered (one year). */
    private const COOKIE_MINUTES = 60 * 24 * 365;

    public function show(string $token)
    {
        $survey = $this->findByToken($token);

        if (! $survey->isAcceptingResponses()) {
            return $this->message($survey, 'closed');
        }

        if ($this->alreadyAnswered($survey)) {
            return $this->message($survey, 'already');
        }

        return view('surveys.public.form', compact('survey'));
    }

    public function store(Request $request, string $token)
    {
        $survey = $this->findByToken($token);

        if (! $survey->isAcceptingResponses()) {
            return $this->message($survey, 'closed');
        }

        if ($this->alreadyAnswered($survey)) {
            return $this->message($survey, 'already');
        }

        $this->record($request, $survey);

        Cookie::queue($this->cookieName($survey), '1', self::COOKIE_MINUTES);

        return redirect()->route('surveys.public.thanks', $survey->public_token);
    }

    public function thanks(string $token)
    {
        return $this->message($this->findByToken($token), 'thanks');
    }

    /** Staff typing in a paper form. Not limited by the one-per-device cookie. */
    public function encode(Survey $survey)
    {
        $this->authorizeEncoding($survey);
        $survey->load(['questions', 'project.adoptedCommunity']);

        return view('surveys.encode', compact('survey'));
    }

    public function storeEncoded(Request $request, Survey $survey)
    {
        $this->authorizeEncoding($survey);

        $this->record($request, $survey, Auth::id());

        return redirect()->route('surveys.encode', $survey)->with('success', 'Response encoded. You can enter the next form.');
    }

    public function destroy(Survey $survey, SurveyResponse $response)
    {
        abort_unless(Auth::user()->canAccessDepartment($survey->department), 403);

        DB::transaction(function () use ($survey, $response) {
            $response->delete();
            $survey->recalculateStats();
        });

        return redirect()->route('surveys.show', $survey)->with('success', 'Response deleted.');
    }

    /** Validate the answers against the survey's questions and store them. */
    private function record(Request $request, Survey $survey, ?int $encodedBy = null): SurveyResponse
    {
        $survey->loadMissing('questions');

        $rules = ['respondent_name' => 'nullable|string|max:255'];
        $attributes = [];

        foreach ($survey->questions as $i => $question) {
            $key = "answers.{$question->id}";
            $attributes[$key] = 'question '.($i + 1);

            $rules[$key] = array_merge(
                [$question->is_required ? 'required' : 'nullable'],
                match ($question->type) {
                    'scale' => ['integer', 'between:1,5'],
                    'multiple_choice' => ['string', Rule::in($question->choices ?? [])],
                    default => ['string', 'max:2000'],
                },
            );
        }

        $validated = $request->validate($rules, [], $attributes);

        return DB::transaction(function () use ($survey, $validated, $encodedBy) {
            $response = $survey->responses()->create([
                'respondent_name' => $validated['respondent_name'] ?? null,
                'encoded_by' => $encodedBy,
            ]);

            foreach ($survey->questions as $question) {
                $value = $validated['answers'][$question->id] ?? null;

                if (filled($value)) {
                    $response->answers()->create([
                        'survey_question_id' => $question->id,
                        'value' => (string) $value,
                    ]);
                }
            }

            $survey->recalculateStats();

            return $response;
        });
    }

    /** Drafts are still being built; active and closed surveys can take paper forms, unless the project is archived. */
    private function authorizeEncoding(Survey $survey): void
    {
        abort_unless(Auth::user()->canAccessDepartment($survey->department), 403);
        abort_if($survey->status === 'draft', 403, 'Draft surveys cannot take responses yet.');
        abort_if($survey->projectIsArchived(), 403, "This survey's project is archived.");
    }

    private function findByToken(string $token): Survey
    {
        return Survey::where('public_token', $token)
            ->with(['questions', 'project.adoptedCommunity'])
            ->firstOrFail();
    }

    private function alreadyAnswered(Survey $survey): bool
    {
        return request()->cookie($this->cookieName($survey)) !== null;
    }

    private function cookieName(Survey $survey): string
    {
        return 'survey_answered_'.$survey->id;
    }

    private function message(Survey $survey, string $kind)
    {
        return view('surveys.public.message', compact('survey', 'kind'));
    }
}
