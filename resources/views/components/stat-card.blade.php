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
        'blue'    => ['card' => 'bg-gradient-to-br from-blue-50 via-sky-50/50 to-white border-blue-200/90 border-l-blue-500',       'label' => 'text-blue-700',    'val' => 'text-blue-950',    'icon' => 'bg-gradient-to-br from-blue-500 to-indigo-600 text-white shadow-xs'],
        'purple'  => ['card' => 'bg-gradient-to-br from-purple-50 via-violet-50/50 to-white border-purple-200/90 border-l-purple-500','label' => 'text-purple-700',  'val' => 'text-purple-950',  'icon' => 'bg-gradient-to-br from-purple-500 to-violet-600 text-white shadow-xs'],
        'green'   => ['card' => 'bg-gradient-to-br from-emerald-50 via-teal-50/50 to-white border-emerald-200/90 border-l-emerald-500','label' => 'text-emerald-700', 'val' => 'text-emerald-950', 'icon' => 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-xs'],
        'emerald' => ['card' => 'bg-gradient-to-br from-emerald-50 via-teal-50/50 to-white border-emerald-200/90 border-l-emerald-500','label' => 'text-emerald-700', 'val' => 'text-emerald-950', 'icon' => 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-xs'],
        'violet'  => ['card' => 'bg-gradient-to-br from-violet-50 via-purple-50/50 to-white border-violet-200/90 border-l-violet-500','label' => 'text-violet-700',  'val' => 'text-violet-950',  'icon' => 'bg-gradient-to-br from-violet-500 to-purple-600 text-white shadow-xs'],
        'amber'   => ['card' => 'bg-gradient-to-br from-amber-50 via-orange-50/50 to-white border-amber-200/90 border-l-amber-500',   'label' => 'text-amber-700',   'val' => 'text-amber-950',   'icon' => 'bg-gradient-to-br from-amber-500 to-orange-500 text-white shadow-xs'],
        'orange'  => ['card' => 'bg-gradient-to-br from-orange-50 via-amber-50/50 to-white border-orange-200/90 border-l-orange-500', 'label' => 'text-orange-700',  'val' => 'text-orange-950',  'icon' => 'bg-gradient-to-br from-orange-500 to-amber-500 text-white shadow-xs'],
        'rose'    => ['card' => 'bg-gradient-to-br from-rose-50 via-pink-50/50 to-white border-rose-200/90 border-l-rose-500',         'label' => 'text-rose-700',    'val' => 'text-rose-950',    'icon' => 'bg-gradient-to-br from-rose-500 to-pink-600 text-white shadow-xs'],
        'red'     => ['card' => 'bg-gradient-to-br from-rose-50 via-pink-50/50 to-white border-rose-200/90 border-l-rose-500',         'label' => 'text-rose-700',    'val' => 'text-rose-950',    'icon' => 'bg-gradient-to-br from-rose-500 to-pink-600 text-white shadow-xs'],
        'cyan'    => ['card' => 'bg-gradient-to-br from-cyan-50 via-sky-50/50 to-white border-cyan-200/90 border-l-cyan-500',         'label' => 'text-cyan-700',    'val' => 'text-cyan-950',    'icon' => 'bg-gradient-to-br from-cyan-500 to-teal-600 text-white shadow-xs'],
        'pink'    => ['card' => 'bg-gradient-to-br from-pink-50 via-rose-50/50 to-white border-pink-200/90 border-l-pink-500',         'label' => 'text-pink-700',    'val' => 'text-pink-950',    'icon' => 'bg-gradient-to-br from-pink-500 to-rose-600 text-white shadow-xs'],
        'indigo'  => ['card' => 'bg-gradient-to-br from-indigo-50 via-violet-50/50 to-white border-indigo-200/90 border-l-indigo-500','label' => 'text-indigo-700',  'val' => 'text-indigo-950',  'icon' => 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-xs'],
    ];

    $colorKey = explode('-', $iconColor)[1] ?? 'blue';
    $colors = $accents[$colorKey] ?? $accents['blue'];
@endphp

<div class="rounded-xl border border-l-4 {{ $colors['card'] }} p-3.5 sm:p-4 shadow-2xs hover:shadow-sm transition-shadow">
    <div class="flex items-center justify-between gap-2.5">
        <div class="min-w-0 flex-1">
            <div class="text-[11px] font-bold uppercase tracking-wider {{ $colors['label'] }} truncate">{{ $label }}</div>
            <div class="mt-1 text-lg sm:text-xl font-extrabold tracking-tight {{ $colors['val'] }} tabular-nums whitespace-nowrap">{{ $value }}</div>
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
