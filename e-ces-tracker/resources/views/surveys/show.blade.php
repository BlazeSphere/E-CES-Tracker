<x-layouts.dashboard>
    <div class="max-w-4xl mx-auto p-6 space-y-8">
        <!-- Header -->
        <div class="flex justify-between items-start gap-6">
            <div>
                <h1 class="text-4xl font-bold text-black font-inter tracking-tight">{{ $survey->title }}</h1>
                <p class="text-emerald-900 font-semibold text-base font-inter mt-1">
                    {{ $survey->project->project_name ?? 'Unassigned project' }}
                    @if($survey->projectIsArchived()) <x-archived-badge /> @endif
                </p>
            </div>
            <div class="flex items-center gap-4 flex-shrink-0">
                <a href="{{ route('surveys.index') }}" class="text-gray-500 hover:text-gray-700 font-bold text-sm flex items-center gap-2 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                    Back to List
                </a>
                @if($survey->status !== 'draft' && ! $survey->projectIsArchived())
                    <a href="{{ route('surveys.encode', $survey) }}" class="border-2 border-emerald-800 text-emerald-800 px-5 py-2 rounded-xl text-sm font-bold hover:bg-emerald-50 transition-colors">
                        Encode Response
                    </a>
                @endif
                <a href="{{ route('surveys.edit', $survey) }}" class="bg-emerald-800 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-md hover:bg-emerald-900 transition-colors">
                    Edit Survey
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-[#1b8c00] text-white px-6 py-4 rounded-xl shadow-lg font-bold">
                {{ session('success') }}
            </div>
        @endif

        <!-- Details -->
        <div class="bg-white border-2 border-emerald-100 rounded-2xl p-8 shadow-sm space-y-6">
            <div class="grid grid-cols-2 md:grid-cols-5 gap-6">
                <div>
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Status</p>
                    <span class="inline-flex px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-widest
                        @switch($survey->status)
                            @case('active') bg-emerald-100 text-emerald-700 @break
                            @case('closed') bg-red-100 text-red-700 @break
                            @default bg-gray-100 text-gray-600
                        @endswitch">
                        {{ $survey->status }}
                    </span>
                </div>
                <div>
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Department</p>
                    <p class="text-sm font-bold text-gray-900">{{ $survey->department ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Created By</p>
                    <p class="text-sm font-bold text-gray-900">{{ $survey->creator->name ?? 'Unknown' }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Responses</p>
                    <p class="text-sm font-bold text-gray-900">{{ $survey->respondents_count }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Satisfaction</p>
                    <p class="text-sm font-bold text-gray-900">{{ $survey->respondents_count ? number_format($survey->satisfaction_score, 2).' / 5' : '—' }}</p>
                </div>
            </div>

            <div>
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Description</p>
                <p class="text-sm text-gray-700 whitespace-pre-line">{{ $survey->description ?: 'No description provided' }}</p>
            </div>
        </div>

        <!-- Share -->
        @php $shareUrl = route('surveys.public.show', $survey->public_token); @endphp
        <div class="bg-white border-2 border-emerald-100 rounded-2xl p-8 shadow-sm"
             x-data="{ copied: false, copy() { navigator.clipboard.writeText(@js($shareUrl)); this.copied = true; setTimeout(() => this.copied = false, 2000) } }">
            <div class="flex flex-col md:flex-row gap-8 items-start">
                <div class="flex-1 space-y-4 min-w-0">
                    <h3 class="text-lg font-bold text-gray-900">Share with respondents</h3>
                    @if($survey->projectIsArchived())
                        <p class="text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-4 py-3">
                            This survey's project is <strong>archived</strong>, so the link doesn't accept responses. Restore the project to reopen it.
                        </p>
                    @elseif(! $survey->isAcceptingResponses())
                        <p class="text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-4 py-3">
                            This link only accepts responses while the survey is <strong>Active</strong>. It's {{ $survey->status }} right now.
                        </p>
                    @endif
                    <div class="flex gap-2">
                        <input type="text" readonly value="{{ $shareUrl }}" aria-label="Survey link" class="flex-1 min-w-0 rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-700">
                        <button type="button" @click="copy()" class="bg-emerald-800 text-white px-5 rounded-xl text-sm font-bold hover:bg-emerald-900 transition-colors flex-shrink-0" x-text="copied ? 'Copied!' : 'Copy link'"></button>
                    </div>
                    <p class="text-xs text-gray-500">Anyone with this link can answer without logging in. Print the QR code for the venue so participants can scan it with their phones.</p>
                </div>
                <div class="flex flex-col items-center gap-3 flex-shrink-0">
                    <canvas id="survey-qr" class="border border-gray-100 rounded-xl" width="180" height="180"></canvas>
                    <a id="survey-qr-download" download="survey-{{ $survey->id }}-qr.png" href="#" class="text-sm font-bold text-emerald-800 hover:underline">Download QR code</a>
                </div>
            </div>
        </div>

        <!-- Questions and results -->
        <div class="bg-white border-2 border-emerald-100 rounded-2xl p-8 shadow-sm space-y-6">
            <div class="flex items-center justify-between border-b border-emerald-50 pb-4">
                <h3 class="text-lg font-bold text-gray-900">Questions &amp; Results</h3>
                <span class="text-xs font-bold text-gray-500">{{ $survey->questions->count() }} {{ str('question')->plural($survey->questions->count()) }}</span>
            </div>

            <ol class="space-y-4">
                @forelse($survey->questions as $question)
                    @php $result = $results[$question->id]; @endphp
                    <li class="bg-gray-50 border border-emerald-50 rounded-xl p-5 space-y-4">
                        <div class="flex justify-between items-start gap-4">
                            <p class="text-sm font-bold text-gray-900">
                                <span class="text-emerald-700 mr-1">{{ $loop->iteration }}.</span>
                                {{ $question->question_text }}
                                @if($question->is_required)
                                    <span class="text-red-500" title="Required">*</span>
                                @endif
                            </p>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <span class="text-[10px] font-bold text-gray-400">{{ $result['count'] }} {{ str('answer')->plural($result['count']) }}</span>
                                <span class="px-2 py-0.5 bg-white border border-gray-200 rounded text-[10px] font-bold text-gray-500 uppercase tracking-widest">
                                    {{ str_replace('_', ' ', $question->type) }}
                                </span>
                            </div>
                        </div>

                        @switch($question->type)
                            @case('scale')
                                @if($result['count'])
                                    <p class="text-sm text-gray-700">Average: <strong class="text-emerald-800 text-lg">{{ number_format($result['average'], 2) }}</strong> / 5</p>
                                    <div class="space-y-1.5">
                                        @foreach(array_reverse($result['distribution'], true) as $rating => $n)
                                            @include('surveys._bar', ['label' => $rating, 'n' => $n, 'total' => $result['count']])
                                        @endforeach
                                    </div>
                                @endif
                                @break

                            @case('multiple_choice')
                                <div class="space-y-1.5">
                                    @foreach($result['counts'] as $choice => $n)
                                        @include('surveys._bar', ['label' => $choice, 'n' => $n, 'total' => $result['count']])
                                    @endforeach
                                </div>
                                @break

                            @default
                                @if($result['count'])
                                    <ul class="max-h-60 overflow-y-auto space-y-2">
                                        @foreach($result['answers'] as $answer)
                                            <li class="bg-white border border-gray-100 rounded-lg px-3 py-2 text-sm text-gray-700 whitespace-pre-line">{{ $answer }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                        @endswitch

                        @if(! $result['count'])
                            <p class="text-xs text-gray-400 italic">No answers yet.</p>
                        @endif
                    </li>
                @empty
                    <li class="text-sm text-gray-400 italic text-center py-6">This survey has no questions.</li>
                @endforelse
            </ol>
        </div>

        <!-- Individual responses -->
        <div class="bg-white border-2 border-emerald-100 rounded-2xl p-8 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-emerald-50 pb-4">
                <h3 class="text-lg font-bold text-gray-900">Responses</h3>
                <span class="text-xs font-bold text-gray-500">{{ $responses->total() }} total</span>
            </div>

            @forelse($responses as $response)
                <details class="group border border-gray-100 rounded-xl">
                    <summary class="flex items-center justify-between gap-4 px-4 py-3 cursor-pointer list-none">
                        <div class="flex items-center gap-3 min-w-0">
                            <svg class="w-4 h-4 text-gray-400 transition-transform group-open:rotate-90 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                            <span class="font-bold text-sm text-gray-900 truncate">{{ $response->respondent_name ?: 'Anonymous' }}</span>
                            @if($response->encoded_by)
                                <span class="px-2 py-0.5 bg-amber-50 border border-amber-200 rounded text-[10px] font-bold text-amber-700 uppercase tracking-widest flex-shrink-0"
                                      title="Encoded by {{ $response->encoder->name ?? 'a deleted user' }}">Encoded</span>
                            @endif
                        </div>
                        <span class="text-xs text-gray-500 flex-shrink-0">{{ $response->created_at->format('M d, Y g:i A') }}</span>
                    </summary>
                    <div class="px-4 pb-4 pt-1 space-y-3 border-t border-gray-100">
                        @php $byQuestion = $response->answers->keyBy('survey_question_id'); @endphp
                        <dl class="space-y-2 text-sm">
                            @foreach($survey->questions as $question)
                                <div>
                                    <dt class="text-gray-500">{{ $loop->iteration }}. {{ $question->question_text }}</dt>
                                    <dd class="font-semibold text-gray-900 whitespace-pre-line">{{ $byQuestion[$question->id]->value ?? '—' }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        <div class="flex items-center justify-between pt-2">
                            <p class="text-xs text-gray-400">
                                @if($response->encoded_by) Encoded by {{ $response->encoder->name ?? 'a deleted user' }} @else Submitted online @endif
                            </p>
                            <form method="POST" action="{{ route('surveys.responses.destroy', [$survey, $response]) }}"
                                  onsubmit="return confirm('Delete this response? This cannot be undone, and the survey\'s counts will be recalculated.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-bold text-red-600 hover:text-red-800">Delete response</button>
                            </form>
                        </div>
                    </div>
                </details>
            @empty
                <p class="text-sm text-gray-400 italic text-center py-6">No responses yet.</p>
            @endforelse

            {{ $responses->links() }}
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/qrious@4.0.2/dist/qrious.min.js"></script>
    <script>
        (function () {
            const canvas = document.getElementById('survey-qr');
            if (!window.QRious || !canvas) return;
            const qr = new QRious({ element: canvas, value: @js($shareUrl), size: 600, padding: 24 });
            canvas.style.width = '180px';
            canvas.style.height = '180px';
            document.getElementById('survey-qr-download').href = qr.toDataURL('image/png');
        })();
    </script>
</x-layouts.dashboard>
