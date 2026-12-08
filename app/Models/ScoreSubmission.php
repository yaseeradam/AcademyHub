<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScoreSubmission extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'teacher_id',
        'class_id',
        'section_id',
        'subject_id',
        'term',
        'session',
        'status',
        'submitted_at',
        'reviewed_at',
        'reviewed_by',
        'note',
    ];

    protected $casts = [
        'tenant_id' => 'integer',
        'teacher_id' => 'integer',
        'class_id' => 'integer',
        'section_id' => 'integer',
        'subject_id' => 'integer',
        'term' => 'integer',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'reviewed_by' => 'integer',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Subject IDs whose score submissions have been approved by an admin for a given class/term/session.
     *
     * @return array<int, int>
     */
    public static function approvedSubjectIdsForClass(int $classId, int $term, string $session, ?int $sectionId = null): array
    {
        return static::query()
            ->where('class_id', $classId)
            ->where('term', $term)
            ->where('session', $session)
            ->where('status', 'approved')
            ->when(
                $sectionId !== null,
                fn ($q) => $q->where(fn ($sub) => $sub->where('section_id', $sectionId)->orWhereNull('section_id')),
                fn ($q) => $q->whereNull('section_id')
            )
            ->pluck('subject_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
