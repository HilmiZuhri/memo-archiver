@props([
    'type' => 'info',
    'title' => null,
])

@php
    $styles = match ($type) {
        'success' => [
            'wrapper' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
            'icon' => 'check-circle-2',
            'iconColor' => 'text-emerald-600',
        ],
        'error' => [
            'wrapper' => 'border-rose-200 bg-rose-50 text-rose-800',
            'icon' => 'alert-circle',
            'iconColor' => 'text-rose-600',
        ],
        'warning' => [
            'wrapper' => 'border-amber-200 bg-amber-50 text-amber-800',
            'icon' => 'alert-triangle',
            'iconColor' => 'text-amber-600',
        ],
        default => [
            'wrapper' => 'border-sky-200 bg-sky-50 text-sky-800',
            'icon' => 'info',
            'iconColor' => 'text-sky-600',
        ],
    };
@endphp

<div {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-lg border p-4 text-sm {$styles['wrapper']}"]) }} role="alert">
    <i data-lucide="{{ $styles['icon'] }}" class="mt-0.5 h-5 w-5 shrink-0 {{ $styles['iconColor'] }}"></i>
    <div class="flex-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div @class(['mt-0.5' => (bool) $title])>
            {{ $slot }}
        </div>
    </div>
</div>