@props(['code'])
{{-- Discord-style school tag: colored dot + school code. Text stays dark so light colors (SBHTM yellow) stay readable. --}}
@if ($code)
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-widest bg-white text-gray-700 border border-gray-200']) }}>
        <span class="w-2 h-2 rounded-full flex-shrink-0" style="background-color: {{ \App\Models\School::colorFor($code) }}"></span>
        {{ $code }}
    </span>
@else
    <span {{ $attributes->merge(['class' => 'text-xs text-gray-400']) }}>N/A</span>
@endif
