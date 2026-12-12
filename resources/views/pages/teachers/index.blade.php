@php
    use App\Models\SubjectAllocation;
    use App\Models\User;

    $teachers = User::query()
        ->where('role', 'teacher')
        ->orderBy('name')
        ->get();

    $allocations = SubjectAllocation::query()
        ->with(['subject', 'schoolClass'])
        ->whereIn('teacher_id', $teachers->pluck('id'))
        ->get()
        ->groupBy('teacher_id');
@endphp

@extends('layouts.app')

@section('content')
    <div class="space-y-5 sm:space-y-8">
        {{-- Header Card --}}
        <div class="relative overflow-hidden rounded-2xl sm:rounded-3xl bg-gradient-to-br from-sky-500 via-blue-600 to-indigo-700 p-4 sm:p-8 shadow-2xl">
            <div class="absolute -right-20 -top-20 h-40 w-40 rounded-full bg-white/10"></div>
            <div class="absolute -bottom-10 -left-10 h-32 w-32 rounded-full bg-white/5"></div>
            <div class="absolute right-6 bottom-6 h-16 w-16 rounded-full bg-white/10"></div>
            
            <div class="relative flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3 sm:gap-4">
                    <div class="flex h-12 w-12 sm:h-16 sm:w-16 items-center justify-center rounded-xl sm:rounded-2xl bg-white/20 backdrop-blur-sm shrink-0">
                        <svg class="h-6 w-6 sm:h-8 sm:w-8 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-xl sm:text-3xl font-black text-white">Teaching Staff</h1>
                        <p class="mt-0.5 text-xs sm:text-sm text-sky-100">Manage teachers and their subject allocations</p>
                    </div>
                </div>
                @if (auth()->user()?->role === 'admin')
                    <a href="{{ route('teachers.create') }}" 
                       class="self-start sm:self-auto flex items-center gap-2 rounded-xl bg-white px-4 py-2 sm:px-5 sm:py-3 text-xs sm:text-sm font-bold text-sky-600 shadow-lg transition-all hover:bg-sky-50 hover:shadow-xl active:scale-95">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <path d="M12 4v16m8-8H4"/>
                        </svg>
                        Add Teacher
                    </a>
                @endif
            </div>
        </div>

        {{-- Stats Cards (2-Column Mobile App Grid) --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-6 lg:grid-cols-4">
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-500 p-3.5 sm:p-6 text-white shadow-md active:scale-[0.98] transition-transform">
                <div class="absolute -right-6 -top-6 h-20 w-20 rounded-full bg-white/10"></div>
                <div class="relative">
                    <div class="text-2xl sm:text-3xl font-black">{{ $teachers->count() }}</div>
                    <div class="mt-1 text-xs sm:text-sm font-semibold text-emerald-100">Total Teachers</div>
                </div>
            </div>
            
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-blue-400 to-indigo-500 p-3.5 sm:p-6 text-white shadow-md active:scale-[0.98] transition-transform">
                <div class="absolute -right-6 -top-6 h-20 w-20 rounded-full bg-white/10"></div>
                <div class="relative">
                    <div class="text-2xl sm:text-3xl font-black">{{ $teachers->where('is_active', true)->count() }}</div>
                    <div class="mt-1 text-xs sm:text-sm font-semibold text-blue-100">Active</div>
                </div>
            </div>
            
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-purple-400 to-violet-500 p-3.5 sm:p-6 text-white shadow-md active:scale-[0.98] transition-transform">
                <div class="absolute -right-6 -top-6 h-20 w-20 rounded-full bg-white/10"></div>
                <div class="relative">
                    <div class="text-2xl sm:text-3xl font-black">{{ $teachers->where('is_class_teacher', true)->count() }}</div>
                    <div class="mt-1 text-xs sm:text-sm font-semibold text-purple-100">Class Teachers</div>
                </div>
            </div>
            
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 p-3.5 sm:p-6 text-white shadow-md active:scale-[0.98] transition-transform">
                <div class="absolute -right-6 -top-6 h-20 w-20 rounded-full bg-white/10"></div>
                <div class="relative">
                    <div class="text-2xl sm:text-3xl font-black">{{ $allocations->sum(fn($allocs) => $allocs->count()) }}</div>
                    <div class="mt-1 text-xs sm:text-sm font-semibold text-amber-100">Allocations</div>
                </div>
            </div>
        </div>

        {{-- Search & Filter Card --}}
        <div class="rounded-2xl sm:rounded-3xl bg-white p-3.5 sm:p-6 shadow-sm ring-1 ring-gray-200">
            <div class="grid grid-cols-1 gap-3 sm:gap-4 lg:grid-cols-3">
                <div class="relative lg:col-span-2">
                    <svg class="absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"/>
                        <path d="m21 21-4.35-4.35"/>
                    </svg>
                    <input type="text" 
                           id="teacherSearch" 
                           placeholder="Search by name or email..." 
                           class="w-full rounded-xl border border-gray-200 bg-gray-50 py-2.5 sm:py-3 pl-12 pr-4 text-xs sm:text-sm font-medium transition-all focus:border-sky-500 focus:bg-white focus:ring-2 focus:ring-sky-500/20" />
                </div>
                <select id="statusFilter" 
                        class="rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 sm:py-3 text-xs sm:text-sm font-medium transition-all focus:border-sky-500 focus:bg-white focus:ring-2 focus:ring-sky-500/20">
                    <option value="all">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>

        {{-- Status Message --}}
        @if (session('status'))
            <div class="rounded-2xl sm:rounded-3xl border border-emerald-200 bg-emerald-50 p-4 sm:p-6 shadow-sm">
                <div class="flex items-center gap-3 sm:gap-4">
                    <div class="flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-xl bg-emerald-100 shrink-0">
                        <svg class="h-5 w-5 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <p class="font-bold text-xs sm:text-sm text-emerald-800">{{ session('status') }}</p>
                </div>
            </div>
        @endif

        {{-- Teachers Grid --}}
        <div class="grid grid-cols-1 gap-4 sm:gap-6 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($teachers as $teacher)
                @php
                    $rows = $allocations->get($teacher->id, collect());
                    $colors = [
                        ['bg' => 'from-amber-50 to-orange-100', 'ring' => 'ring-amber-200', 'icon' => 'from-amber-400 to-orange-500', 'badge' => 'bg-amber-100 text-amber-800', 'accent' => 'bg-amber-500'],
                        ['bg' => 'from-blue-50 to-indigo-100', 'ring' => 'ring-blue-200', 'icon' => 'from-blue-400 to-indigo-500', 'badge' => 'bg-blue-100 text-blue-800', 'accent' => 'bg-blue-500'],
                        ['bg' => 'from-purple-50 to-violet-100', 'ring' => 'ring-purple-200', 'icon' => 'from-purple-400 to-violet-500', 'badge' => 'bg-purple-100 text-purple-800', 'accent' => 'bg-purple-500'],
                        ['bg' => 'from-emerald-50 to-teal-100', 'ring' => 'ring-emerald-200', 'icon' => 'from-emerald-400 to-teal-500', 'badge' => 'bg-emerald-100 text-emerald-800', 'accent' => 'bg-emerald-500'],
                        ['bg' => 'from-pink-50 to-rose-100', 'ring' => 'ring-pink-200', 'icon' => 'from-pink-400 to-rose-500', 'badge' => 'bg-pink-100 text-pink-800', 'accent' => 'bg-pink-500'],
                    ];
                    $color = $colors[$teacher->id % count($colors)];
                @endphp
                <a href="{{ route('teachers.show', $teacher) }}" 
                   class="group relative overflow-hidden rounded-2xl sm:rounded-3xl bg-gradient-to-br {{ $color['bg'] }} shadow-md ring-1 {{ $color['ring'] }} transition-all duration-300 hover:shadow-xl active:scale-[0.98] sm:hover:-translate-y-1">
                    
                    {{-- Decorative Elements --}}
                    <div class="absolute -right-8 -top-8 h-24 w-24 rounded-full bg-white/10"></div>
                    <div class="absolute -bottom-6 -left-6 h-20 w-20 rounded-full {{ $color['accent'] }} opacity-10"></div>
                    
                    <div class="p-4 sm:p-6">
                        {{-- Header Section --}}
                        <div class="flex items-start gap-3 sm:gap-4">
                            @if ($teacher->profile_photo_url)
                                <img src="{{ $teacher->profile_photo_url }}"
                                     alt="{{ $teacher->name }}"
                                     class="h-12 w-12 sm:h-16 sm:w-16 rounded-xl sm:rounded-2xl object-cover ring-2 sm:ring-4 ring-white shadow-md transition-transform duration-300 group-hover:scale-105 shrink-0" />
                            @else
                                <div class="flex h-12 w-12 sm:h-16 sm:w-16 items-center justify-center rounded-xl sm:rounded-2xl bg-gradient-to-br {{ $color['icon'] }} text-white shadow-md ring-2 sm:ring-4 ring-white transition-transform duration-300 group-hover:scale-105 shrink-0">
                                    <span class="text-lg sm:text-2xl font-black">{{ mb_substr($teacher->name, 0, 1) }}</span>
                                </div>
                            @endif

                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-1.5 sm:gap-2">
                                    <div class="min-w-0">
                                        <h3 class="truncate text-base sm:text-lg font-black text-gray-900 leading-tight">{{ $teacher->name }}</h3>
                                        <p class="truncate text-xs sm:text-sm text-gray-600 mt-0.5">{{ $teacher->email }}</p>
                                    </div>
                                    <span class="status-badge inline-flex items-center rounded-full px-2 py-0.5 sm:px-2.5 sm:py-1 text-[10px] sm:text-xs font-bold {{ $teacher->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }} shrink-0">
                                        {{ $teacher->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </div>
                                
                                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                    @if($teacher->k40_uid ?? ($teacher->custom_fields['k40_uid'] ?? null))
                                        <span class="inline-flex items-center gap-1 rounded-md bg-amber-200/80 px-2 py-0.5 text-[11px] font-mono font-bold text-amber-950 ring-1 ring-amber-300">
                                            <svg class="w-3 h-3 text-amber-800" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4"></path></svg>
                                            K40 #{{ $teacher->k40_uid ?? $teacher->custom_fields['k40_uid'] }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-md bg-rose-100 px-2 py-0.5 text-[11px] font-mono font-bold text-rose-800 ring-1 ring-rose-200">
                                            K40 PENDING
                                        </span>
                                    @endif
                                    @if($teacher->is_class_teacher)
                                        <span class="inline-flex items-center rounded-lg bg-gradient-to-r {{ $color['icon'] }} px-2 py-0.5 text-[11px] font-bold text-white shadow-sm">
                                            <svg class="mr-1 h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M22 10 12 5 2 10l10 5 10-5z"/>
                                                <path d="M6 12v5a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2v-5"/>
                                            </svg>
                                            Class Teacher
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Allocations Section --}}
                        <div class="mt-6">
                            <div class="flex items-center justify-between mb-3">
                                <div class="flex items-center gap-2 text-xs font-black uppercase tracking-wider text-gray-700">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                                        <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                                    </svg>
                                    Subject Allocations
                                </div>
                                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/80 text-sm font-black text-gray-900">
                                    {{ $rows->count() }}
                                </div>
                            </div>
                            
                            @if ($rows->isEmpty())
                                <div class="rounded-2xl bg-white/60 px-4 py-3 text-center text-sm font-medium text-gray-600">
                                    No allocations yet
                                </div>
                            @else
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($rows->take(4) as $alloc)
                                        <span class="inline-flex items-center rounded-xl {{ $color['badge'] }} px-3 py-1.5 text-xs font-bold">
                                            {{ $alloc->subject?->code ?? 'SUB' }} • {{ $alloc->schoolClass?->name ?? 'Class' }}
                                        </span>
                                    @endforeach
                                    @if ($rows->count() > 4)
                                        <span class="inline-flex items-center rounded-xl bg-white/80 px-3 py-1.5 text-xs font-bold text-gray-700">
                                            +{{ $rows->count() - 4 }} more
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>
                        
                        {{-- Action Indicator --}}
                        <div class="mt-4 flex items-center justify-end">
                            <div class="flex items-center gap-1 text-xs font-medium text-gray-500 group-hover:text-gray-700">
                                <span>View Details</span>
                                <svg class="h-4 w-4 transition-transform group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M5 12h14M12 5l7 7-7 7"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                </a>
            @empty
                <div id="teachersEmptyState" class="sm:col-span-2 xl:col-span-3">
                    <div class="rounded-3xl bg-white p-12 text-center shadow-xl ring-1 ring-gray-200">
                        <div class="flex flex-col items-center gap-4">
                            <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-gray-100">
                                <svg class="h-8 w-8 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">No teachers found</h3>
                                <p class="mt-1 text-sm text-gray-500">Create your first teacher account to begin allocations</p>
                            </div>
                            @if (auth()->user()?->role === 'admin')
                                <a href="{{ route('teachers.create') }}" 
                                   class="mt-2 flex items-center gap-2 rounded-xl bg-gradient-to-r from-sky-500 to-blue-500 px-4 py-2 text-sm font-bold text-white shadow-lg transition-all hover:from-sky-600 hover:to-blue-600">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M12 4v16m8-8H4"/>
                                    </svg>
                                    Add Teacher
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('teacherSearch');
    const statusFilter = document.getElementById('statusFilter');
    const teacherCards = document.querySelectorAll('.grid > a');
    const emptyState = document.getElementById('teachersEmptyState');

    function filterTeachers() {
        const searchTerm = searchInput.value.toLowerCase();
        const statusValue = statusFilter.value;

        teacherCards.forEach(card => {
            const h3Node = card.querySelector('h3');
            const pNode = card.querySelector('p');
            const name = h3Node ? h3Node.textContent.toLowerCase() : '';
            const email = pNode ? pNode.textContent.toLowerCase() : '';
            const statusBadgeNode = card.querySelector('.status-badge');
            const statusBadge = statusBadgeNode ? statusBadgeNode.textContent.trim().toLowerCase() : '';
            
            const matchesSearch = name.includes(searchTerm) || email.includes(searchTerm);
            const matchesStatus = statusValue === 'all' || statusBadge === statusValue;

            card.style.display = (matchesSearch && matchesStatus) ? '' : 'none';
        });
        
        // Show/hide empty state
        const visibleCards = Array.from(teacherCards).filter(card => card.style.display !== 'none');
        if (emptyState) {
            emptyState.style.display = (visibleCards.length === 0) ? '' : 'none';
        }
    }

    if (searchInput) searchInput.addEventListener('input', filterTeachers);
    if (statusFilter) statusFilter.addEventListener('change', filterTeachers);
});
</script>
@endpush
