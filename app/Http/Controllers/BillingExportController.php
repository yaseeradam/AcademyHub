<?php

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Transaction;
use App\Support\BillingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BillingExportController extends Controller
{
    public function transactions(Request $request): StreamedResponse
    {
        $includeVoided = (bool) $request->boolean('include_voided', false);
        $type = $request->query('type');
        $category = $request->query('category');
        $studentId = $request->query('student_id');
        $classId = $request->query('class_id');
        $session = $request->query('session');
        $term = $request->query('term');
        $from = $request->query('from');
        $to = $request->query('to');

        $query = Transaction::query()
            ->with('student')
            ->orderByDesc('date')
            ->orderByDesc('id');

        if (! $includeVoided) {
            $query->where('is_void', false);
        }

        if ($type) {
            $query->where('type', $type);
        }

        if ($category) {
            $query->where('category', 'like', '%'.trim((string) $category).'%');
        }

        if ($studentId) {
            $query->where('student_id', (int) $studentId);
        } elseif ($classId) {
            $query->whereHas('student', fn ($q) => $q->where('class_id', (int) $classId));
        }

        if ($session) {
            $query->where('session', (string) $session);
        }

        if ($term !== null && $term !== '') {
            $query->where('term', (int) $term);
        }

        if ($from) {
            $query->whereDate('date', '>=', $from);
        }

        if ($to) {
            $query->whereDate('date', '<=', $to);
        }

        $filename = 'transactions-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'wb');

            fputcsv($out, [
                'date',
                'type',
                'category',
                'amount_paid',
                'payment_method',
                'receipt_number',
                'is_void',
                'voided_at',
                'void_reason',
                'student_name',
                'admission_number',
                'session',
                'term',
            ]);

            foreach ($query->cursor() as $t) {
                fputcsv($out, [
                    optional($t->date)->format('Y-m-d'),
                    $t->type,
                    $t->category,
                    (string) $t->amount_paid,
                    $t->payment_method,
                    $t->receipt_number,
                    $t->is_void ? '1' : '0',
                    $t->voided_at?->format('Y-m-d H:i:s'),
                    $t->void_reason,
                    $t->student?->full_name,
                    $t->student?->admission_number,
                    $t->session,
                    $t->term,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function feeRegister(Request $request): Response
    {
        $classId   = $request->filled('class_id') ? (int) $request->query('class_id') : null;
        $sectionId = $request->filled('section_id') ? (int) $request->query('section_id') : null;
        $category  = trim((string) $request->query('category', 'Tuition')) ?: 'Tuition';
        $session   = trim((string) $request->query('session', '')) ?: (AcademicTerm::activeSessionName() ?: date('Y') . '/' . (date('Y') + 1));
        $term      = $request->filled('term') ? (int) $request->query('term') : AcademicTerm::activeTermNumber();
        $statusFlt = strtolower(trim((string) $request->query('status', 'all')));
        $search    = trim((string) $request->query('search', ''));
        $format    = strtolower(trim((string) $request->query('format', 'csv')));

        $query = Student::query()
            ->with(['schoolClass:id,name,level', 'section:id,name'])
            ->whereRaw('LOWER(status) = ?', ['active']);

        if ($classId) {
            $query->where('class_id', $classId);
            if ($sectionId) {
                $query->where('section_id', $sectionId);
            }
        }

        if ($search !== '') {
            $query->matchingSearch($search)->orderBySearchRelevance($search);
        } else {
            $query->orderBy('class_id')->orderBy('last_name')->orderBy('first_name');
        }

        $students = $query->get();
        $ledgers = BillingService::getClassTermLedgers($students, $session, $term, $category);

        $rows = [];
        foreach ($students as $student) {
            $l = $ledgers[$student->id] ?? null;
            $due = (float) ($l['current_term_due'] ?? 0);
            $arrears = (float) ($l['past_arrears'] ?? 0);
            $paid = (float) ($l['current_term_paid'] ?? 0);
            $balance = (float) ($l['total_balance'] ?? 0);
            $percent = (float) ($l['percent_paid'] ?? 0);

            if ($due <= 0.0 && $arrears <= 0.0 && $paid <= 0.0) {
                $status = 'no_fee';
            } elseif ($balance <= 0.0) {
                $status = 'paid';
                $percent = 100.0;
            } elseif ($paid > 0.0) {
                $status = 'partial';
            } else {
                $status = 'owing';
                $percent = 0.0;
            }

            $match = match ($statusFlt) {
                'paid'           => $status === 'paid',
                'partial'        => $status === 'partial',
                'owing', 'unpaid'=> $status === 'owing',
                'debtors'        => $balance > 0.0,
                'debtors_partial'=> $balance > 0.0 && $paid > 0.0,
                'debtors_gte50'  => $balance > 0.0 && $percent >= 50.0,
                'debtors_lt50'   => $balance > 0.0 && $percent < 50.0,
                'gte50'          => $status !== 'no_fee' && $percent >= 50.0,
                'lt50'           => $status !== 'no_fee' && $percent < 50.0,
                default          => true,
            };

            if (! $match) {
                continue;
            }

            $statusLabel = match ($status) {
                'paid'    => 'Paid Full (100%)',
                'partial' => 'Part Paid (' . rtrim(rtrim(number_format($percent, 1), '0'), '.') . '%)',
                'owing'   => 'Unpaid (0%)',
                default   => 'No Fee Set',
            };

            $rows[] = [
                'student'      => $student,
                'due'          => $due,
                'arrears'      => $arrears,
                'expected'     => $due + $arrears,
                'paid'         => $paid,
                'balance'      => $balance,
                'percent'      => $percent,
                'status'       => $status,
                'status_label' => $statusLabel,
            ];
        }

        $classLabel = $classId ? (SchoolClass::find($classId)?->name ?? 'Class') : 'All Classes';
        $filterTitle = match ($statusFlt) {
            'paid'                        => 'Paid in Full (100%)',
            'partial', 'debtors_partial'  => 'Part Paid (1% - 99%)',
            'gte50'                       => 'Paid 50% & Above (Clearance List)',
            'debtors_gte50'               => 'Owing Students Paid 50% & Above',
            'lt50', 'debtors_lt50'        => 'Paid Below 50%',
            'owing', 'unpaid'             => 'Unpaid (0%)',
            'debtors'                     => 'All Outstanding Balances',
            default                       => 'Complete Fee Status Register',
        };

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('pdf.fee-clearance-list', [
                'rows'        => $rows,
                'classLabel'  => $classLabel,
                'category'    => $category,
                'session'     => $session,
                'term'        => $term,
                'filterTitle' => $filterTitle,
            ])->setPaper('a4', 'portrait');

            $pdfName = 'fee-status-' . str($classLabel . '-' . $statusFlt)->slug() . '-' . now()->format('Ymd') . '.pdf';
            return response($pdf->output(), 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "inline; filename=\"{$pdfName}\"",
            ]);
        }

        $csvName = 'fee-status-' . str($classLabel . '-' . $statusFlt)->slug() . '-' . now()->format('Ymd-His') . '.csv';
        return response()->streamDownload(function () use ($rows, $session, $term, $category) {
            $out = fopen('php://output', 'wb');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, [
                '#', 'Student Name', 'Admission Number', 'Class', 'Section',
                'Category', 'Session', 'Term', 'Term Due', 'Past Arrears',
                'Paid (Term)', 'Remaining Balance', '% Paid', 'Payment Status',
            ]);
            foreach ($rows as $idx => $r) {
                fputcsv($out, [
                    $idx + 1,
                    $r['student']->full_name,
                    $r['student']->admission_number,
                    $r['student']->schoolClass?->name ?? '',
                    $r['student']->section?->name ?? '',
                    $category,
                    $session,
                    'Term ' . $term,
                    number_format($r['due'], 2, '.', ''),
                    number_format($r['arrears'], 2, '.', ''),
                    number_format($r['paid'], 2, '.', ''),
                    number_format($r['balance'], 2, '.', ''),
                    $r['percent'] . '%',
                    $r['status_label'],
                ]);
            }
            fclose($out);
        }, $csvName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}

