<?php

namespace App\Livewire\Billing;

use App\Support\Audit;
use App\Support\BillingService;
use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\FeeStructure;
use App\Models\Student;
use App\Models\StudentFeeDiscount;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Billing')]
class Index extends Component
{
    use WithPagination;

    public string $tab = 'transactions';
    public string $errorMessage = '';
    public bool $confirmOverpayment = false;
    public string $overpaymentWarning = '';

    public ?int $studentId = null;
    public string $studentSearch = '';
    public ?int $searchClassId = null;
    public ?int $selectedClassId = null;
    public string $type = 'Income';
    public string $category = 'Tuition';
    public ?int $term = null;
    public ?string $session = null;
    public string $paymentMethod = 'Cash';
    public string $amountPaid = '';
    public ?string $lastAutoFilledAmount = null;
    public string $reference = '';
    public string $payerName = '';
    public string $notes = '';
    public string $date = '';

    public bool $showReceiptModal = false;
    public ?int $receiptTransactionId = null;

    public ?int $registerClassId = null;
    public ?int $registerSectionId = null;
    public ?string $registerSession = null;
    public ?int $registerTerm = null;
    public string $registerCategory = 'Tuition';
    public string $registerSearch = '';
    public string $registerStatusFilter = 'all';

    public string $filterSearch = '';
    public ?string $filterType = null;
    public string $filterCategory = '';
    public string $filterPaymentStatus = 'all';
    public ?int $filterClassId = null;
    public ?int $filterStudentId = null;
    public ?string $filterSession = null;
    public ?int $filterTerm = null;
    public ?string $filterFrom = null;
    public ?string $filterTo = null;
    public bool $includeVoided = false;

    public string $debtorsCategory = 'Tuition';
    public ?string $debtorsSession = null;
    public ?int $debtorsTerm = null;
    public ?int $debtorsClassId = null;
    public string $debtorsSearch = '';
    public string $debtorsStatusFilter = 'all';

    public ?int $feeClassId = null;
    public array $bulkFeeClassIds = [];
    public string $feeCategory = 'Tuition';
    public ?int $feeTerm = null;
    public ?string $feeSession = null;
    public string $feeAmountDue = '';
    public ?int $editingFeeId = null;

    // Student Fee Discounts & Scholarships
    public string $discountStudentSearch = '';
    public ?int $discountStudentId = null;
    public string $discountCategory = 'Tuition';
    public ?string $discountSession = null;
    public ?int $discountTerm = null;
    public string $discountType = 'percent';
    public string $discountValue = '';
    public string $discountReason = '';

    public ?int $feeFilterClassId = null;
    public string $feeFilterCategory = '';
    public ?int $feeFilterTerm = null;
    public ?string $feeFilterSession = null;

    public ?int $voidingTransactionId = null;
    public string $voidReason = '';

    public ?int $editingTransactionId = null;
    public ?int $editStudentId = null;
    public string $editStudentSearch = '';
    public string $editType = 'Income';
    public string $editCategory = '';
    public ?string $editSession = null;
    public ?int $editTerm = null;
    public string $editPaymentMethod = 'Cash';
    public string $editAmountPaid = '';
    public string $editReference = '';
    public string $editPayerName = '';
    public string $editNotes = '';
    public string $editDate = '';

    public ?int $deletingTransactionId = null;

    public function mount(): void
    {
        $user = auth()->user();
        $requestedTab = request('tab');
        $requestedTab = is_string($requestedTab) ? $requestedTab : null;

        $canTransactions = (bool) ($user?->hasPermission('billing.transactions') ?? false);
        $canFees = (bool) ($user?->hasPermission('fees.manage') ?? false);
        $canView = (bool) ($user?->hasPermission('billing.view') ?? false);
        $canPluginBills = $user && in_array($user->role, ['admin', 'proprietor'], true);

        $allowedTabs = [];
        if ($canPluginBills) {
            $allowedTabs[] = 'plugin-bills';
        }
        if ($canTransactions || $canView) {
            $allowedTabs[] = 'debtors';
            $allowedTabs[] = 'class-register';
        }
        if ($canTransactions) {
            $allowedTabs[] = 'transactions';
        }
        if ($canFees) {
            $allowedTabs[] = 'fees';
            $allowedTabs[] = 'discounts';
        }

        $activeTerm = \App\Models\AcademicTerm::activeTermNumber();

        $defaultTab = $canTransactions ? 'transactions' : ($canFees ? 'fees' : ($canView ? 'debtors' : ($canPluginBills ? 'plugin-bills' : 'debtors')));
        $this->tab = ($requestedTab && in_array($requestedTab, $allowedTabs, true)) ? $requestedTab : $defaultTab;
        $this->date = now()->toDateString();
        $this->session = $this->session ?? $this->defaultSession();
        $this->term = $this->term ?? $activeTerm;

        $this->registerSession = $this->registerSession ?? $this->defaultSession();
        $this->registerTerm = $this->registerTerm ?? $activeTerm;

        $this->debtorsCategory = $this->debtorsCategory ?: $this->category ?: 'Tuition';
        $this->debtorsSession = $this->debtorsSession ?? $this->defaultSession();
        $this->debtorsTerm = $this->debtorsTerm ?? $activeTerm;

        $this->feeSession = $this->feeSession ?? $this->defaultSession();
        $this->feeFilterSession = $this->feeFilterSession ?? $this->defaultSession();
        $this->discountSession = $this->discountSession ?? $this->defaultSession();

        $this->filterFrom = now()->subDays(30)->toDateString();
        $this->filterTo = now()->toDateString();
    }

    public function updatedType(): void
    {
        $this->confirmOverpayment = false;
        $this->overpaymentWarning = '';
        if ($this->type === 'Expense' && $this->category === 'Tuition') {
            $this->category = '';
        } elseif ($this->type === 'Income' && trim($this->category) === '') {
            $this->category = 'Tuition';
        }
    }

    public function updatedStudentSearch(): void
    {
        $this->confirmOverpayment = false;
        $this->overpaymentWarning = '';

        if ($this->studentId) {
            $current = $this->selectedStudent;
            if (! $current || trim($this->studentSearch) !== $current->billingSearchLabel()) {
                $this->studentId = null;
            }
        }
    }

    public function setSearchClassFilter(?int $classId): void
    {
        $this->searchClassId = ($this->searchClassId === $classId) ? null : $classId;
    }

    public function updatedFilterSearch(): void
    {
        $this->resetPage();
        $this->dispatch('$refresh');
    }

    public function updatedStudentId($value): void
    {
        $this->confirmOverpayment = false;
        $this->overpaymentWarning = '';
        if ($value) {
            $student = Student::with(['schoolClass', 'section'])->find((int) $value);
            if ($student) {
                $this->selectedClassId = $student->class_id;
                $this->studentSearch = $student->full_name . ' (' . ($student->admission_number ?? 'No Adm #') . ')';
                $info = $this->selectedStudentBalance;
                if ($info && $info['balance'] > 0) {
                    $auto = (string) round((float) $info['balance'], 2);
                    $this->amountPaid = $auto;
                    $this->lastAutoFilledAmount = $auto;
                }
            }
        }
    }

    public function updatedAmountPaid(): void
    {
        $this->confirmOverpayment = false;
        $this->overpaymentWarning = '';
    }

    public function updatedCategory(): void
    {
        $this->confirmOverpayment = false;
        $this->overpaymentWarning = '';
    }

    public function updatedTerm(): void
    {
        $this->confirmOverpayment = false;
        $this->overpaymentWarning = '';
    }

    public function updatedSession(): void
    {
        $this->confirmOverpayment = false;
        $this->overpaymentWarning = '';
    }

    public function updatedSelectedClassId(): void
    {
        $this->studentId = null; // Reset student selection when class changes in cashier browser
        $this->confirmOverpayment = false;
        $this->overpaymentWarning = '';
        $this->dispatch('$refresh');
    }

    public function updatedFilterClassId(): void
    {
        $this->filterStudentId = null; // Reset filter student selection when filter class changes
        $this->resetPage();
        $this->dispatch('$refresh');
    }

    public function updatedFilterStudentId(): void
    {
        $this->resetPage();
        $this->dispatch('$refresh');
    }

    public function updatedTab(): void
    {
        $this->errorMessage = '';
        $this->confirmOverpayment = false;
        $this->overpaymentWarning = '';
        // Reset selections when switching tabs to avoid confusion
        if ($this->tab !== 'transactions') {
            $this->selectedClassId = null;
            $this->studentId = null;
        }
        $this->dispatch('$refresh');
    }

    public function updatedFilterType(): void
    {
        $this->resetPage();
        $this->dispatch('$refresh');
    }

