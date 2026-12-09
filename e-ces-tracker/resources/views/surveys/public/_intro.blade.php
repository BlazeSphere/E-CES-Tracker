{{-- Survey title, description, project and community. Expects $survey. --}}
<div class="space-y-2">
    <h1 class="text-2xl font-bold text-gray-900">{{ $survey->title }}</h1>
    @if (filled($survey->description))
        <p class="text-gray-600 whitespace-pre-line">{{ $survey->description }}</p>
    @endif
    <dl class="text-sm text-gray-600 pt-1 space-y-0.5">
        @if ($survey->project)
            <div><dt class="inline font-semibold">{{ __('survey.project') }}:</dt> <dd class="inline">{{ $survey->project->project_name }}</dd></div>
        @endif
        @if ($survey->project?->adoptedCommunity)
            <div><dt class="inline font-semibold">{{ __('survey.community') }}:</dt> <dd class="inline">{{ $survey->project->adoptedCommunity->name }}</dd></div>
        @endif
    </dl>
</div>
