<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffSalaryAdjustment extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'user_id',
        'profile_id',
        'old_base_salary',
        'new_base_salary',
        'old_allowances',
        'new_allowances',
        'old_deductions',
        'new_deductions',
        'reason',
        'effective_date',
        'changed_by',
    ];

    protected $casts = [
        'tenant_id'       => 'integer',
        'user_id'         => 'integer',
        'profile_id'      => 'integer',
        'old_base_salary' => 'decimal:2',
        'new_base_salary' => 'decimal:2',
        'old_allowances'  => 'decimal:2',
        'new_allowances'  => 'decimal:2',
        'old_deductions'  => 'decimal:2',
        'new_deductions'  => 'decimal:2',
        'effective_date'  => 'date',
        'changed_by'      => 'integer',
    ];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
