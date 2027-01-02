<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<script>document.documentElement.classList.remove('dark'); try { localStorage.removeItem('darkMode') } catch(e){}</script>
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="apple-mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />
    <meta name="apple-mobile-web-app-title" content="{{ config('academyhub.school_name', 'AcademyHub') }}" />
    <meta name="mobile-web-app-capable" content="yes" />
    <meta name="theme-color" content="#0f172a" />
    <meta name="theme-color" content="#0f172a" media="(prefers-color-scheme: light)" />
    <meta name="theme-color" content="#0f172a" media="(prefers-color-scheme: dark)" />
    @php
        $activeFavicon = null;
        if (config('academyhub.school_logo')) {
            $activeFavicon = asset('uploads/' . str_replace('\\', '/', config('academyhub.school_logo')));
        } elseif (app()->bound('currentTenant') && app('currentTenant') && !empty(app('currentTenant')->logo)) {
            $activeFavicon = asset('uploads/' . str_replace('\\', '/', app('currentTenant')->logo));
        } elseif (auth()->check() && auth()->user()->tenant && !empty(auth()->user()->tenant->logo)) {
            $activeFavicon = asset('uploads/' . str_replace('\\', '/', auth()->user()->tenant->logo));
        } else {
            $activeFavicon = asset('icon.png');
        }
    @endphp
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="shortcut icon" href="{{ $activeFavicon }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ $activeFavicon }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ $activeFavicon }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('icon.png') }}">
    <script>
        window.onerror = function(message, source, line, col, error) {
            fetch('/log-error', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({
                    message: message,
                    source: source,
                    line: line,
                    col: col,
                    stack: error ? error.stack : '',
                    url: window.location.href
                })
            }).catch(function() {});
            return false;
        };
        window.addEventListener('unhandledrejection', function(event) {
            var reason = event.reason;
            fetch('/log-error', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({
                    message: reason ? reason.message || String(reason) : 'Unhandled Rejection',
                    source: '',
                    line: '',
                    col: '',
                    stack: reason ? reason.stack : '',
                    url: window.location.href
                })
            }).catch(function() {});
        });
    </script>
    <x-seo-meta :title="$title ?? null" robots="noindex, nofollow" />
    <link rel="manifest" href="/manifest.json">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        body { font-family: 'Inter', 'Space Grotesk', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif; }
        aside.w-20 { width: 5rem !important; }
        aside.w-72 { width: 18rem !important; }
        .nav-icon-box { width:36px; height:36px; border-radius:10px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
        aside.w-20 .nav-icon-box { margin-left: auto; margin-right: auto; }
        .sidebar-scroll::-webkit-scrollbar { width:6px; }
        .sidebar-scroll::-webkit-scrollbar-track { background:rgba(148, 163, 184, 0.1); border-radius:99px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background:#cbd5e1; border-radius:99px; }
        .sidebar-scroll::-webkit-scrollbar-thumb:hover { background:#94a3b8; }
        .sidebar-scroll { scrollbar-width: thin; scrollbar-color: #cbd5e1 rgba(148, 163, 184, 0.1); }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="h-full bg-[#f5f6fa] text-slate-900">

{{-- Native PWA Boot Splash Screen --}}
<x-pwa-splash-screen />

{{-- Native PWA Offline Indicator --}}
<div wire:offline class="fixed top-3 left-1/2 -translate-x-1/2 z-[99999] pointer-events-none transition-all duration-300">
    <div class="bg-amber-500/95 backdrop-blur-md text-slate-900 border border-amber-600/30 rounded-full px-4 py-1.5 shadow-xl flex items-center gap-2 text-xs font-bold animate-pulse">
        <span class="h-2 w-2 rounded-full bg-amber-950"></span>
        <span>Offline Mode — Browsing cached data</span>
    </div>
</div>

@if(session()->has('original_superadmin_id'))
    <div class="fixed top-4 left-1/2 -translate-x-1/2 z-[9999] w-[90%] max-w-xl">
        <div class="bg-slate-900/95 backdrop-blur-md border border-violet-500/30 rounded-2xl px-5 py-3 shadow-2xl flex items-center justify-between gap-4 animate-bounce-subtle">
            <div class="flex items-center gap-3 relative">
                <span class="flex h-2.5 w-2.5 rounded-full bg-violet-400 animate-ping absolute"></span>
                <span class="flex h-2.5 w-2.5 rounded-full bg-violet-500 relative"></span>
                <div class="text-xs sm:text-sm font-medium text-white pl-2">
                    Superpower Mode: Impersonating <span class="font-extrabold text-violet-300">{{ auth()->user()->name }}</span>
                </div>
            </div>
            <a href="{{ route('impersonate.stop') }}" class="flex items-center gap-1.5 bg-violet-600 hover:bg-violet-700 text-white font-extrabold text-xs px-3.5 py-1.5 rounded-xl shadow-md transition-all whitespace-nowrap">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                Return to Superadmin
            </a>
        </div>
    </div>
    <style>
        @keyframes bounce-subtle {
            0%, 100% { transform: translate(-50%, 0); }
            50% { transform: translate(-50%, -4px); }
        }
        .animate-bounce-subtle {
            animation: bounce-subtle 3s ease-in-out infinite;
        }
    </style>
@endif

@php
$hasCbt            = true;
$appMode           = (string) config('academyhub.mode', 'full');
$cbtLocked         = false;
$user              = auth()->user();
$schoolLogo        = config('academyhub.school_logo');
$schoolName        = config('academyhub.school_name', config('app.name', 'AcademyHub'));
$userInitial       = mb_strtoupper(mb_substr($user?->name ?? 'U', 0, 1));

// Role-aware accent colour (used for active state)
$accent = match($user?->role) {
    'admin'   => 'violet',
    'bursar'  => 'emerald',
    'teacher' => 'sky',
    'parent'  => 'pink',
    default   => 'violet',
};
$activeBg  = "bg-{$accent}-500";
$activeShadow = "shadow-{$accent}-200";
@endphp

<div id="app" class="flex h-screen overflow-hidden" 
     x-data="{ 
        sidebarCollapsed: localStorage.getItem('sidebarCollapsed') === 'true',
        mobileSidebarOpen: false
     }" 
     x-init="$watch('sidebarCollapsed', val => localStorage.setItem('sidebarCollapsed', val))">

    {{-- Mobile overlay --}}
    <div x-cloak x-show="mobileSidebarOpen" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="mobileSidebarOpen = false"
         class="fixed inset-0 z-40 bg-black/40 backdrop-blur-sm lg:hidden"></div>

    {{-- ══════════════════════════════════════
         MOBILE SIDEBAR
    ══════════════════════════════════════ --}}
    <aside id="mobileSidebar"
           x-cloak x-show="mobileSidebarOpen"
           x-transition:enter="transition ease-out duration-300 transform"
           x-transition:enter-start="-translate-x-full"
           x-transition:enter-end="translate-x-0"
           x-transition:leave="transition ease-in duration-200 transform"
           x-transition:leave-start="translate-x-0"
           x-transition:leave-end="-translate-x-full"
           class="fixed inset-y-0 left-0 z-50 flex w-80 max-w-[85vw] flex-col bg-[#f5f6fa] rounded-r-3xl lg:hidden shadow-2xl pt-safe pb-safe overscroll-contain select-none">

        {{-- Top Drag Handle & Close --}}
        <div class="flex items-center justify-between px-4 pt-3 pb-1">
            <div class="flex items-center gap-2">
                <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span class="text-[11px] font-black uppercase tracking-wider text-slate-400">Academy Hub</span>
            </div>
            <button @click="mobileSidebarOpen = false"
                    aria-label="Close menu"
                    class="rounded-xl bg-white p-2 text-slate-400 shadow-sm hover:text-slate-600 tap-bounce focus:outline-none">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Native User Profile Card --}}
        <div class="mx-3 my-2 rounded-2xl bg-white p-3.5 shadow-sm border border-slate-200/60">
            <div class="flex items-center gap-3">
                @if($user?->profile_photo_url)
                    <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}" class="h-11 w-11 flex-shrink-0 rounded-2xl object-cover ring-2 ring-violet-100"/>
                @else
                    <div class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-2xl bg-violet-600 text-white shadow-sm ring-2 ring-violet-100">
                        <span class="text-base font-extrabold">{{ $userInitial }}</span>
                    </div>
                @endif
                <div class="min-w-0 flex-1">
                    <div class="truncate text-sm font-extrabold text-slate-900 leading-tight">{{ $user?->name ?? 'User' }}</div>
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-violet-50 text-violet-700 capitalize">
                            {{ $user?->role ?? 'User' }}
                        </span>
                        <span class="text-[10px] text-slate-400 truncate">{{ $schoolName }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="px-5 pb-1 pt-2">
            <span class="text-[10px] font-black uppercase tracking-widest text-slate-400">All Modules &amp; Tools</span>
        </div>

        <nav class="flex-1 overflow-y-auto sidebar-scroll px-3 pb-3 space-y-0.5 min-h-0">
            @include('layouts.partials.app-nav', ['mobile' => true])
        </nav>

        <div class="p-3 border-t border-slate-200/50 bg-white/50">
            <button type="button" onclick="doLogout('logoutForm')" class="w-full flex items-center justify-center gap-2 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 font-bold text-xs py-2.5 transition-colors tap-bounce">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                Sign Out
            </button>
        </div>

    </aside>

    {{-- ══════════════════════════════════════
         DESKTOP SIDEBAR
    ══════════════════════════════════════ --}}
    <aside :class="sidebarCollapsed ? 'w-20' : 'w-72'" class="hidden flex-shrink-0 flex-col bg-[#f5f6fa] lg:flex transition-[width] duration-300 ease-in-out border-r border-slate-200/50 overflow-hidden">

        {{-- Branding --}}
        <div class="mt-4 mb-2 rounded-2xl bg-white shadow-sm transition-all duration-300 flex items-center"
             x-bind:class="sidebarCollapsed ? 'p-1.5 mx-auto w-12 h-12 justify-center' : 'p-4 mx-3 gap-3'">
            <div class="flex items-center" x-bind:class="sidebarCollapsed ? 'justify-center w-full h-full' : 'gap-3'">
                <div class="flex flex-shrink-0 items-center justify-center overflow-hidden rounded-xl bg-violet-50 ring-2 ring-violet-100 transition-all duration-300"
                     x-bind:class="sidebarCollapsed ? 'h-9 w-9' : 'h-12 w-12'"
                     x-bind:style="sidebarCollapsed ? 'width: 36px; height: 36px; min-width: 36px; min-height: 36px;' : 'width: 48px; height: 48px; min-width: 48px; min-height: 48px;'">
                    @if($schoolLogo)
                        <img src="{{ asset('uploads/'.str_replace('\\','/',$schoolLogo)) }}" alt="Logo" class="h-full w-full object-contain p-0.5" style="max-height: 100%; max-width: 100%; object-fit: contain;"/>
                    @else
                        <img src="{{ asset('full.png') }}" alt="AcademyHub" class="h-full w-full object-contain p-0.5" style="max-height: 100%; max-width: 100%; object-fit: contain;"/>
                    @endif
                </div>
                <div class="min-w-0 overflow-hidden" x-show="!sidebarCollapsed" x-transition:enter="transition-opacity ease-out duration-200 delay-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition-opacity ease-in duration-75" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
                    <div class="truncate text-sm font-extrabold leading-tight text-slate-900">{{ $schoolName }}</div>
                    <div class="mt-0.5 text-[11px] font-semibold text-violet-500">Smart Learning System</div>
                </div>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto overflow-x-hidden sidebar-scroll pb-3 space-y-0.5 min-h-0 mt-2 transition-all duration-300"
             x-bind:class="sidebarCollapsed ? 'px-2' : 'px-3'">
            @include('layouts.partials.app-nav', ['mobile' => false])
        </nav>

        {{-- Desktop Sidebar Sign-Out Footer --}}
        <div class="border-t border-slate-200/50 bg-[#f5f6fa] transition-all duration-300"
             x-bind:class="sidebarCollapsed ? 'p-2' : 'p-3'">
            <button type="button" onclick="doLogout('logoutForm')" title="Sign Out"
                    class="flex items-center transition-all duration-300 text-red-500 hover:bg-red-50"
                    x-bind:class="sidebarCollapsed ? 'w-11 h-11 mx-auto justify-center rounded-xl p-0' : 'w-full gap-3 px-3 py-2.5 rounded-2xl'">
                <div class="nav-icon-box bg-red-100 rounded-xl flex-shrink-0 flex items-center justify-center">
                    <svg class="h-5 w-5 text-red-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                </div>
                <span class="text-red-500 font-bold text-sm leading-none whitespace-nowrap"
                      x-show="!sidebarCollapsed"
                      x-transition:enter="transition-opacity ease-out duration-200 delay-200"
                      x-transition:enter-start="opacity-0"
                      x-transition:enter-end="opacity-100"
                      x-transition:leave="transition-opacity ease-in duration-75"
                      x-transition:leave-start="opacity-100"
                      x-transition:leave-end="opacity-0">Sign Out</span>
            </button>
        </div>

    </aside>

    {{-- ══════════════════════════════════════
         MAIN AREA
    ══════════════════════════════════════ --}}
    <div class="flex flex-1 min-w-0 flex-col">

        {{-- Header --}}
        <header class="sticky top-0 z-30 flex h-14 sm:h-16 lg:h-[72px] items-center justify-between gap-2 sm:gap-4 border-b border-slate-200/60 bg-white/95 backdrop-blur-md px-3 sm:px-6 shadow-sm pt-safe select-none">

            <div class="flex items-center gap-2 sm:gap-3 overflow-hidden">
                {{-- Mobile App Icon / Logo Trigger --}}
                <div class="lg:hidden flex-shrink-0 flex items-center">
                    <button type="button" @click="mobileSidebarOpen = true" aria-label="Open App Menu" class="tap-bounce flex items-center focus:outline-none">
                        <div class="flex h-9 w-9 items-center justify-center overflow-hidden rounded-xl bg-violet-50 ring-1 ring-violet-200/80 shadow-sm">
                            @if($schoolLogo)
                                <img src="{{ asset('uploads/'.str_replace('\\','/',$schoolLogo)) }}" alt="Logo" class="h-full w-full object-contain p-0.5" />
                            @else
                                <img src="{{ asset('full.png') }}" alt="Logo" class="h-full w-full object-contain p-0.5" />
                            @endif
                        </div>
                    </button>
                </div>

                {{-- Desktop collapse button --}}
                <button @click="sidebarCollapsed = !sidebarCollapsed" title="Toggle Menu"
                        class="hidden h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-500 hover:bg-slate-50 lg:flex transition-colors">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <div class="min-w-0 overflow-hidden">
                    <h1 class="truncate text-sm sm:text-lg font-extrabold tracking-tight text-slate-900 leading-tight">{{ $schoolName }}</h1>
                    <div class="flex items-center gap-1.5">
                        <span class="lg:hidden inline-flex items-center px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-slate-100 text-slate-600 capitalize">
                            {{ $user?->role ?? 'Portal' }}
                        </span>
                        <p class="hidden sm:block truncate text-[10px] font-medium text-slate-400 sm:text-xs">{{ now()->format('l, F j, Y') }}</p>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 flex-shrink-0">

                {{-- Bell --}}
                <div class="relative flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 hover:bg-slate-50 transition-colors tap-bounce shadow-sm">
                    <livewire:notifications.bell />
                </div>

                {{-- User chip --}}
                <a href="{{ route('profile') }}"
                   class="flex items-center gap-1.5 sm:gap-2.5 rounded-full border border-slate-200 bg-white p-0.5 sm:py-1 sm:pl-1 sm:pr-4 shadow-sm hover:shadow-md transition-all tap-bounce">
                    @if($user?->profile_photo_url)
                        <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}"
                             class="h-8 w-8 flex-shrink-0 rounded-full object-cover"/>
                    @else
                        <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-violet-600 text-white shadow-sm font-extrabold">
                            <span class="text-xs sm:text-sm leading-none">{{ $userInitial }}</span>
                        </div>
                    @endif
                    <div class="hidden leading-tight sm:block text-left">
                        <div class="text-sm font-bold text-slate-800">{{ $user?->name ?? 'User' }}</div>
                        <div class="text-[11px] font-semibold text-slate-400">{{ ucfirst($user?->role ?? 'user') }}</div>
                    </div>
                </a>

                {{-- Header Logout Button (Desktop only) --}}
                <button type="button" onclick="doLogout('logoutForm')" title="Logout"
                        class="hidden sm:flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 hover:bg-red-50 hover:text-red-600 transition-colors shadow-sm flex-shrink-0">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                </button>

            </div>
        </header>

        {{-- Subscription banners --}}
        @if(isset($subscriptionDueDate) && $user && !$user->is_super_admin && $user->tenant_id && !request()->routeIs('settings.subscription'))
            @if($subscriptionIsPastDue)
                <!-- Subscription Expired Top Alert Toast -->
                <div class="fixed {{ session()->has('original_superadmin_id') ? 'top-24' : 'top-4' }} left-1/2 -translate-x-1/2 z-[9999] w-[90%] max-w-lg bg-white/95 backdrop-blur-md border-l-4 border-red-500 rounded-2xl shadow-2xl p-4 border border-slate-100 animate-bounce-subtle">
                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0 w-9 h-9 rounded-xl bg-red-50 text-red-500 flex items-center justify-center shadow-inner">
                            <svg class="w-5 h-5 animate-pulse" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-800">Subscription Expired</h4>
                            <p class="text-[11px] font-semibold text-slate-500 mt-0.5 leading-relaxed">
                                @if($user->role === 'admin')
                                    School portal is in read-only mode. <a href="{{ route('settings.subscription') }}" class="text-red-600 hover:text-red-700 font-extrabold underline allow-billing">Renew subscription</a>
                                @else
                                    School portal is in read-only mode. Please notify your administrator to renew.
                                @endif
                            </p>
                        </div>
                        <button onclick="this.closest('.fixed').remove()" class="text-slate-400 hover:text-slate-600 transition-colors">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>

                <!-- Subscription Expired Interactive Modal -->
                <div id="subscription-expired-modal" class="fixed inset-0 z-[10000] hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm transition-all duration-300">
                    <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full border border-red-100 overflow-hidden transform scale-95 opacity-0 transition-all duration-300" id="subscription-modal-content">
                        <!-- Header Banner with Icon -->
                        <div class="bg-gradient-to-br from-red-500 to-rose-600 p-6 text-white text-center relative overflow-hidden">
                            <div class="absolute -right-10 -top-10 w-32 h-32 rounded-full bg-white/10"></div>
                            <div class="absolute -left-10 -bottom-10 w-24 h-24 rounded-full bg-white/10"></div>
                            
                            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-white/20 backdrop-blur-md text-white mb-3 shadow-inner">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                </svg>
                            </div>
                            <h3 class="text-lg font-black tracking-tight uppercase">Feature Locked</h3>
                            <p class="text-[10px] uppercase text-red-100 mt-1 font-bold tracking-wider">Read-Only Mode Active</p>
                        </div>
                        
                        <!-- Body -->
                        <div class="p-6 text-center">
                            <p class="text-slate-600 text-xs sm:text-sm font-medium leading-relaxed mb-6">
                                @if($user->role === 'admin')
                                    Your school's subscription has ended. Creating, updating, or deleting data is disabled in read-only mode. Please renew to restore full access.
                                @else
                                    This school's subscription has ended. Creating, updating, or deleting data is disabled in read-only mode. Please contact your school administrator to renew the subscription.
                                @endif
                            </p>
                            
                            <div class="flex flex-col gap-2">
                                @if($user->role === 'admin')
                                    <a href="{{ route('settings.subscription') }}" class="w-full inline-flex items-center justify-center px-5 py-3 rounded-xl bg-red-600 hover:bg-red-700 text-white font-extrabold text-xs uppercase tracking-wider shadow-lg shadow-red-500/20 transition-all gap-2 transform hover:-translate-y-0.5 active:translate-y-0 allow-billing">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"></path>
                                        </svg>
                                        Renew Subscription Now
                                    </a>
                                @endif
                                <button type="button" onclick="closeSubscriptionModal()" class="w-full inline-flex items-center justify-center px-5 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-500 font-bold text-xs uppercase tracking-wider transition-all">
                                    Dismiss
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <style>
                    /* Fade inputs and submit buttons in mutating forms only */
                    form[method="POST"] input:not(.allow-billing),
                    form[method="POST"] select:not(.allow-billing),
                    form[method="POST"] textarea:not(.allow-billing),
                    form[method="POST"] button:not(.allow-billing),
                    form[method="POST"] button[type="submit"]:not(.allow-billing),
                    .btn-danger:not(.allow-billing),
                    .btn-primary:not(.allow-billing),
                    .btn-success:not(.allow-billing) {
                        opacity: 0.75 !important;
                        cursor: not-allowed !important;
                    }
                </style>

                <script>
                    window.subscriptionExpired = true;

                    function showSubscriptionModal() {
                        const modal = document.getElementById('subscription-expired-modal');
                        const content = document.getElementById('subscription-modal-content');
                        if (modal && content) {
                            modal.classList.remove('hidden');
                            modal.classList.add('flex');
                            setTimeout(() => {
                                content.classList.remove('scale-95', 'opacity-0');
                                content.classList.add('scale-100', 'opacity-100');
                            }, 50);
                        }
                    }

                    function closeSubscriptionModal() {
                        const modal = document.getElementById('subscription-expired-modal');
                        const content = document.getElementById('subscription-modal-content');
                        if (modal && content) {
                            content.classList.remove('scale-100', 'opacity-100');
                            content.classList.add('scale-95', 'opacity-0');
                            setTimeout(() => {
                                modal.classList.remove('flex');
                                modal.classList.add('hidden');
                            }, 300);
                        }
                    }

                    function isMutatingInteraction(element) {
                        const tagName = element.tagName;
                        
                        // 1. If inside a form, check the form method
                        const form = element.closest('form');
                        if (form) {
                            const method = (form.getAttribute('method') || 'GET').toUpperCase();
                            const hasMethodSpoof = form.querySelector('input[name="_method"]');
                            const isGetForm = method === 'GET' && !hasMethodSpoof;
                            
                            // If it's a GET form (like search/filter), it is not mutating!
                            if (isGetForm) {
                                return false;
                            }
                        }

                        // 2. Ignore elements with explicit safe classes/attributes
                        if (element.classList.contains('allow-billing') || element.closest('.allow-billing')) {
                            return false;
                        }

                        // 3. Skip layout, navigation, tabs, search, and pagination
                        const text = (element.textContent || '').trim().toLowerCase();
                        
                        // Non-mutating button/link texts
                        const safeTexts = ['search', 'filter', 'clear', 'view', 'show', 'details', 'print', 'export', 'download', 'close', 'cancel', 'dismiss', 'next', 'previous', 'prev', 'back', 'toggle', 'menu', 'tab', 'profile', 'logout'];
                        if (safeTexts.some(t => text.includes(t))) {
                            return false;
                        }

                        // Identify search/filter inputs
                        if (tagName === 'INPUT') {
                            const type = (element.getAttribute('type') || '').toLowerCase();
                            const name = (element.getAttribute('name') || '').toLowerCase();
                            const placeholder = (element.getAttribute('placeholder') || '').toLowerCase();
                            
                            if (type === 'search' || name.includes('search') || name === 'q' || placeholder.includes('search') || placeholder.includes('filter')) {
                                return false;
                            }
                        }

                        // 4. Check for mutating actions
                        if (tagName === 'BUTTON' || tagName === 'A') {
                            // If it has wire:click, check the action name
                            const wireClick = element.getAttribute('wire:click') || '';
                            const isMutatingWire = wireClick && (
                                wireClick.includes('save') || 
                                wireClick.includes('store') || 
                                wireClick.includes('update') || 
                                wireClick.includes('delete') || 
                                wireClick.includes('destroy') || 
                                wireClick.includes('create') || 
                                wireClick.includes('add') || 
                                wireClick.includes('remove') ||
                                wireClick.includes('confirm') ||
                                wireClick.includes('void') ||
                                wireClick.includes('approve') ||
                                wireClick.includes('reject')
                            );

                            if (isMutatingWire) {
                                return true;
                            }

                            // Check text content for mutating actions
                            const mutatingTexts = ['save', 'submit', 'create', 'update', 'delete', 'add', 'void', 'approve', 'reject', 'remove', 'insert', 'import', 'upload', 'reset password', 'generate', 'post', 'activate', 'deactivate', 'register', 'confirm'];
                            if (mutatingTexts.some(t => text === t || text.startsWith(t + ' ') || text.endsWith(' ' + t))) {
                                return true;
                            }

                            // If it's a submit button inside a form (which we already know isn't a GET form), it's mutating
                            if (tagName === 'BUTTON' && (element.type === 'submit' || !element.type) && form) {
                                return true;
                            }

                            return false;
                        }

                        // 5. For inputs, selects, and textareas:
                        if (['INPUT', 'SELECT', 'TEXTAREA'].includes(tagName)) {
                            // If it's inside a create/edit form or page
                            const path = window.location.pathname.toLowerCase();
                            const isEditPage = path.includes('/create') || path.includes('/edit') || path.includes('/add') || path.includes('/setup');
                            
                            if (isEditPage) {
                                return true;
                            }

                            // If it's inside a mutating form
                            if (form) {
                                return true;
                            }

                            return false;
                        }

                        return false;
                    }

                    // Global capture-phase listener to intercept input and submit clicks
                    document.addEventListener('click', function(e) {
                        if (window.subscriptionExpired) {
                            let element = e.target;
                            while (element && element !== document.body) {
                                const tagName = element.tagName;
                                
                                // Don't intercept clicks inside the modal itself or on allow-billing targets
                                if (element.closest('#subscription-expired-modal') || element.classList.contains('allow-billing')) {
                                    return;
                                }

                                if (isMutatingInteraction(element)) {
                                    e.preventDefault();
                                    e.stopPropagation();
                                    showSubscriptionModal();
                                    return;
                                }
                                element = element.parentElement;
                            }
                        }
                    }, true);
                </script>
            @elseif(!$subscriptionIsPastDue && $subscriptionDaysUntilDue <= 7)
                <!-- Subscription Expiring Soon Top Alert Toast -->
                <div class="fixed {{ session()->has('original_superadmin_id') ? 'top-24' : 'top-4' }} left-1/2 -translate-x-1/2 z-[9999] w-[90%] max-w-lg bg-white/95 backdrop-blur-md border-l-4 border-amber-500 rounded-2xl shadow-2xl p-4 border border-slate-100 animate-bounce-subtle">
                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0 w-9 h-9 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center shadow-inner">
                            <svg class="w-5 h-5 animate-pulse" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-800">Expiring Soon</h4>
                            <p class="text-[11px] font-semibold text-slate-500 mt-0.5 leading-relaxed">
                                @if($user->role === 'admin')
                                    Expires in {{ $subscriptionDaysUntilDue }} days. Please <a href="{{ route('settings.subscription') }}" class="text-amber-600 hover:text-amber-700 font-extrabold underline allow-billing">renew now</a> to avoid service interruption.
                                @else
                                    Expires in {{ $subscriptionDaysUntilDue }} days. Please notify your administrator to renew.
                                @endif
                            </p>
                        </div>
                        <button onclick="this.closest('.fixed').remove()" class="text-slate-400 hover:text-slate-600 transition-colors">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>
            @endif
        @endif

        {{-- Page content --}}
        <main class="flex-1 overflow-y-auto px-3 sm:px-6 py-4 sm:py-6 pb-24 lg:pb-6 overscroll-contain">
            @php
                $resolvedTenant = app()->bound('currentTenant') ? app('currentTenant') : null;
            @endphp
            @if($resolvedTenant && $resolvedTenant->active_broadcast_banner)
                <div class="mb-6 rounded-2xl bg-gradient-to-r from-amber-500/10 to-orange-500/10 border border-amber-500/30 p-4 shadow-md backdrop-blur-md flex items-start gap-3.5 relative overflow-hidden group transition-all hover:shadow-lg">
                    <div class="absolute -right-6 -bottom-6 w-24 h-24 rounded-full bg-amber-500/5 group-hover:scale-150 transition-all duration-700"></div>
                    <div class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-amber-500/20 text-amber-600 shadow-inner">
                        <svg class="h-5 w-5 animate-pulse" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0 pr-4">
                        <div class="text-xs font-bold uppercase tracking-wider text-amber-600/90 mb-0.5">Global Announcement</div>
                        <p class="text-sm font-semibold text-slate-800 leading-relaxed">{{ $resolvedTenant->active_broadcast_banner }}</p>
                    </div>
                </div>
            @endif

            @if(isset($hasActiveAcademicTerm) && !$hasActiveAcademicTerm && !request()->routeIs('academic-sessions'))
                <div class="mb-6 rounded-2xl bg-gradient-to-r from-amber-500/15 via-orange-500/10 to-amber-500/15 border-2 border-amber-400/60 p-4 shadow-md backdrop-blur-md flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-amber-500 text-white shadow-md">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-extrabold text-amber-950">Academic Calendar Setup Required</span>
                                <span class="rounded-full bg-amber-200 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-amber-900">Action Required</span>
                            </div>
                            <p class="text-xs font-medium text-amber-900/90 mt-0.5">Your school does not have an active Academic Session or Term. Please configure and activate your academic calendar.</p>
                        </div>
                    </div>
                    @if(in_array(auth()->user()?->role, ['admin', 'proprietor'], true))
                        <a href="{{ route('academic-sessions') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-md transition-all whitespace-nowrap">
                            Configure Calendar &rarr;
                        </a>
                    @endif
                </div>
            @endif

            @yield('content')
            {{ $slot ?? '' }}

            {{-- Session to Toast Bridge --}}
            @if(session('success') || session('error') || session('warning') || (session('status') && !is_array(session('status'))) || session('message') || session('modal'))
                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        if (typeof window.showNotification !== 'function') return;
                        @if(session('success')) window.showNotification(@js(session('success')), 'success'); @endif
                        @if(session('error')) window.showNotification(@js(session('error')), 'error'); @endif
                        @if(session('warning')) window.showNotification(@js(session('warning')), 'warning'); @endif
                        @if(session('status') && !is_array(session('status'))) window.showNotification(@js(session('status')), 'info'); @endif
                        @if(session('message')) window.showNotification(@js(session('message')), 'success'); @endif
                        @if(session('modal') && is_array(session('modal'))) window.showNotification(@js(session('modal')['message'] ?? ''), @js(session('modal')['type'] ?? 'info')); @endif
                    });
                </script>
            @endif
        </main>

        <livewire:global-modal />
    </div>

    {{-- Native Bottom Tab Bar for Mobile --}}
    @include('layouts.partials.mobile-bottom-nav')

