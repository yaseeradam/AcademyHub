<div class="space-y-6" @if($activeTab === 'feed') wire:poll.8s @endif>

    {{-- ══════════════════════════════════════════════════════════════════════
         TOP COMMAND HEADER & MASTER RECORDING SWITCH
    ══════════════════════════════════════════════════════════════════════ --}}
    <div class="relative overflow-hidden rounded-3xl shadow-xl" style="background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);">
        <div class="relative flex flex-col gap-5 px-6 py-6 sm:px-8 sm:py-7 lg:flex-row lg:items-center lg:justify-between">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2.5">
                    @if($isCloudConnected)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/20 px-3 py-1 text-xs font-bold text-emerald-300 border border-emerald-400/30">
                            <span class="h-2 w-2 rounded-full bg-emerald-400 animate-ping"></span>
                            K40 Online &bull; {{ $lastSeenLabel }}
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-700/80 px-3 py-1 text-xs font-bold text-slate-300 border border-slate-600">
                            <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                            Cloud ADMS Ready &bull; {{ $lastSeenLabel }}
                        </span>
                    @endif

                    <span class="rounded-full bg-white/10 px-2.5 py-1 font-mono text-[11px] font-semibold text-slate-300">
                        SN: {{ $lastDeviceSn }}
                    </span>

                    @if($pendingCmdCount > 0)
                        <span class="rounded-full bg-indigo-500/30 px-2.5 py-1 text-[11px] font-bold text-indigo-200 border border-indigo-400/30">
                            {{ $pendingCmdCount }} Pending Command(s)
                        </span>
                    @endif
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                    ZKTeco K40 Control Center
                </h1>
                <p class="text-xs sm:text-sm text-slate-300 max-w-2xl">
                    One place to monitor live gate scans, manage Student &amp; Staff K40 IDs, control Morning/Islamiyya shift cutoffs, and push commands to your K40 terminal.
                </p>
            </div>

            {{-- Master Recording Switch + Quick KPIs --}}
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-3 rounded-2xl bg-white/10 px-4 py-2.5 border border-white/15">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-300">Gate Recording</div>
                        <div class="text-xs font-extrabold {{ $ingestionEnabled ? 'text-emerald-300' : 'text-amber-300' }}">
                            {{ $ingestionEnabled ? 'Active (Saving Scans)' : 'Paused (Ignoring Scans)' }}
                        </div>
                    </div>
                    <button wire:click="toggleIngestion" type="button"
                        class="px-3 py-1.5 rounded-xl text-xs font-bold transition shadow-sm {{ $ingestionEnabled ? 'bg-amber-500 hover:bg-amber-400 text-slate-950' : 'bg-emerald-500 hover:bg-emerald-400 text-white' }}">
                        {{ $ingestionEnabled ? 'Pause K40' : 'Resume K40' }}
                    </button>
                </div>

                <a href="{{ route('attendance') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 hover:bg-white/20 px-3.5 py-2.5 text-xs font-bold text-white border border-white/15 transition">
                    Student Roll Call &rarr;
                </a>
                <a href="{{ route('attendance.teachers') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 hover:bg-white/20 px-3.5 py-2.5 text-xs font-bold text-white border border-white/15 transition">
                    Staff Sheet &rarr;
                </a>
            </div>
        </div>

        {{-- 4 KPI Strip Inside Banner Footer --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 border-t border-white/10 bg-black/20 px-6 py-3.5 gap-4 text-xs">
            <div>
                <span class="text-slate-400 font-medium">Scans ({{ \Carbon\Carbon::parse($selectedDate)->isToday() ? 'Today' : $selectedDate }}):</span>
                <span class="ml-1.5 font-extrabold text-white">{{ $totalAllLogs }}</span>
                <span class="text-slate-400">({{ $totalStudentLogs }} Stu / {{ $totalStaffLogs }} Staff)</span>
            </div>
            <div>
                <span class="text-slate-400 font-medium">Students Mapped:</span>
                <span class="ml-1.5 font-extrabold text-emerald-300">{{ $assignedStudentsCount }}/{{ $totalStudents }}</span>
                @if($unassignedStudentsCount > 0)
                    <span class="ml-1 text-amber-300 font-bold">({{ $unassignedStudentsCount }} missing)</span>
                @endif
            </div>
            <div>
                <span class="text-slate-400 font-medium">Staff Mapped:</span>
                <span class="ml-1.5 font-extrabold text-indigo-300">{{ $assignedStaffCount }}/{{ $totalStaff }}</span>
                @if($unassignedStaffCount > 0)
                    <span class="ml-1 text-amber-300 font-bold">({{ $unassignedStaffCount }} missing)</span>
                @endif
            </div>
            <div>
                <span class="text-slate-400 font-medium">Screen Popups:</span>
                <span class="ml-1.5 font-extrabold text-sky-300">
                    @if($popupMode === 'k40_only') K40 Page Only
                    @elseif($popupMode === 'everywhere') Everywhere
                    @else Off (Silent)
                    @endif
                </span>
            </div>
        </div>
    </div>

    {{-- Hardware Clock Reset Warning (e.g. 2020-01-01 CMOS battery warning) --}}
    @if(!empty($clockWarning))
        <div class="rounded-2xl border-l-4 border-rose-500 bg-rose-50 p-4 border border-rose-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-xs text-rose-900">
                <div class="font-bold text-sm text-rose-800">Invalid K40 Device Clock Rejected ({{ $clockWarning['raw_timestamp'] ?? '' }})</div>
                <p class="mt-0.5">
                    Your K40 sent a punch with an invalid date (UID #{{ $clockWarning['uid'] ?? '?' }}). AcademyHub automatically blocked it from polluting attendance sheets. Please verify <strong>Menu &rarr; System &rarr; Date/Time</strong> on your K40 device.
                </p>
            </div>
            <button wire:click="dismissClockWarning" type="button" class="px-3 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-bold hover:bg-rose-700 shrink-0">
                Dismiss
            </button>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════════
         UNIFIED 5-TAB NAVIGATION BAR
    ══════════════════════════════════════════════════════════════════════ --}}
    <div class="flex flex-wrap items-center gap-2 rounded-2xl bg-white p-2 shadow-sm border border-slate-200">
        <button wire:click="setTab('feed')" type="button"
            class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition {{ $activeTab === 'feed' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Live Gate Feed &amp; Desk</span>
            <span class="rounded-full px-2 py-0.5 text-[10px] {{ $activeTab === 'feed' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $totalAllLogs }}</span>
            @if(!empty($unmappedPunches))
                <span class="rounded-full bg-amber-500 px-1.5 py-0.5 text-[10px] font-extrabold text-slate-950">{{ count($unmappedPunches) }}!</span>
            @endif
        </button>

        <button wire:click="setTab('students')" type="button"
            class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition {{ $activeTab === 'students' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Students K40 IDs</span>
            @if($unassignedStudentsCount > 0)
                <span class="rounded-full bg-amber-100 text-amber-800 px-2 py-0.5 text-[10px] font-extrabold">{{ $unassignedStudentsCount }} unassigned</span>
            @else
                <span class="rounded-full px-2 py-0.5 text-[10px] {{ $activeTab === 'students' ? 'bg-white/20 text-white' : 'bg-emerald-50 text-emerald-700' }}">{{ $assignedStudentsCount }}</span>
            @endif
        </button>

        <button wire:click="setTab('staff')" type="button"
            class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition {{ $activeTab === 'staff' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Staff &amp; Teachers K40 IDs</span>
            @if($unassignedStaffCount > 0)
                <span class="rounded-full bg-rose-100 text-rose-700 px-2 py-0.5 text-[10px] font-extrabold">{{ $unassignedStaffCount }} unassigned</span>
            @else
                <span class="rounded-full px-2 py-0.5 text-[10px] {{ $activeTab === 'staff' ? 'bg-white/20 text-white' : 'bg-emerald-50 text-emerald-700' }}">{{ $assignedStaffCount }}</span>
            @endif
        </button>

        <button wire:click="setTab('rules')" type="button"
            class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition {{ $activeTab === 'rules' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Shift Rules &amp; Gate Settings</span>
        </button>

        <button wire:click="setTab('device')" type="button"
            class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition {{ $activeTab === 'device' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Device Sync &amp; USB Import</span>
            @if($pendingCmdCount > 0)
                <span class="rounded-full bg-indigo-100 text-indigo-700 px-2 py-0.5 text-[10px] font-extrabold">{{ $pendingCmdCount }}</span>
            @endif
        </button>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════
         TAB 1: LIVE GATE FEED, UNMAPPED LINKER & MANUAL DESK CLOCK
    ══════════════════════════════════════════════════════════════════════ --}}
    @if($activeTab === 'feed')
        <div class="space-y-6">
            {{-- Unmapped Hardware Scans Resolver (Links to Student OR Staff!) --}}
            @if(!empty($unmappedPunches) && count($unmappedPunches) > 0)
                <div class="rounded-2xl border-l-4 border-amber-500 bg-amber-50 p-5 border border-amber-200 shadow-sm space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-extrabold text-amber-950">
                                {{ count($unmappedPunches) }} Unmapped K40 Hardware Scan(s) Need Linking
                            </h3>
                            <p class="text-xs text-amber-800 mt-0.5">
                                Someone scanned on the K40 using an ID that is not yet linked in AcademyHub. Link each ID to a Student or Staff member below:
                            </p>
                        </div>
                    </div>

                    <div class="divide-y divide-amber-200/80 space-y-2.5">
                        @foreach($unmappedPunches as $uid => $punch)
                            <div class="pt-2.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3 text-xs"
                                 x-data="{ linkType: {{ (int)$uid < 200 ? "'staff'" : "'student'" }}, targetId: '' }">
                                <div class="flex items-center gap-2.5">
                                    <span class="px-2.5 py-1 rounded-lg font-mono font-extrabold bg-amber-200 text-amber-950 border border-amber-300">
                                        K40 ID #{{ $uid }}
                                    </span>
                                    <span class="text-slate-700">
                                        Scanned at <strong>{{ $punch['time'] ?? 'Recently' }}</strong> ({{ $punch['date'] ?? '' }})
                                    </span>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <select x-model="linkType" @change="targetId = ''" class="rounded-lg border border-amber-300 bg-white px-2.5 py-1.5 text-xs font-bold text-slate-800">
                                        <option value="staff">Staff / Teacher</option>
                                        <option value="student">Student</option>
                                    </select>

                                    <template x-if="linkType === 'staff'">
                                        <select x-model="targetId" class="rounded-lg border border-amber-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 min-w-[220px]">
                                            <option value="">-- Choose Staff Member --</option>
                                            @foreach($staffMembers as $sm)
                                                <option value="{{ $sm->id }}">{{ $sm->name }} ({{ ucfirst($sm->role) }}{{ $sm->getK40Uid() ? ' • #' . $sm->getK40Uid() : '' }})</option>
                                            @endforeach
                                        </select>
                                    </template>

                                    <template x-if="linkType === 'student'">
                                        <select x-model="targetId" class="rounded-lg border border-amber-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 min-w-[220px]">
                                            <option value="">-- Choose Student --</option>
                                            @foreach($unmappedLinkerStudents as $ust)
                                                <option value="{{ $ust->id }}">{{ $ust->full_name }} ({{ $ust->schoolClass?->name ?? '' }} • {{ $ust->admission_number }})</option>
                                            @endforeach
                                        </select>
                                    </template>

                                    <button type="button" :disabled="!targetId"
                                        @click="$wire.linkUnmappedPunch('{{ $uid }}', linkType, parseInt(targetId))"
                                        class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold disabled:opacity-40 transition">
                                        Link ID
                                    </button>
                                    <button wire:click="dismissUnmappedPunch('{{ $uid }}')" type="button" class="px-2 py-1.5 text-slate-500 hover:text-rose-600 font-semibold">
                                        Dismiss
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Left 2 Columns: Filterable Gate Punch Feed --}}
                <div class="lg:col-span-2 rounded-2xl bg-white p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">Gate Attendance Feed</h3>
                            <p class="text-xs text-slate-500">Inspect live or past biometric arrivals, departures, and click status to toggle Present/Late.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="date" wire:model.live="selectedDate"
                                class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-800 focus:border-indigo-500 focus:bg-white" />
                            @if($selectedDate !== now()->format('Y-m-d'))
                                <button wire:click="setTodayDate" type="button" class="px-2.5 py-1.5 rounded-xl bg-indigo-50 text-indigo-700 text-xs font-bold hover:bg-indigo-100">
                                    Today
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- Filter Pills + Search --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-1.5">
                            <button wire:click="setPunchFilter('all')" type="button"
                                class="px-3 py-1.5 text-xs font-bold rounded-xl transition {{ $punchTypeFilter === 'all' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                All ({{ $totalAllLogs }})
                            </button>
                            <button wire:click="setPunchFilter('students')" type="button"
                                class="px-3 py-1.5 text-xs font-bold rounded-xl transition {{ $punchTypeFilter === 'students' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                Students ({{ $totalStudentLogs }})
                            </button>
                            <button wire:click="setPunchFilter('staff')" type="button"
                                class="px-3 py-1.5 text-xs font-bold rounded-xl transition {{ $punchTypeFilter === 'staff' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                Staff ({{ $totalStaffLogs }})
                            </button>
                        </div>

                        <input type="text" wire:model.live.debounce.250ms="logSearch"
                            placeholder="Search name, class, ADM, or K40 ID..."
                            class="w-full sm:w-64 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-1.5 text-xs font-medium text-slate-800 focus:border-indigo-500 focus:bg-white" />
                    </div>

                    {{-- Punch Rows --}}
                    <div class="space-y-2 max-h-[500px] overflow-y-auto pr-1">
                        @forelse($punchLogs as $log)
                            <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200/80 hover:border-indigo-200 transition">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if(!empty($log->photo_url))
                                        <img src="{{ $log->photo_url }}" alt="{{ $log->name }}" class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-full {{ $log->type === 'student' ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700' }} flex items-center justify-center font-extrabold text-sm shrink-0">
                                            {{ $log->avatar_text }}
                                        </div>
                                    @endif

                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="text-sm font-bold text-slate-900 truncate">{{ $log->name }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $log->type === 'student' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                                {{ $log->type_label }}
                                            </span>
                                            @if($log->k40_uid)
                                                <span class="px-1.5 py-0.5 rounded font-mono text-[10px] font-bold bg-slate-200 text-slate-700">
                                                    #{{ $log->k40_uid }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-slate-500 truncate mt-0.5">{{ $log->subtext }}</div>
                                    </div>
                                </div>

                                <div class="text-right shrink-0 space-y-1">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button wire:click="togglePunchStatus('{{ $log->type }}', {{ $log->mark_id }})"
                                            title="Click to toggle Present / Late"
                                            type="button"
                                            class="px-2.5 py-0.5 rounded-lg text-xs font-extrabold border transition cursor-pointer {{ $log->status === 'Present' ? 'bg-emerald-100 text-emerald-800 border-emerald-300 hover:bg-emerald-200' : 'bg-amber-100 text-amber-800 border-amber-300 hover:bg-amber-200' }}">
                                            {{ $log->status }}
                                        </button>
                                    </div>
                                    <div class="flex items-center justify-end gap-1.5 font-mono text-[11px] text-slate-600">
                                        @if($log->arrived_at)
                                            <span class="bg-white px-1.5 py-0.5 rounded border border-slate-200">In: {{ $log->arrived_at }}</span>
                                        @endif
                                        @if($log->departed_at)
                                            <span class="bg-sky-50 text-sky-800 px-1.5 py-0.5 rounded border border-sky-200">Out: {{ $log->departed_at }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-12 px-4 rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/50">
                                <div class="text-sm font-bold text-slate-700">No Gate Punches Recorded on {{ \Carbon\Carbon::parse($selectedDate)->format('M d, Y') }}</div>
                                <p class="text-xs text-slate-500 max-w-sm mx-auto mt-1">
                                    Punches from your K40 terminal appear here automatically, or use the Security Desk Clock-In card on the right for manual overrides.
                                </p>
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Right Column: Security Desk Manual Check-In / Out + Active Shift Summary --}}
                <div class="space-y-5">
                    <div class="rounded-2xl bg-white p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">Manual Gate Desk Clock</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Clock a student or staff member In/Out if their finger couldn't scan.</p>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <button wire:click="$set('deskTargetType', 'student')" type="button"
                                class="py-2 rounded-xl text-xs font-bold border transition {{ $deskTargetType === 'student' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-slate-50 text-slate-700 border-slate-200' }}">
                                Student
                            </button>
                            <button wire:click="$set('deskTargetType', 'staff')" type="button"
                                class="py-2 rounded-xl text-xs font-bold border transition {{ $deskTargetType === 'staff' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-slate-50 text-slate-700 border-slate-200' }}">
                                Staff / Teacher
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <button wire:click="$set('deskAction', 'checkin')" type="button"
                                class="py-2 rounded-xl text-xs font-bold border transition {{ $deskAction === 'checkin' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-700 border-slate-200' }}">
                                Morning / Arrival In
                            </button>
                            <button wire:click="$set('deskAction', 'checkout')" type="button"
                                class="py-2 rounded-xl text-xs font-bold border transition {{ $deskAction === 'checkout' ? 'bg-sky-600 text-white border-sky-600' : 'bg-slate-50 text-slate-700 border-slate-200' }}">
                                Departure / Sign Out
                            </button>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Search {{ $deskTargetType === 'staff' ? 'Staff Name' : 'Student Name / ADM No' }}</label>
                            <input type="text" wire:model.live.debounce.250ms="deskSearch"
                                placeholder="Type at least 2 letters..."
                                class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2 text-xs font-medium text-slate-800 focus:border-indigo-500 focus:bg-white" />
                        </div>

                        @if($deskCandidates->isNotEmpty())
                            <div class="rounded-xl border border-slate-200 divide-y divide-slate-100 max-h-44 overflow-y-auto">
                                @foreach($deskCandidates as $cand)
                                    <button wire:click="selectDeskPerson({{ $cand->id }})" type="button"
                                        class="w-full text-left px-3 py-2 text-xs font-semibold transition {{ $deskSelectedId === $cand->id ? 'bg-indigo-50 text-indigo-800 font-bold' : 'hover:bg-slate-50 text-slate-700' }}">
                                        {{ $cand->label }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <button wire:click="recordDeskClock" @disabled(!$deskSelectedId) type="button"
                            class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold shadow-sm disabled:opacity-40 transition">
                            Record {{ $deskAction === 'checkout' ? 'Sign-Out' : 'Check-In' }} Now
                        </button>
                    </div>

                    {{-- Live Shift Rules Quick Summary Card --}}
                    <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-sm space-y-3">
                        <div class="flex items-center justify-between">
                            <h4 class="text-sm font-extrabold text-slate-900">Active Shift Cutoffs</h4>
                            <button wire:click="setTab('rules')" type="button" class="text-xs font-bold text-indigo-600 hover:text-indigo-800">
                                Edit Rules &rarr;
                            </button>
                        </div>

                        <div class="p-3 rounded-xl bg-sky-50 border border-sky-200/80 text-xs">
                            <div class="font-bold text-sky-900">☀️ Western (Morning Shift)</div>
                            <div class="font-mono text-sky-800 mt-0.5">{{ $westernStartTime }} – {{ $westernEndTime }} &bull; Late after <strong>{{ $westernLateThreshold }}</strong></div>
                        </div>

                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200/80 text-xs">
                            <div class="font-bold text-emerald-900">🌙 Islamic (Afternoon Shift)</div>
                            <div class="font-mono text-emerald-800 mt-0.5">{{ $islamicStartTime }} – {{ $islamicEndTime }} &bull; Late after <strong>{{ $islamicLateThreshold }}</strong></div>
                        </div>

                        <div class="flex items-center justify-between text-xs pt-1 text-slate-600">
                            <span>Weekend / Islamiyya Sessions:</span>
                            <span class="font-bold {{ $allowWeekends ? 'text-emerald-700' : 'text-slate-500' }}">
                                {{ $allowWeekends ? 'Enabled (Sat & Sun)' : 'Disabled (Mon–Fri)' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════════
         TAB 2: STUDENTS K40 DIRECTORY & INLINE UID EDITOR
    ══════════════════════════════════════════════════════════════════════ --}}
    @if($activeTab === 'students')
        <div class="rounded-2xl bg-white p-5 sm:p-6 border border-slate-200 shadow-sm space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Students K40 Biometric IDs (Range 250+)</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Assign, edit, push names to the K40 screen, or print class enrollment sheets for fingerprint/card registration.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if($unassignedStudentsCount > 0)
                        <button wire:click="autoAssignStudentK40Ids" wire:loading.attr="disabled" type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 px-3.5 py-2 text-xs font-extrabold text-white shadow-sm transition">
                            Auto-Assign Missing ({{ $unassignedStudentsCount }})
                        </button>
                    @endif

                    <button wire:click="pushUsersToDevice('students')" wire:loading.attr="disabled" type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition">
                        Push Student Names to K40
                    </button>

                    <a href="{{ route('biometrics.students-pdf', ['class_id' => $studentClassFilter, 'stream' => 1]) }}" target="_blank"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 px-3.5 py-2 text-xs font-bold text-slate-700">
                        Print Enrollment Sheet
                    </a>

                    <a href="{{ route('biometrics.students-pdf', ['class_id' => $studentClassFilter]) }}" target="_blank"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 px-3.5 py-2 text-xs font-bold text-white shadow-sm">
                        Download PDF
                    </a>
                </div>
            </div>

            {{-- Filters --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <input type="text" wire:model.live.debounce.250ms="studentSearch"
                    placeholder="Search student name, ADM no, or K40 ID..."
                    class="rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2 text-xs font-medium text-slate-800 focus:border-indigo-500 focus:bg-white" />

                <select wire:model.live="studentClassFilter" class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-800">
                    <option value="all">All Classes</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>

                <select wire:model.live="studentSectionFilter" @disabled($studentClassFilter === 'all') class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-800 disabled:opacity-50">
                    <option value="all">All Sections</option>
                    @foreach($filterSections as $sec)
                        <option value="{{ $sec->id }}">Section {{ $sec->name }}</option>
                    @endforeach
                </select>

                <select wire:model.live="studentUidFilter" class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-800">
                    <option value="all">All ({{ $totalStudents }} Active)</option>
                    <option value="unassigned">Missing K40 ID ({{ $unassignedStudentsCount }})</option>
                    <option value="assigned">Assigned K40 ID ({{ $assignedStudentsCount }})</option>
                </select>
            </div>

            {{-- Students Table --}}
            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase font-bold text-[11px]">
                        <tr>
                            <th class="px-4 py-3">Student</th>
                            <th class="px-4 py-3">Admission No</th>
                            <th class="px-4 py-3">Class &amp; Shift</th>
                            <th class="px-4 py-3">K40 Hardware ID</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @if($studentsPaginator)
                            @forelse($studentsPaginator as $st)
                                <tr class="hover:bg-slate-50/80">
                                    <td class="px-4 py-3 font-bold text-slate-900">{{ $st->full_name }}</td>
                                    <td class="px-4 py-3 font-mono text-slate-600">{{ $st->admission_number ?: '—' }}</td>
                                    <td class="px-4 py-3">
                                        <span class="font-semibold text-slate-700">{{ $st->schoolClass?->name ?? '—' }}</span>
                                        @if($st->section)
                                            <span class="text-slate-400">&bull; Sec {{ $st->section->name }}</span>
                                            <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold {{ $st->getShift() === 'Islamic' ? 'bg-emerald-50 text-emerald-700' : 'bg-sky-50 text-sky-700' }}">
                                                {{ $st->getShift() }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($editingStudentId === $st->id)
                                            <input type="number" min="1" max="65535" wire:model="editingStudentK40Uid"
                                                wire:keydown.enter="saveStudentK40"
                                                class="w-28 rounded-lg border border-indigo-400 px-2.5 py-1 text-xs font-mono font-bold text-slate-900"
                                                placeholder="e.g. 255" />
                                        @elseif($st->k40_uid)
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg font-mono font-extrabold bg-indigo-50 text-indigo-800 border border-indigo-200">
                                                #{{ $st->k40_uid }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                Unassigned
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @if($editingStudentId === $st->id)
                                            <div class="inline-flex items-center gap-1.5">
                                                <button wire:click="saveStudentK40" type="button" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700">Save</button>
                                                <button wire:click="cancelEditStudentK40" type="button" class="px-2 py-1 text-slate-500 hover:text-slate-700 font-semibold">Cancel</button>
                                            </div>
                                        @else
                                            <button wire:click="editStudentK40({{ $st->id }})" type="button" class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold">
                                                Edit ID
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-slate-400 font-semibold">No students match this filter.</td>
                                </tr>
                            @endforelse
                        @endif
                    </tbody>
                </table>
            </div>

            @if($studentsPaginator)
                <div>{{ $studentsPaginator->links() }}</div>
            @endif
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════════
         TAB 3: STAFF & TEACHERS K40 DIRECTORY + SHIFT SELECTOR
    ══════════════════════════════════════════════════════════════════════ --}}
    @if($activeTab === 'staff')
        <div class="rounded-2xl bg-white p-5 sm:p-6 border border-slate-200 shadow-sm space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Staff &amp; Teachers K40 IDs (Range 1–199)</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Assign unique hardware UIDs and set each staff member's attendance shift (Western Morning vs Islamic Afternoon).
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if($unassignedStaffCount > 0)
                        <button wire:click="autoAssignStaffK40Ids" wire:loading.attr="disabled" type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 px-3.5 py-2 text-xs font-extrabold text-white shadow-sm transition">
                            Auto-Assign Missing Staff ({{ $unassignedStaffCount }})
                        </button>
                    @endif

                    <button wire:click="pushUsersToDevice('staff')" wire:loading.attr="disabled" type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition">
                        Push Staff Names to K40
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <input type="text" wire:model.live.debounce.250ms="staffSearch"
                    placeholder="Search staff name, email, or K40 ID..."
                    class="rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2 text-xs font-medium text-slate-800 focus:border-indigo-500 focus:bg-white" />

                <select wire:model.live="staffShiftFilter" class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-800">
                    <option value="all">All Shifts ({{ $totalStaff }} Active Staff)</option>
                    <option value="Western">Western Shift (Morning)</option>
                    <option value="Islamic">Islamic Shift (Afternoon)</option>
                </select>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase font-bold text-[11px]">
                        <tr>
                            <th class="px-4 py-3">Staff Member</th>
                            <th class="px-4 py-3">Role</th>
                            <th class="px-4 py-3">Assigned Shift</th>
                            <th class="px-4 py-3">K40 Hardware ID</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($staffMembers as $staff)
                            @php
                                $staffUid = $staff->getK40Uid();
                                $staffShift = $staff->getShift();
                            @endphp
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $staff->name }}</div>
                                    <div class="font-mono text-[11px] text-slate-400">{{ $staff->email }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold capitalize">{{ $staff->role }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="inline-flex rounded-lg border border-slate-200 p-0.5 bg-slate-50">
                                        <button wire:click="updateStaffShift({{ $staff->id }}, 'Western')" type="button"
                                            class="px-2.5 py-1 rounded-md text-[11px] font-bold transition {{ $staffShift === 'Western' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                                            ☀️ Western
                                        </button>
                                        <button wire:click="updateStaffShift({{ $staff->id }}, 'Islamic')" type="button"
                                            class="px-2.5 py-1 rounded-md text-[11px] font-bold transition {{ $staffShift === 'Islamic' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                                            🌙 Islamic
                                        </button>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    @if($editingStaffId === $staff->id)
                                        <input type="number" min="1" max="65535" wire:model="editingStaffK40Uid"
                                            wire:keydown.enter="saveStaffK40"
                                            class="w-28 rounded-lg border border-indigo-400 px-2.5 py-1 text-xs font-mono font-bold text-slate-900"
                                            placeholder="1 - 199" />
                                    @elseif($staffUid)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg font-mono font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                            #{{ $staffUid }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            Missing ID
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if($editingStaffId === $staff->id)
                                        <div class="inline-flex items-center gap-1.5">
                                            <button wire:click="saveStaffK40" type="button" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700">Save</button>
                                            <button wire:click="cancelEditStaffK40" type="button" class="px-2 py-1 text-slate-500 hover:text-slate-700 font-semibold">Cancel</button>
                                        </div>
                                    @else
                                        <button wire:click="editStaffK40({{ $staff->id }})" type="button" class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold">
                                            Edit ID
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-400 font-semibold">No staff members found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════════
         TAB 4: SHIFT RULES, POPUP CONTROL & SECTION SHIFT MATRIX
    ══════════════════════════════════════════════════════════════════════ --}}
    @if($activeTab === 'rules')
        <div class="space-y-6">
            {{-- Gate Behavior & Popup Control --}}
            <div class="rounded-2xl bg-white p-6 border border-slate-200 shadow-sm space-y-5">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Gate Behavior &amp; Screen Popup Control</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Control where verification popups appear and whether Saturday/Sunday Islamiyya scans count.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700">Live Scan Popup Display</label>
                        <select wire:model="popupMode" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-bold text-slate-800">
                            <option value="k40_only">Only on K40 Control Center Page (Recommended)</option>
                            <option value="everywhere">Everywhere Across Admin/Teacher Portal</option>
                            <option value="off">Off / Silent (Record in Background Without Popups)</option>
                        </select>
                        <p class="text-[11px] text-slate-500">Stops unexpected full-screen scan popups from interrupting score entry or billing.</p>
                    </div>

                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Weekend / Islamiyya Sessions (Sat &amp; Sun)</div>
                            <p class="text-[11px] text-slate-500 mt-1">
                                Allow K40 biometric scans on Saturday &amp; Sunday and include weekend classes on Report Cards and PDFs.
                            </p>
                        </div>
                        <label class="inline-flex items-center gap-2 cursor-pointer shrink-0 rounded-xl bg-white border border-slate-300 px-3.5 py-2">
                            <input type="checkbox" wire:model="allowWeekends" class="h-4 w-4 rounded border-slate-300 text-emerald-600" />
                            <span class="text-xs font-bold text-slate-800">Enabled</span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- Dual Shift Time Cutoffs --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="rounded-2xl bg-white p-6 border border-slate-200 shadow-sm space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h4 class="text-sm font-extrabold text-sky-900">☀️ Western (Morning) Shift Clock</h4>
                        <span class="px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 text-[11px] font-bold">Morning</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Resumption Start</label>
                            <input type="time" wire:model="westernStartTime" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-800" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-amber-700 mb-1">Late Cutoff After</label>
                            <input type="time" wire:model="westernLateThreshold" class="w-full rounded-xl border border-amber-300 bg-amber-50/40 px-3 py-2 text-xs font-bold text-slate-900" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Closing / Sign-Out</label>
                            <input type="time" wire:model="westernEndTime" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-800" />
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl bg-white p-6 border border-slate-200 shadow-sm space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h4 class="text-sm font-extrabold text-emerald-900">🌙 Islamic (Afternoon) Shift Clock</h4>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold">Afternoon</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Resumption Start</label>
                            <input type="time" wire:model="islamicStartTime" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-800" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-amber-700 mb-1">Late Cutoff After</label>
                            <input type="time" wire:model="islamicLateThreshold" class="w-full rounded-xl border border-amber-300 bg-amber-50/40 px-3 py-2 text-xs font-bold text-slate-900" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Closing / Sign-Out</label>
                            <input type="time" wire:model="islamicEndTime" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-800" />
                        </div>
                    </div>
                </div>
            </div>

            {{-- Class Section Shift Assignments --}}
            <div class="rounded-2xl bg-white p-6 border border-slate-200 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h4 class="text-sm font-extrabold text-slate-900">Class Section Shift Assignments</h4>
                        <p class="text-xs text-slate-500">Choose which shift clock applies to students in each class section.</p>
                    </div>
                    <button wire:click="saveRulesAndShifts" type="button"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm transition">
                        Save All K40 Rules &amp; Shifts
                    </button>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase font-bold text-[11px]">
                            <tr>
                                <th class="px-4 py-2.5">Class</th>
                                <th class="px-4 py-2.5">Section</th>
                                <th class="px-4 py-2.5 text-right">Assigned Shift</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($classes as $cls)
                                @foreach($cls->sections as $sec)
                                    <tr>
                                        <td class="px-4 py-2.5 font-bold text-slate-800">{{ $cls->name }}</td>
                                        <td class="px-4 py-2.5 font-semibold text-slate-600">Section {{ $sec->name }}</td>
                                        <td class="px-4 py-2.5 text-right">
                                            <div class="inline-flex items-center gap-2">
                                                <label class="inline-flex items-center gap-1.5 cursor-pointer px-2.5 py-1 rounded-lg border {{ ($sectionShifts[$sec->id] ?? 'Western') === 'Western' ? 'bg-sky-50 border-sky-300 text-sky-800 font-bold' : 'border-slate-200 text-slate-500' }}">
                                                    <input type="radio" wire:model.live="sectionShifts.{{ $sec->id }}" value="Western" class="text-sky-600" />
                                                    <span>Western (Morning)</span>
                                                </label>
                                                <label class="inline-flex items-center gap-1.5 cursor-pointer px-2.5 py-1 rounded-lg border {{ ($sectionShifts[$sec->id] ?? 'Western') === 'Islamic' ? 'bg-emerald-50 border-emerald-300 text-emerald-800 font-bold' : 'border-slate-200 text-slate-500' }}">
                                                    <input type="radio" wire:model.live="sectionShifts.{{ $sec->id }}" value="Islamic" class="text-emerald-600" />
                                                    <span>Islamic (Afternoon)</span>
                                                </label>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end pt-2">
                    <button wire:click="saveRulesAndShifts" type="button"
                        class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm transition">
                        Save All K40 Rules &amp; Shifts
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════════
         TAB 5: REMOTE ADMS DEVICE COMMANDS, USB ATTLOG IMPORT & SETUP
    ══════════════════════════════════════════════════════════════════════ --}}
    @if($activeTab === 'device')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Remote ADMS Cloud Commands --}}
            <div class="rounded-2xl bg-white p-6 border border-slate-200 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Remote K40 Cloud Commands (ADMS)</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Commands execute automatically within ~10 seconds when your K40 is online.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $pendingCmdCount > 0 ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-600' }}">
                        Queue: {{ $pendingCmdCount }}
                    </span>
                </div>

                @if($lastCmdAck)
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-2 text-xs text-emerald-800">
                        Last command acknowledged by K40: <strong>{{ \Carbon\Carbon::parse($lastCmdAck)->diffForHumans() }}</strong>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <button wire:click="pushUsersToDevice('all')" type="button"
                        class="p-3.5 rounded-xl border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-left transition">
                        <div class="text-xs font-extrabold text-indigo-900">Push All Names to K40 Screen</div>
                        <div class="text-[11px] text-indigo-700 mt-0.5">Sends all assigned Staff &amp; Student names + IDs to device memory.</div>
                    </button>

                    <button wire:click="queueSyncCheckCommand" type="button"
                        class="p-3.5 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-left transition">
                        <div class="text-xs font-extrabold text-emerald-900">Force Sync Unread Logs</div>
                        <div class="text-[11px] text-emerald-700 mt-0.5">Instructs K40 to re-check and upload any buffered attendance punches.</div>
                    </button>

                    <button wire:click="queueRebootCommand" wire:confirm="Send remote REBOOT command to your K40 gate terminal?" type="button"
                        class="p-3.5 rounded-xl border border-amber-200 bg-amber-50 hover:bg-amber-100 text-left transition">
                        <div class="text-xs font-extrabold text-amber-900">Reboot K40 Terminal</div>
                        <div class="text-[11px] text-amber-700 mt-0.5">Restarts the K40 hardware remotely if fingerprint sensor freezes.</div>
                    </button>

                    <button wire:click="clearCommandQueue" type="button"
                        class="p-3.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-left transition">
                        <div class="text-xs font-extrabold text-slate-800">Clear Pending Queue</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Cancels {{ $pendingCmdCount }} queued command(s) waiting for pickup.</div>
                    </button>
                </div>

                {{-- Direct ADMS Setup Reference --}}
                <div class="rounded-xl bg-slate-900 text-white p-4 space-y-2 text-xs">
                    <div class="font-extrabold text-indigo-300 uppercase tracking-wider text-[11px]">K40 Device Menu Settings (WiFi / Router Cloud Push)</div>
                    <div class="grid grid-cols-2 gap-y-1.5 font-mono text-[11px]">
                        <span class="text-slate-400">Menu Path:</span>
                        <span class="text-right font-bold">Comm. &rarr; Cloud Server Setting</span>
                        <span class="text-slate-400">Enable Domain Name:</span>
                        <span class="text-right text-emerald-400 font-bold">{{ filter_var(request()->getHost(), FILTER_VALIDATE_IP) ? 'OFF' : 'ON' }}</span>
                        <span class="text-slate-400">Server Address:</span>
                        <span class="text-right text-amber-300 font-bold select-all">{{ request()->getHost() }}</span>
                        <span class="text-slate-400">Server Port:</span>
                        <span class="text-right font-bold">80</span>
                    </div>
                </div>
            </div>

            {{-- Offline USB AttLog Upload + Optional LAN Fallback --}}
            <div class="space-y-6">
                <div class="rounded-2xl bg-white p-6 border border-slate-200 shadow-sm space-y-4">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Offline USB Flash Drive Import (`attlog.dat`)</h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            If school WiFi was offline, plug a USB drive into the K40 (<strong>Menu &rarr; USB Manager &rarr; Download &rarr; Attendance Data</strong>) and upload the file here:
                        </p>
                    </div>

                    <div>
                        <input type="file" wire:model="attlogFile" accept=".dat,.txt,.csv"
                            class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-slate-300 rounded-xl p-2 bg-slate-50" />
                        @error('attlogFile') <span class="text-xs text-rose-600 font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <button wire:click="uploadAttlog" wire:loading.attr="disabled" type="button"
                        class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow-sm disabled:opacity-50 transition">
                        <span wire:loading.remove wire:target="uploadAttlog">Process &amp; Import USB Attendance Log</span>
                        <span wire:loading wire:target="uploadAttlog">Importing Punches...</span>
                    </button>
                </div>

                {{-- Registered Terminal Inventory --}}
                <div class="rounded-2xl bg-white p-6 border border-slate-200 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-sm font-extrabold text-slate-900">Registered Gate Terminals</h4>
                            <p class="text-[11px] text-slate-500">Inventory &amp; optional local-network TCP pull</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button wire:click="syncLanDeviceNow" type="button" class="px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 text-xs font-bold text-slate-700">
                                LAN Pull
                            </button>
                            <button wire:click="$toggle('showAddTerminalForm')" type="button" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-bold">
                                + Add
                            </button>
                        </div>
                    </div>

                    @if($showAddTerminalForm)
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3 text-xs">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <input type="text" wire:model="editingTerminalName" placeholder="Terminal Name (e.g. Main Gate)" class="rounded-lg border border-slate-300 px-3 py-2" />
                                <input type="text" wire:model="editingTerminalLocation" placeholder="Location" class="rounded-lg border border-slate-300 px-3 py-2" />
                                <input type="text" wire:model="editingTerminalIp" placeholder="IP (e.g. 192.168.0.201)" class="rounded-lg border border-slate-300 px-3 py-2 font-mono" />
                                <input type="number" wire:model="editingTerminalPort" placeholder="4370" class="rounded-lg border border-slate-300 px-3 py-2 font-mono" />
                            </div>
                            <div class="flex justify-end gap-2">
                                <button wire:click="$set('showAddTerminalForm', false)" type="button" class="px-3 py-1.5 text-slate-600 font-semibold">Cancel</button>
                                <button wire:click="addTerminal" type="button" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 text-white font-bold">Save</button>
                            </div>
                        </div>
                    @endif

                    <div class="divide-y divide-slate-100">
                        @foreach($terminals as $idx => $term)
                            <div class="py-2.5 flex items-center justify-between text-xs">
                                <div>
                                    <div class="font-bold text-slate-900">{{ $term['name'] }} <span class="font-mono text-slate-400">({{ $term['ip'] }}:{{ $term['port'] ?? 4370 }})</span></div>
                                    <div class="text-[11px] text-slate-500">{{ $term['location'] ?? 'Gate' }} &bull; {{ $term['latency'] ?? 'Cloud ADMS' }}</div>
                                </div>
                                @if(count($terminals) > 1)
                                    <button wire:click="removeTerminal({{ $idx }})" type="button" class="text-rose-600 hover:underline font-semibold">Remove</button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
