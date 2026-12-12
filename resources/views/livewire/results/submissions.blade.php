<div class="space-y-6">
    <x-page-header
        title="Score Submissions"
        subtitle="Review teacher submissions and approve or reject"
        accent="results"
    >
        <x-slot:actions>
            <a href="{{ route('results.broadsheet') }}" class="btn-outline">Broadsheet</a>
            <a href="{{ route('results.entry') }}" class="btn-outline">Score Entry</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card-padded">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 flex-1">
                <div>
                    <label class="text-[10px] font-black uppercase tracking-widest text-slate-400">Status</label>
                    <select wire:model.live="statusFilter" class="select w-full mt-1">
                        <option value="">All Statuses</option>
                        <option value="submitted">Submitted / Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
                <div>
                    <label class="text-[10px] font-black uppercase tracking-widest text-slate-400">Class</label>
                    <select wire:model.live="classFilter" class="select w-full mt-1">
                        <option value="">All Classes</option>
                        @foreach($classes as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[10px] font-black uppercase tracking-widest text-slate-400">Session</label>
                    <select wire:model.live="sessionFilter" class="select w-full mt-1">
                        <option value="">All Sessions</option>
                        @foreach($sessions as $sess)
                            <option value="{{ $sess->name }}">{{ $sess->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[10px] font-black uppercase tracking-widest text-slate-400">Term</label>
                    <select wire:model.live="termFilter" class="select w-full mt-1">
                        <option value="">All Terms</option>
                        <option value="1">Term 1</option>
                        <option value="2">Term 2</option>
                        <option value="3">Term 3</option>
                    </select>
                </div>
            </div>

            @if(($pendingCount ?? 0) > 0)
                <button type="button"
                    wire:click="approveAllFiltered"
                    wire:confirm="Approve all {{ $pendingCount }} pending score submission(s) matching the current filter?"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-4 py-2.5 text-xs font-extrabold text-white shadow-sm transition-all whitespace-nowrap">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    Approve All Pending ({{ $pendingCount }})
                </button>
            @endif
        </div>
    </div>

    <div class="grid gap-4">
        @forelse($submissions as $submission)
            @php
                $variant = match($submission->status) {
                    'approved' => 'success',
                    'rejected' => 'warning',
                    default => 'info'
                };
            @endphp
            <div class="card-padded">
                <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                    <div class="flex-1 w-full">
                        <div class="flex items-center gap-3 mb-2">
                            <h3 class="text-lg font-bold text-gray-900">{{ $submission->subject?->name }}</h3>
                            <x-status-badge variant="{{ $variant }}">{{ ucfirst($submission->status) }}</x-status-badge>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 text-sm text-gray-600">
                            <div><span class="font-semibold">Teacher:</span> {{ $submission->teacher?->name }}</div>
                            <div>
                                <span class="font-semibold">Class:</span> {{ $submission->schoolClass?->name }}
                                @if($submission->section)
                                    <span class="ml-1.5 inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-indigo-100 text-indigo-800">
                                        Arm: {{ $submission->section->name }}
                                    </span>
                                @else
                                    <span class="ml-1.5 inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-gray-100 text-gray-600">
                                        All Arms
                                    </span>
                                @endif
                            </div>
                            <div><span class="font-semibold">Session:</span> {{ $submission->session }} - Term {{ $submission->term }}</div>
                            <div><span class="font-semibold">Submitted:</span> {{ $submission->submitted_at?->format('M j, Y g:i A') }}</div>
                        </div>
                        @if($submission->note)
                            <div class="mt-3 rounded-lg bg-orange-50 p-3 text-sm text-orange-900">
                                <span class="font-semibold">Note:</span> {{ $submission->note }}
                            </div>
                        @endif
                        @if(!in_array($submission->status, ['submitted', 'pending'], true))
                            <div class="mt-2 text-xs text-gray-500">
                                Reviewed by {{ $submission->approver?->name }} on {{ $submission->reviewed_at?->format('M j, Y g:i A') }}
                            </div>
                        @endif
                    </div>
                    @php
                        $entryParams = [
                            'class' => $submission->class_id,
                            'subject' => $submission->subject_id,
                            'term' => $submission->term,
                            'session' => $submission->session,
                        ];
                        if ($submission->section_id) {
                            $entryParams['section'] = $submission->section_id;
                        }
                    @endphp
                    <div class="flex flex-wrap items-center gap-2 w-full md:w-auto justify-end mt-2 md:mt-0">
                        <a href="{{ route('results.entry', $entryParams) }}" class="btn-outline text-xs w-full sm:w-auto justify-center">
                            View Scoresheet
                        </a>
                        @if(in_array($submission->status, ['submitted', 'pending'], true))
                            <button wire:click="approve({{ $submission->id }})" class="btn-primary text-xs w-full sm:w-auto justify-center">
                                Approve
                            </button>
                            <button wire:click="$dispatch('reject-modal', { id: {{ $submission->id }} })" class="btn-warning text-xs w-full sm:w-auto justify-center">
                                Reject
                            </button>
                        @elseif($submission->status === 'approved')
                            <button wire:click="$dispatch('reject-modal', { id: {{ $submission->id }} })" class="inline-flex items-center gap-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 px-3 py-2 text-xs font-bold text-white shadow-sm transition-all w-full sm:w-auto justify-center" title="Disapprove and return to teacher for revision">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                                Disapprove / Return
                            </button>
                        @elseif($submission->status === 'rejected')
                            <button wire:click="approve({{ $submission->id }})" class="btn-primary text-xs w-full sm:w-auto justify-center" title="Re-approve submission">
                                Re-approve
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="card-padded text-center text-gray-500">
                No submissions found
            </div>
        @endforelse
    </div>
</div>

@script
    $wire.on('submission-approved', () => {
        showModal('success', 'Submission Approved', 'The score submission has been approved successfully.');
    });

    $wire.on('submission-rejected', () => {
        showModal('success', 'Submission Rejected', 'The score submission has been rejected.');
    });

    $wire.on('reject-modal', (event) => {
        const payload = Array.isArray(event) ? event[0] : event;
        const id = (payload && payload.id) ? payload.id : payload;
        const note = prompt('Enter rejection reason (optional):');
        if (note !== null && id) {
            $wire.call('reject', id, note);
        }
    });

    function showModal(type, title, message) {
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm';
        modal.style.animation = 'fadeIn 0.2s ease-out';
        
        const colors = {
            success: { bg: 'from-emerald-500 to-teal-500', icon: 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z' },
            warning: { bg: 'from-amber-500 to-orange-500', icon: 'M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z' },
            error:   { bg: 'from-rose-500 to-red-500',     icon: 'M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z' }
        };
        const theme = colors[type] || colors.success;
        
        modal.innerHTML = `
            <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full transform" style="animation: slideUp 0.3s ease-out">
                <div class="bg-gradient-to-r ${theme.bg} p-6 rounded-t-3xl">
                    <div class="flex items-center gap-4">
                        <svg class="h-12 w-12 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="${colors[type].icon}" />
                        </svg>
                        <h3 class="text-2xl font-bold text-white">${title}</h3>
                    </div>
                </div>
                <div class="p-6">
                    <p class="text-gray-700 text-lg leading-relaxed">${message}</p>
                </div>
                <div class="p-6 pt-0">
                    <button onclick="this.closest('.fixed').remove()" class="w-full bg-gradient-to-r ${colors[type].bg} text-white font-bold py-3 px-6 rounded-xl hover:shadow-lg transition-all" aria-label="Close">
                        Close
                    </button>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        modal.onclick = (e) => { if (e.target === modal) modal.remove(); };
    }
@endscript

<style>
    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    @keyframes slideUp { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
</style>
