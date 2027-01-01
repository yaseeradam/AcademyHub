<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Support\BillingService;
use App\Support\ReceiptContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Fluent;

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

    public function previewTemplate(Request $request, string $template): Response
    {
        $template = strtolower(trim($template));
        abort_unless(in_array($template, ReceiptContext::templateKeys(), true), 404);

        $tenantId = auth()->user()?->tenant_id ?? \App\Support\TenantSettings::tenantId();

        // Use a real recent income transaction from this school when available
        $transaction = Transaction::query()
            ->with(['student.schoolClass', 'student.section'])
            ->where('type', 'Income')
            ->where('is_void', false)
            ->whereNotNull('receipt_number')
            ->latest('id')
            ->first();

        $ledger = null;
        if ($transaction && $transaction->student) {
            $ledger = BillingService::getStudentTermLedger(
                $transaction->student,
                $transaction->session ?: null,
                $transaction->term ?: null,
                $transaction->category ?: 'Tuition'
            );
        } elseif (! $transaction) {
            $transaction = new Fluent([
                'tenant_id'      => $tenantId,
                'receipt_number' => 'REC-0005',
                'type'           => 'Income',
                'category'       => 'Tuition',
                'session'        => date('Y') . '/' . (date('Y') + 1),
                'term'           => 2,
                'payment_method' => 'Transfer',
                'reference'      => null,
                'payer_name'     => 'Alhaji Ibrahim Musa',
                'amount_paid'    => 41500.00,
                'date'           => Carbon::now(),
                'is_void'        => false,
                'student'        => new Fluent([
                    'tenant_id'        => $tenantId,
                    'full_name'        => 'Ummul Aiman Aminu',
                    'admission_number' => 'AIAA-B26-1049',
                    'schoolClass'      => new Fluent(['name' => 'Nursery 1']),
                    'section'          => new Fluent(['name' => 'SILVER']),
                ]),
            ]);
            $ledger = [
                'total_due'     => 41500.00,
                'total_paid'    => 41500.00,
                'total_balance' => 0.00,
            ];
        }

        $overrides = array_filter([
            'tenant_id'                   => $tenantId,
            'receipt_template'            => $template,
            'receipt_bursar_title'        => $request->query('bursar_title'),
            'receipt_bursar_sig_mode'     => $request->query('bursar_mode'),
            'receipt_bursar_sig_name'     => $request->query('bursar_name'),
            'receipt_bursar_sig_style'    => $request->query('bursar_style'),
            'receipt_bursar_sig_color'    => $request->query('bursar_color'),
            'receipt_show_principal_sig'  => $request->has('show_principal') ? $request->boolean('show_principal') : null,
            'receipt_principal_title'     => $request->query('principal_title'),
            'receipt_principal_sig_mode'  => $request->query('principal_mode'),
            'receipt_principal_sig_name'  => $request->query('principal_name'),
            'receipt_principal_sig_style' => $request->query('principal_style'),
            'receipt_principal_sig_color' => $request->query('principal_color'),
            'receipt_show_balance'        => $request->has('show_balance') ? $request->boolean('show_balance') : null,
            'receipt_show_watermark'      => $request->has('show_watermark') ? $request->boolean('show_watermark') : null,
        ], fn ($v) => $v !== null);

        $ctx = ReceiptContext::build($transaction, $ledger, $overrides);

        if ($request->boolean('html') && ! $request->boolean('pdf')) {
            return response(view($ctx['view'], $ctx)->render(), 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
            ]);
        }

        $pdf = Pdf::loadView('pdf.receipt', [
            'transaction'    => $transaction,
            'ledger'         => $ledger,
            'receiptContext' => $ctx,
        ])->setPaper('a4');

        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"receipt-{$template}-preview.pdf\"",
        ]);
    }
}
