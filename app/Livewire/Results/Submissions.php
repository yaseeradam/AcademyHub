<?php

namespace App\Livewire\Results;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\InAppNotification;
use App\Models\SchoolClass;
use App\Models\ScoreSubmission;
use App\Support\Audit;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Score Submissions')]
class Submissions extends Component
{
    #[Url(as: 'status')]
    public string $statusFilter = 'submitted';

    #[Url(as: 'class')]
    public string $classFilter = '';

    #[Url(as: 'term')]
    public string $termFilter = '';

    #[Url(as: 'session')]
    public string $sessionFilter = '';

    public function approveAllFiltered(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('results.review'), 403);

        $pending = $this->filteredQuery()
            ->whereIn('status', ['submitted', 'pending'])
            ->get();

        if ($pending->isEmpty()) {
            $this->dispatch('alert', message: 'No pending score submissions match your current filters.', type: 'info');
            return;
        }

        $now = now();
        $approvedCount = 0;
        $notifiedTeachers = [];

        foreach ($pending as $submission) {
            $submission->update([
                'status'      => 'approved',
                'reviewed_at' => $now,
                'reviewed_by' => $user->id,
                'note'        => null,
            ]);
            $approvedCount++;

            if ($submission->teacher_id) {
                $notifiedTeachers[$submission->teacher_id] = ($notifiedTeachers[$submission->teacher_id] ?? 0) + 1;
            }
        }

        Audit::log('results.submissions_bulk_approved', null, [
            'reviewed_by' => $user->id,
            'count'       => $approvedCount,
            'class_id'    => $this->classFilter ?: null,
            'term'        => $this->termFilter ?: null,
            'session'     => $this->sessionFilter ?: null,
        ]);

        foreach ($notifiedTeachers as $teacherId => $cnt) {
            InAppNotification::query()->create([
                'user_id' => $teacherId,
                'title'   => 'Score submissions approved',
                'body'    => "{$cnt} of your submitted scoresheet(s) have been approved by administration.",
                'link'    => '/results/entry',
            ]);
        }

        $this->dispatch('alert', message: "Approved {$approvedCount} pending submission(s) successfully.", type: 'success');
    }

    public function approve($id)
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('results.review'), 403);

        $submission = ScoreSubmission::findOrFail($id);

        if ($submission->status === 'approved') {
            $this->dispatch('alert', message: 'This submission is already approved.', type: 'info');
            return;
        }

        $wasRejected = $submission->status === 'rejected';

        $submission->update([
            'status' => 'approved',
            'reviewed_at' => now(),
            'reviewed_by' => $user->id,
            'note' => null,
        ]);

        Audit::log('results.submission_approved', $submission, [
            'reviewed_by' => $user->id,
            'was_rejected' => $wasRejected,
        ]);

        $queryParams = [
            'class' => $submission->class_id,
            'subject' => $submission->subject_id,
            'term' => $submission->term,
            'session' => $submission->session,
        ];
        if ($submission->section_id) {
            $queryParams['section'] = $submission->section_id;
        }

        InAppNotification::query()->create([
            'user_id' => $submission->teacher_id,
            'title' => 'Score submission approved',
            'body' => "Your score submission was approved ({$submission->session} T{$submission->term}).",
            'link' => '/results/entry?' . http_build_query($queryParams),
        ]);

        $this->dispatch('submission-approved');
        $this->dispatch('alert', message: 'Submission approved successfully.', type: 'success');
    }

    public function reject($id, $note = null)
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('results.review'), 403);

        $submission = ScoreSubmission::findOrFail($id);

        if ($submission->status === 'rejected') {
            $this->dispatch('alert', message: 'This submission has already been returned for revision.', type: 'info');
            return;
        }

        $wasApproved = $submission->status === 'approved';
        $cleanNote = trim((string) $note);

        $submission->update([
            'status' => 'rejected',
            'reviewed_at' => now(),
            'reviewed_by' => $user->id,
            'note' => $cleanNote ?: null,
        ]);

        Audit::log($wasApproved ? 'results.submission_disapproved' : 'results.submission_rejected', $submission, [
            'reviewed_by' => $user->id,
            'note' => $cleanNote ?: null,
            'was_approved' => $wasApproved,
        ]);

        $queryParams = [
            'class' => $submission->class_id,
            'subject' => $submission->subject_id,
            'term' => $submission->term,
            'session' => $submission->session,
        ];
        if ($submission->section_id) {
            $queryParams['section'] = $submission->section_id;
        }

        InAppNotification::query()->create([
            'user_id' => $submission->teacher_id,
            'title' => $wasApproved ? 'Score submission returned for revision' : 'Score submission rejected',
            'body' => $wasApproved
                ? ("Your previously approved score submission was returned for revision" . ($cleanNote ? ": {$cleanNote}" : '.'))
                : ("Your score submission was rejected" . ($cleanNote ? ": {$cleanNote}" : '.')),
            'link' => '/results/entry?' . http_build_query($queryParams),
        ]);

        $this->dispatch('submission-rejected');
        $this->dispatch('alert', message: $wasApproved ? 'Submission disapproved and returned for revision.' : 'Submission returned for revision.', type: 'warning');
    }

    protected function filteredQuery()
    {
        return ScoreSubmission::query()
            ->when($this->statusFilter !== '', function ($q) {
                if ($this->statusFilter === 'pending' || $this->statusFilter === 'submitted') {
                    $q->whereIn('status', ['submitted', 'pending']);
                } else {
                    $q->where('status', $this->statusFilter);
                }
            })
            ->when($this->classFilter !== '', fn ($q) => $q->where('class_id', (int) $this->classFilter))
            ->when($this->termFilter !== '', fn ($q) => $q->where('term', (int) $this->termFilter))
            ->when($this->sessionFilter !== '', fn ($q) => $q->where('session', $this->sessionFilter));
    }

    public function render()
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('results.review'), 403);

        $submissions = $this->filteredQuery()
            ->with(['teacher', 'schoolClass', 'subject', 'approver', 'section'])
            ->orderByDesc('submitted_at')
            ->limit(200)
            ->get();

        $pendingCount = (clone $this->filteredQuery())
            ->whereIn('status', ['submitted', 'pending'])
            ->count();

        $classes = SchoolClass::query()->orderBy('level')->orderBy('name')->get();
        $sessions = AcademicSession::listSessions();

        return view('livewire.results.submissions', compact('submissions', 'pendingCount', 'classes', 'sessions'));
    }
}
