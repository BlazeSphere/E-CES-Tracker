@props([
    'value' => '',
    'variant' => 'page', // 'page' (filter bar) or 'header' (green top bar)
])

@php
    $isHeader = $variant === 'header';
@endphp

{{--
    Project search box with live suggestions. Must sit inside a GET form that
    targets projects.index; picking a suggestion fills the box and submits it.
--}}
<div class="relative w-full"
     x-data="{
        q: @js((string) $value),
        items: [],
        open: false,
        loading: false,
        active: -1,
        timer: null,
        controller: null,
        fetchSuggestions() {
            clearTimeout(this.timer);
            const term = this.q.trim();
            if (term.length < 2) { this.items = []; this.open = false; this.loading = false; return; }
            this.loading = true;
            this.timer = setTimeout(async () => {
                this.controller?.abort();
                this.controller = new AbortController();
                try {
                    const res = await fetch(@js(route('projects.suggest')) + '?q=' + encodeURIComponent(term), {
                        headers: { 'Accept': 'application/json' },
                        signal: this.controller.signal,
                    });
                    this.items = res.ok ? await res.json() : [];
                    this.active = -1;
                    this.open = true;
                } catch (e) {
                    if (e.name !== 'AbortError') { this.items = []; }
                } finally {
                    this.loading = false;
                }
            }, 250);
        },
        move(step) {
            if (!this.open || !this.items.length) return;
            this.active = (this.active + step + this.items.length) % this.items.length;
        },
        pick(item) {
            this.q = item.name;
            this.open = false;
            this.$nextTick(() => this.$root.closest('form').submit());
        },
        enter(e) {
            if (this.open && this.active >= 0) { e.preventDefault(); this.pick(this.items[this.active]); }
        },
        highlight(text) {
            const esc = (s) => { const d = document.createElement('div'); d.textContent = String(s ?? ''); return d.innerHTML; };
            const term = this.q.trim();
            if (!term) return esc(text);
            const re = new RegExp('(' + term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig');
            return String(text ?? '').split(re).map((part, i) => i % 2 ? '<mark class=\'bg-lime-200 text-emerald-900 rounded px-0.5\'>' + esc(part) + '</mark>' : esc(part)).join('');
        },
        statusClass(status) {
            return { 'Completed': 'bg-emerald-100 text-emerald-700', 'In Progress': 'bg-green-100 text-green-700', 'Planned': 'bg-yellow-100 text-yellow-700' }[status] ?? 'bg-gray-200 text-gray-700';
        },
     }"
     @click.outside="open = false"
     @keydown.escape="open = false">
    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
        <svg class="{{ $isHeader ? 'h-5 w-5 text-white/50' : 'h-4 w-4 text-gray-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
    </span>

    <input type="text" name="search" autocomplete="off" placeholder="Search projects..."
           x-model="q"
           @input="fetchSuggestions()"
           @focus="if (items.length) open = true"
           @keydown.arrow-down.prevent="move(1)"
           @keydown.arrow-up.prevent="move(-1)"
           @keydown.enter="enter($event)"
           role="combobox" aria-autocomplete="list" :aria-expanded="open"
           class="{{ $isHeader
                ? 'block w-full bg-white/10 border-none text-white text-sm rounded-lg pl-10 pr-8 py-1.5 focus:ring-[#d9f99d] placeholder-white/50'
                : 'block w-full pl-10 pr-8 bg-gray-50 border-emerald-50 rounded-xl py-2.5 text-sm focus:ring-emerald-500 focus:border-emerald-500 font-medium border-2' }}">

    <span x-show="loading" x-cloak class="absolute inset-y-0 right-0 pr-3 flex items-center">
        <svg class="h-4 w-4 animate-spin {{ $isHeader ? 'text-white/70' : 'text-emerald-600' }}" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
    </span>

    <div x-show="open" x-cloak x-transition.opacity
         class="absolute left-0 right-0 mt-2 z-50 bg-white text-gray-800 border border-emerald-100 rounded-2xl shadow-2xl overflow-hidden {{ $isHeader ? 'min-w-[22rem]' : '' }}"
         role="listbox">
        <template x-if="items.length">
            <ul class="max-h-96 overflow-y-auto py-2">
                <template x-for="(item, i) in items" :key="item.id">
                    <li role="option" :aria-selected="active === i"
                        @mousedown.prevent="pick(item)"
                        @mouseenter="active = i"
                        :class="active === i ? 'bg-emerald-50' : ''"
                        class="px-4 py-2.5 cursor-pointer flex flex-col gap-1">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm font-bold text-gray-900 truncate" x-html="highlight(item.name)"></span>
                            <span class="flex-shrink-0 px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-widest"
                                  :class="statusClass(item.status)" x-text="item.status"></span>
                        </div>
                        <div class="flex items-center gap-2 text-[11px] text-gray-500 truncate">
                            <span class="inline-flex items-center gap-1 font-bold text-gray-700">
                                <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: item.department_color }"></span>
                                <span x-text="item.department"></span>
                            </span>
                            <template x-if="item.category"><span>· <span x-html="highlight(item.category)"></span></span></template>
                            <template x-if="item.person"><span>· <span x-html="highlight(item.person)"></span></span></template>
                            <template x-if="item.community"><span>· <span x-html="highlight(item.community)"></span></span></template>
                        </div>
                    </li>
                </template>
            </ul>
        </template>
        <template x-if="!items.length">
            <p class="px-4 py-3 text-sm text-gray-500">No projects match "<span class="font-semibold" x-text="q.trim()"></span>".</p>
        </template>
        <button type="submit" class="w-full text-left px-4 py-2.5 border-t border-emerald-50 text-xs font-bold uppercase tracking-widest text-emerald-800 hover:bg-emerald-50">
            See all results for "<span x-text="q.trim()"></span>"
        </button>
    </div>
</div>
