@props(['route', 'icon', 'label'])
<a href="{{ route($route) }}" wire:navigate
   class="flex flex-col items-center justify-center w-full h-full gap-1 transition-colors
   {{ request()->routeIs($route) ? 'text-accent-600' : 'text-primary-400 hover:text-primary-600' }}">
    <i class="fa-solid {{ $icon }} text-xl mb-0.5"></i>
    <span class="text-[10px] font-medium">{{ $label }}</span>
</a>
