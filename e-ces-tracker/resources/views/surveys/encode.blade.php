<x-layouts.dashboard>
    <div class="max-w-2xl mx-auto p-6 space-y-6">
        <div class="flex justify-between items-start gap-6">
            <div>
                <p class="text-[10px] font-black text-emerald-600 uppercase tracking-widest">Encode paper response</p>
                <h1 class="text-2xl font-bold text-black font-inter tracking-tight">{{ $survey->title }}</h1>
                <p class="text-emerald-900 font-semibold text-sm mt-1">{{ $survey->project->project_name ?? 'Unassigned project' }}</p>
            </div>
            <a href="{{ route('surveys.show', $survey) }}" class="text-gray-500 hover:text-gray-700 font-bold text-sm flex-shrink-0">Back to survey</a>
        </div>

        @if (session('success'))
            <div class="bg-[#1b8c00] text-white px-6 py-4 rounded-xl shadow-lg font-bold">{{ session('success') }}</div>
        @endif

        <p class="text-sm text-gray-600">Type in the answers exactly as written on the paper form. The response is saved with your name as encoder.</p>

        <form method="POST" action="{{ route('surveys.encode.store', $survey) }}" class="space-y-4">
            @csrf
            @include('surveys.public._fields')

            <button type="submit" class="w-full bg-emerald-800 text-white font-black py-4 rounded-2xl shadow-lg hover:bg-emerald-900 transition-colors uppercase tracking-widest text-sm">
                Save response
            </button>
        </form>
    </div>
</x-layouts.dashboard>