</div>

<form method="POST" action="{{ route('logout') }}" id="logoutForm" class="hidden">@csrf</form>

{{-- ================================================================
     GLOBAL BIOMETRIC SCAN POPUP
     Works on every page. Only renders the Echo listener for admins.
     Alpine.js state is isolated in this component's x-data scope.
================================================================ --}}
@auth
@php
    $k40PopupMode = (string) \App\Support\TenantSettings::get('k40_popup_mode', 'k40_only');
    $k40PopupAllowed = auth()->user()?->tenant?->activeMarketplaceComponents()->where('slug', 'k40-biometrics')->exists()
        && ($k40PopupMode === 'everywhere' || ($k40PopupMode === 'k40_only' && request()->routeIs('biometrics.*')));
@endphp
@if($k40PopupAllowed)
<div
    id="biometric-popup-root"
    x-data="{
        popup: {
            visible: false,
            name: '',
            email: '',
            photoUrl: null,
            role: '',
            status: '',
            time: '',
            date: '',
            type: '',
            className: '',
            sectionName: '',
        },
        popupTimer: null,
        popupProgress: 100,
        popupProgressTimer: null,
        lastScanId: null,

        init() {
            window.biometricShow = (scan) => this.showBiometricPopup(scan);
            window.addEventListener('test-biometric-popup', (e) => {
                if (e.detail) this.showBiometricPopup(e.detail);
            });
            console.log('[Biometric Monitor] Initialized in browser.');
            this.initListeners();
            this.startPolling();
        },

        initListeners() {
            try {
                if (window.Echo && typeof window.Echo.private === 'function') {
                    const tenantId = {{ auth()->user()->tenant_id ?? 1 }};
                    window.Echo
                        .private('biometric.scans.' + tenantId)
                        .listen('.BiometricScanDetected', (e) => {
                            if (e && e.scan) {
                                console.log('[Biometric Monitor Echo] Scan received:', e.scan.name);
                                this.showBiometricPopup(e.scan);
                                // Notify Livewire attendance page to update student card live
                                if (typeof Livewire !== 'undefined') {
                                    Livewire.dispatch('biometric-punch-received', { scan: e.scan });
                                }
                            }
                        });

                    if (tenantId !== 0) {
                        window.Echo
                            .private('biometric.scans.0')
                            .listen('.BiometricScanDetected', (e) => {
                                if (e && e.scan) {
                                    console.log('[Biometric Monitor Echo Global] Scan received:', e.scan.name);
                                    this.showBiometricPopup(e.scan);
                                    if (typeof Livewire !== 'undefined') {
                                        Livewire.dispatch('biometric-punch-received', { scan: e.scan });
                                    }
                                }
                            });
                    }
                }
            } catch(e) {
                console.warn('Echo listener skipped:', e);
            }
        },

        startPolling() {
            // Check immediately on mount
            this.pollLatestScan();

            // Run polling every 2 seconds
            setInterval(() => {
                this.pollLatestScan();
            }, 2000);

            // Wake up immediately when switching back to this tab
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) {
                    this.pollLatestScan();
                }
            });
        },

        async pollLatestScan() {
            // Do not poll if the browser tab is hidden/minimized
            if (document.hidden) return;

            // If in a backoff period, skip
            if (this.pollBackoffUntil && Date.now() < this.pollBackoffUntil) return;

            try {
                const resp = await fetch('/attendance/latest-scan', {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });

                if (resp.status === 429) {
                    // Back off for 10 seconds if throttled
                    this.pollBackoffUntil = Date.now() + 10000;
                    console.warn('[Biometric Monitor] Rate limited (429). Pausing poller for 10s.');
                    return;
                }

                if (!resp.ok) return;

                const data = await resp.json();
                if (data && data.scan && data.scan.scan_id) {
                    const serverTime = data.server_time || Math.floor(Date.now() / 1000);
                    const scanTime = data.scan.scanned_timestamp || (data.scan.scanned_at ? Math.floor(new Date(data.scan.scanned_at).getTime() / 1000) : serverTime);
                    const ageSeconds = serverTime - scanTime;

                    const lastSeen = sessionStorage.getItem('biometric_last_seen_scan_id');

                    if (this.lastScanId === null) {
                        // First poll on page load: establish baseline so switching pages NEVER replays old scans
                        this.lastScanId = data.scan.scan_id;
                        sessionStorage.setItem('biometric_last_seen_scan_id', data.scan.scan_id);

                        // Only show if the punch occurred in the last 4 seconds AND hasn't been seen in this session
                        if (lastSeen !== data.scan.scan_id && Math.abs(ageSeconds) < 4) {
                            console.log('[Biometric Monitor] Fresh scan on mount:', data.scan.name);
                            this.showBiometricPopup(data.scan);
                        }
                    } else if (data.scan.scan_id !== this.lastScanId) {
                        // A brand-new punch arrived!
                        this.lastScanId = data.scan.scan_id;
                        sessionStorage.setItem('biometric_last_seen_scan_id', data.scan.scan_id);
                        console.log('[Biometric Monitor] New scan arrived:', data.scan.name);
                        this.showBiometricPopup(data.scan);
                    }
                }
            } catch (e) {
                // Back off for 5 seconds on network errors
                this.pollBackoffUntil = Date.now() + 5000;
                console.warn('Biometric poll check error:', e);
            }
        },

        showBiometricPopup(scan) {
            if (!scan) return;
            if (this.popupTimer) clearTimeout(this.popupTimer);
            if (this.popupProgressTimer) clearInterval(this.popupProgressTimer);

            this.popup = {
                visible: true,
                name: scan.name || 'Person',
                email: scan.email || '',
                photoUrl: scan.photo_url || null,
                role: scan.role || '',
                status: scan.status || 'Present',
                time: scan.time || '',
                date: scan.date || '',
                type: scan.type || 'staff',
                className: scan.class_name || '',
                sectionName: scan.section_name || '',
            };

            this.popupProgress = 100;
            // 2000ms duration (2 seconds), 25ms interval = 80 steps
            const step = 100 / 80;
            this.popupProgressTimer = setInterval(() => {
                this.popupProgress = Math.max(0, this.popupProgress - step);
            }, 25);

            this.playChime(scan.status);
            this.popupTimer = setTimeout(() => this.dismissPopup(), 2000);

            // Notify Livewire components (e.g. Attendance page) immediately
            try {
                if (window.Livewire && typeof window.Livewire.dispatch === 'function') {
                    window.Livewire.dispatch('biometric-punch-received', { scan: scan });
                }
            } catch (err) {
                console.warn('[Biometric Monitor] Livewire dispatch error:', err);
            }
            window.dispatchEvent(new CustomEvent('biometric-punch-received', { detail: scan }));
        },

        dismissPopup() {
            this.popup.visible = false;
            if (this.popupTimer) clearTimeout(this.popupTimer);
            if (this.popupProgressTimer) clearInterval(this.popupProgressTimer);
            this.popupProgress = 100;
        },

        playChime(status) {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const freqs = status === 'Late' ? [523, 440] : [523, 659, 784];
                freqs.forEach((freq, i) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.connect(gain); gain.connect(ctx.destination);
                    osc.type = 'sine'; osc.frequency.value = freq;
                    const t = ctx.currentTime + i * 0.05;
                    gain.gain.setValueAtTime(0, t);
                    gain.gain.linearRampToValueAtTime(0.2, t + 0.015);
                    gain.gain.linearRampToValueAtTime(0.2, t + 0.06);
                    osc.start(t); osc.stop(t + 0.08);
                });
            } catch(e) {}
        },
    }"
    @keydown.escape.window="dismissPopup()"
