@props([
    'title',
    'subtitle' => null,
    'accent' => 'brand',
])

@php
    $accents = [
        'brand' => ['color' => 'blue', 'icon' => 'from-blue-500 to-indigo-600', 'shadow' => 'shadow-blue-500/30', 'bg' => 'from-blue-50/50 to-indigo-50/30'],
        'dashboard' => ['color' => 'indigo', 'icon' => 'from-indigo-500 to-purple-600', 'shadow' => 'shadow-indigo-500/30', 'bg' => 'from-indigo-50/50 to-purple-50/30'],
        'students' => ['color' => 'blue', 'icon' => 'from-blue-500 to-cyan-600', 'shadow' => 'shadow-blue-500/30', 'bg' => 'from-blue-50/50 to-cyan-50/30'],
        'teachers' => ['color' => 'orange', 'icon' => 'from-orange-500 to-amber-600', 'shadow' => 'shadow-orange-500/30', 'bg' => 'from-orange-50/50 to-amber-50/30'],
        'classes' => ['color' => 'sky', 'icon' => 'from-sky-500 to-blue-600', 'shadow' => 'shadow-sky-500/30', 'bg' => 'from-sky-50/50 to-blue-50/30'],
        'subjects' => ['color' => 'purple', 'icon' => 'from-purple-500 to-indigo-600', 'shadow' => 'shadow-purple-500/30', 'bg' => 'from-purple-50/50 to-indigo-50/30'],
        'attendance' => ['color' => 'cyan', 'icon' => 'from-cyan-500 to-blue-600', 'shadow' => 'shadow-cyan-500/30', 'bg' => 'from-cyan-50/50 to-blue-50/30'],
        'results' => ['color' => 'indigo', 'icon' => 'from-indigo-500 to-blue-600', 'shadow' => 'shadow-indigo-500/30', 'bg' => 'from-indigo-50/50 to-blue-50/30'],
        'finance' => ['color' => 'green', 'icon' => 'from-green-500 to-emerald-600', 'shadow' => 'shadow-green-500/30', 'bg' => 'from-green-50/50 to-emerald-50/30'],
        'billing' => ['color' => 'emerald', 'icon' => 'from-emerald-500 to-teal-600', 'shadow' => 'shadow-emerald-500/30', 'bg' => 'from-emerald-50/50 to-teal-50/30'],
        'accounts' => ['color' => 'teal', 'icon' => 'from-teal-500 to-cyan-600', 'shadow' => 'shadow-teal-500/30', 'bg' => 'from-teal-50/50 to-cyan-50/30'],
        'institute' => ['color' => 'blue', 'icon' => 'from-blue-500 to-indigo-600', 'shadow' => 'shadow-blue-500/30', 'bg' => 'from-blue-50/50 to-indigo-50/30'],
        'settings' => ['color' => 'slate', 'icon' => 'from-slate-600 to-gray-700', 'shadow' => 'shadow-slate-500/30', 'bg' => 'from-slate-50/50 to-gray-50/30'],
        'more' => ['color' => 'gray', 'icon' => 'from-gray-600 to-slate-700', 'shadow' => 'shadow-gray-500/30', 'bg' => 'from-gray-50/50 to-slate-50/30'],
    ];

    $config = $accents[$accent] ?? $accents['brand'];
@endphp

<section {{ $attributes->class('relative overflow-hidden rounded-xl border border-slate-200/80 bg-gradient-to-r ' . $config['bg'] . ' via-white to-white shadow-2xs') }}>
    <div class="relative px-4 py-3.5 sm:px-5 sm:py-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            @php
                $leadingSlot = $leading ?? null;
                $leadingContent = $leadingSlot && ! $leadingSlot->isEmpty() ? $leadingSlot : null;
            @endphp

            <div class="flex min-w-0 items-center gap-3">
                @if ($leadingContent)
                    <div class="shrink-0">
                        {{ $leadingContent }}
                    </div>
                @else
                    <div class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-br {{ $config['icon'] }} text-white shadow-sm shrink-0">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M3 13h8V3H3v10zM13 21h8V11h-8v10zM13 3h8v6h-8V3zM3 21h8v-6H3v6z" />
                        </svg>
                    </div>
                @endif
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl font-extrabold tracking-tight text-slate-900 leading-tight">
                        {{ $title }}
                    </h1>
                    @if ($subtitle)
                        <p class="mt-0.5 text-xs sm:text-sm font-medium text-slate-500 leading-snug">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>

            @isset($actions)
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    {{ $actions }}
                </div>
            @endisset
        </div>

        @isset($after)
            <div class="mt-3 border-t border-slate-100 pt-3">
                {{ $after }}
            </div>
        @endisset
    </div>
</section>

