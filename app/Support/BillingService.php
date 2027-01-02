<?php

namespace App\Support;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\FeeStructure;
use App\Models\Student;
use App\Models\StudentFeeDiscount;
use App\Models\Transaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BillingService
{
    private static ?bool $discountsTableExists = null;

    private static function hasDiscountsTable(): bool
    {
        if (self::$discountsTableExists === null) {
            self::$discountsTableExists = Schema::hasTable('student_fee_discounts');
        }
        return self::$discountsTableExists;
    }

    /**
     * Computes total discount amount applicable to a student's term base fee.
     */
    private static function computeStudentTermDiscount(Collection $studentDiscounts, float $baseDue, int $term, string $session): float
    {
        if ($baseDue <= 0.0 || $studentDiscounts->isEmpty()) {
            return 0.0;
        }

        $matching = $studentDiscounts->filter(function (StudentFeeDiscount $d) use ($term, $session) {
            $sessionOk = is_null($d->session) || $d->session === '' || $d->session === $session;
            $termOk = is_null($d->term) || (int) $d->term === $term;
            return $sessionOk && $termOk;
        });

        if ($matching->isEmpty()) {
            return 0.0;
        }

        $remaining = $baseDue;
        $totalDiscount = 0.0;
        foreach ($matching as $d) {
            $amt = $d->computeDiscountAmount($remaining);
            $totalDiscount += $amt;
            $remaining = max(0.0, $remaining - $amt);
            if ($remaining <= 0.0) {
                break;
            }
        }

        return min($baseDue, round($totalDiscount, 2));
    }
    /**
     * Resolves the configured fee amount due for a class, category, session, and term.
     * 
     * Fallback hierarchy:
     * 1. Exact match on (class_id, category, session, term)
     * 2. Full-session flat fee where (class_id, category, session, term IS NULL)
     * 3. Base fee from an earlier term in the same session (term <= $term)
     * 4. Global default fee for the class where (class_id, category, session IS NULL)
     * 5. Fallback: 0.0
     */
    public static function resolveFeeAmount(
        int $classId,
        string $category = 'Tuition',
        ?int $term = null,
        ?string $session = null,
        ?int $tenantId = null
    ): float {
        $term = $term ?? AcademicTerm::activeTermNumber();
        $session = $session ?? (AcademicTerm::activeSessionName() ?: date('Y') . '/' . (date('Y') + 1));

        $query = FeeStructure::query()
            ->where('class_id', $classId)
            ->where('category', $category)
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId));

        $rows = $query->get(['id', 'term', 'session', 'amount_due']);
        if ($rows->isEmpty()) {
            return 0.0;
        }

        // 1. Exact match
        $exact = $rows->first(fn ($r) => (int) $r->term === (int) $term && $r->session === $session);
        if ($exact) {
            return (float) $exact->amount_due;
        }

        // 2. Full-session per-term fee (term is null, session matches)
        $sessionFlat = $rows->first(fn ($r) => is_null($r->term) && $r->session === $session);
        if ($sessionFlat) {
            return (float) $sessionFlat->amount_due;
        }

        // 3. Fallback to earlier term in same session
        $earlier = $rows->filter(fn ($r) => $r->session === $session && !is_null($r->term) && (int) $r->term <= (int) $term)
            ->sortByDesc('term')
            ->first();
        if ($earlier) {
            return (float) $earlier->amount_due;
        }

        // 4. Global default for class (session is null, matching term or all terms)
        $globalExact = $rows->first(fn ($r) => is_null($r->session) && ! is_null($r->term) && (int) $r->term === (int) $term);
        if ($globalExact) {
            return (float) $globalExact->amount_due;
        }

        $globalAll = $rows->first(fn ($r) => is_null($r->session) && is_null($r->term));
        if ($globalAll) {
            return (float) $globalAll->amount_due;
        }

        // Never fall back to a future term's fee structure (e.g. Term 2 fee must not retroactively charge Term 1)
        return 0.0;
    }

    /**
     * Calculates the complete multi-term financial ledger for a single student.
     * 
     * Properly differentiates:
     * - Current Term Fee Due & Paid
     * - Previous Term Arrears (unpaid balances from earlier terms in the session)
     * - Total Cumulative Outstanding Debt
     */
    public static function getStudentTermLedger(
        Student|int $student,
        ?string $session = null,
        ?int $upToTerm = null,
        string $category = 'Tuition'
    ): array {
        if (is_int($student)) {
            $student = Student::with(['schoolClass', 'section'])->findOrFail($student);
        }

        $session = $session ?? (AcademicTerm::activeSessionName() ?: date('Y') . '/' . (date('Y') + 1));
        $upToTerm = $upToTerm ?? AcademicTerm::activeTermNumber();
        $upToTerm = max(1, min(3, (int) $upToTerm));

        // Fetch all transactions for this student, category, and session (including unallocated session-null payments)
        $transactions = Transaction::query()
            ->where('student_id', $student->id)
            ->where('type', 'Income')
            ->where('category', $category)
            ->where(function ($q) use ($session) {
                $q->whereNull('session')->orWhere('session', $session);
            })
            ->where('is_void', false)
            ->get(['term', 'amount_paid', 'date', 'receipt_number']);

        $studentDiscounts = self::hasDiscountsTable()
            ? StudentFeeDiscount::query()
                ->where('student_id', $student->id)
                ->where('category', $category)
                ->where('is_active', true)
                ->where(function ($q) use ($session) {
                    $q->whereNull('session')->orWhere('session', '')->orWhere('session', $session);
                })
                ->get()
            : collect();

        $termsBreakdown = [];
        $unallocatedPaid = (float) $transactions->whereNull('term')->sum('amount_paid');
        $availableCredit = $unallocatedPaid;
        $totalDue = 0.0;
        $totalDiscount = 0.0;
        $totalPaid = $unallocatedPaid;
        $pastArrears = 0.0;

        for ($t = 1; $t <= $upToTerm; $t++) {
            $baseTermDue = self::resolveFeeAmount($student->class_id, $category, $t, $session, $student->tenant_id);
            $termDiscount = self::computeStudentTermDiscount($studentDiscounts, $baseTermDue, $t, $session);
            $termDue = max(0.0, $baseTermDue - $termDiscount);
            $directPaid = (float) $transactions->where('term', $t)->sum('amount_paid');
            $totalDue += $termDue;
            $totalDiscount += $termDiscount;
            $totalPaid += $directPaid;

            // Apply direct payment + any rolling credit from prior terms / unallocated
            $funds = $directPaid + $availableCredit;

            if ($funds >= $termDue) {
                $creditApplied = max(0.0, min($availableCredit, $termDue - $directPaid));
                $effectivePaid = $directPaid + $creditApplied;
                $termBalance = 0.0;
                $availableCredit = $funds - $termDue;
            } else {
                $creditApplied = $availableCredit;
                $effectivePaid = $funds;
                $termBalance = $termDue - $funds;
                $availableCredit = 0.0;
            }

            $isCurrent = ($t === $upToTerm);
            if (! $isCurrent) {
                $pastArrears += $termBalance;
            }

            $termsBreakdown[$t] = [
                'term'           => $t,
                'term_label'     => "Term {$t}",
                'due'            => $termDue,
                'direct_paid'    => $directPaid,
                'credit_applied' => $creditApplied,
                'paid'           => $effectivePaid,
                'balance'        => $termBalance,
                'is_current'     => $isCurrent,
            ];
        }

        if ($availableCredit > 0.0 && $pastArrears > 0.0) {
            $arrearsCleared = min($pastArrears, $availableCredit);
            $pastArrears = max(0.0, round($pastArrears - $arrearsCleared, 2));
        }

        $currentTermDue = $termsBreakdown[$upToTerm]['due'] ?? 0.0;
        $currentTermPaid = $termsBreakdown[$upToTerm]['paid'] ?? 0.0;
        $currentTermBalance = $termsBreakdown[$upToTerm]['balance'] ?? 0.0;

        // Net total balance considering all payments and dues
        $totalBalance = max(0.0, round($totalDue - $totalPaid, 2));
        $expectedForTerm = round($currentTermDue + $pastArrears, 2);
        $clearedForTerm = max(0.0, round($expectedForTerm - $totalBalance, 2));
        $percentPaid = ($totalDue > 0.0 && $totalBalance <= 0.01)
            ? 100.0
            : ($expectedForTerm > 0.0
                ? round(min(100.0, max(0.0, ($clearedForTerm / $expectedForTerm) * 100.0)), 1)
                : 0.0);

        return [
            'student_id'            => $student->id,
            'admission_number'      => $student->admission_number,
            'student_name'          => $student->full_name,
            'class_id'              => $student->class_id,
            'class_name'            => $student->schoolClass?->name ?? 'Class',
            'session'               => $session,
            'target_term'           => $upToTerm,
            'category'              => $category,
            'current_term_due'      => $currentTermDue,
            'current_term_paid'     => $currentTermPaid,
            'current_term_balance'  => $currentTermBalance,
            'past_arrears'          => $pastArrears,
            'total_discount'        => $totalDiscount,
            'total_due'             => $totalDue,
            'total_paid'            => $totalPaid,
            'total_balance'         => $totalBalance,
            'percent_paid'          => $percentPaid,
            'has_arrears'           => $pastArrears > 0.0,
            'is_fully_paid'         => $totalBalance <= 0.0 && $totalDue > 0.0,
            'terms_breakdown'       => $termsBreakdown,
        ];
    }

    /**
     * Batch calculates term ledgers for a collection of students using 2 pre-aggregated queries.
     * Eliminates N+1 database queries in the Class Fee Register.
     *
     * @param  Collection<int, Student>  $students
     * @return array<int, array<string, mixed>>  Keyed by student ID
     */
    public static function getClassTermLedgers(
        Collection $students,
        ?string $session = null,
        ?int $upToTerm = null,
        string $category = 'Tuition'
    ): array {
        if ($students->isEmpty()) {
            return [];
        }

        $category = trim($category) !== '' ? trim($category) : 'Tuition';
        $session = $session ?? (AcademicTerm::activeSessionName() ?: date('Y') . '/' . (date('Y') + 1));
        $upToTerm = $upToTerm ?? AcademicTerm::activeTermNumber();
        $upToTerm = max(1, min(3, (int) $upToTerm));

        $classIds = $students->pluck('class_id')->filter()->unique()->values();
        $studentIds = $students->pluck('id')->filter()->unique()->values();

        $feeRows = FeeStructure::query()
            ->where('category', $category)
            ->whereIn('class_id', $classIds)
            ->where(function ($q) use ($session) {
                $q->whereNull('session')->orWhere('session', $session);
            })
            ->get(['class_id', 'term', 'session', 'amount_due']);

        $feeCache = [];
        $resolveCachedFee = function (int $clsId, int $t) use (&$feeCache, $feeRows, $session): float {
            $key = "{$clsId}_{$t}";
            if (isset($feeCache[$key])) {
                return $feeCache[$key];
            }

            $rows = $feeRows->where('class_id', $clsId);
            if ($rows->isEmpty()) {
                return $feeCache[$key] = 0.0;
            }

            $exact = $rows->first(fn ($r) => (int) $r->term === $t && $r->session === $session);
            if ($exact) {
                return $feeCache[$key] = (float) $exact->amount_due;
            }

            $sessionFlat = $rows->first(fn ($r) => is_null($r->term) && $r->session === $session);
            if ($sessionFlat) {
                return $feeCache[$key] = (float) $sessionFlat->amount_due;
            }

            $earlier = $rows->filter(fn ($r) => $r->session === $session && ! is_null($r->term) && (int) $r->term <= $t)
                ->sortByDesc('term')
                ->first();
            if ($earlier) {
                return $feeCache[$key] = (float) $earlier->amount_due;
            }

            $globalExact = $rows->first(fn ($r) => is_null($r->session) && ! is_null($r->term) && (int) $r->term === $t);
            if ($globalExact) {
                return $feeCache[$key] = (float) $globalExact->amount_due;
            }

            $globalAll = $rows->first(fn ($r) => is_null($r->session) && is_null($r->term));
            return $feeCache[$key] = (float) ($globalAll?->amount_due ?? 0.0);
        };

        $paymentsGrouped = Transaction::query()
            ->selectRaw('student_id, term, COALESCE(SUM(amount_paid), 0) as paid')
            ->where('type', 'Income')
            ->where('category', $category)
            ->where('is_void', false)
            ->whereIn('student_id', $studentIds)
            ->where(function ($q) use ($session) {
                $q->whereNull('session')->orWhere('session', $session);
            })
            ->groupBy('student_id', 'term')
            ->get()
            ->groupBy('student_id');

        $discountsGrouped = self::hasDiscountsTable()
            ? StudentFeeDiscount::query()
                ->where('category', $category)
                ->where('is_active', true)
                ->whereIn('student_id', $studentIds)
                ->where(function ($q) use ($session) {
                    $q->whereNull('session')->orWhere('session', '')->orWhere('session', $session);
                })
                ->get()
                ->groupBy('student_id')
            : collect();

        $ledgers = [];
        foreach ($students as $student) {
            $studentPayments = $paymentsGrouped->get($student->id, collect());
            $studentDiscounts = $discountsGrouped->get($student->id, collect());
            $unallocatedPaid = (float) $studentPayments->whereNull('term')->sum('paid');
            $availableCredit = $unallocatedPaid;
            $totalDue = 0.0;
            $totalDiscount = 0.0;
            $totalPaid = $unallocatedPaid;
            $pastArrears = 0.0;
            $currentDue = 0.0;
            $currentPaid = 0.0;
            $currentBalance = 0.0;

            for ($t = 1; $t <= $upToTerm; $t++) {
                $baseTermDue = $resolveCachedFee((int) $student->class_id, $t);
                $termDiscount = self::computeStudentTermDiscount($studentDiscounts, $baseTermDue, $t, $session);
                $termDue = max(0.0, $baseTermDue - $termDiscount);
                $directPaid = (float) $studentPayments->where('term', $t)->sum('paid');
                $totalDue += $termDue;
                $totalDiscount += $termDiscount;
                $totalPaid += $directPaid;

                $funds = $directPaid + $availableCredit;
                if ($funds >= $termDue) {
                    $effectivePaid = $termDue;
                    $termBalance = 0.0;
                    $availableCredit = $funds - $termDue;
                } else {
                    $effectivePaid = $funds;
                    $termBalance = $termDue - $funds;
                    $availableCredit = 0.0;
                }

                if ($t === $upToTerm) {
                    $currentDue = $termDue;
                    $currentPaid = $effectivePaid;
                    $currentBalance = $termBalance;
                } else {
                    $pastArrears += $termBalance;
                }
            }

            if ($availableCredit > 0.0 && $pastArrears > 0.0) {
                $arrearsCleared = min($pastArrears, $availableCredit);
                $pastArrears = max(0.0, round($pastArrears - $arrearsCleared, 2));
            }

            $totalBalance = max(0.0, round($totalDue - $totalPaid, 2));
            $expectedForTerm = round($currentDue + $pastArrears, 2);
            $clearedForTerm = max(0.0, round($expectedForTerm - $totalBalance, 2));
            $percentPaid = ($totalDue > 0.0 && $totalBalance <= 0.01)
                ? 100.0
                : ($expectedForTerm > 0.0
                    ? round(min(100.0, max(0.0, ($clearedForTerm / $expectedForTerm) * 100.0)), 1)
                    : 0.0);

            $ledgers[$student->id] = [
                'current_term_due'     => $currentDue,
                'current_term_paid'    => $currentPaid,
                'current_term_balance' => $currentBalance,
                'past_arrears'         => $pastArrears,
                'total_discount'       => $totalDiscount,
                'total_due'            => $totalDue,
                'total_paid'           => $totalPaid,
                'total_balance'        => $totalBalance,
                'percent_paid'         => $percentPaid,
                'has_arrears'          => $pastArrears > 0.0,
                'is_fully_paid'        => $totalBalance <= 0.0 && $totalDue > 0.0,
            ];
        }

        return $ledgers;
    }

    /**
     * Batch calculates debtors across active students using 2 pre-aggregated queries.
     * Prevents N+1 database queries while recognizing both current term dues and past arrears.
     * 
     * @return Collection<int, array>
     */
    public static function getDebtors(
        string $category = 'Tuition',
        ?int $term = null,
        ?string $session = null,
        ?int $classId = null,
        ?string $search = null
    ): Collection {
        $category = trim($category) !== '' ? trim($category) : 'Tuition';
        $term = $term ?? AcademicTerm::activeTermNumber();
        $term = max(1, min(3, (int) $term));
        $session = $session ?? (AcademicTerm::activeSessionName() ?: date('Y') . '/' . (date('Y') + 1));

        // 1. Preload fee structures for this session/category
        $feeRows = FeeStructure::query()
            ->where('category', $category)
            ->where(function ($q) use ($session) {
                $q->whereNull('session')->orWhere('session', $session);
            })
            ->get(['class_id', 'term', 'session', 'amount_due']);

        $feeCache = [];
        $resolveCachedFee = function (int $clsId, int $t) use (&$feeCache, $feeRows, $session) {
            $key = "{$clsId}_{$t}";
            if (isset($feeCache[$key])) {
                return $feeCache[$key];
            }

            $rows = $feeRows->where('class_id', $clsId);
            if ($rows->isEmpty()) {
                return $feeCache[$key] = 0.0;
            }

            // Exact match
            $exact = $rows->first(fn ($r) => (int) $r->term === $t && $r->session === $session);
            if ($exact) {
                return $feeCache[$key] = (float) $exact->amount_due;
            }

            // Flat session fee
            $sessionFlat = $rows->first(fn ($r) => is_null($r->term) && $r->session === $session);
            if ($sessionFlat) {
                return $feeCache[$key] = (float) $sessionFlat->amount_due;
            }

            // Earlier term
            $earlier = $rows->filter(fn ($r) => $r->session === $session && !is_null($r->term) && (int) $r->term <= $t)
                ->sortByDesc('term')
                ->first();
            if ($earlier) {
                return $feeCache[$key] = (float) $earlier->amount_due;
            }

            // Global default for class
            $globalExact = $rows->first(fn ($r) => is_null($r->session) && ! is_null($r->term) && (int) $r->term === $t);
            if ($globalExact) {
                return $feeCache[$key] = (float) $globalExact->amount_due;
            }

            $globalAll = $rows->first(fn ($r) => is_null($r->session) && is_null($r->term));
            return $feeCache[$key] = (float) ($globalAll?->amount_due ?? 0.0);
        };

        // 2. Pre-aggregate paid amounts by student_id and term in a single query
        $payments = Transaction::query()
            ->selectRaw('student_id, term, COALESCE(SUM(amount_paid), 0) as paid')
            ->where('type', 'Income')
            ->where('category', $category)
            ->where('is_void', false)
            ->where(function ($q) use ($session) {
                $q->whereNull('session')->orWhere('session', $session);
            })
            ->groupBy('student_id', 'term')
            ->get();

        $paymentsGrouped = $payments->groupBy('student_id');

        $discountsGrouped = self::hasDiscountsTable()
            ? StudentFeeDiscount::query()
                ->where('category', $category)
                ->where('is_active', true)
                ->where(function ($q) use ($session) {
                    $q->whereNull('session')->orWhere('session', '')->orWhere('session', $session);
                })
                ->get()
                ->groupBy('student_id')
            : collect();

        // 3. Query active students
        $studentQuery = Student::query()
            ->with(['schoolClass:id,name,level', 'section:id,name', 'user:id,name,email'])
            ->whereRaw('LOWER(status) = ?', ['active']);

        if ($classId) {
            $studentQuery->where('class_id', $classId);
        }

        if ($search && trim($search) !== '') {
            $studentQuery->matchingSearch($search)->orderBySearchRelevance($search);
        }

        return $studentQuery
            ->get()
            ->map(function (Student $student) use ($term, $session, $resolveCachedFee, $paymentsGrouped, $discountsGrouped) {
                $studentPayments = $paymentsGrouped->get($student->id, collect());
                $studentDiscounts = $discountsGrouped->get($student->id, collect());

                $totalDue = 0.0;
                $unallocatedPaid = (float) $studentPayments->whereNull('term')->sum('paid');
                $totalPaid = $unallocatedPaid;
                $availableCredit = $unallocatedPaid;
                $pastArrears = 0.0;
                $currentDue = 0.0;
                $currentPaid = 0.0;
                $currentBalance = 0.0;

                for ($t = 1; $t <= $term; $t++) {
                    $baseDue = $resolveCachedFee($student->class_id, $t);
                    $termDiscount = self::computeStudentTermDiscount($studentDiscounts, $baseDue, $t, $session);
                    $dueForTerm = max(0.0, $baseDue - $termDiscount);
                    $directPaid = (float) $studentPayments->where('term', $t)->sum('paid');
                    $totalDue += $dueForTerm;
                    $totalPaid += $directPaid;

                    $funds = $directPaid + $availableCredit;
                    if ($funds >= $dueForTerm) {
                        $effectivePaid = $dueForTerm;
                        $termBalance = 0.0;
                        $availableCredit = $funds - $dueForTerm;
                    } else {
                        $effectivePaid = $funds;
                        $termBalance = $dueForTerm - $funds;
                        $availableCredit = 0.0;
                    }

                    if ($t === $term) {
                        $currentDue = $dueForTerm;
                        $currentPaid = $effectivePaid;
                        $currentBalance = $termBalance;
                    } else {
                        $pastArrears += $termBalance;
                    }
                }

                if ($availableCredit > 0.0 && $pastArrears > 0.0) {
                    $arrearsCleared = min($pastArrears, $availableCredit);
                    $pastArrears = max(0.0, round($pastArrears - $arrearsCleared, 2));
                }

                $totalBalance = max(0.0, round($totalDue - $totalPaid, 2));
                $expectedForTerm = round($currentDue + $pastArrears, 2);
                $clearedForTerm = max(0.0, round($expectedForTerm - $totalBalance, 2));
                $percentPaid = $expectedForTerm > 0.0
                    ? round(min(100.0, max(0.0, ($clearedForTerm / $expectedForTerm) * 100.0)), 1)
                    : 0.0;

                return [
                    'student'          => $student,
                    'current_due'      => $currentDue,
                    'current_paid'     => $currentPaid,
                    'current_balance'  => $currentBalance,
                    'past_arrears'     => $pastArrears,
                    'due'              => $totalDue, // Total expected across session
                    'paid'             => $totalPaid, // Total paid across session
                    'balance'          => $totalBalance, // Total remaining debt
                    'percent_paid'     => $percentPaid,
                    'payment_status'   => $currentPaid > 0.0 ? 'partial' : 'unpaid',
                    'has_arrears'      => $pastArrears > 0.0,
                ];
            })
            ->filter(fn (array $row) => $row['balance'] > 0.0)
            ->sortByDesc('balance')
            ->values();
    }
}
