@props(['icon' => '', 'active' => false, 'soon' => false])

{{-- soon: a planned page that isn't built yet. Shown faded with a "Soon" tag, not clickable. --}}
@php
    $tag = $soon ? 'span' : 'a';
    $label = trim(strip_tags($slot));
    $stateClass = match (true) {
        $soon => 'text-white/50 cursor-not-allowed',
        $active => 'bg-[#d9f99d] text-[#15803d] font-bold shadow-sm',
        default => 'text-white hover:text-white/80 hover:bg-white/10',
    };
@endphp

<{{ $tag }} {{ ($soon ? $attributes->except('href') : $attributes)->merge(['class' => 'flex items-center transition-all duration-300 py-2 rounded-full '.$stateClass]) }}
   :class="sidebarOpen ? 'gap-4 px-6' : 'justify-center px-0'"
   title="{{ $soon ? $label.' (coming soon)' : $label }}"
   @if($soon) aria-disabled="true" @endif>
    <div class="w-6 h-6 flex items-center justify-center flex-shrink-0 {{ $soon ? 'opacity-50' : '' }}">
        @if($icon == 'settings')
            <img src="{{ asset('images/icons/settings.png') }}" onerror="this.onerror=null; this.src='{{ asset('images/icons/plus-circle.png') }}';" class="w-full h-full object-contain {{ $active ? '' : 'invert brightness-0' }}" alt="">
        @elseif($icon == 'support')
            <img src="{{ asset('images/icons/support.png') }}" onerror="this.onerror=null; this.src='{{ asset('images/icons/plus-circle.png') }}';" class="w-full h-full object-contain {{ $active ? '' : 'invert brightness-0' }}" alt="">
        @elseif($icon == 'logout')
            <img src="{{ asset('images/icons/logout.png') }}" onerror="this.onerror=null; this.src='{{ asset('images/icons/plus-circle.png') }}';" class="w-full h-full object-contain {{ $active ? '' : 'invert brightness-0' }}" alt="">
        @endif
    </div>
    <span class="font-inter text-sm font-semibold whitespace-nowrap overflow-hidden transition-all duration-300 origin-left"
          :class="sidebarOpen ? 'w-auto opacity-100' : 'hidden'">
        {{ $slot }}
        @if($soon)
            <span class="ml-2 px-2 py-0.5 rounded-full bg-white/20 text-[9px] font-black uppercase tracking-widest text-white/80 align-middle">Soon</span>
        @endif
    </span>
</{{ $tag }}>
