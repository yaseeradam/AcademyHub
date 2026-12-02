<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentFeeDiscount extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'student_id',
        'category',
        'session',
        'term',
        'discount_type',
        'discount_value',
        'reason',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'tenant_id'      => 'integer',
        'student_id'     => 'integer',
        'term'           => 'integer',
        'discount_value' => 'decimal:2',
        'is_active'      => 'boolean',
        'created_by'     => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Compute the discount amount to subtract from a term's base fee due.
     */
    public function computeDiscountAmount(float $baseDue): float
    {
        if ($baseDue <= 0.0 || ! $this->is_active) {
            return 0.0;
        }

        $val = (float) $this->discount_value;
        if ($val <= 0.0) {
            return 0.0;
        }

        if ($this->discount_type === 'percent') {
            $pct = min(100.0, max(0.0, $val));
            return round($baseDue * ($pct / 100.0), 2);
        }

        return min($baseDue, round($val, 2));
    }
}