    public function updatedFilterCategory(): void
    {
        $this->resetPage();
        $this->dispatch('$refresh');
    }

    public function updatedFilterPaymentStatus(): void
    {
        $this->resetPage();
        $this->dispatch('$refresh');
    }

    public function updatedFilterSession(): void
    {
        $this->resetPage();
        $this->dispatch('$refresh');
    }

    public function updatedFilterTerm(): void
    {
        $this->resetPage();
        $this->dispatch('$refresh');
    }

    public function updatedFilterFrom(): void
    {
        $this->resetPage();
        $this->dispatch('$refresh');
    }

    public function updatedFilterTo(): void
    {
        $this->resetPage();
        $this->dispatch('$refresh');
    }

    public function updatedIncludeVoided(): void
    {
        $this->resetPage();
        $this->dispatch('$refresh');
    }

    public function updatedDebtorsCategory(): void
    {
        $this->dispatch('$refresh');
    }

    public function updatedDebtorsSession(): void
    {
        $this->dispatch('$refresh');
    }

    public function updatedDebtorsTerm(): void
    {
        $this->dispatch('$refresh');
    }

    public function updatedFeeFilterClassId(): void
    {
        $this->dispatch('$refresh');
    }

    public function updatedFeeFilterCategory(): void
    {
        $this->dispatch('$refresh');
    }

    public function updatedFeeFilterTerm(): void
    {
        $this->dispatch('$refresh');
    }

    public function updatedFeeFilterSession(): void
    {
        $this->dispatch('$refresh');
    }

    public function updatedRegisterClassId(): void
    {
        $this->registerSectionId = null;
        $this->dispatch('$refresh');
    }

    public function updatedRegisterSectionId(): void
    {
        $this->dispatch('$refresh');
    }

    public function updatedRegisterSession(): void
    {
        $this->dispatch('$refresh');
    }

    public function updatedRegisterTerm(): void
    {
        $this->dispatch('$refresh');
    }

    public function updatedRegisterCategory(): void
    {
        $this->dispatch('$refresh');
    }

    public function updatedRegisterSearch(): void
    {
        $this->dispatch('$refresh');
    }

    #[Computed]
    public function searchResults()
    {
        $term = trim($this->studentSearch);
        if (mb_strlen($term) < 1) {
            return collect();
        }

        // If search string matches the current selected student's display text, don't show dropdown
        if ($this->selectedStudent && $term === $this->selectedStudent->billingSearchLabel()) {
            return collect();
        }

        return Student::query()
            ->with(['schoolClass', 'section', 'parents:id,name,whatsapp_phone'])
            ->whereRaw('LOWER(status) = ?', ['active'])
            ->when($this->searchClassId, fn ($q) => $q->where('class_id', $this->searchClassId))
            ->matchingSearch($term)
            ->orderBySearchRelevance($term)
            ->limit(20)
            ->get();
    }

    /**
     * Pre-aggregates recorded payments for the current dropdown candidates in the selected Session/Term/Category
     * so the Bursar immediately sees which twin/student already paid before clicking.
     *
     * @return array<int, array{paid: float, count: int, last_receipt: ?string}>
     */
    #[Computed]
    public function searchResultsPaidMap(): array
    {
        $results = $this->searchResults;
        if ($results->isEmpty()) {
            return [];
        }

        $ids = $results->pluck('id')->all();
        $cat = trim($this->category) !== '' ? trim($this->category) : 'Tuition';
        $sess = $this->session ?: $this->defaultSession();
        $t = $this->term ? (int) $this->term : null;

        $rows = Transaction::query()
            ->whereIn('student_id', $ids)
            ->where('type', 'Income')
            ->where('is_void', false)
            ->where('category', $cat)
            ->when($sess, fn ($q) => $q->where('session', $sess))
            ->when($t !== null, fn ($q) => $q->where('term', $t))
            ->orderByDesc('id')
            ->get(['student_id', 'amount_paid', 'receipt_number']);

        $ledgers = BillingService::getClassTermLedgers(
            $results,
            $sess,
            $t ?: AcademicTerm::activeTermNumber(),
            $cat
        );

        $map = [];
        foreach ($rows as $row) {
            $sid = (int) $row->student_id;
            if (! isset($map[$sid])) {
                $map[$sid] = [
                    'paid'         => 0.0,
                    'count'        => 0,
                    'last_receipt' => $row->receipt_number,
                ];
            }
            $map[$sid]['paid'] += (float) $row->amount_paid;
            $map[$sid]['count']++;
        }

        foreach ($results as $st) {
            $l = $ledgers[$st->id] ?? null;
            if (! $l) {
                continue;
            }
            $expected = (float) ($l['current_term_due'] ?? 0) + (float) ($l['past_arrears'] ?? 0);
            $bal = (float) ($l['total_balance'] ?? 0);
            $pct = (float) ($l['percent_paid'] ?? 0);
            $curPaid = (float) ($l['current_term_paid'] ?? 0);

            if (! isset($map[$st->id])) {
                $map[$st->id] = [
                    'paid'         => $curPaid,
                    'count'        => 0,
                    'last_receipt' => null,
                ];
            }
            $map[$st->id]['expected'] = $expected;
            $map[$st->id]['balance'] = $bal;
            $map[$st->id]['percent'] = $pct;
            $map[$st->id]['has_fee'] = $expected > 0.0 || ((float) ($l['total_due'] ?? 0) > 0.0);
        }

        return $map;
    }

