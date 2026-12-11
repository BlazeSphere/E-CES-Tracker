{{-- Dashboard school-term picker. Submits ?term={id}, or ?term=all for every term. --}}
@props(['terms', 'term'])

@if($terms->isNotEmpty())
<form method="GET" action="{{ url()->current() }}" class="flex items-center gap-2">
    <label for="dashboard-term" class="text-xs font-bold text-gray-500 uppercase tracking-wider">School Term</label>
    <select id="dashboard-term" name="term" onchange="this.form.submit()"
            class="bg-white border-2 border-emerald-100 rounded-xl px-4 py-2 text-sm font-bold text-gray-700 focus:ring-emerald-500 focus:border-emerald-500 shadow-sm">
        <option value="all" @selected(! $term)>All Terms</option>
        @foreach($terms as $option)
            <option value="{{ $option->id }}" @selected($term?->id === $option->id)>{{ $option->label }}{{ $option->is_current ? ' · current' : '' }}</option>
        @endforeach
    </select>
</form>
@endif
