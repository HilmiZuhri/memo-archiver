@props([
    'href',
    'icon',
    'active' => false,
])

<a href="{{ $href }}"
   @class([
       'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
       'bg-slate-900 text-white shadow-xs' => $active,
       'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! $active,
   ])>
    <i data-lucide="{{ $icon }}" @class([
        'h-4 w-4 shrink-0',
        'text-white' => $active,
        'text-slate-400' => ! $active,
    ])></i>
    <span>{{ $slot }}</span>
</a>