<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryPayment extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'user_id',
        'pay_month',
        'payslip_number',
        'base_salary',
        'allowances',
        'bonus',
        'deductions',
        'attendance_deduction',
        'net_pay',
        'amount_paid',
        'balance',
        'status',
        'payment_method',
        'payment_date',
        'reference',
        'notes',
        'paid_by',
        'is_void',
        'void_reason',
        'voided_at',
    ];

    protected $casts = [
        'tenant_id'            => 'integer',
        'user_id'              => 'integer',
        'base_salary'          => 'decimal:2',
        'allowances'           => 'decimal:2',
        'bonus'                => 'decimal:2',
        'deductions'           => 'decimal:2',
        'attendance_deduction' => 'decimal:2',
        'net_pay'              => 'decimal:2',
        'amount_paid'          => 'decimal:2',
        'balance'              => 'decimal:2',
        'payment_date'         => 'date',
        'paid_by'              => 'integer',
        'is_void'              => 'boolean',
        'voided_at'            => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $payment) {
            $gross = (float) $payment->base_salary + (float) $payment->allowances + (float) $payment->bonus;
            $totalDed = (float) $payment->deductions + (float) $payment->attendance_deduction;
            $net = max(0.0, round($gross - $totalDed, 2));
            $paid = max(0.0, round((float) $payment->amount_paid, 2));
            $balance = max(0.0, round($net - $paid, 2));

            $payment->net_pay = $net;
            $payment->balance = $balance;

            if ($payment->is_void) {
                $payment->status = 'void';
            } elseif ($payment->status !== 'on_hold') {
                if ($paid <= 0.0) {
                    $payment->status = 'draft';
                } elseif ($balance <= 0.01) {
                    $payment->status = 'paid';
                } else {
                    $payment->status = 'part_paid';
                }
            }
        });
    }

    public static function generatePayslipNumber(string $payMonth, ?int $tenantId = null): string
    {
        $slug = str_replace('-', '', $payMonth);
        $prefix = "PAY-{$slug}-";

        $existingNumbers = self::withoutGlobalScopes()
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('pay_month', $payMonth)
            ->whereNotNull('payslip_number')
            ->lockForUpdate()
            ->pluck('payslip_number');

        $maxSuffix = 0;
        foreach ($existingNumbers as $num) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', (string) $num, $m)) {
                $val = (int) $m[1];
                if ($val > $maxSuffix) {
                    $maxSuffix = $val;
                }
            }
        }

        return sprintf('%s%04d', $prefix, $maxSuffix + 1);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function getPayMonthLabelAttribute(): string
    {
        try {
            return \Carbon\Carbon::createFromFormat('Y-m', $this->pay_month)->format('F Y');
        } catch (\Throwable) {
            return (string) $this->pay_month;
        }
    }
}
