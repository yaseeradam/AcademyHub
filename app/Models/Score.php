<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Score extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'student_id',
        'subject_id',
        'class_id',
        'term',
        'session',
        'ca1',
        'ca2',
        'exam',
        'total',
        'grade',
        'position',
    ];

    protected $casts = [
        'tenant_id' => 'integer',
        'student_id' => 'integer',
        'subject_id' => 'integer',
        'class_id' => 'integer',
        'term' => 'integer',
        'session' => 'string',
        'ca1' => 'integer',
        'ca2' => 'integer',
        'exam' => 'integer',
        'total' => 'integer',
        'position' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $score) {
            $score->total = (int) $score->ca1 + (int) $score->ca2 + (int) $score->exam;

            if ($score->session) {
                $score->session = trim((string) $score->session);
            }

            $maxTotal =
                max(0, (int) config('academyhub.results_ca1_max', 20))
                + max(0, (int) config('academyhub.results_ca2_max', 20))
                + max(0, (int) config('academyhub.results_exam_max', 60));

            $score->grade = self::gradeForTotal($score->total, $maxTotal);
        });
    }

    public static function gradeForTotal(int $total, int $maxTotal = 100): string
    {
        if ($maxTotal <= 0) {
            $maxTotal = 100;
        }

        $percent = (int) round(($total / $maxTotal) * 100);

        return match (true) {
            $percent >= 70 => 'A',
            $percent >= 60 => 'B',
            $percent >= 50 => 'C',
            $percent >= 45 => 'D',
            $percent >= 40 => 'E',
            default => 'F',
        };
    }

    public static function recalculatePositions(int $classId, int $subjectId, int $term, string $session): void
    {
        $query = self::query()
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->where('term', $term)
            ->where('session', $session);

        if (self::isActiveOrFutureTerm($term, $session)) {
            $query->whereIn('student_id', function ($sub) use ($classId) {
                $sub->select('id')->from('students')->where('class_id', $classId);
            });
        }

        $scores = $query->orderByDesc('total')->get();

        if ($scores->isEmpty()) {
            return;
        }

        $rank = 0;
        $prevTotal = null;
        $count = 0;

        foreach ($scores as $s) {
            $count++;
            if ($prevTotal === null || $s->total < $prevTotal) {
                $rank = $count;
                $prevTotal = $s->total;
            }
            if ($s->position !== $rank) {
                self::whereKey($s->id)->update(['position' => $rank]);
            }
        }
    }

    /**
     * Whether (term, session) represents the school's current active term or a future term
     * within the active session.
     */
    public static function isActiveOrFutureTerm(int $term, string $session): bool
    {
        $session = trim($session);
        if ($session === '') {
            return false;
        }

        $activeSession = AcademicTerm::activeSessionName() ?? AcademicSession::activeName();
        if (! $activeSession || trim($activeSession) !== $session) {
            return false;
        }

        $activeTerm = AcademicTerm::activeTermNumber();

        return $term >= $activeTerm;
    }

    /**
     * Resolve the authoritative class_id for a student in a given (term, session).
     *
     * - For the active term/session (or future term in the active session), always returns the
     *   student's current registered class_id so mid-term class transfers immediately display
     *   the destination class subjects and ignore stale scores from the previous class.
     * - For historical terms/sessions, preserves the class in which the student actually
     *   completed that term (preferring classes with recorded exam scores, then latest entries).
     */
    public static function effectiveClassIdForStudent(Student $student, int $term, string $session): int
    {
        $currentClassId = (int) $student->class_id;
        $session = trim($session);

        if ($session === '' || self::isActiveOrFutureTerm($term, $session)) {
            return $currentClassId;
        }

        $classRows = self::query()
            ->where('student_id', $student->id)
            ->where('term', $term)
            ->where('session', $session)
            ->selectRaw('class_id, MAX(CASE WHEN exam > 0 THEN 1 ELSE 0 END) as has_exam, MAX(id) as max_id')
            ->groupBy('class_id')
            ->get();

        if ($classRows->isEmpty()) {
            return $currentClassId;
        }

        if ($classRows->count() === 1) {
            return (int) ($classRows->first()->class_id ?: $currentClassId);
        }

        $best = $classRows->sort(function ($a, $b) use ($currentClassId) {
            if ((int) $a->has_exam !== (int) $b->has_exam) {
                return (int) $b->has_exam <=> (int) $a->has_exam;
            }
            if ((int) $a->max_id !== (int) $b->max_id) {
                return (int) $b->max_id <=> (int) $a->max_id;
            }

            return ((int) $b->class_id === $currentClassId) <=> ((int) $a->class_id === $currentClassId);
        })->first();

        return (int) ($best->class_id ?: $currentClassId);
    }

    /**
     * Resolve the authoritative class_id for a student across an entire academic session
     * (used by multi-term Academic Dossiers / Report Booklets).
     */
    public static function effectiveClassIdForSession(Student $student, string $session): int
    {
        $currentClassId = (int) $student->class_id;
        $session = trim($session);

        $activeSession = AcademicTerm::activeSessionName() ?? AcademicSession::activeName();
        if ($session === '' || ($activeSession && trim($activeSession) === $session)) {
            return $currentClassId;
        }

        $classRows = self::query()
            ->where('student_id', $student->id)
            ->where('session', $session)
            ->selectRaw('class_id, MAX(term) as max_term, MAX(CASE WHEN exam > 0 THEN 1 ELSE 0 END) as has_exam, MAX(id) as max_id')
            ->groupBy('class_id')
            ->get();

        if ($classRows->isEmpty()) {
            return $currentClassId;
        }

        if ($classRows->count() === 1) {
            return (int) ($classRows->first()->class_id ?: $currentClassId);
        }

        $best = $classRows->sort(function ($a, $b) use ($currentClassId) {
            if ((int) $a->max_term !== (int) $b->max_term) {
                return (int) $b->max_term <=> (int) $a->max_term;
            }
            if ((int) $a->has_exam !== (int) $b->has_exam) {
                return (int) $b->has_exam <=> (int) $a->has_exam;
            }
            if ((int) $a->max_id !== (int) $b->max_id) {
                return (int) $b->max_id <=> (int) $a->max_id;
            }

            return ((int) $b->class_id === $currentClassId) <=> ((int) $a->class_id === $currentClassId);
        })->first();

        return (int) ($best->class_id ?: $currentClassId);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }
}
