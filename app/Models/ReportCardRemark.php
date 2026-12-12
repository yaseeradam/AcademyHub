<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportCardRemark extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'student_id',
        'class_id',
        'term',
        'session',
        'teacher_remark',
        'principal_remark',
        'updated_by',
    ];

    protected $casts = [
        'tenant_id'  => 'integer',
        'student_id' => 'integer',
        'class_id'   => 'integer',
        'term'       => 'integer',
        'updated_by' => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