>
    {{-- Centered Biometric Verification Modal with Dark Backdrop --}}
    <div
        x-show="popup.visible"
        x-cloak
        class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-md"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click.self="dismissPopup()"
        role="dialog" aria-modal="true"
    >
        <div
            class="relative w-full max-w-md overflow-hidden rounded-3xl border border-white/20 shadow-2xl shadow-black/70 text-white"
            style="background: linear-gradient(145deg, #0f172a 0%, #1e293b 100%);"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-90 translate-y-3"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-90 translate-y-3"
        >
            {{-- Top Accent Bar --}}
            <div class="h-2 w-full"
                 :class="popup.status === 'Present' ? 'bg-gradient-to-r from-emerald-400 via-teal-400 to-emerald-500' : 'bg-gradient-to-r from-amber-400 via-orange-400 to-amber-500'">
            </div>

            <div class="p-6 sm:p-8 flex flex-col items-center text-center">
                {{-- Badge header --}}
                <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/10 border border-white/10 mb-5">
                    <span class="h-2.5 w-2.5 rounded-full animate-ping"
                          :class="popup.status === 'Present' ? 'bg-emerald-400' : 'bg-amber-400'"></span>
                    <span class="text-[11px] font-black uppercase tracking-widest text-slate-300">Biometric Verification Confirmed</span>
                </div>

                {{-- Photo Avatar --}}
                <div class="relative mb-4">
                    <div class="h-28 w-28 rounded-full p-1 bg-gradient-to-br shadow-2xl"
                         :class="popup.status === 'Present' ? 'from-emerald-400 via-teal-400 to-emerald-500 shadow-emerald-500/30' : 'from-amber-400 via-orange-400 to-amber-500 shadow-amber-500/30'">
                        <div class="h-full w-full rounded-full overflow-hidden bg-white flex items-center justify-center shadow-inner">
                            <img :src="popup.photoUrl || '/avatars/student_blue.png'" 
                                 :alt="popup.name" 
                                 class="h-full w-full object-contain p-1"
                                 x-on:error="$el.src = '/avatars/student_blue.png'" />
                        </div>
                    </div>
                    {{-- Fingerprint icon badge --}}
                    <div class="absolute -bottom-1 -right-1 h-8 w-8 rounded-full flex items-center justify-center shadow-lg border-2 border-slate-900"
                         :class="popup.status === 'Present' ? 'bg-emerald-500 text-white' : 'bg-amber-500 text-white'">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4" />
                        </svg>
                    </div>
                </div>

                {{-- Name --}}
                <h3 class="text-2xl font-black text-white tracking-tight leading-snug" x-text="popup.name"></h3>
                
                {{-- Class & Admission number --}}
                <div class="mt-1.5 text-xs font-semibold text-slate-300">
                    <span x-text="popup.className ? (popup.className + ' · Sec ' + (popup.sectionName || 'A')) : 'School Member'"></span>
                    <span class="mx-1.5 text-slate-500">&bull;</span>
                    <span x-text="'ADM: ' + (popup.email || '')"></span>
                </div>

                {{-- Status Pill & Time --}}
                <div class="mt-4 flex items-center gap-3">
                    <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-xl text-sm font-extrabold uppercase tracking-wide shadow-sm"
                          :class="popup.status === 'Present' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' : 'bg-amber-500/20 text-amber-300 border border-amber-500/40'">
                        <span class="h-2 w-2 rounded-full" :class="popup.status === 'Present' ? 'bg-emerald-400' : 'bg-amber-400'"></span>
                        <span x-text="popup.status"></span>
                    </span>
                    <span class="text-xs font-bold text-slate-300 bg-white/5 border border-white/10 px-3 py-1.5 rounded-xl"
                          x-text="popup.time"></span>
                </div>

                {{-- Auto-dismiss progress bar --}}
                <div class="mt-6 w-full h-1.5 rounded-full bg-white/10 overflow-hidden">
                    <div class="h-full rounded-full transition-all ease-linear"
                         :style="'width:' + popupProgress + '%'"
                         :class="popup.status === 'Present' ? 'bg-emerald-500' : 'bg-amber-500'"></div>
                </div>

                {{-- Dismiss button --}}
                <button @click="dismissPopup()" type="button" class="mt-5 w-full py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold text-slate-300 transition-all active:scale-98">
                    Dismiss (Esc)
                </button>
            </div>
        </div>
    </div>
