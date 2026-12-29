@props([
    'label',
    'value',
    'cardBg' => 'bg-white',
    'ringColor' => 'ring-gray-100',
    'iconBg' => 'bg-gray-100',
    'iconColor' => 'text-gray-700',
])

@php
    $accents = [
        'blue'    => ['border' => 'border-t-blue-500',    'label' => 'text-slate-500', 'icon' => 'bg-blue-50 text-blue-600'],
        'purple'  => ['border' => 'border-t-purple-500',  'label' => 'text-slate-500', 'icon' => 'bg-purple-50 text-purple-600'],
        'green'   => ['border' => 'border-t-emerald-500', 'label' => 'text-slate-500', 'icon' => 'bg-emerald-50 text-emerald-600'],
        'emerald' => ['border' => 'border-t-emerald-500', 'label' => 'text-slate-500', 'icon' => 'bg-emerald-50 text-emerald-600'],
        'violet'  => ['border' => 'border-t-violet-500',  'label' => 'text-slate-500', 'icon' => 'bg-violet-50 text-violet-600'],
        'amber'   => ['border' => 'border-t-amber-500',   'label' => 'text-slate-500', 'icon' => 'bg-amber-50 text-amber-600'],
        'orange'  => ['border' => 'border-t-orange-500',  'label' => 'text-slate-500', 'icon' => 'bg-orange-50 text-orange-600'],
        'rose'    => ['border' => 'border-t-rose-500',    'label' => 'text-slate-500', 'icon' => 'bg-rose-50 text-rose-600'],
        'red'     => ['border' => 'border-t-rose-500',    'label' => 'text-slate-500', 'icon' => 'bg-rose-50 text-rose-600'],
        'cyan'    => ['border' => 'border-t-cyan-500',    'label' => 'text-slate-500', 'icon' => 'bg-cyan-50 text-cyan-600'],
        'pink'    => ['border' => 'border-t-pink-500',    'label' => 'text-slate-500', 'icon' => 'bg-pink-50 text-pink-600'],
        'indigo'  => ['border' => 'border-t-indigo-500',  'label' => 'text-slate-500', 'icon' => 'bg-indigo-50 text-indigo-600'],
    ];

    $colorKey = explode('-', $iconColor)[1] ?? 'blue';
    $colors = $accents[$colorKey] ?? $accents['blue'];
@endphp

<div class="rounded-xl bg-white border border-slate-200/80 border-t-2 {{ $colors['border'] }} p-3.5 sm:p-4 shadow-2xs hover:shadow-sm transition-shadow">
    <div class="flex items-center justify-between gap-2.5">
        <div class="min-w-0 flex-1">
            <div class="text-[11px] font-bold uppercase tracking-wider {{ $colors['label'] }} truncate">{{ $label }}</div>
            <div class="mt-1 text-lg sm:text-xl font-extrabold tracking-tight text-slate-900 tabular-nums whitespace-nowrap">{{ $value }}</div>
        </div>
        @php
            $iconSlot = $icon ?? null;
            $iconContent = $iconSlot && ! $iconSlot->isEmpty() ? $iconSlot : $slot;
            $hasIcon = $iconContent && ! $iconContent->isEmpty();
        @endphp

        @if ($hasIcon)
            <div class="grid h-9 w-9 place-items-center rounded-lg {{ $colors['icon'] }} shrink-0 [&>svg]:h-4.5 [&>svg]:w-4.5">
                {{ $iconContent }}
            </div>
        @endif
    </div>
</div>
