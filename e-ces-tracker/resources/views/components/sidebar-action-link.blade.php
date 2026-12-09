@props(['icon' => '', 'active' => false])

<a {{ $attributes->merge(['class' => 'flex items-center transition-all duration-300 py-2 rounded-full ' . ($active ? 'bg-[#d9f99d] text-[#15803d] font-bold shadow-sm' : 'text-white hover:text-white/80 hover:bg-white/10')]) }}
   :class="sidebarOpen ? 'gap-4 px-6' : 'justify-center px-0'" title="{{ trim(strip_tags($slot)) }}">
    <div class="w-6 h-6 flex items-center justify-center flex-shrink-0">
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
    </span>
</a>