</div>
@endif
@endauth

@livewireScripts
@stack('scripts')
<x-notifications />

<script>
    // CSRF-safe logout
    function doLogout(formId = 'logoutForm') {
        fetch('/csrf-token', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(d => {
                if (d.token) {
                    document.querySelector('meta[name="csrf-token"]').setAttribute('content', d.token);
                    document.querySelectorAll('input[name="_token"]').forEach(el => el.value = d.token);
                }
            })
            .catch(() => {})
            .finally(() => document.getElementById(formId).submit());
    }

    {{-- Mobile sidebar JS is handled in app.js --}}

    // Service Worker & PWA registration
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js?v=5').catch(() => {});
        });
    }
    function sendBrowserNotification(title, body, url = '/') {
        if ('Notification' in window && Notification.permission === 'granted') {
            const n = new Notification(title, { body, icon: '/favicon.ico' });
            n.onclick = () => { window.focus(); if (url !== '/') window.location.href = url; n.close(); };
        }
    }
    window.addEventListener('load', () => {
        if ('Notification' in window && Notification.permission === 'default') {
            setTimeout(() => Notification.requestPermission(), 3000);
        }
    });
    document.addEventListener('livewire:init', () => {
        Livewire.hook('request', ({ fail }) => {
            fail(({ status, preventDefault }) => {
                if (status === 403 && window.subscriptionExpired && typeof showSubscriptionModal === 'function') {
                    preventDefault();
                    showSubscriptionModal();
                } else if (status === 419) {
                    preventDefault();
                    if (typeof window.showNotification === 'function') {
                        window.showNotification('Session refreshed — reloading page...', 'info');
                    }
                    setTimeout(() => window.location.reload(), 600);
                }
            })
        });

        Livewire.on('browser-notification', (event) => {
            const d = event[0] || event;
            sendBrowserNotification(d.title || 'AcademyHub', d.message || 'New notification', d.url || '/');
        });
    });
