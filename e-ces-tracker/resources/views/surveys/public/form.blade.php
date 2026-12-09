<x-layouts.public :title="$survey->title">
    <div class="space-y-6">
        @include('surveys.public._intro')

        <form method="POST" action="{{ route('surveys.public.store', $survey->public_token) }}" class="space-y-4">
            @csrf
            @include('surveys.public._fields')

            <button type="submit" class="w-full bg-[#1b8c00] text-white font-bold text-lg py-4 rounded-2xl shadow-lg hover:bg-[#167000] transition-colors">
                {{ __('survey.submit') }}
            </button>
        </form>
    </div>
</x-layouts.public>
