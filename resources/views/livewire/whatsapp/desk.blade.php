<div class="space-y-6">
    <x-page-header title="WhatsApp Desk" subtitle="Review parent escalations from HubGenie and reply directly on WhatsApp" accent="emerald">
        <x-slot:after>
            <div class="inline-flex items-center gap-1.5 p-1.5 bg-slate-100 rounded-2xl border border-slate-200">
                <button wire:click="$set('statusFilter', 'open')"
                        class="px-3.5 py-2 text-xs font-bold rounded-xl transition-all {{ $statusFilter === 'open' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-white' }}">
                    Open ({{ $this->openCount }})
                </button>
                <button wire:click="$set('statusFilter', 'resolved')"
                        class="px-3.5 py-2 text-xs font-bold rounded-xl transition-all {{ $statusFilter === 'resolved' ? 'bg-slate-700 text-white shadow-sm' : 'text-slate-600 hover:bg-white' }}">
                    Resolved ({{ $this->resolvedCount }})
                </button>
                <button wire:click="$set('statusFilter', 'all')"
                        class="px-3.5 py-2 text-xs font-bold rounded-xl transition-all {{ $statusFilter === 'all' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-white' }}">
                    All
                </button>
            </div>
        </x-slot:after>
    </x-page-header>

    <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 flex flex-wrap items-center justify-between gap-3">
        <div class="relative flex-1 min-w-[240px]">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search parent name, phone, or issue..." class="input-compact w-full pl-9 text-sm" />
            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        </div>
        <div class="text-xs font-semibold text-slate-500">
            Replies sent here go straight to the parent's WhatsApp chat.
        </div>
    </div>

    <div class="space-y-3">
        @forelse ($this->tickets as $ticket)
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 {{ $ticket->status === 'open' ? 'ring-amber-200 border-l-4 border-l-amber-500' : 'ring-slate-200 border-l-4 border-l-emerald-500' }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-black px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200">Ref #{{ $ticket->id }}</span>
                            <span class="text-sm font-bold text-slate-900">{{ $ticket->user?->name ?? 'Parent / Caller' }}</span>
                            <span class="font-mono text-xs text-slate-500">{{ $ticket->phone }}</span>
                            @if ($ticket->status === 'open')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">Open</span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">Resolved</span>
                            @endif
                        </div>
                        @if ($ticket->user && $ticket->user->students->isNotEmpty())
                            <div class="mt-1 text-xs text-slate-500">
                                Children:
                                @foreach ($ticket->user->students as $child)
                                    <span class="font-semibold text-slate-700">{{ $child->full_name }} ({{ $child->schoolClass?->name ?? 'Class' }})</span>@if(!$loop->last), @endif
                                @endforeach
                            </div>
                        @endif
                        <div class="mt-0.5 text-[11px] text-slate-400">
                            {{ $ticket->created_at?->format('M j, Y · g:i A') }} ({{ $ticket->created_at?->diffForHumans() }})
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="startReply({{ $ticket->id }})" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                            <span>Reply on WhatsApp</span>
                        </button>
                        <button type="button" wire:click="toggleStatus({{ $ticket->id }})" class="btn-outline btn-sm text-xs">
                            {{ $ticket->status === 'open' ? 'Mark Resolved' : 'Reopen' }}
                        </button>
                    </div>
                </div>

                <div class="mt-3 rounded-xl bg-slate-50 border border-slate-200/80 p-3.5 text-sm text-slate-800 whitespace-pre-line">{{ $ticket->message }}</div>

                @if ($replyingTicketId === $ticket->id)
                    <div class="mt-3 rounded-xl bg-emerald-50/70 border border-emerald-200 p-3.5 space-y-2.5">
                        <label class="block text-xs font-bold text-emerald-900">Direct WhatsApp Reply to {{ $ticket->user?->name ?? $ticket->phone }}</label>
                        <textarea wire:model.live="replyMessage" rows="3" placeholder="Type your human response to the parent..." class="w-full rounded-xl border-emerald-300 bg-white text-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                        @error('replyMessage')
                            <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <button type="button" wire:click="cancelReply" class="btn-outline btn-sm">Cancel</button>
                            <button type="button" wire:click="sendReply({{ $ticket->id }}, false)" wire:loading.attr="disabled" class="btn-outline btn-sm text-emerald-700 border-emerald-300 hover:bg-emerald-100">Send Reply</button>
                            <button type="button" wire:click="sendReply({{ $ticket->id }}, true)" wire:loading.attr="disabled" class="btn-primary btn-sm bg-emerald-600 hover:bg-emerald-700 border-none text-white">Send &amp; Resolve</button>
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <div class="rounded-2xl bg-white p-10 text-center text-sm text-slate-500 ring-1 ring-slate-200">
                No WhatsApp tickets found in this view.
            </div>
        @endforelse
    </div>

    @if ($this->tickets->hasPages())
        <div>{{ $this->tickets->links() }}</div>
    @endif
</div>
