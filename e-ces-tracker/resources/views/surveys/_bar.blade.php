{{-- One horizontal result bar. Expects $label, $n, $total. --}}
@php $pct = $total ? round($n / $total * 100) : 0; @endphp
<div class="flex items-center gap-3 text-sm">
    <span class="w-40 flex-shrink-0 truncate text-gray-700" title="{{ $label }}">{{ $label }}</span>
    <div class="flex-1 h-3 bg-white border border-gray-100 rounded-full overflow-hidden">
        <div class="h-full bg-emerald-600 rounded-full" style="width: {{ $pct }}%"></div>
    </div>
    <span class="w-16 flex-shrink-0 text-right text-xs font-bold text-gray-500">{{ $n }} ({{ $pct }}%)</span>
</div>
