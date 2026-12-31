<?php

namespace App\Http\Controllers;

use App\Models\SalaryPayment;
use App\Models\StaffSalaryProfile;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class SalaryPayslipController extends Controller
{
    public function download(SalaryPayment $salaryPayment): Response
    {
        $user = auth()->user();
        abort_unless($user && in_array($user->role, ['admin', 'bursar', 'proprietor'], true), 403);
        abort_if($user->tenant_id && (int) $salaryPayment->tenant_id !== (int) $user->tenant_id, 403);

        $salaryPayment->load(['staff', 'payer']);
        $profile = StaffSalaryProfile::query()
            ->where('user_id', $salaryPayment->user_id)
            ->first();

        $pdf = Pdf::loadView('pdf.payslip', [
            'payment' => $salaryPayment,
            'profile' => $profile,
        ])->setPaper('a4');

        $filename = ($salaryPayment->payslip_number ?: ('PAYSLIP-' . $salaryPayment->id)) . '.pdf';
        $disposition = request()->boolean('download') ? 'attachment' : 'inline';

        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
            'Cache-Control'       => 'no-cache, no-store, must-revalidate',
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }
}