    #[Computed]
    public function registerSections()
    {
        if (! $this->registerClassId) {
            return collect();
        }

        return \App\Models\Section::query()
            ->where('class_id', $this->registerClassId)
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function classRegisterData(): array
    {
        $category = trim($this->registerCategory) !== '' ? trim($this->registerCategory) : 'Tuition';
        $session = $this->registerSession ?: $this->defaultSession();
        $term = $this->registerTerm ? (int) $this->registerTerm : AcademicTerm::activeTermNumber();

        $query = Student::query()
            ->with(['schoolClass:id,name,level', 'section:id,name'])
            ->whereRaw('LOWER(status) = ?', ['active']);

        if ($this->registerClassId) {
            $query->where('class_id', $this->registerClassId);
            if ($this->registerSectionId) {
                $query->where('section_id', $this->registerSectionId);
            }
        }

        if (trim($this->registerSearch) !== '') {
            $query->matchingSearch($this->registerSearch)->orderBySearchRelevance($this->registerSearch);
        } else {
            $query->orderBy('class_id')->orderBy('last_name')->orderBy('first_name');
        }

        $students = $query->get();
        $ledgers = BillingService::getClassTermLedgers($students, $session, $term, $category);

        $allRows = [];
        $totalDue = 0.0;
        $totalArrears = 0.0;
        $totalPaid = 0.0;
        $totalBalance = 0.0;

        $counts = [
            'all'             => 0,
            'paid'            => 0,
            'partial'         => 0,
            'gte50'           => 0,
            'lt50'            => 0,
            'owing'           => 0,
            'no_fee'          => 0,
            'partial_balance' => 0.0,
            'owing_balance'   => 0.0,
        ];

        foreach ($students as $student) {
            $ledger = $ledgers[$student->id] ?? [
                'current_term_due'  => 0.0,
                'current_term_paid' => 0.0,
                'past_arrears'      => 0.0,
                'total_due'         => 0.0,
                'total_paid'        => 0.0,
                'total_balance'     => 0.0,
                'percent_paid'      => 0.0,
            ];
            $due = (float) ($ledger['current_term_due'] ?? 0);
            $arrears = (float) ($ledger['past_arrears'] ?? 0);
            $paid = (float) ($ledger['current_term_paid'] ?? 0);
            $balance = (float) ($ledger['total_balance'] ?? 0);
            $percent = (float) ($ledger['percent_paid'] ?? 0);

            $totalDue += $due;
            $totalArrears += $arrears;
            $totalPaid += $paid;
            $totalBalance += $balance;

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

            $counts['all']++;
            $counts[$status] = ($counts[$status] ?? 0) + 1;
            if ($status !== 'no_fee') {
                if ($percent >= 50.0) {
                    $counts['gte50']++;
                } else {
                    $counts['lt50']++;
                }
            }
            if ($status === 'partial') {
                $counts['partial_balance'] += $balance;
            } elseif ($status === 'owing') {
                $counts['owing_balance'] += $balance;
            }

            $allRows[] = [
                'student'        => $student,
                'due'            => $due,
                'arrears'        => $arrears,
                'total_expected' => $due + $arrears,
                'paid'           => $paid,
                'balance'        => $balance,
                'percent_paid'   => $percent,
                'status'         => $status,
            ];
        }

        $filteredRows = array_values(array_filter($allRows, function (array $row): bool {
            return match ($this->registerStatusFilter) {
                'paid'    => $row['status'] === 'paid',
                'partial' => $row['status'] === 'partial',
                'owing'   => $row['status'] === 'owing',
                'gte50'   => $row['status'] !== 'no_fee' && $row['percent_paid'] >= 50.0,
                'lt50'    => $row['status'] !== 'no_fee' && $row['percent_paid'] < 50.0,
                default   => true,
            };
        }));

        $totalExpected = $totalDue + $totalArrears;
        $rate = $totalExpected > 0 ? round((max(0.0, $totalExpected - $totalBalance) / $totalExpected) * 100, 1) : 0;

        return [
            'students'        => $filteredRows,
            'total_students'  => count($allRows),
            'shown_students'  => count($filteredRows),
            'counts'          => $counts,
            'total_due'       => $totalDue,
            'total_arrears'   => $totalArrears,
            'total_expected'  => $totalExpected,
            'total_paid'      => $totalPaid,
            'total_balance'   => $totalBalance,
            'collection_rate' => min(100, max(0, $rate)),
        ];
    }

    #[Computed]
    public function receiptTransaction(): ?Transaction
    {
        if (! $this->receiptTransactionId) {
            return null;
        }

        return Transaction::query()
            ->with(['student.schoolClass', 'student.section'])
            ->find($this->receiptTransactionId);
    }

    #[Computed]
    public function students()
    {
        $query = Student::query()
            ->with(['schoolClass', 'section', 'user'])
            ->whereRaw('LOWER(status) = ?', ['active'])
            ->orderBy('last_name');

        // Filter by selected class if specified; cap unscoped fallback list for 1,000+ student scale
        if ($this->selectedClassId) {
            $query->where('class_id', $this->selectedClassId);
        } else {
            $query->limit(300);
        }

        return $query->get();
    }

    #[Computed]
    public function filterStudents()
    {
        $query = Student::query()
            ->whereRaw('LOWER(status) = ?', ['active'])
            ->orderBy('last_name');

        if ($this->filterClassId) {
            $query->where('class_id', $this->filterClassId);
        } else {
            $query->limit(300);
        }

        return $query->get(['id', 'first_name', 'last_name', 'admission_number']);
    }

    #[Computed]
    public function selectedStudent(): ?Student
    {
        if (!$this->studentId) {
            return null;
        }

        return Student::query()->with(['schoolClass', 'section'])->find($this->studentId);
    }

    #[Computed]
    public function selectedStudentBalance(): ?array
    {
        if (!$this->studentId) {
            return null;
        }

        $student = $this->selectedStudent;
        if (!$student) {
            return null;
        }

        $category = trim($this->category) !== '' ? trim($this->category) : 'Tuition';
        $session = $this->session ?: $this->defaultSession();
        $term = $this->term ? (int) $this->term : null;

        $ledger = BillingService::getStudentTermLedger($student, $session, $term, $category);

        return [
            'due'               => $ledger['total_due'],
            'current_due'       => $ledger['current_term_due'],
            'current_paid'      => $ledger['current_term_paid'],
            'current_balance'   => $ledger['current_term_balance'],
            'past_arrears'      => $ledger['past_arrears'],
            'paid'              => $ledger['total_paid'],
            'balance'           => $ledger['total_balance'],
            'percent_paid'      => $ledger['percent_paid'] ?? 0.0,
            'has_arrears'       => $ledger['has_arrears'],
            'has_fee_structure' => $ledger['total_due'] > 0,
            'terms_breakdown'   => $ledger['terms_breakdown'],
        ];
    }

    #[Computed]
    public function transactions()
    {
        $query = Transaction::query()
            ->with('student:id,first_name,last_name,admission_number,class_id,tenant_id') // Only load needed fields
            ->orderByDesc('date')
            ->orderByDesc('id');

        if (!$this->includeVoided) {
            $query->where('is_void', false);
        }

        if (trim($this->filterSearch) !== '') {
            $s = trim($this->filterSearch);
            $query->where(function ($q) use ($s) {
                $q->where('receipt_number', 'like', "%{$s}%")
                  ->orWhere('payer_name', 'like', "%{$s}%")
                  ->orWhere('reference', 'like', "%{$s}%")
                  ->orWhere('notes', 'like', "%{$s}%")
                  ->orWhere('category', 'like', "%{$s}%")
                  ->orWhereHas('student', fn ($sq) => $sq->matchingSearch($s));
            });
        }

        if ($this->filterType) {
            $query->where('type', $this->filterType);
        }

        if ($this->filterCategory) {
            $q = trim($this->filterCategory);
            $query->where('category', 'like', "%{$q}%");
        }

        if ($this->filterStudentId) {
            $query->where('student_id', $this->filterStudentId);
        } elseif ($this->filterClassId) {
            // Filter by class if no specific student selected
            $query->whereHas('student', function($q) {
                $q->where('class_id', $this->filterClassId);
            });
        }

        if ($this->filterSession) {
            $query->where('session', $this->filterSession);
        }

        if ($this->filterTerm) {
            $query->where('term', $this->filterTerm);
        }

        if ($this->filterFrom) {
            $query->whereDate('date', '>=', $this->filterFrom);
        }

        if ($this->filterTo) {
            $query->whereDate('date', '<=', $this->filterTo);
        }

        if ($this->filterPaymentStatus !== 'all') {
            $targetSession = $this->filterSession ?: ($this->session ?: $this->defaultSession());
            $targetTerm = $this->filterTerm ? (int) $this->filterTerm : ($this->term ? (int) $this->term : AcademicTerm::activeTermNumber());
            $targetCat = trim($this->filterCategory) !== '' ? trim($this->filterCategory) : 'Tuition';

            $activeStudents = Student::query()
                ->whereRaw('LOWER(status) = ?', ['active'])
                ->when($this->filterClassId, fn ($q) => $q->where('class_id', $this->filterClassId))
                ->get(['id', 'class_id', 'tenant_id']);

            $ledgers = BillingService::getClassTermLedgers($activeStudents, $targetSession, $targetTerm, $targetCat);
            $matchingIds = [];
            foreach ($activeStudents as $st) {
                $l = $ledgers[$st->id] ?? null;
                if (! $l) {
                    continue;
                }
                $expected = (float) ($l['current_term_due'] ?? 0) + (float) ($l['past_arrears'] ?? 0);
                if ($expected <= 0.0 && (float) ($l['total_due'] ?? 0) <= 0.0) {
                    continue;
                }
                $bal = (float) ($l['total_balance'] ?? 0);
                $pct = $bal <= 0.0 ? 100.0 : (float) ($l['percent_paid'] ?? 0);
                $curPaid = (float) ($l['current_term_paid'] ?? 0);

                $match = match ($this->filterPaymentStatus) {
                    'paid'    => $bal <= 0.0,
                    'partial' => $bal > 0.0 && $curPaid > 0.0,
                    'gte50'   => $pct >= 50.0,
                    'lt50'    => $pct < 50.0,
                    default   => true,
                };
                if ($match) {
                    $matchingIds[] = $st->id;
                }
            }

            $query->where('type', 'Income')->whereIn('student_id', $matchingIds ?: [-1]);
        }

        return $query->paginate(25);
    }

    /**
     * Batch-computes term fee status (% paid + balance) for the 25 transactions shown on the current page.
     *
     * @return array<int, array{status: string, percent: float, balance: float, expected: float}>
     */
    #[Computed]
    public function transactionLedgersMap(): array
    {
        $pageItems = collect($this->transactions->items());
        $incomeTx = $pageItems->filter(fn ($t) => $t->type === 'Income' && $t->student && ! $t->is_void);
        if ($incomeTx->isEmpty()) {
            return [];
        }

        $defaultSess = $this->session ?: $this->defaultSession();
        $defaultTerm = $this->term ? (int) $this->term : AcademicTerm::activeTermNumber();

        $groups = $incomeTx->groupBy(function ($t) use ($defaultSess, $defaultTerm) {
            $sess = $t->session ?: $defaultSess;
            $trm = $t->term ? (int) $t->term : $defaultTerm;
            $cat = trim((string) ($t->category ?: 'Tuition'));
            return "{$sess}|{$trm}|{$cat}";
        });

        $map = [];
        foreach ($groups as $key => $txList) {
            [$sess, $trm, $cat] = explode('|', $key, 3);
            $students = $txList->pluck('student')->filter()->unique('id')->values();
            $ledgers = BillingService::getClassTermLedgers($students, $sess, (int) $trm, $cat);

            foreach ($txList as $t) {
                $l = $ledgers[$t->student_id] ?? null;
                if (! $l) {
                    continue;
                }
                $expected = (float) ($l['current_term_due'] ?? 0) + (float) ($l['past_arrears'] ?? 0);
                $bal = (float) ($l['total_balance'] ?? 0);
                $curPaid = (float) ($l['current_term_paid'] ?? 0);
                $pct = (float) ($l['percent_paid'] ?? 0);

                if ($expected <= 0.0 && (float) ($l['total_due'] ?? 0) <= 0.0) {
                    $status = 'no_fee';
                } elseif ($bal <= 0.0) {
                    $status = 'paid';
                    $pct = 100.0;
                } elseif ($curPaid > 0.0) {
                    $status = 'partial';
                } else {
                    $status = 'owing';
                    $pct = 0.0;
                }

                $map[$t->id] = [
                    'status'   => $status,
                    'percent'  => $pct,
                    'balance'  => $bal,
                    'expected' => $expected,
                    'paid'     => $curPaid,
                ];
            }
        }

        return $map;
    }

    #[Computed]
    public function allDebtors()
    {
        $category = trim($this->debtorsCategory) !== '' ? trim($this->debtorsCategory) : 'Tuition';
        $term = $this->debtorsTerm !== null && $this->debtorsTerm !== '' ? (int) $this->debtorsTerm : null;
        $session = $this->debtorsSession ?: null;
        $classId = $this->debtorsClassId ? (int) $this->debtorsClassId : null;
        $search = $this->debtorsSearch ?: null;

        return BillingService::getDebtors(
            category: $category,
            term: $term,
            session: $session,
            classId: $classId,
            search: $search
        );
    }

    #[Computed]
    public function debtorsCounts(): array
    {
        $rows = $this->allDebtors;
        $counts = [
            'all'             => $rows->count(),
            'partial'         => 0,
            'gte50'           => 0,
            'lt50'            => 0,
            'unpaid'          => 0,
            'partial_balance' => 0.0,
            'unpaid_balance'  => 0.0,
        ];

        foreach ($rows as $r) {
            $pct = (float) ($r['percent_paid'] ?? 0);
            $curPaid = (float) ($r['current_paid'] ?? 0);
            $bal = (float) ($r['balance'] ?? 0);

            if ($curPaid > 0.0) {
                $counts['partial']++;
                $counts['partial_balance'] += $bal;
            } else {
                $counts['unpaid']++;
                $counts['unpaid_balance'] += $bal;
            }

            if ($pct >= 50.0) {
                $counts['gte50']++;
            } else {
                $counts['lt50']++;
            }
        }

        return $counts;
    }

    #[Computed]
    public function debtors()
    {
        $rows = $this->allDebtors;

        return $rows->filter(function (array $row): bool {
            $pct = (float) ($row['percent_paid'] ?? 0);
            $curPaid = (float) ($row['current_paid'] ?? 0);

            return match ($this->debtorsStatusFilter) {
                'partial' => $curPaid > 0.0,
                'unpaid'  => $curPaid <= 0.0,
                'gte50'   => $pct >= 50.0,
                'lt50'    => $pct < 50.0,
                default   => true,
            };
        })->values();
    }

    #[Computed]
    public function hasFeeStructureForDebtors(): bool
    {
        $category = trim($this->debtorsCategory) !== '' ? trim($this->debtorsCategory) : 'Tuition';
        $session = $this->debtorsSession ?: null;

        return FeeStructure::query()
            ->where('category', $category)
            ->when($this->debtorsClassId, fn ($q) => $q->where('class_id', (int) $this->debtorsClassId))
            ->when($session, fn ($q) => $q->where(function ($sub) use ($session) {
                $sub->whereNull('session')->orWhere('session', $session);
            }))
            ->exists();
    }

    #[Computed]
    public function availableFeeCategories(): array
    {
        $dbCats = FeeStructure::query()
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->filter()
            ->values()
            ->toArray();

        $defaults = ['Tuition', 'Development Levy', 'Uniform', 'Books', 'Transport', 'Examination', 'Registration', 'PTA Levy', 'Graduation'];

        return array_values(array_unique(array_merge($defaults, $dbCats)));
    }

    private function normalizeCategoryName(string $raw, bool $matchFeeCategories = true): string
    {
        $clean = preg_replace('/\s+/', ' ', trim($raw)) ?? '';
        if ($clean === '') {
            return '';
        }

        if ($matchFeeCategories) {
            foreach ($this->availableFeeCategories as $known) {
                if (mb_strtolower($known) === mb_strtolower($clean)) {
                    return $known;
                }
            }
        }

        return $clean;
    }

    #[Computed]
    public function availableSessions(): array
    {
        $sessions = \App\Models\AcademicSession::query()
            ->orderByDesc('name')
            ->pluck('name')
            ->filter()
            ->values()
            ->toArray();

        if (empty($sessions)) {
            $sessions = [
                date('Y') . '/' . (date('Y') + 1),
                (date('Y') - 1) . '/' . date('Y'),
            ];
        }

        return $sessions;
    }

    public function termsForSession(?string $sessionName = null): array
    {
        return AcademicTerm::configuredTermsForSession($sessionName);
    }

    #[Computed]
    public function classes()
    {
        return \App\Models\SchoolClass::query()->orderBy('level')->orderBy('name')->get(['id', 'name', 'level']);
    }

    #[Computed]
    public function totalIncome()
    {
        return Transaction::query()
            ->where('is_void', false)
            ->where('type', 'Income')
            ->sum('amount_paid');
    }

    #[Computed]
    public function totalExpenses()
    {
        return Transaction::query()
            ->where('is_void', false)
            ->where('type', 'Expense')
            ->sum('amount_paid');
    }

    #[Computed]
    public function netBalance()
    {
        return $this->totalIncome - $this->totalExpenses;
    }

    #[Computed]
    public function feeStructures()
    {
        $query = FeeStructure::query()
            ->with('schoolClass:id,name,level')
            ->orderByDesc('id');

        if ($this->feeFilterClassId) {
            $query->where('class_id', $this->feeFilterClassId);
        }

        $category = trim($this->feeFilterCategory);
        if ($category !== '') {
            $query->where('category', 'like', "%{$category}%");
        }

        if ($this->feeFilterTerm) {
            $query->where('term', $this->feeFilterTerm);
        }

        $session = trim((string) ($this->feeFilterSession ?? ''));
        if ($session !== '') {
            $query->where('session', $session);
        }

        return $query->get();
    }

    public function startEditFee(int $feeId): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('fees.manage'), 403);

