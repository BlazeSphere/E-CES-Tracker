<x-layouts.dashboard>
    <div class="max-w-4xl mx-auto p-6 space-y-8">
        <!-- Header -->
        <div class="flex justify-between items-start gap-6">
            <div>
                <h1 class="text-4xl font-bold text-black font-inter tracking-tight">{{ $survey->title }}</h1>
                <p class="text-emerald-900 font-semibold text-base font-inter mt-1">
                    {{ $survey->project->project_name ?? 'Unassigned project' }}
                </p>
            </div>
            <div class="flex items-center gap-4 flex-shrink-0">
                <a href="{{ route('surveys.index') }}" class="text-gray-500 hover:text-gray-700 font-bold text-sm flex items-center gap-2 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                    Back to List
                </a>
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
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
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
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Created</p>
                    <p class="text-sm font-bold text-gray-900">{{ $survey->created_at->format('M d, Y') }}</p>
                </div>
            </div>

            <div>
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Description</p>
                <p class="text-sm text-gray-700 whitespace-pre-line">{{ $survey->description ?: 'No description provided' }}</p>
            </div>
        </div>

        <!-- Questions -->
        <div class="bg-white border-2 border-emerald-100 rounded-2xl p-8 shadow-sm space-y-6">
            <div class="flex items-center justify-between border-b border-emerald-50 pb-4">
                <h3 class="text-lg font-bold text-gray-900">Questions</h3>
                <span class="text-xs font-bold text-gray-500">{{ $survey->questions->count() }} {{ str('question')->plural($survey->questions->count()) }}</span>
            </div>

            <ol class="space-y-4">
                @forelse($survey->questions as $question)
                    <li class="bg-gray-50 border border-emerald-50 rounded-xl p-5">
                        <div class="flex justify-between items-start gap-4">
                            <p class="text-sm font-bold text-gray-900">
                                <span class="text-emerald-700 mr-1">{{ $loop->iteration }}.</span>
                                {{ $question->question_text }}
                                @if($question->is_required)
                                    <span class="text-red-500" title="Required">*</span>
                                @endif
                            </p>
                            <span class="flex-shrink-0 px-2 py-0.5 bg-white border border-gray-200 rounded text-[10px] font-bold text-gray-500 uppercase tracking-widest">
                                {{ str_replace('_', ' ', $question->type) }}
                            </span>
                        </div>

                        @if($question->type === 'multiple_choice' && ! empty($question->choices))
                            <ul class="mt-3 space-y-1 pl-6 list-disc text-sm text-gray-600">
                                @foreach($question->choices as $choice)
                                    <li>{{ $choice }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @empty
                    <li class="text-sm text-gray-400 italic text-center py-6">This survey has no questions.</li>
                @endforelse
            </ol>
        </div>

        <p class="text-xs text-gray-400 text-center">Response collection and results are not available yet.</p>
    </div>
</x-layouts.dashboard>
