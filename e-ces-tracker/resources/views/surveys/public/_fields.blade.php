{{-- Answer fields shared by the public form and staff encoding. Expects $survey with questions loaded. --}}
@if ($errors->any())
    <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3 text-sm font-semibold">
        {{ __('survey.errors') }}
    </div>
@endif

<div class="bg-white rounded-2xl border border-gray-200 p-5 space-y-2">
    <label for="respondent_name" class="block text-sm font-bold text-gray-800">{{ __('survey.name_label') }}</label>
    <input type="text" id="respondent_name" name="respondent_name" value="{{ old('respondent_name') }}" maxlength="255"
           class="w-full rounded-xl border border-gray-300 px-4 py-3 text-base focus:border-[#1b8c00] focus:ring-[#1b8c00]">
    <p class="text-xs text-gray-500">{{ __('survey.name_hint') }}</p>
    @error('respondent_name') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
</div>

@foreach ($survey->questions as $question)
    @php $field = "answers[{$question->id}]"; $key = "answers.{$question->id}"; @endphp
    <fieldset class="bg-white rounded-2xl border p-5 space-y-3 {{ $errors->has($key) ? 'border-red-300' : 'border-gray-200' }}">
        <legend class="sr-only">{{ $question->question_text }}</legend>
        <p class="text-base font-bold text-gray-900">
            <span class="text-[#1b8c00]">{{ $loop->iteration }}.</span>
            {{ $question->question_text }}
            @if ($question->is_required)
                <span class="text-red-500" title="{{ __('survey.required') }}">*</span>
            @endif
        </p>

        @switch($question->type)
            @case('scale')
                <div class="flex gap-2">
                    @foreach (range(1, 5) as $n)
                        <label class="flex-1">
                            <input type="radio" name="{{ $field }}" value="{{ $n }}" class="peer sr-only" @checked((string) old($key) === (string) $n)>
                            <span class="block text-center py-3 rounded-xl border-2 border-gray-200 font-bold text-lg cursor-pointer peer-checked:bg-[#1b8c00] peer-checked:border-[#1b8c00] peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-[#1b8c00]">{{ $n }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="flex justify-between text-xs text-gray-500">
                    <span>1 = {{ __('survey.scale_low') }}</span>
                    <span>5 = {{ __('survey.scale_high') }}</span>
                </div>
                @break

            @case('multiple_choice')
                <div class="space-y-2">
                    @foreach ($question->choices ?? [] as $choice)
                        <label class="flex items-center gap-3 rounded-xl border border-gray-200 px-4 py-3 cursor-pointer has-[:checked]:border-[#1b8c00] has-[:checked]:bg-green-50">
                            <input type="radio" name="{{ $field }}" value="{{ $choice }}" class="text-[#1b8c00] focus:ring-[#1b8c00]" @checked(old($key) === $choice)>
                            <span>{{ $choice }}</span>
                        </label>
                    @endforeach
                </div>
                @break

            @default
                <textarea name="{{ $field }}" rows="3" maxlength="2000" placeholder="{{ __('survey.answer_placeholder') }}"
                          class="w-full rounded-xl border border-gray-300 px-4 py-3 text-base focus:border-[#1b8c00] focus:ring-[#1b8c00]">{{ old($key) }}</textarea>
        @endswitch

        @error($key) <p class="text-sm text-red-600">{{ $message }}</p> @enderror
    </fieldset>
@endforeach
