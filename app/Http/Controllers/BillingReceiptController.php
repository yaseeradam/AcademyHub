<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Support\BillingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class BillingReceiptController extends Controller
{
    public function download(Transaction $transaction): Response
    {
        abort_unless($transaction->type === 'Income', 404);
        abort_unless($transaction->receipt_number, 404);

        $transaction->load(['student.schoolClass', 'student.section']);

        $ledger = null;
        if ($transaction->student) {
            $ledger = BillingService::getStudentTermLedger(
                $transaction->student,
                $transaction->session ?: null,
                $transaction->term ?: null,
                $transaction->category ?: 'Tuition'
            );
        }

        $pdf = Pdf::loadView('pdf.receipt', [
            'transaction' => $transaction,
            'ledger'      => $ledger,
        ])->setPaper('a4');

        $disposition = request()->boolean('download') ? 'attachment' : 'inline';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$transaction->receipt_number}.pdf\"",
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    public function downloadForParent(Transaction $transaction): Response
    {
        $user = auth()->user();
        abort_unless($user && $user->role === 'parent', 403);
        abort_unless($transaction->student_id && $user->students()->where('students.id', $transaction->student_id)->exists(), 403);

        return $this->download($transaction);
    }
}
