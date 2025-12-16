@props(['route', 'icon', 'label'])
<a href="{{ route($route) }}" wire:navigate
   class="px-4 py-2 rounded-btn text-sm font-bold flex items-center gap-2 transition-all
   {{ request()->routeIs($route) ? 'bg-primary-100 dark:bg-primary-800 text-accent-600' : 'text-primary-500 hover:bg-primary-50 dark:hover:bg-primary-900' }}">
    <i class="fa-solid {{ $icon }}"></i>
    <span>{{ $label }}</span>
</a>
