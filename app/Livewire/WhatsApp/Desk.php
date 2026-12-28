<?php

namespace App\Livewire\WhatsApp;

use App\Models\SupportTicket;
use App\Support\Audit;
use App\Support\WhatsAppService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('WhatsApp Desk')]
class Desk extends Component
{
    use WithPagination;

    public string $statusFilter = 'open';
    public string $search = '';

    public ?int $replyingTicketId = null;
    public string $replyMessage = '';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && in_array($user->role, ['proprietor', 'bursar'], true), 403);
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function openCount(): int
    {
        return SupportTicket::query()
            ->where('channel', 'whatsapp')
            ->where('status', 'open')
            ->count();
    }

    #[Computed]
    public function resolvedCount(): int
    {
        return SupportTicket::query()
            ->where('channel', 'whatsapp')
            ->where('status', 'resolved')
            ->count();
    }

    #[Computed]
    public function tickets()
    {
        $query = SupportTicket::query()
            ->with(['user.students.schoolClass'])
            ->where('channel', 'whatsapp')
            ->orderByDesc('id');

        if ($this->statusFilter === 'open') {
            $query->where('status', 'open');
        } elseif ($this->statusFilter === 'resolved') {
            $query->where('status', 'resolved');
        }

        if (trim($this->search) !== '') {
            $s = trim($this->search);
            $digits = preg_replace('/\D/', '', $s) ?? '';
            $phoneTail = strlen($digits) >= 7 ? substr($digits, -10) : '';
            $query->where(function ($q) use ($s, $phoneTail) {
                $q->where('message', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%")
                  ->when($phoneTail !== '', fn ($pq) => $pq->orWhere('phone', 'like', "%{$phoneTail}%"))
                  ->orWhereHas('user', fn ($u) => $u->matchingSearch($s, includeLinkedStudents: true));
            });
        }

        return $query->paginate(20);
    }

    public function startReply(int $ticketId): void
    {
        $this->replyingTicketId = $ticketId;
        $this->replyMessage = '';
    }

    public function cancelReply(): void
    {
        $this->replyingTicketId = null;
        $this->replyMessage = '';
    }

    public function sendReply(int $ticketId, bool $markResolved = false): void
    {
        $user = auth()->user();
        abort_unless($user && in_array($user->role, ['proprietor', 'bursar'], true), 403);

        $data = $this->validate([
            'replyMessage' => ['required', 'string', 'min:2', 'max:1500'],
        ], [
            'replyMessage.required' => 'Please enter a reply message to send to the parent.',
        ]);

        $ticket = SupportTicket::query()->findOrFail($ticketId);
        $phone = $ticket->phone ?: $ticket->user?->whatsapp_phone;
        if (! $phone) {
            $this->dispatch('alert', message: 'No WhatsApp phone number found for this ticket.', type: 'error');
            return;
        }

        $schoolName = config('academyhub.school_name', 'School Office');
        $text = trim($data['replyMessage']);
        $outgoing = "*{$schoolName} (Office Follow-Up · Ref #{$ticket->id}):*\n\n{$text}";

        $sent = WhatsAppService::sendMessage($phone, $outgoing);

        if (! $sent) {
            $this->dispatch('alert', message: 'Could not deliver WhatsApp reply right now. Check WhatsApp connection.', type: 'error');
            return;
        }

        $stamp = now()->format('M j, g:i A');
        $ticket->message = mb_substr($ticket->message . "\n\n[Staff Reply · {$user->name} · {$stamp}]: {$text}", 0, 4000);
        if ($markResolved) {
            $ticket->status = 'resolved';
        }
        $ticket->save();

        Audit::log('whatsapp.ticket_replied', $ticket, [
            'ticket_id' => $ticket->id,
            'resolved'  => $markResolved,
        ]);

        $this->cancelReply();
        $this->dispatch('alert', message: $markResolved ? 'Reply sent on WhatsApp and ticket marked resolved!' : 'Reply sent on WhatsApp!', type: 'success');
    }

    public function toggleStatus(int $ticketId): void
    {
        $user = auth()->user();
        abort_unless($user && in_array($user->role, ['proprietor', 'bursar'], true), 403);

        $ticket = SupportTicket::query()->findOrFail($ticketId);
        $ticket->status = $ticket->status === 'resolved' ? 'open' : 'resolved';
        $ticket->save();

        Audit::log('whatsapp.ticket_status_changed', $ticket, [
            'ticket_id' => $ticket->id,
            'status'    => $ticket->status,
        ]);

        $this->dispatch('alert', message: $ticket->status === 'resolved' ? "Ticket #{$ticket->id} marked resolved." : "Ticket #{$ticket->id} reopened.", type: 'success');
    }

    public function render()
    {
        $user = auth()->user();
        abort_unless($user && in_array($user->role, ['proprietor', 'bursar'], true), 403);

        return view('livewire.whatsapp.desk');
    }
}