        $fee = FeeStructure::query()->findOrFail($feeId);

        $this->editingFeeId = $fee->id;
        $this->feeClassId = $fee->class_id;
        $this->feeCategory = (string) $fee->category;
        $this->feeTerm = $fee->term;
        $this->feeSession = $fee->session;
        $this->feeAmountDue = (string) $fee->amount_due;
    }

    public function cancelEditFee(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('fees.manage'), 403);

        $this->editingFeeId = null;
        $this->feeClassId = null;
        $this->bulkFeeClassIds = [];
        $this->feeCategory = 'Tuition';
        $this->feeTerm = null;
        $this->feeSession = $this->defaultSession();
        $this->feeAmountDue = '';
    }

    public function saveFeeStructure(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('fees.manage'), 403);

        $tenantId = app()->bound('currentTenant') ? (app('currentTenant')->id ?? null) : null;
        $classRule = Rule::exists('classes', 'id');
        if ($tenantId) {
            $classRule = $classRule->where('tenant_id', $tenantId);
        }

        $targetClassIds = [];
        if ($this->editingFeeId) {
            $data = $this->validate([
                'feeClassId' => ['required', 'integer', $classRule],
                'feeCategory' => ['required', 'string', 'max:255'],
                'feeTerm' => ['nullable', 'integer', 'between:1,3'],
                'feeSession' => ['nullable', 'string', 'max:9'],
                'feeAmountDue' => ['required', 'numeric', 'gt:0'],
            ], [
                'feeClassId.required' => 'Please select a class.',
                'feeCategory.required' => 'Please enter a fee category.',
                'feeAmountDue.required' => 'Please enter the amount due.',
                'feeAmountDue.gt' => 'Amount must be greater than zero.',
            ]);
            $targetClassIds = [(int) $data['feeClassId']];
        } else {
            $selectedBulk = array_values(array_unique(array_filter(array_map('intval', $this->bulkFeeClassIds))));
            if (!empty($selectedBulk)) {
                $targetClassIds = $selectedBulk;
            } elseif ($this->feeClassId) {
                $targetClassIds = [(int) $this->feeClassId];
            }

            $data = $this->validate([
                'feeCategory' => ['required', 'string', 'max:255'],
                'feeTerm' => ['nullable', 'integer', 'between:1,3'],
                'feeSession' => ['nullable', 'string', 'max:9'],
                'feeAmountDue' => ['required', 'numeric', 'gt:0'],
            ], [
                'feeCategory.required' => 'Please enter a fee category.',
                'feeAmountDue.required' => 'Please enter the amount due.',
                'feeAmountDue.gt' => 'Amount must be greater than zero.',
            ]);

            if (empty($targetClassIds)) {
                $this->addError('feeClassId', 'Please select at least one class (single dropdown or bulk checkboxes).');
                return;
            }
        }

        try {
            $normalizedFeeCat = $this->normalizeCategoryName((string) $data['feeCategory'], true);
            if ($this->editingFeeId) {
                $fee = FeeStructure::query()->findOrFail($this->editingFeeId);
                $fee->update([
                    'class_id' => $targetClassIds[0],
                    'category' => $normalizedFeeCat,
                    'term' => $data['feeTerm'] ? (int) $data['feeTerm'] : null,
                    'session' => $data['feeSession'] ? trim((string) $data['feeSession']) : null,
                    'amount_due' => $data['feeAmountDue'],
                ]);

                Audit::log('fees.structure_updated', $fee, [
                    'class_id' => $fee->class_id,
                    'category' => $fee->category,
                    'term' => $fee->term,
                    'session' => $fee->session,
                    'amount_due' => (string) $fee->amount_due,
                ]);
            } else {
                foreach ($targetClassIds as $cid) {
                    $fee = FeeStructure::query()->updateOrCreate(
                        [
                            'class_id' => $cid,
                            'category' => $normalizedFeeCat,
                            'term' => $data['feeTerm'] ? (int) $data['feeTerm'] : null,
                            'session' => $data['feeSession'] ? trim((string) $data['feeSession']) : null,
                        ],
                        [
                            'amount_due' => $data['feeAmountDue'],
                        ]
                    );

                    Audit::log('fees.structure_saved', $fee, [
                        'class_id' => $fee->class_id,
                        'category' => $fee->category,
                        'term' => $fee->term,
                        'session' => $fee->session,
                        'amount_due' => (string) $fee->amount_due,
                    ]);
                }
            }

            $countSaved = count($targetClassIds);
            $this->clearBursarDashboardCache();
            $this->cancelEditFee();
            $this->dispatch('$refresh');

            $msg = $countSaved > 1
                ? "Fee structure saved for {$countSaved} classes!"
                : 'Fee structure saved successfully!';
            $this->dispatch('alert', message: $msg, type: 'success');
        } catch (\Exception $e) {
            $this->dispatch('alert', message: 'Failed to save fee structure. Please try again.', type: 'error');
        }
    }

    #[Computed]
    public function discountSearchResults()
    {
        $term = trim($this->discountStudentSearch);
        if (mb_strlen($term) < 1) {
            return collect();
        }
        if ($this->discountStudentId) {
            $sel = Student::find($this->discountStudentId);
            if ($sel && $term === $sel->billingSearchLabel()) {
                return collect();
            }
        }
        return Student::query()
            ->with(['schoolClass', 'section'])
            ->whereRaw('LOWER(status) = ?', ['active'])
            ->matchingSearch($term)
            ->orderBySearchRelevance($term)
            ->limit(15)
            ->get();
    }

    public function selectDiscountStudent(int $id): void
    {
        $st = Student::find($id);
        if ($st) {
            $this->discountStudentId = $st->id;
            $this->discountStudentSearch = $st->full_name . ' (' . ($st->admission_number ?? 'No Adm #') . ')';
        }
    }

    #[Computed]
    public function feeDiscounts()
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('student_fee_discounts')) {
            return collect();
        }
        return StudentFeeDiscount::query()
            ->with(['student.schoolClass'])
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get();
    }

    public function saveDiscount(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('fees.manage'), 403);

        $maxVal = $this->discountType === 'percent' ? 100 : 10000000;
        $data = $this->validate([
            'discountStudentId' => ['required', 'integer', 'exists:students,id'],
            'discountCategory'  => ['required', 'string', 'max:100'],
            'discountSession'   => ['nullable', 'string', 'max:20'],
            'discountTerm'      => ['nullable', 'integer', 'between:1,3'],
            'discountType'      => ['required', Rule::in(['percent', 'fixed'])],
            'discountValue'     => ['required', 'numeric', 'gt:0', "lte:{$maxVal}"],
            'discountReason'    => ['required', 'string', 'max:255'],
        ], [
            'discountStudentId.required' => 'Please select a student.',
            'discountValue.lte' => $this->discountType === 'percent' ? 'Percentage cannot exceed 100%.' : 'Discount value is too large.',
            'discountReason.required' => 'Please enter a reason (e.g. Staff Child, Full Scholarship, Sibling Discount).',
        ]);

        $discount = StudentFeeDiscount::create([
            'student_id'     => (int) $data['discountStudentId'],
            'category'       => $this->normalizeCategoryName((string) $data['discountCategory'], true),
            'session'        => $data['discountSession'] ?: null,
            'term'           => $data['discountTerm'] ? (int) $data['discountTerm'] : null,
            'discount_type'  => $data['discountType'],
            'discount_value' => $data['discountValue'],
            'reason'         => trim((string) $data['discountReason']),
            'is_active'      => true,
            'created_by'     => $user->id,
        ]);

        Audit::log('fees.discount_created', $discount, [
            'student_id' => $discount->student_id,
            'type'       => $discount->discount_type,
            'value'      => (string) $discount->discount_value,
            'reason'     => $discount->reason,
        ]);

        $this->reset(['discountStudentId', 'discountStudentSearch', 'discountValue', 'discountReason']);
        $this->clearBursarDashboardCache();
        $this->dispatch('$refresh');
        $this->dispatch('alert', message: 'Student discount / scholarship saved!', type: 'success');
    }

    public function toggleDiscount(int $id): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('fees.manage'), 403);

        $discount = StudentFeeDiscount::findOrFail($id);
        $discount->update(['is_active' => ! $discount->is_active]);
        $this->clearBursarDashboardCache();
        $this->dispatch('$refresh');
        $this->dispatch('alert', message: $discount->is_active ? 'Discount re-activated.' : 'Discount paused.', type: 'info');
    }

    public function deleteFeeStructure(int $feeId): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('fees.manage'), 403);

        $fee = FeeStructure::query()->findOrFail($feeId);
        $fee->delete();

        Audit::log('fees.structure_deleted', $fee, [
            'class_id' => $fee->class_id,
            'category' => $fee->category,
            'term' => $fee->term,
            'session' => $fee->session,
        ]);

        $this->clearBursarDashboardCache();
        $this->dispatch('$refresh');
        $this->dispatch('alert', message: 'Fee structure deleted.', type: 'success');
    }

    public function selectStudent(int $id): void
    {
        $this->studentId = $id;
        $student = Student::with(['schoolClass', 'section'])->find($id);
        if ($student) {
            $this->selectedClassId = $student->class_id;
            $this->studentSearch = $student->full_name . ' (' . ($student->admission_number ?? 'No Adm #') . ')';

            // Auto prefill balance if available
            $info = $this->selectedStudentBalance;
            if ($info && $info['balance'] > 0) {
                $auto = (string) round((float) $info['balance'], 2);
                $this->amountPaid = $auto;
                $this->lastAutoFilledAmount = $auto;
            }
        }
    }

    public function clearSelectedStudent(): void
    {
        $this->studentId = null;
        $this->selectedClassId = null;
        $this->studentSearch = '';
        $this->amountPaid = '';
        $this->lastAutoFilledAmount = null;
    }

    public function quickCollect(int $studentId, ?float $amount = null, ?string $category = null): void
    {
        $this->tab = 'transactions';
        $this->type = 'Income';
        if ($category) {
            $this->category = $category;
        }
        $this->selectStudent($studentId);
        if ($amount !== null && $amount > 0) {
            $this->amountPaid = (string) $amount;
        }
    }

    public function closeReceiptModal(): void
    {
        $this->showReceiptModal = false;
        $this->receiptTransactionId = null;
    }

    public function saveTransaction(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('billing.transactions'), 403);

        try {
            if ($this->type === 'Income') {
                $this->category = $this->normalizeCategoryName($this->category, true);
                $this->session = trim((string) ($this->session ?: $this->defaultSession()));
            }

            $data = $this->validate([
                'studentId' => [
                    Rule::requiredIf(fn() => $this->type === 'Income'),
                    'nullable',
                    'integer',
                    Rule::exists('students', 'id')->when($user?->tenant_id, fn($q) => $q->where('tenant_id', $user->tenant_id)),
                ],
                'type' => ['required', Rule::in(['Income', 'Expense'])],
                'category' => ['required', 'string', 'max:255'],
                'term' => ['nullable', 'integer', 'between:1,3'],
                'session' => [
                    Rule::requiredIf(fn() => $this->type === 'Income'),
                    'nullable',
                    'string',
                    'regex:/^\d{4}\/\d{4}$/',
                ],
                'paymentMethod' => ['nullable', Rule::in(['Cash', 'Transfer', 'POS'])],
                'amountPaid' => ['required', 'numeric', 'min:0.01'],
                'date' => ['required', 'date'],
                'reference' => ['nullable', 'string', 'max:100'],
                'payerName' => ['nullable', 'string', 'max:255'],
                'notes' => ['nullable', 'string', 'max:500'],
            ], [
                'studentId.required' => 'Please select a student for income transactions.',
                'studentId.exists' => 'The selected student does not exist.',
                'session.required' => 'Please select an academic session.',
                'session.regex' => 'Academic session must be in YYYY/YYYY format (e.g. 2026/2027).',
                'amountPaid.required' => 'Please enter the amount paid.',
                'amountPaid.min' => 'Amount must be greater than zero.',
                'date.required' => 'Please select a transaction date.',
            ]);

            // Overpayment guard: warn cashier before saving an Income payment larger than outstanding balance
            if ($data['type'] === 'Income' && ! $this->confirmOverpayment) {
                $balanceInfo = $this->selectedStudentBalance;
                if ($balanceInfo && !empty($balanceInfo['has_fee_structure'])) {
                    $outstanding = (float) ($balanceInfo['balance'] ?? 0);
                    $entered = (float) $data['amountPaid'];
                    if ($entered > ($outstanding + 0.01)) {
                        $excess = $entered - $outstanding;
                        $currency = config('academyhub.currency_symbol', '₦');
                        $this->confirmOverpayment = true;
                        $this->overpaymentWarning = "Overpayment check: {$currency}" . number_format($entered, 2)
                            . " exceeds the student's outstanding balance ({$currency}" . number_format($outstanding, 2)
                            . ") by {$currency}" . number_format($excess, 2)
                            . ". Click the submit button again to confirm if this is an intentional advance/credit payment.";
                        return;
                    }
                }
            }

            $normalizedCat = $this->normalizeCategoryName((string) $data['category'], $data['type'] === 'Income');

            $transaction = Transaction::query()->create([
                'tenant_id' => $user?->tenant_id,
                'student_id' => $data['type'] === 'Income' ? $data['studentId'] : null,
                'type' => $data['type'],
                'category' => $normalizedCat,
                'term' => $data['type'] === 'Income' ? ($data['term'] ? (int) $data['term'] : null) : null,
                'session' => $data['type'] === 'Income' ? $data['session'] : null,
                'payment_method' => $data['paymentMethod'] ?: 'Cash',
                'amount_paid' => $data['amountPaid'],
                'reference' => !empty($this->reference) ? trim($this->reference) : null,
                'payer_name' => $data['type'] === 'Income' && !empty($this->payerName) ? trim($this->payerName) : null,
                'notes' => !empty($this->notes) ? trim($this->notes) : null,
                'date' => Carbon::parse($data['date'])->toDateString(),
            ]);

            if ($transaction->type === 'Income' && $transaction->student_id) {
                try {
                    $snap = BillingService::getStudentTermLedger(
                        (int) $transaction->student_id,
                        $transaction->session ?: null,
                        $transaction->term ? (int) $transaction->term : null,
                        $transaction->category ?: 'Tuition'
                    );
                    $transaction->updateQuietly([
                        'total_due_snapshot'  => $snap['total_due'] ?? 0,
                        'total_paid_snapshot' => $snap['total_paid'] ?? (float) $transaction->amount_paid,
                        'balance_after'       => $snap['total_balance'] ?? 0,
                    ]);
                } catch (\Throwable $snapErr) {
                    Log::warning('Receipt balance snapshot skipped: ' . $snapErr->getMessage());
                }
            }

            Audit::log('billing.transaction_created', $transaction, [
                'type' => $transaction->type,
                'student_id' => $transaction->student_id,
                'category' => $transaction->category,
                'term' => $transaction->term,
                'session' => $transaction->session,
                'amount_paid' => (string) $transaction->amount_paid,
                'payment_method' => $transaction->payment_method,
                'reference' => $transaction->reference,
                'payer_name' => $transaction->payer_name,
            ]);

            if ($transaction->type === 'Income') {
                $this->receiptTransactionId = $transaction->id;
                $this->showReceiptModal = true;
            }

            $this->reset(['studentId', 'selectedClassId', 'studentSearch', 'amountPaid', 'lastAutoFilledAmount', 'reference', 'payerName', 'notes', 'confirmOverpayment', 'overpaymentWarning']);
            $this->clearBursarDashboardCache();

            // Force refresh of computed properties
            $this->dispatch('$refresh');

            $this->dispatch('alert', message: 'Transaction saved successfully!', type: 'success');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Billing saveTransaction error: ' . $e->getMessage());
            $this->dispatch('alert', message: 'Failed to save transaction: ' . $e->getMessage(), type: 'error');
        }
    }

    public function setPaymentMethod(string $method): void
    {
        if (in_array($method, ['Cash', 'Transfer', 'POS'], true)) {
            $this->paymentMethod = $method;
        }
    }

    public function setCategory(string $category): void
    {
        $wasEmptyOrAuto = trim($this->amountPaid) === '' || $this->amountPaid === $this->lastAutoFilledAmount;
        $this->category = $this->normalizeCategoryName($category, $this->type === 'Income');
        $this->confirmOverpayment = false;
        $this->overpaymentWarning = '';
        unset($this->selectedStudentBalance);

        if ($wasEmptyOrAuto) {
            $info = $this->selectedStudentBalance;
            if ($info && ($info['balance'] ?? 0) > 0) {
                $auto = (string) round((float) $info['balance'], 2);
                $this->amountPaid = $auto;
                $this->lastAutoFilledAmount = $auto;
            } elseif ($info && ($info['balance'] ?? 0) <= 0 && !empty($info['has_fee_structure'])) {
                $this->amountPaid = '';
                $this->lastAutoFilledAmount = null;
            }
        }
    }

    public function jumpToSetClassFee(int $classId): void
    {
        $user = auth()->user();
        if (! $user || ! $user->hasPermission('fees.manage')) {
            return;
        }
        $this->tab = 'fees';
        $this->editingFeeId = null;
        $this->bulkFeeClassIds = [];
        $this->feeClassId = $classId;
        $this->feeCategory = $this->normalizeCategoryName($this->category ?: 'Tuition', true);
        $this->feeSession = $this->session ?: $this->defaultSession();
        $this->feeTerm = $this->term ? (int) $this->term : AcademicTerm::activeTermNumber();
    }

    public function setFeeCategory(string $category): void
    {
        $this->feeCategory = $category;
    }

    #[Computed]
    public function selectedStudentAllCategoriesSummary(): array
    {
        $student = $this->selectedStudent;
        if (! $student || ! $student->class_id) {
            return [];
        }

        $session = $this->session ?: $this->defaultSession();
        $term = $this->term ? (int) $this->term : AcademicTerm::activeTermNumber();

        $cats = FeeStructure::query()
            ->where('class_id', $student->class_id)
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->filter()
            ->values()
            ->all();

        if (count($cats) <= 1) {
            return [];
        }

        $items = [];
        $sumDue = 0.0;
        $sumPaid = 0.0;
        $sumBal = 0.0;

        foreach ($cats as $cat) {
            $ledger = BillingService::getStudentTermLedger($student, $session, $term, $cat);
            $due = (float) ($ledger['total_due'] ?? 0);
            $paid = (float) ($ledger['total_paid'] ?? 0);
            $bal = (float) ($ledger['total_balance'] ?? 0);
            if ($due <= 0.0 && $paid <= 0.0) {
                continue;
            }
            $sumDue += $due;
            $sumPaid += $paid;
            $sumBal += $bal;
            $items[] = [
                'category' => $cat,
                'due'      => $due,
                'paid'     => $paid,
                'balance'  => $bal,
                'percent'  => (float) ($ledger['percent_paid'] ?? 0),
            ];
        }

        if (count($items) <= 1) {
            return [];
        }

        return [
            'items'         => $items,
            'total_due'     => $sumDue,
            'total_paid'    => $sumPaid,
            'total_balance' => $sumBal,
        ];
    }

    public function applyStudentBalance(): void
    {
        $info = $this->selectedStudentBalance;
        if ($info && $info['balance'] > 0) {
            $this->amountPaid = (string) round((float) $info['balance'], 2);
            $this->confirmOverpayment = false;
            $this->overpaymentWarning = '';
        }
    }

    public function setPercentageAmount(float $percent): void
    {
        $info = $this->selectedStudentBalance;
        if (! $info) {
            return;
        }
        $base = (float) ($info['current_due'] ?? 0) > 0
            ? (float) $info['current_due']
            : (float) ($info['due'] ?? 0);

        if ($base > 0) {
            $this->amountPaid = (string) round($base * ($percent / 100.0), 2);
            $this->confirmOverpayment = false;
            $this->overpaymentWarning = '';
        }
    }

    #[Computed]
    public function classesMissingFees()
    {
        $cat = $this->normalizeCategoryName($this->feeCategory ?: 'Tuition', true) ?: 'Tuition';
        $sess = $this->feeSession ?: $this->defaultSession();
        $trm = $this->feeTerm ? (int) $this->feeTerm : AcademicTerm::activeTermNumber();

        return $this->classes->filter(function ($cls) use ($cat, $trm, $sess) {
            return BillingService::resolveFeeAmount((int) $cls->id, $cat, $trm, $sess) <= 0.0;
        })->values();
    }

    /**
     * Classes that resolve > 0 only via an earlier term's fallback rather than an explicit row for the selected term.
     */
    #[Computed]
    public function classesUsingFallbackFees()
    {
        $cat = $this->normalizeCategoryName($this->feeCategory ?: 'Tuition', true) ?: 'Tuition';
        $sess = $this->feeSession ?: $this->defaultSession();
        $trm = $this->feeTerm ? (int) $this->feeTerm : AcademicTerm::activeTermNumber();
        if ($trm <= 1) {
            return collect();
        }

        $directClassIds = FeeStructure::query()
            ->where('category', $cat)
            ->where(function ($q) use ($sess, $trm) {
                $q->where(fn ($sub) => $sub->where('session', $sess)->where('term', $trm))
                  ->orWhere(fn ($sub) => $sub->where('session', $sess)->whereNull('term'))
                  ->orWhere(fn ($sub) => $sub->whereNull('session')->where(fn ($t) => $t->where('term', $trm)->orWhereNull('term')));
            })
            ->pluck('class_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->all();

        return $this->classes->filter(function ($cls) use ($cat, $trm, $sess, $directClassIds) {
            $cid = (int) $cls->id;
            if (in_array($cid, $directClassIds, true)) {
                return false;
            }
            return BillingService::resolveFeeAmount($cid, $cat, $trm, $sess) > 0.0;
        })->values();
    }

    public function prefillMissingClassFee(int $classId): void
    {
        $this->editingFeeId = null;
        $this->bulkFeeClassIds = [];
        $this->feeClassId = $classId;
    }

    public function addQuickAmount(float $amount): void
    {
        $current = (float) ($this->amountPaid ?: 0);
        $newAmount = $current + $amount;
        $this->amountPaid = (string) $newAmount;
    }

    public function setQuickAmount(float $amount): void
    {
        $this->amountPaid = (string) $amount;
    }

    public function clearAmount(): void
    {
        $this->amountPaid = '';
    }

    public function startVoid(int $transactionId): void
    {
        $this->cancelEditTransaction();
        $this->cancelDeleteTransaction();
        $this->voidingTransactionId = $transactionId;
        $this->voidReason = '';
    }

    public function cancelVoid(): void
    {
        $this->voidingTransactionId = null;
        $this->voidReason = '';
    }

    #[Computed]
    public function editStudentResults()
    {
        $term = trim($this->editStudentSearch);
        if (mb_strlen($term) < 1) {
            return collect();
        }

        if ($this->editStudentId) {
            $sel = Student::find($this->editStudentId);
            if ($sel && $term === $sel->billingSearchLabel()) {
                return collect();
            }
        }

        return Student::query()
            ->with(['schoolClass', 'section'])
            ->whereRaw('LOWER(status) = ?', ['active'])
            ->matchingSearch($term)
            ->orderBySearchRelevance($term)
            ->limit(15)
            ->get();
    }

    public function selectEditStudent(int $id): void
    {
        $student = Student::with(['schoolClass', 'section'])->find($id);
        if ($student) {
            $this->editStudentId = $student->id;
            $this->editStudentSearch = $student->full_name . ' (' . ($student->admission_number ?? 'No Adm #') . ')';
        }
    }

    public function startEditTransaction(int $transactionId): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('billing.transactions'), 403);

        $this->cancelVoid();
        $this->cancelDeleteTransaction();

        $transaction = Transaction::query()->with('student')->findOrFail($transactionId);

        $this->editingTransactionId = $transaction->id;
        $this->editType = (string) ($transaction->type ?: 'Income');
        $this->editStudentId = $transaction->student_id ? (int) $transaction->student_id : null;
        $this->editStudentSearch = $transaction->student
            ? ($transaction->student->full_name . ' (' . ($transaction->student->admission_number ?? 'No Adm #') . ')')
            : '';
        $this->editCategory = (string) ($transaction->category ?: '');
        $this->editSession = $transaction->session ?: $this->defaultSession();
        $this->editTerm = $transaction->term ? (int) $transaction->term : null;
        $this->editPaymentMethod = (string) ($transaction->payment_method ?: 'Cash');
        $this->editAmountPaid = (string) $transaction->amount_paid;
        $this->editReference = (string) ($transaction->reference ?? '');
        $this->editPayerName = (string) ($transaction->payer_name ?? '');
        $this->editNotes = (string) ($transaction->notes ?? '');
        $this->editDate = $transaction->date ? $transaction->date->format('Y-m-d') : now()->toDateString();
    }

    public function cancelEditTransaction(): void
    {
        $this->editingTransactionId = null;
        $this->editStudentId = null;
        $this->editStudentSearch = '';
        $this->resetValidation([
            'editStudentId',
            'editCategory',
            'editSession',
            'editTerm',
            'editPaymentMethod',
            'editAmountPaid',
            'editReference',
            'editPayerName',
            'editNotes',
            'editDate',
        ]);
    }

    public function saveEditTransaction(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('billing.transactions'), 403);

        if (! $this->editingTransactionId) {
            return;
        }

        if ($this->editTerm === '' || $this->editTerm === 0) {
            $this->editTerm = null;
        }

        $transaction = Transaction::query()->findOrFail($this->editingTransactionId);

        $data = $this->validate([
            'editStudentId'     => [
                Rule::requiredIf(fn () => $transaction->type === 'Income'),
                'nullable',
                'integer',
                Rule::exists('students', 'id')->when($user?->tenant_id, fn ($q) => $q->where('tenant_id', $user->tenant_id)),
            ],
            'editCategory'      => ['required', 'string', 'max:255'],
            'editSession'       => ['nullable', 'string', 'max:25'],
            'editTerm'          => ['nullable', 'integer', 'between:1,3'],
            'editPaymentMethod' => ['required', 'string', 'max:50'],
            'editAmountPaid'    => ['required', 'numeric', 'min:0.01'],
            'editReference'     => ['nullable', 'string', 'max:100'],
            'editPayerName'     => ['nullable', 'string', 'max:150'],
            'editNotes'         => ['nullable', 'string', 'max:500'],
            'editDate'          => ['required', 'date'],
        ], [
            'editStudentId.required'  => 'Please select a student for this payment.',
            'editCategory.required'   => 'Category is required.',
            'editAmountPaid.required' => 'Amount is required.',
            'editAmountPaid.min'      => 'Amount must be greater than zero.',
            'editDate.required'       => 'Date is required.',
        ]);

        $before = [
            'student_id'     => $transaction->student_id,
            'category'       => $transaction->category,
            'session'        => $transaction->session,
            'term'           => $transaction->term,
            'payment_method' => $transaction->payment_method,
            'amount_paid'    => (string) $transaction->amount_paid,
            'date'           => $transaction->date?->format('Y-m-d'),
            'reference'      => $transaction->reference,
            'payer_name'     => $transaction->payer_name,
        ];

        $normalizedEditCat = $this->normalizeCategoryName((string) $data['editCategory'], $transaction->type === 'Income');

        $transaction->update([
            'student_id'     => $transaction->type === 'Income' ? (int) $data['editStudentId'] : null,
            'category'       => $normalizedEditCat,
            'session'        => $transaction->type === 'Income' ? (trim((string) ($data['editSession'] ?? '')) ?: null) : null,
            'term'           => $transaction->type === 'Income' ? ($data['editTerm'] ? (int) $data['editTerm'] : null) : null,
            'payment_method' => trim((string) $data['editPaymentMethod']),
            'amount_paid'    => (float) $data['editAmountPaid'],
            'reference'      => trim((string) ($data['editReference'] ?? '')) ?: null,
            'payer_name'     => trim((string) ($data['editPayerName'] ?? '')) ?: null,
            'notes'          => trim((string) ($data['editNotes'] ?? '')) ?: null,
            'date'           => $data['editDate'],
        ]);

        if ($transaction->type === 'Income' && $transaction->student_id) {
            try {
                $snap = BillingService::getStudentTermLedger(
                    (int) $transaction->student_id,
                    $transaction->session ?: null,
                    $transaction->term ? (int) $transaction->term : null,
                    $transaction->category ?: 'Tuition'
                );
                $transaction->updateQuietly([
                    'total_due_snapshot'  => $snap['total_due'] ?? 0,
                    'total_paid_snapshot' => $snap['total_paid'] ?? (float) $transaction->amount_paid,
                    'balance_after'       => $snap['total_balance'] ?? 0,
                ]);
            } catch (\Throwable $snapErr) {
                Log::warning('Receipt balance snapshot update skipped: ' . $snapErr->getMessage());
            }
        }

        Audit::log('billing.transaction_updated', $transaction, [
            'before' => $before,
            'after'  => [
                'student_id'     => $transaction->student_id,
                'category'       => $transaction->category,
                'session'        => $transaction->session,
                'term'           => $transaction->term,
                'payment_method' => $transaction->payment_method,
                'amount_paid'    => (string) $transaction->amount_paid,
                'date'           => $transaction->date?->format('Y-m-d'),
                'reference'      => $transaction->reference,
                'payer_name'     => $transaction->payer_name,
            ],
        ]);

        $this->clearBursarDashboardCache();
        $this->cancelEditTransaction();
        $this->dispatch('$refresh');
        $this->dispatch('alert', message: 'Payment updated successfully!', type: 'success');
    }

    public function startDeleteTransaction(int $transactionId): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->hasPermission('billing.transactions') || $user->hasPermission('billing.void')), 403);

        $this->cancelVoid();
        $this->cancelEditTransaction();
        $this->deletingTransactionId = $transactionId;
    }

    public function cancelDeleteTransaction(): void
    {
        $this->deletingTransactionId = null;
    }

    public function confirmDeleteTransaction(int $transactionId): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->hasPermission('billing.transactions') || $user->hasPermission('billing.void')), 403);
        abort_unless((int) $this->deletingTransactionId === (int) $transactionId, 422);

        $transaction = Transaction::query()->findOrFail($transactionId);

        Audit::log('billing.transaction_deleted', $transaction, [
            'receipt_number' => $transaction->receipt_number,
            'student_id'     => $transaction->student_id,
            'type'           => $transaction->type,
            'category'       => $transaction->category,
            'session'        => $transaction->session,
            'term'           => $transaction->term,
            'amount_paid'    => (string) $transaction->amount_paid,
            'date'           => $transaction->date?->format('Y-m-d'),
        ]);

        $transaction->delete();

        $this->clearBursarDashboardCache();
        $this->cancelDeleteTransaction();
        $this->dispatch('$refresh');
        $this->dispatch('alert', message: 'Payment deleted permanently.', type: 'warning');
    }

    public function confirmVoid(int $transactionId): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('billing.void'), 403);
        abort_unless((int) $this->voidingTransactionId === (int) $transactionId, 422);

        $data = $this->validate([
            'voidReason' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'voidReason.required' => 'A reason is required to void an official transaction.',
            'voidReason.min' => 'Please enter at least 3 characters explaining why this transaction is being voided.',
        ]);

        $transaction = Transaction::query()->findOrFail($transactionId);
        if ($transaction->is_void) {
            return;
        }

        $transaction->update([
            'is_void' => true,
            'void_reason' => trim((string) $data['voidReason']),
            'voided_at' => now(),
            'voided_by' => auth()->id(),
        ]);

        Audit::log('billing.transaction_voided', $transaction, [
            'reason' => $transaction->void_reason,
        ]);

        $this->clearBursarDashboardCache();
        $this->cancelVoid();

        // Force refresh of computed properties
        $this->dispatch('$refresh');

        $this->dispatch('alert', message: 'Transaction voided.', type: 'warning');
    }

    private function clearBursarDashboardCache(): void
    {
        $tenantId = auth()->user()?->tenant_id ?? (app()->bound('currentTenant') ? app('currentTenant')->id : null);
        if ($tenantId) {
            Cache::forget('tenant_' . $tenantId . '_bursar_dashboard_finance');
        }
    }

    private function defaultSession(): string
    {
        $active = AcademicSession::activeName();
        if ($active) {
            return $active;
        }

        $year = (int) now()->format('Y');
        $next = $year + 1;

        return "{$year}/{$next}";
    }

    #[Computed]
    public function pluginBills()
    {
        $tenant = auth()->user()?->tenant ?? (app()->bound('currentTenant') ? app('currentTenant') : null);
        if (!$tenant) {
            return collect();
        }
        return \App\Models\TenantPluginBill::query()
            ->with('marketplaceComponent')
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('id')
            ->get();
    }

    public function payPluginBill(int $billId)
    {
        $user = auth()->user();
        abort_unless($user && in_array($user->role, ['admin', 'proprietor'], true), 403);

        $tenant = $user?->tenant ?? (app()->bound('currentTenant') ? app('currentTenant') : null);
        abort_unless($tenant, 404);

        $bill = \App\Models\TenantPluginBill::where('tenant_id', $tenant->id)->findOrFail($billId);

        if ($bill->status === 'paid') {
            $this->dispatch('alert', message: 'This bill is already paid.', type: 'info');
            return;
        }

        $amountInKobo = (int) round($bill->total_due * 100);
        $email = $user->email ?: ($tenant->contact_email ?: 'admin@school.com');
        $reference = 'BILL_' . $bill->id . '_' . uniqid() . '_' . time();

        $secretKey = config('services.paystack.secret_key');

        $response = Http::withToken($secretKey)
            ->withOptions(['verify' => false])
            ->post('https://api.paystack.co/transaction/initialize', [
                'email' => $email,
                'amount' => $amountInKobo,
                'reference' => $reference,
                'callback_url' => route('paystack.callback'),
                'metadata' => [
                    'payment_type' => 'billing',
                    'bill_id' => $bill->id,
                    'tenant_id' => $tenant->id,
                ]
            ]);

        if (!$response->successful() || !$response->json('status')) {
            Log::error("Paystack Bill Payment initialization failed", [
                'response' => $response->json()
            ]);
            $msg = $response->json('message') ?? 'Unable to connect to Paystack gateway.';
            $this->errorMessage = 'Payment initialization failed: ' . $msg;
            $this->dispatch('alert', message: $this->errorMessage, type: 'error');
            return;
        }

        $authorizationUrl = $response->json('data.authorization_url');
        return redirect()->away($authorizationUrl);
    }

    public function verifyPluginBillPayment(string $reference): void
    {
        $user = auth()->user();
        abort_unless($user && in_array($user->role, ['admin', 'proprietor'], true), 403);

        $response = \Illuminate\Support\Facades\Http::withToken(config('services.paystack.secret_key'))
            ->withOptions(['verify' => false])
            ->timeout(10)
            ->get("https://api.paystack.co/transaction/verify/{$reference}");

        if ($response->successful() && $response->json('data.status') === 'success') {
            if (preg_match('/^BILL_(\d+)_/', $reference, $matches)) {
                $billId = (int) $matches[1];
                $tenant = $user->tenant;
                abort_unless($tenant, 404);

                $bill = \App\Models\TenantPluginBill::where('tenant_id', $tenant->id)->findOrFail($billId);
                
                $paidKobo = (int) $response->json('data.amount');
                $expectedKobo = (int) round($bill->total_due * 100);

                if ($paidKobo < $expectedKobo) {
                    $this->dispatch('alert', message: 'Paid amount does not match the bill amount due.', type: 'error');
                    return;
                }

                if ($bill->status !== 'paid') {
                    $bill->update([
                        'status' => 'paid',
                        'paid_at' => now(),
                    ]);

                    Audit::log('billing.plugin_bill_paid', $bill, [
                        'bill_id' => $bill->id,
                        'amount' => (string) $bill->total_due,
                    ]);
                }

                $this->dispatch('alert', message: 'Payment successful! Plugin bill marked as paid.', type: 'success');
            } else {
                $this->dispatch('alert', message: 'Invalid payment reference format.', type: 'error');
            }
        } else {
            $this->dispatch('alert', message: 'Payment verification failed. Please try again.', type: 'error');
        }
    }

    public function render()
    {
        $user = auth()->user();
        abort_unless($user && ($user->hasPermission('billing.transactions') || $user->hasPermission('fees.manage') || $user->hasPermission('billing.view')), 403);

        return view('livewire.billing.index');
    }
}
