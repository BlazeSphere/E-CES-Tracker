{{-- $kind: thanks | closed | already --}}
<x-layouts.public :title="$survey->title">
    <div class="bg-white rounded-2xl border border-gray-200 p-8 text-center space-y-3">
        <div class="w-14 h-14 mx-auto rounded-full flex items-center justify-center {{ $kind === 'closed' ? 'bg-gray-100 text-gray-500' : 'bg-green-100 text-[#1b8c00]' }}">
            @if ($kind === 'closed')
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            @else
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
            @endif
        </div>
        <h1 class="text-2xl font-bold text-gray-900">{{ __("survey.{$kind}_title") }}</h1>
        <p class="text-gray-600">{{ __("survey.{$kind}_body") }}</p>
        <p class="text-sm text-gray-400 pt-2">{{ $survey->title }}</p>
    </div>
</x-layouts.public>
