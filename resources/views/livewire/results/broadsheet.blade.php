<div class="space-y-6">
    <div class="relative overflow-hidden rounded-[2rem] shadow-xl" style="background-color: #1a2e4a;">
        <div class="absolute inset-0" style="background: radial-gradient(ellipse at top left, #1e3a5f 0%, transparent 60%);"></div>
        <div class="absolute right-0 top-0 bottom-0 w-48 opacity-10">
            <svg viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full">
                <circle cx="160" cy="100" r="130" stroke="white" stroke-width="0.5"/>
                <circle cx="160" cy="100" r="90" stroke="white" stroke-width="0.5"/>
                <circle cx="160" cy="100" r="50" stroke="white" stroke-width="0.5"/>
            </svg>
        </div>
        <div class="relative flex flex-col gap-6 p-6 sm:p-10 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-2xl">
                <div class="flex items-center gap-2 mb-4">
                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span class="text-xs sm:text-sm font-black uppercase tracking-[0.2em]" style="color:#93c5fd;">Academic Results</span>
                </div>
                <h1 class="text-3xl sm:text-5xl font-black text-white tracking-tight leading-tight">Broadsheet</h1>
                <p class="mt-3 text-base sm:text-lg font-medium opacity-80" style="color:#93c5fd;">View all students × all subjects for a complete academic overview.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3 relative z-10">
                <a href="{{ route('results.entry') }}" class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 rounded-2xl px-5 py-3 text-sm font-bold text-white transition-all backdrop-blur-md border border-white/10 hover:bg-white/20" style="background:rgba(255,255,255,0.1);">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                    Score Entry
                </a>
                @if ($classId && auth()->user()?->role === 'admin')
                    @if ($isPublished)
                        <button wire:click="unpublish" wire:loading.attr="disabled"
                                class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 rounded-2xl bg-red-500/90 px-5 py-3 text-sm font-bold text-white transition-all hover:bg-red-600 disabled:opacity-50">
                            <span wire:loading.remove wire:target="unpublish">Unpublish</span>
                            <span wire:loading wire:target="unpublish">Working...</span>
                        </button>
                    @else
                        <button wire:click="publish" wire:loading.attr="disabled"
                                class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 rounded-2xl bg-amber-500 px-5 py-3 text-sm font-bold text-white transition-all hover:bg-amber-600 disabled:opacity-50">
                            <span wire:loading.remove wire:target="publish">Publish Results</span>
                            <span wire:loading wire:target="publish">Working...</span>
                        </button>
                    @endif
                @endif
                @if ($classId && $isPublished)
                    <a href="{{ route('results.broadsheet.download-cards', ['class_id' => $classId, 'term' => $term, 'session' => $session]) }}"
                       class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 rounded-2xl px-5 py-3 text-sm font-bold text-white transition-all backdrop-blur-md border border-white/10 hover:bg-white/20" style="background:rgba(255,255,255,0.12);">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path d="M12 10v6m0 0-3-3m3 3 3-3M3 17a4 4 0 0 1 4-4h.01M17 17a4 4 0 0 0-4-4"/>
                        </svg>
                        <span>Report Cards</span>
                    </a>
                    <a href="{{ route('results.broadsheet.download-booklets', ['class_id' => $classId, 'session' => $session]) }}"
                       class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 rounded-2xl bg-indigo-600/90 hover:bg-indigo-600 px-5 py-3 text-sm font-bold text-white transition-all shadow-lg shadow-indigo-950/40">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                        <span>Report Booklets</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    <div class="rounded-[2rem] bg-white p-6 sm:p-8 shadow-xl ring-1 ring-slate-100">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <div class="text-sm font-black text-slate-900 uppercase tracking-wider">Broadsheet Filters</div>
                <div class="mt-1 text-sm font-medium text-slate-500">Customize the broadsheet view.</div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 lg:flex lg:items-end">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black uppercase tracking-widest text-slate-400">Class</label>
                    <select wire:key="class-select-{{ $classId ?: 'empty' }}" wire:model.live="classId"
                        class="w-full rounded-xl border-2 border-slate-100 bg-slate-50 px-4 py-2.5 text-sm font-bold text-slate-900 focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10">
                        <option value="">Select class</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label class="text-[10px] font-black uppercase tracking-widest text-slate-400">Session</label>
                    @if($this->academicSessions->isNotEmpty())
                        <select wire:key="session-select-{{ $classId ?: 'empty' }}" wire:model.live="session"
                            class="w-full rounded-xl border-2 border-slate-100 bg-slate-50 px-4 py-2.5 text-sm font-bold text-slate-900 focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10">
                            @foreach ($this->academicSessions as $sess)
                                <option value="{{ $sess->name }}">{{ $sess->name }}{{ $sess->is_active ? ' (Current)' : '' }}</option>
                            @endforeach
                            @if(!$this->academicSessions->contains('name', $session) && !empty($session))
                                <option value="{{ $session }}">{{ $session }}</option>
                            @endif
                        </select>
                    @else
                        <input wire:key="session-input-{{ $classId ?: 'empty' }}" wire:model.live.debounce.300ms="session" type="text" placeholder="2025/2026"
                            class="w-full rounded-xl border-2 border-slate-100 bg-slate-50 px-4 py-2.5 text-sm font-bold text-slate-900 focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10" />
                    @endif
                </div>

                <div class="space-y-1.5">
                    <label class="text-[10px] font-black uppercase tracking-widest text-slate-400">Term</label>
                    <select wire:key="term-select-{{ $classId ?: 'empty' }}" wire:model.live="term"
                        class="w-full rounded-xl border-2 border-slate-100 bg-slate-50 px-4 py-2.5 text-sm font-bold text-slate-900 focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10">
                        @foreach ($this->availableTerms as $num => $termTitle)
                            <option value="{{ $num }}">{{ $termTitle }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    @if (! $classId)
        <div class="rounded-2xl bg-white p-8 text-center shadow-lg">
            <div class="text-lg font-semibold text-gray-900">Select a class</div>
            <div class="mt-2 text-sm text-gray-600">Choose a class to generate the broadsheet.</div>
        </div>
    @elseif ($subjects->isEmpty())
        <div class="rounded-2xl bg-white p-8 text-center shadow-lg">
            <div class="text-lg font-semibold text-gray-900">No subjects</div>
            <div class="mt-2 text-sm text-gray-600">Allocate subjects to this class to populate the broadsheet.</div>
        </div>
    @else
        {{-- End-of-Term Readiness & Remarks Action Bar --}}
        <div class="rounded-[1.75rem] bg-white p-5 sm:p-6 shadow-lg ring-1 ring-slate-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1">
                <div class="rounded-2xl border border-slate-100 bg-slate-50/70 px-4 py-3">
                    <div class="text-[10px] font-black uppercase tracking-widest text-slate-400">Approved Subjects</div>
                    <div class="mt-1 flex items-baseline gap-2">
                        <span class="text-lg font-black text-slate-900">{{ $readiness['approved_subjects'] ?? 0 }} / {{ $readiness['total_subjects'] ?? 0 }}</span>
                        @if(($readiness['pending_subjects'] ?? 0) > 0)
                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">{{ $readiness['pending_subjects'] }} pending</span>
                        @endif
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-100 bg-slate-50/70 px-4 py-3">
                    <div class="text-[10px] font-black uppercase tracking-widest text-slate-400">Saved Report Remarks</div>
                    <div class="mt-1 flex items-baseline gap-2">
                        <span class="text-lg font-black text-slate-900">{{ $readiness['saved_remarks'] ?? 0 }} / {{ $readiness['total_students'] ?? 0 }}</span>
                        <span class="text-[11px] font-semibold text-slate-500">learners</span>
                    </div>
                </div>
                <div class="rounded-2xl border {{ $isPublished ? 'border-emerald-200 bg-emerald-50/60' : 'border-amber-200 bg-amber-50/50' }} px-4 py-3">
                    <div class="text-[10px] font-black uppercase tracking-widest {{ $isPublished ? 'text-emerald-700' : 'text-amber-700' }}">Report Card Status</div>
                    <div class="mt-1 text-sm font-black {{ $isPublished ? 'text-emerald-900' : 'text-amber-900' }}">
                        {{ $isPublished ? 'Published (PDFs Live)' : 'Unpublished (PDFs Locked)' }}
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" wire:click="openRemarksModal"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 px-4 py-2.5 text-xs font-extrabold text-white shadow-sm transition-all">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    Edit Class Remarks
                </button>
                @if(auth()->user()?->role === 'admin')
                    <a href="{{ route('results.submissions', ['class' => $classId, 'term' => $term, 'session' => $session]) }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 px-4 py-2.5 text-xs font-extrabold text-slate-700 shadow-xs transition-all">
                        Review Submissions
                        @if(($readiness['pending_subjects'] ?? 0) > 0)
                            <span class="rounded-full bg-amber-500 px-1.5 py-0.5 text-[10px] font-black text-white leading-none">{{ $readiness['pending_subjects'] }}</span>
                        @endif
                    </a>
                @endif
            </div>
        </div>

        <div class="overflow-x-auto rounded-[2rem] bg-white shadow-2xl ring-1 ring-gray-100" 
             wire:key="broadsheet-table-{{ $classId }}-{{ $term }}-{{ $session }}">
            <table class="min-w-full text-xs">
                <thead class="bg-slate-50 border-b-2 border-slate-100">
                <tr>
                    <th class="sticky left-0 z-20 bg-slate-50/95 backdrop-blur-sm px-6 py-5 text-left text-[11px] font-black uppercase tracking-widest text-slate-500 shadow-[2px_0_10px_rgba(0,0,0,0.03)] border-r border-slate-100/50">Student</th>
                    @foreach ($subjects as $subject)
                        <th class="px-4 py-5 text-right whitespace-nowrap text-[11px] font-black uppercase tracking-widest text-indigo-600/90 border-b border-slate-100">{{ $subject->code }}</th>
                    @endforeach
                    <th class="px-4 py-5 text-right text-[11px] font-black uppercase tracking-widest text-slate-700 border-b border-slate-100">Total</th>
                    <th class="px-4 py-5 text-right text-[11px] font-black uppercase tracking-widest text-slate-700 border-b border-slate-100">Avg</th>
                    <th class="px-4 py-5 text-right text-[11px] font-black uppercase tracking-widest text-slate-700 border-b border-slate-100">Pos</th>
                    <th class="px-6 py-5 text-right text-[11px] font-black uppercase tracking-widest text-slate-700 border-b border-slate-100">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $row)
                    @php
                        $rankClass = '';
                        if ($row['position'] == 1) {
                            $rankClass = 'rank-gold bg-amber-50/30 hover:bg-amber-100/50';
                        } elseif ($row['position'] == 2) {
                            $rankClass = 'rank-silver bg-slate-100/30 hover:bg-slate-200/40';
                        } elseif ($row['position'] == 3) {
                            $rankClass = 'rank-bronze bg-orange-50/20 hover:bg-orange-100/40';
                        } else {
                            $rankClass = $loop->even ? 'even bg-slate-50/40 hover:bg-indigo-50/40' : 'odd bg-white hover:bg-indigo-50/40';
                        }
                    @endphp
                    <tr class="group transition-all duration-150 {{ $rankClass }}">
                        <td class="sticky left-0 z-10 px-6 py-4 shadow-[3px_0_8px_-2px_rgba(0,0,0,0.05)] border-r border-slate-100/60 transition-colors duration-150
                                   group-hover:bg-indigo-50/80
                                   {{ $loop->even ? 'bg-slate-50' : 'bg-white' }}
                                   group-[.rank-gold]:bg-amber-50/90 group-[.rank-gold]:group-hover:bg-amber-100/70
                                   group-[.rank-silver]:bg-slate-100/90 group-[.rank-silver]:group-hover:bg-slate-200/70
                                   group-[.rank-bronze]:bg-orange-50/90 group-[.rank-bronze]:group-hover:bg-orange-100/70">
                            <div class="text-sm font-black text-slate-800">{{ $row['student']->full_name }}</div>
                            <div class="mt-0.5 text-[10px] font-bold text-slate-400 uppercase tracking-widest">{{ $row['student']->admission_number }}</div>
                        </td>

                        @foreach ($subjects as $subject)
                            @php
                                $val = $row['subjectTotals'][$subject->id] ?? null;
                            @endphp
                            <td class="px-4 py-4 text-right text-sm font-bold {{ $val === null ? 'text-slate-300' : 'text-slate-800' }}">
                                {{ $val ?? '—' }}
                            </td>
                        @endforeach

                        <td class="px-4 py-4 text-right text-sm font-black text-slate-900">{{ $row['grandTotal'] }}</td>
                        <td class="px-4 py-4 text-right text-sm font-black text-indigo-600">{{ number_format($row['average'], 1) }}%</td>
                        <td class="px-4 py-4 text-right">
                            <span class="inline-flex items-center justify-center rounded-lg {{ $row['position'] <= 3 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }} px-2 py-1 text-[10px] font-black min-w-[32px]">
                                #{{ $row['position'] }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="inline-flex items-center gap-1.5 justify-end">
                                @php
                                    $pdfUrl = route('results.report-card', [
                                        'student'  => $row['student'],
                                        'term'     => $term,
                                        'session'  => $session,
                                        'download' => 1,
                                    ]);
                                    $safeAdm = preg_replace('/[^A-Za-z0-9\-_.]+/', '-', (string) ($row['student']->admission_number ?? $row['student']->id));
                                    $pdfName = "report-card-{$safeAdm}-term{$term}.pdf";

                                    $bookletUrl = route('results.report-booklet', [
                                        'student'  => $row['student'],
                                        'session'  => $session,
                                        'download' => 1,
                                    ]);
                                    $safeSess = str_replace('/', '-', $session);
                                    $bookletName = "booklet-{$safeAdm}-{$safeSess}.pdf";
                                @endphp
                                <a
                                    href="{{ $pdfUrl }}"
                                    download="{{ $pdfName }}"
                                    title="Download Single-Term Report Card (Term {{ $term }})"
                                    onclick="event.preventDefault(); downloadStudentPdf(this, '{{ $pdfUrl }}', '{{ $pdfName }}');"
                                    class="inline-flex items-center justify-center rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-200 transition-all shadow-sm cursor-pointer"
                                >
                                    Card
                                </a>
                                <a
                                    href="{{ $bookletUrl }}"
                                    download="{{ $bookletName }}"
                                    title="Download Complete Annual Report Booklet (All Terms)"
                                    onclick="event.preventDefault(); downloadStudentPdf(this, '{{ $bookletUrl }}', '{{ $bookletName }}');"
                                    class="inline-flex items-center justify-center rounded-xl bg-indigo-50 px-3 py-1.5 text-xs font-black text-indigo-700 hover:bg-indigo-600 hover:text-white transition-all shadow-sm cursor-pointer"
                                >
                                    Booklet
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 1 + $subjects->count() + 4 }}" class="px-6 py-12 text-center bg-white">
                            <div class="flex flex-col items-center">
                                <svg class="h-12 w-12 text-slate-200" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                                <p class="mt-4 text-sm font-bold text-slate-400">No students found for this class.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
            </table>
        </div>
    @endif

    {{-- Editable Class Remarks Modal --}}
    @if($showRemarksModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
            <div class="w-full max-w-5xl max-h-[88vh] rounded-3xl bg-white shadow-2xl border border-slate-100 flex flex-col overflow-hidden">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-6 py-5 border-b border-slate-100 bg-slate-50">
                    <div>
                        <h3 class="text-lg font-black text-slate-900">Class Report Card Remarks</h3>
                        <p class="text-xs font-medium text-slate-500 mt-0.5">
                            Customize Teacher and Principal remarks for Term {{ $term }} ({{ $session }}). Saved remarks appear directly on Report Card PDFs without re-running AI.
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="autoFillMissingRemarks" wire:loading.attr="disabled"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 px-3.5 py-2 text-xs font-extrabold text-indigo-700 transition-all">
                            Auto-Fill Blank Remarks
                        </button>
                        <button type="button" wire:click="closeRemarksModal" class="rounded-xl p-2 text-slate-400 hover:bg-slate-200/60 hover:text-slate-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto p-6 space-y-4">
                    @foreach($rows as $row)
                        @php $sid = (int) $row['student']->id; @endphp
                        <div class="rounded-2xl border border-slate-200/80 bg-slate-50/40 p-4 grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                            <div class="lg:col-span-3">
                                <div class="text-sm font-black text-slate-900">{{ $row['student']->full_name }}</div>
                                <div class="text-[11px] font-bold text-slate-400 uppercase">{{ $row['student']->admission_number }}</div>
                                <div class="mt-2 inline-flex items-center gap-2 rounded-lg bg-white border border-slate-200 px-2.5 py-1 text-xs font-bold text-slate-700">
                                    <span>Avg: {{ number_format($row['average'], 1) }}%</span>
                                    <span class="text-slate-300">|</span>
                                    <span>Total: {{ $row['grandTotal'] }}</span>
                                </div>
                            </div>
                            <div class="lg:col-span-4">
                                <label class="text-[10px] font-black uppercase tracking-wider text-slate-500">Class Teacher's Remark</label>
                                <textarea wire:model.defer="remarksForm.{{ $sid }}.teacher_remark" rows="2"
                                    placeholder="Leave blank to auto-generate on first PDF download..."
                                    class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15"></textarea>
                            </div>
                            <div class="lg:col-span-5">
                                <label class="text-[10px] font-black uppercase tracking-wider text-slate-500">Principal / Head Teacher's Remark</label>
                                <textarea wire:model.defer="remarksForm.{{ $sid }}.principal_remark" rows="2"
                                    placeholder="Leave blank to auto-generate on first PDF download..."
                                    class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15"></textarea>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-slate-100 bg-slate-50">
                    <button type="button" wire:click="closeRemarksModal"
                        class="rounded-xl border border-slate-200 bg-white hover:bg-slate-100 px-4 py-2.5 text-xs font-bold text-slate-600">
                        Cancel
                    </button>
                    <button type="button" wire:click="saveClassRemarks" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-5 py-2.5 text-xs font-extrabold text-white shadow-sm">
                        <span wire:loading.remove wire:target="saveClassRemarks">Save All Remarks</span>
                        <span wire:loading wire:target="saveClassRemarks">Saving...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <script>
        function downloadStudentPdf(btn, url, filename) {
            if (btn.getAttribute('data-downloading') === 'true') return;
            btn.setAttribute('data-downloading', 'true');
            var originalText = btn.textContent;
            btn.textContent = '...';

            fetch(url)
                .then(function(res) {
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    return res.blob();
                })
                .then(function(blob) {
                    var a = document.createElement('a');
                    var objectUrl = window.URL.createObjectURL(blob);
                    a.href = objectUrl;
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    setTimeout(function() {
                        window.URL.revokeObjectURL(objectUrl);
                        a.remove();
                    }, 1000);
                })
                .catch(function(err) {
                    console.error('PDF download fetch failed, falling back to direct navigation:', err);
                    window.location.href = url;
                })
                .finally(function() {
                    btn.removeAttribute('data-downloading');
                    btn.textContent = originalText;
                });
        }
    </script>
</div>