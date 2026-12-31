<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StaffSalaryProfile extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'user_id',
        'base_salary',
        'allowances',
        'allowance_note',
        'deductions',
        'deduction_note',
        'pay_frequency',
        'bank_name',
        'account_number',
        'account_name',
        'effective_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'tenant_id'      => 'integer',
        'user_id'        => 'integer',
        'base_salary'    => 'decimal:2',
        'allowances'     => 'decimal:2',
        'deductions'     => 'decimal:2',
        'effective_date' => 'date',
    ];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(StaffSalaryAdjustment::class, 'profile_id')->latest();
    }

    public function getEstimatedNetPayAttribute(): float
    {
        return max(0.0, round((float) $this->base_salary + (float) $this->allowances - (float) $this->deductions, 2));
    }
}