</script>

{{-- Livewire navigation loading overlay --}}
<div x-cloak
     x-data="{ loading: false }"
     x-on:livewire:navigating.window="loading = true"
     x-on:livewire:navigated.window="loading = false"
     x-show="loading" style="display:none"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-[9999] flex items-center justify-center bg-gradient-to-br from-slate-50/90 via-white/95 to-violet-50/90 backdrop-blur-md">
    <div class="flex flex-col items-center gap-5">
        {{-- Logo pulse --}}
        <div class="relative flex items-center justify-center">
            <div class="absolute h-20 w-36 rounded-2xl bg-violet-400/20 animate-ping" style="animation-duration:1.8s;"></div>
            <div class="relative flex h-16 w-36 items-center justify-center rounded-2xl bg-white p-2 shadow-xl ring-1 ring-violet-100 overflow-hidden">
                @if($schoolLogo)
                    <img src="{{ asset('uploads/'.str_replace('\\','/',$schoolLogo)) }}" alt="Logo" class="max-h-full max-w-full object-contain" style="max-height: 100%; max-width: 100%; object-fit: contain;"/>
                @else
                    <img src="{{ asset('full.png') }}" alt="AcademyHub" class="max-h-full max-w-full object-contain" style="max-height: 100%; max-width: 100%; object-fit: contain;"/>
                @endif
            </div>
        </div>
        {{-- Progress bar --}}
        <div class="w-40 h-1 rounded-full bg-slate-200 overflow-hidden">
            <div class="h-full w-1/2 rounded-full bg-gradient-to-r from-violet-500 to-indigo-500 animate-[loadSlide_1.2s_ease-in-out_infinite]"></div>
        </div>
        <span class="text-xs font-bold text-slate-400 tracking-widest uppercase">Loading…</span>
    </div>
</div>
<style>
    @keyframes loadSlide {
        0%   { transform: translateX(-100%); }
        100% { transform: translateX(300%); }
    }
</style>

<x-pwa-install-prompt />

</body>
</html>
