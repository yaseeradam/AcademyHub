<?php

namespace App\Livewire\Results;

use App\Support\Audit;
use App\Models\AcademicSession;
use App\Models\InAppNotification;
use App\Models\ResultPublication;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Score;
use App\Models\ScoreSubmission;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAllocation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Score Entry')]
class Entry extends Component
{
    public $classId = null;
    public $sectionId = null;
    public $subjectId = null;
    public $term = null;
    public string $session = '';
    public ?int $rejectingId = null;
    public string $rejectNote = '';
    
    /**
     * @var array<int, string> Track validation errors for specific student fields
     */
    public array $validationErrors = [];

    /**
     * @var array<int, array{ca1:int|null, ca2:int|null, exam:int|null}>
     */
    public array $scores = [];

    public string $activeTab = 'scores';
    public array $bulkPsychomotorScores = [];
    public array $psychomotorTraits = [
        'Handwriting', 'Verbal Fluency', 'Games / Sports', 'Craft / Drawing',
        'Musical Skills', 'Punctuality', 'Neatness', 'Politeness / Courtesy',
        'Honesty', 'Self-Control', 'Attentiveness', 'Relationship with Others'
    ];

    public bool $showPsychomotorModal = false;
    public ?int $selectedStudentId = null;
    public string $selectedStudentName = '';
    public array $psychomotorScores = [];

    /**
     * @return array{ca1:int, ca2:int, exam:int}
     */
    public function maxMarks(): array
    {
        return [
            'ca1' => max(0, (int) config('academyhub.results_ca1_max', 20)),
            'ca2' => max(0, (int) config('academyhub.results_ca2_max', 20)),
            'exam' => max(0, (int) config('academyhub.results_exam_max', 60)),
        ];
    }

    public function psychomotorProfile(): array
    {
        return \App\Support\PsychomotorService::getTraitsForClass($this->classId);
    }

    /**
     * @return array<string, string> Map of slugified trait keys to display/DB names
     */
    public function traitMap(): array
    {
        return $this->psychomotorProfile()['trait_map'];
    }

    public function traitDefault(string $label): string
    {
        $scale = $this->psychomotorProfile()['scale'] ?? null;
        return \App\Support\PsychomotorService::defaultRating($scale);
    }

    public function mount(): void
    {
        $this->session = $this->session ?: $this->defaultSession();

        $user = auth()->user();
        $defaultClassId = (int) request('class', 0);
        $defaultSectionId = (int) request('section', 0);
        $defaultSubjectId = (int) request('subject', 0);
        $defaultTerm = (int) request('term', 0);
        $defaultSession = trim((string) request('session', ''));

        if ($user?->role === 'teacher' && $defaultClassId > 0) {
            $allowedClass = SubjectAllocation::query()
                ->where('teacher_id', $user->id)
                ->where('class_id', $defaultClassId)
                ->exists();

            if (! $allowedClass) {
                $defaultClassId = 0;
                $defaultSubjectId = 0;
                $defaultSectionId = 0;
            }
        }

        if ($user?->role === 'teacher' && $defaultClassId > 0 && $defaultSubjectId > 0) {
            $allowedSubject = SubjectAllocation::query()
                ->where('teacher_id', $user->id)
                ->where('class_id', $defaultClassId)
                ->where('subject_id', $defaultSubjectId)
                ->exists();

            if (! $allowedSubject) {
                $defaultSubjectId = 0;
            }
        }

        if ($defaultClassId > 0) {
            $this->classId = $defaultClassId;
        }

        if ($defaultSectionId > 0) {
            $this->sectionId = $defaultSectionId;
        }

        // For teachers with a single assigned arm in this class, auto-select that arm
        if ($user?->role === 'teacher' && $this->classId) {
            $allocations = SubjectAllocation::query()
                ->where('teacher_id', $user->id)
                ->where('class_id', $this->classId)
                ->when($defaultSubjectId > 0, fn($q) => $q->where('subject_id', $defaultSubjectId))
                ->get();

            $hasEntireClass = $allocations->contains(fn($a) => is_null($a->section_id));
            if (! $hasEntireClass && $allocations->isNotEmpty()) {
                $allowedSectionIds = $allocations->pluck('section_id')->filter()->unique()->values();
                if ($allowedSectionIds->count() === 1) {
                    $this->sectionId = (int) $allowedSectionIds->first();
                } elseif ($this->sectionId && ! $allowedSectionIds->contains($this->sectionId)) {
                    $this->sectionId = (int) $allowedSectionIds->first();
                }
            }
        }

        if ($defaultSubjectId > 0) {
            $this->subjectId = $defaultSubjectId;
        }

        if ($defaultTerm >= 1 && $defaultTerm <= 3) {
            $this->term = $defaultTerm;
        } else {
            $this->term = $this->term ?: \App\Models\AcademicTerm::activeTermNumber();
        }

        if ($defaultSession !== '') {
            $this->session = $defaultSession;
        }

        $availTerms = array_keys($this->availableTerms());
        if (!in_array((int) $this->term, $availTerms, true) && !empty($availTerms)) {
            $this->term = (int) reset($availTerms);
        }

        if ($this->classId && $this->subjectId) {
            $this->loadExistingScores();
        }
    }

    public function __get($property)
    {
        if ($property === 'academicSessions') {
            return $this->academicSessions();
        }
        if ($property === 'availableTerms') {
            return $this->availableTerms();
        }

        return parent::__get($property);
    }

    #[Computed]
    public function academicSessions()
    {
        return AcademicSession::listSessions();
    }

    #[Computed]
    public function availableTerms(): array
    {
        return \App\Models\AcademicTerm::availableTermsForSession($this->session);
    }

    #[Computed]
    public function classes()
    {
        $user = auth()->user();

        if ($user?->role !== 'teacher') {
            return SchoolClass::query()->orderBy('level')->get();
        }

        return SchoolClass::query()
            ->whereIn('id', SubjectAllocation::query()->where('teacher_id', $user->id)->pluck('class_id'))
            ->orderBy('level')
            ->get();
    }

    #[Computed]
    public function subjects()
    {
        if (! $this->classId) {
            return collect();
        }

        $user = auth()->user();

        if ($user?->role !== 'teacher') {
            // Non-teachers see subjects for the selected class (fallback to all if class has none assigned)
            $classSubjects = \App\Models\SchoolClass::allSubjectsForClass($this->classId);
            return $classSubjects->isNotEmpty()
                ? $classSubjects
                : Subject::query()->orderBy('name')->get();
        }

        $ids = SubjectAllocation::query()
            ->where('class_id', $this->classId)
            ->where('teacher_id', $user->id)
            ->when($this->sectionId, function ($q) {
                $q->where(fn($sub) => $sub->where('section_id', $this->sectionId)->orWhereNull('section_id'));
            })
            ->pluck('subject_id')
            ->unique();

        return Subject::query()->whereIn('id', $ids)->orderBy('name')->get();
    }

    #[Computed]
    public function sections()
    {
        if (! $this->classId) {
            return collect();
        }

        $query = \App\Models\Section::query()
            ->where('class_id', $this->classId)
            ->orderBy('name');

        $user = auth()->user();
        if ($user?->role === 'teacher') {
            $allocQuery = SubjectAllocation::query()
                ->where('teacher_id', $user->id)
                ->where('class_id', $this->classId);

            if ($this->subjectId) {
                $allocQuery->where('subject_id', $this->subjectId);
            }

            $allocations = $allocQuery->get();
            if ($allocations->isNotEmpty()) {
                $hasEntireClass = $allocations->contains(fn($a) => is_null($a->section_id));
                if (! $hasEntireClass) {
                    $sectionIds = $allocations->pluck('section_id')->filter()->unique()->values()->all();
                    $query->whereIn('id', $sectionIds);
                }
            }
        }

        return $query->get();
    }

    #[Computed]
    public function students()
    {
        if (! $this->classId) {
            return collect();
        }

        $user = auth()->user();
        $query = Student::query()
            ->with(['schoolClass', 'section', 'user'])
            ->where('class_id', $this->classId)
            ->whereIn('status', ['Active', 'active']);

        if ($user?->role === 'teacher') {
            $allocQuery = SubjectAllocation::query()
                ->where('teacher_id', $user->id)
                ->where('class_id', $this->classId);

            if ($this->subjectId) {
                $allocQuery->where('subject_id', $this->subjectId);
            }

            $allocations = $allocQuery->get();

            if ($allocations->isEmpty()) {
                return collect();
            }

            $hasEntireClass = $allocations->contains(fn($a) => is_null($a->section_id));
            if (! $hasEntireClass) {
                $allowedSectionIds = $allocations->pluck('section_id')->filter()->unique()->values()->all();
                if ($this->sectionId && in_array((int) $this->sectionId, $allowedSectionIds, true)) {
                    $query->where('section_id', (int) $this->sectionId);
                } else {
                    $query->whereIn('section_id', $allowedSectionIds);
                }
            } elseif ($this->sectionId) {
                $query->where('section_id', (int) $this->sectionId);
            }
        } elseif ($this->sectionId) {
            $query->where('section_id', (int) $this->sectionId);
        }

        return $query->orderBy('last_name')->orderBy('first_name')->get();
    }

    /**
     * Resolve the section IDs targeted by the current selection.
     * Returns [sectionId] when a specific arm is selected, all class section IDs
     * when "All Arms" is selected on a sectioned class, or [null] if the class has no arms.
     *
     * @return array<int, int|null>
     */
    protected function targetSectionIds(): array
    {
        if (! $this->classId) {
            return [];
        }

        if ($this->sectionId) {
            return [(int) $this->sectionId];
        }

        $sections = Section::where('class_id', (int) $this->classId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return ! empty($sections) ? $sections : [null];
    }

    #[Computed]
    public function currentPublication(): ?ResultPublication
    {
        if (! $this->classId || ! $this->session || ! $this->term) {
            return null;
        }

        $query = ResultPublication::query()
            ->where('class_id', (int) $this->classId)
            ->where('term', (int) $this->term)
            ->where('session', (string) $this->session);

        if ($this->sectionId) {
            $query->where('section_id', (int) $this->sectionId);
        } else {
            $query->whereNull('section_id');
        }

        return $query->first();
    }

    protected function checkAllTargetSectionsPublished(?string $componentField = null): bool
    {
        if (! $this->classId || ! $this->session || ! $this->term) {
            return false;
        }

        $targetSectionIds = $this->targetSectionIds();
        if (empty($targetSectionIds)) {
            return false;
        }

        // Single class-wide (no sections) scope
        if ($targetSectionIds === [null]) {
            $pub = $this->currentPublication();
            if (! $pub) {
                return false;
            }
            return $componentField
                ? ($pub->published_at !== null || $pub->{$componentField} !== null)
                : ($pub->published_at !== null);
        }

        $pubs = ResultPublication::query()
            ->where('class_id', (int) $this->classId)
            ->whereIn('section_id', $targetSectionIds)
            ->where('term', (int) $this->term)
            ->where('session', (string) $this->session)
            ->get()
            ->keyBy('section_id');

        foreach ($targetSectionIds as $secId) {
            $pub = $pubs->get($secId);
            if (! $pub) {
                return false;
            }
            $isSet = $componentField
                ? ($pub->published_at !== null || $pub->{$componentField} !== null)
                : ($pub->published_at !== null);
            if (! $isSet) {
                return false;
            }
        }

        return true;
    }

    #[Computed]
    public function isPublished(): bool
    {
        return $this->checkAllTargetSectionsPublished(null);
    }

    #[Computed]
    public function isCa1Published(): bool
    {
        return $this->checkAllTargetSectionsPublished('ca1_published_at');
    }

    #[Computed]
    public function isCa2Published(): bool
    {
        return $this->checkAllTargetSectionsPublished('ca2_published_at');
    }

    #[Computed]
    public function isExamPublished(): bool
    {
        return $this->checkAllTargetSectionsPublished('exam_published_at');
    }

    #[Computed]
    public function submission()
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }

        if (! $this->classId || ! $this->subjectId || ! $this->session || ! $this->term) {
            return null;
        }

        $query = ScoreSubmission::query()
            ->with(['teacher:id,name', 'approver:id,name', 'section:id,name'])
            ->where('class_id', $this->classId)
            ->where('subject_id', $this->subjectId)
            ->where('term', (int) $this->term)
            ->where('session', (string) $this->session);

        if ($this->sectionId) {
            $query->where(function ($q) {
                $q->where('section_id', $this->sectionId)
                  ->orWhereNull('section_id');
            });
        } else {
            // When viewing All Arms / Entire Class: only match whole-class submission
            $query->whereNull('section_id');
        }

        if ($user->role === 'teacher') {
            $query->where('teacher_id', $user->id);
        }

        return $query->latest('submitted_at')->first();
    }

    #[Computed]
    public function sectionSubmissions()
    {
        if (! $this->classId || ! $this->subjectId || ! $this->session || ! $this->term) {
            return collect();
        }

        return ScoreSubmission::query()
            ->with(['teacher:id,name', 'approver:id,name', 'section:id,name'])
            ->where('class_id', $this->classId)
            ->where('subject_id', $this->subjectId)
            ->where('term', (int) $this->term)
            ->where('session', (string) $this->session)
            ->whereNotNull('section_id')
            ->get()
            ->keyBy('section_id');
    }

    public function openPsychomotor(int $studentId, string $studentName): void
    {
        $user = auth()->user();
        if ($user?->role === 'teacher') {
            $allocations = SubjectAllocation::query()
                ->where('teacher_id', $user->id)
                ->where('class_id', $this->classId)
                ->get();
            $hasEntireClass = $allocations->contains(fn($a) => is_null($a->section_id));
            if (! $hasEntireClass && $allocations->isNotEmpty()) {
                $allowedSectionIds = $allocations->pluck('section_id')->filter()->unique()->values()->all();
                $studentSectionId = Student::whereKey($studentId)->value('section_id');
                abort_unless(in_array($studentSectionId, $allowedSectionIds, true), 403);
            }
        }

        $this->selectedStudentId = $studentId;
        $this->selectedStudentName = $studentName;
        
        $existing = \App\Models\PsychomotorScore::where('student_id', $studentId)
            ->where('class_id', $this->classId)
            ->where('term', $this->term)
            ->where('session', $this->session)
            ->first();

        $traits = $existing?->traits ?? [];
        $this->psychomotorScores = [];

        foreach ($this->traitMap() as $slug => $label) {
            $this->psychomotorScores[$slug] = $traits[$label] ?? $traits[$slug] ?? $this->traitDefault($label);
        }

        $this->showPsychomotorModal = true;
    }

    public function savePsychomotor(): void
    {
        if (! $this->selectedStudentId || ! $this->classId || ! $this->term || ! $this->session) {
            return;
        }

        if ($this->isPublished()) {
            $this->dispatch('alert', message: 'Results are published and locked.', type: 'error');
            return;
        }

        $user = auth()->user();
        if ($user?->role === 'teacher') {
            $allocations = SubjectAllocation::query()
                ->where('teacher_id', $user->id)
                ->where('class_id', $this->classId)
                ->get();
            $hasEntireClass = $allocations->contains(fn($a) => is_null($a->section_id));
            if (! $hasEntireClass && $allocations->isNotEmpty()) {
                $allowedSectionIds = $allocations->pluck('section_id')->filter()->unique()->values()->all();
                $studentSectionId = Student::whereKey($this->selectedStudentId)->value('section_id');
                abort_unless(in_array($studentSectionId, $allowedSectionIds, true), 403);
            }
        }

        $dbTraits = [];
        foreach ($this->traitMap() as $slug => $label) {
            $dbTraits[$label] = $this->psychomotorScores[$slug] ?? $this->traitDefault($label);
        }

        \App\Models\PsychomotorScore::updateOrCreate(
            [
                'student_id' => $this->selectedStudentId,
                'class_id' => $this->classId,
                'term' => $this->term,
                'session' => $this->session,
            ],
            [
                'traits' => $dbTraits,
            ]
        );

        $this->showPsychomotorModal = false;
        $this->dispatch('alert', message: 'Psychomotor scores saved successfully!', type: 'success');
    }

    public function closePsychomotor(): void
    {
        $this->showPsychomotorModal = false;
    }

    public function setAllTraitsForSelected(string $value): void
    {
        foreach ($this->traitMap() as $slug => $label) {
            $this->psychomotorScores[$slug] = $value;
        }
        $this->dispatch('alert', message: "All traits set to {$value} for this student!", type: 'info');
    }

    public function setAllBulkTraits(string $value): void
    {
        foreach ($this->students as $student) {
            foreach ($this->traitMap() as $slug => $label) {
                $this->bulkPsychomotorScores[$student->id][$slug] = $value;
            }
        }
        $this->dispatch('alert', message: "Set all traits for all students to {$value}!", type: 'info');
    }

    public function applyTraitToAll(string $slug, string $value): void
    {
        foreach ($this->students as $student) {
            $this->bulkPsychomotorScores[$student->id][$slug] = $value;
        }
        $label = $this->traitMap()[$slug] ?? $slug;
        $this->dispatch('alert', message: "Set {$label} to {$value} for all students!", type: 'info');
    }

    #[Computed]
    public function submissions()
    {
        $user = auth()->user();
        if (! $user || ! $user->hasPermission('results.review')) {
            return collect();
        }

        return ScoreSubmission::query()
            ->with([
                'teacher:id,name',
                'schoolClass:id,name',
                'subject:id,name',
                'section:id,name',
            ])
            ->orderByRaw("CASE status WHEN 'submitted' THEN 0 WHEN 'rejected' THEN 1 WHEN 'approved' THEN 2 ELSE 3 END")
            ->orderByDesc('submitted_at')
            ->limit(30)
            ->get();
    }

    public function updatedClassId($value): void
    {
        $this->classId = $value !== '' && $value !== null ? (int) $value : null;
        $this->subjectId = null;
        $this->sectionId = null;
        $this->scores = [];
        $this->validationErrors = [];

        $user = auth()->user();
        if ($user?->role === 'teacher' && $this->classId) {
            $allocations = SubjectAllocation::query()
                ->where('teacher_id', $user->id)
                ->where('class_id', $this->classId)
                ->get();
            $hasEntireClass = $allocations->contains(fn($a) => is_null($a->section_id));
            if (! $hasEntireClass && $allocations->isNotEmpty()) {
                $allowedSectionIds = $allocations->pluck('section_id')->filter()->unique()->values();
                if ($allowedSectionIds->count() === 1) {
                    $this->sectionId = (int) $allowedSectionIds->first();
                }
            }
        }

        // Bust Livewire 3 computed property cache
        unset($this->classes, $this->subjects, $this->sections, $this->students, $this->submission, $this->submissions, $this->sectionSubmissions);
        $this->clearPublicationCache();
    }

    public function updatedSectionId($value): void
    {
        $this->sectionId = $value !== '' && $value !== null ? (int) $value : null;
        $this->validationErrors = [];

        $user = auth()->user();
        if ($user?->role === 'teacher' && $this->classId && $this->subjectId) {
            $valid = SubjectAllocation::query()
                ->where('teacher_id', $user->id)
                ->where('class_id', $this->classId)
                ->where('subject_id', $this->subjectId)
                ->when($this->sectionId, fn($q) => $q->where(fn($sub) => $sub->where('section_id', $this->sectionId)->orWhereNull('section_id')))
                ->exists();
            if (! $valid) {
                $this->subjectId = null;
            }
        }

        unset($this->subjects, $this->students, $this->submission, $this->sectionSubmissions);
        $this->clearPublicationCache();
        $this->loadExistingScores();
    }

    public function updatedSubjectId($value): void
    {
        $this->subjectId = $value !== '' && $value !== null ? (int) $value : null;
        $this->validationErrors = [];
        // Bust Livewire 3 computed property cache before loading scores
        unset($this->sections, $this->students, $this->submission, $this->submissions, $this->sectionSubmissions);
        $this->clearPublicationCache();
        $this->loadExistingScores();
    }

    public function updatedTerm($value = null): void
    {
        if ($value !== '' && $value !== null) {
            $this->term = (int) $value;
        }
        $availTerms = array_keys($this->availableTerms());
        if (!in_array((int) $this->term, $availTerms, true) && !empty($availTerms)) {
            $this->term = (int) reset($availTerms);
        }
        $this->validationErrors = [];
        $this->loadExistingScores();
        unset($this->submission, $this->submissions);
        $this->clearPublicationCache();
    }

    public function updatedSession(): void
    {
        $availTerms = array_keys($this->availableTerms());
        if (!in_array((int) $this->term, $availTerms, true) && !empty($availTerms)) {
            $this->term = (int) reset($availTerms);
        }
        $this->validationErrors = [];
        $this->loadExistingScores();
        unset($this->submission, $this->submissions);
        $this->clearPublicationCache();
    }

    public function setTab(string $tab): void
    {
        try {
            $this->activeTab = $tab;
            $this->loadExistingScores();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('ScoreEntry::setTab failed', ['tab' => $tab, 'error' => $e->getMessage()]);
            $this->dispatch('alert', message: 'Could not switch tab. Please try again.', type: 'error');
        }
    }

    public function updatedScores(mixed $value, ?string $name = null): void
    {
        if ($name === null || $name === '') {
            return;
        }

        $parts = explode('.', $name);
        if (count($parts) < 2) {
            return;
        }

        if (! is_numeric($parts[0]) && isset($parts[1]) && is_numeric($parts[1])) {
            array_shift($parts);
        }

        if (! isset($parts[0])) {
            return;
        }

        $studentId = (int) $parts[0];
        $field = (string) end($parts);
        $errorKey = "{$studentId}.{$field}";

        $user = auth()->user();
        if ($user?->role === 'teacher') {
            $studentSectionId = Student::whereKey($studentId)->value('section_id');
            $activeSectionId = $this->sectionId ? (int) $this->sectionId : ($studentSectionId ? (int) $studentSectionId : null);
            $isLocked = false;
            if (ResultPublication::isPublished((int) $this->classId, (int) $this->term, (string) $this->session, $activeSectionId)) {
                $isLocked = true;
            } elseif ($field === 'ca1' && ResultPublication::isCa1Published((int) $this->classId, (int) $this->term, (string) $this->session, $activeSectionId)) {
                $isLocked = true;
            } elseif ($field === 'ca2' && ResultPublication::isCa2Published((int) $this->classId, (int) $this->term, (string) $this->session, $activeSectionId)) {
                $isLocked = true;
            } elseif ($field === 'exam' && ResultPublication::isExamPublished((int) $this->classId, (int) $this->term, (string) $this->session, $activeSectionId)) {
                $isLocked = true;
            }

            if ($isLocked) {
                $dbVal = Score::query()
                    ->where('student_id', $studentId)
                    ->where('subject_id', $this->subjectId)
                    ->where('class_id', $this->classId)
                    ->where('term', $this->term)
                    ->where('session', $this->session)
                    ->value($field);
                $this->scores[$studentId][$field] = (int) ($dbVal ?? 0);
                $label = strtoupper($field);
                $this->dispatch('alert', message: "{$label} is released and locked for edits.", type: 'warning');
                return;
            }
        }

        $maxMarks = $this->maxMarks();
        if (! array_key_exists($field, $maxMarks)) {
            return;
        }

        if ($value === '' || $value === null) {
            $value = 0;
        }

        $score = (int) $value;
        $max = $maxMarks[$field];

        // Clear any existing error for this field
        unset($this->validationErrors[$errorKey]);

        if ($score < 0) {
            $this->scores[$studentId][$field] = 0;
            $this->validationErrors[$errorKey] = 'negative';
            $this->dispatch('alert', message: 'Scores cannot be negative.', type: 'warning');
            $this->dispatch('shake-row', studentId: $studentId, field: $field);
            return;
        }

        if ($score > $max) {
            $label = strtoupper($field);
            $this->scores[$studentId][$field] = $max;
            $this->validationErrors[$errorKey] = 'exceeded';
            $this->dispatch('alert', message: "{$label} max is {$max}.", type: 'warning');
            $this->dispatch('shake-row', studentId: $studentId, field: $field);
            return;
        }

        $this->autoSaveScore($studentId);
    }

    protected function autoSaveScore(int $studentId): void
    {
        if (! $this->classId || ! $this->subjectId) {
            return;
        }

        $user = auth()->user();
        if (! $user || ! $user->hasPermission('results.entry')) {
            return;
        }

        $studentSectionId = Student::whereKey($studentId)->value('section_id');
        $activeSectionId = $this->sectionId ? (int) $this->sectionId : ($studentSectionId ? (int) $studentSectionId : null);

        if (ResultPublication::isPublished((int) $this->classId, (int) $this->term, (string) $this->session, $activeSectionId)) {
            return;
        }

        if ($user->role === 'teacher') {
            $subQuery = ScoreSubmission::query()
                ->where('class_id', $this->classId)
                ->where('subject_id', $this->subjectId)
                ->where('term', (int) $this->term)
                ->where('session', (string) $this->session)
                ->where('teacher_id', $user->id);

            if ($activeSectionId) {
                $subQuery->where(function ($q) use ($activeSectionId) {
                    $q->where('section_id', $activeSectionId)->orWhereNull('section_id');
                });
            } else {
                $subQuery->whereNull('section_id');
            }

            $submission = $subQuery->latest('submitted_at')->first();
            if ($submission && $submission->status === 'submitted') {
                return;
            }
        }

        if (! in_array($user->role, ['admin', 'proprietor'], true)) {
            $allocQuery = SubjectAllocation::query()
                ->where('teacher_id', $user->id)
                ->where('class_id', $this->classId)
                ->where('subject_id', $this->subjectId);

            $allocations = $allocQuery->get();
            if ($allocations->isEmpty()) {
                return;
            }

            $hasEntireClass = $allocations->contains(fn($a) => is_null($a->section_id));
            if (! $hasEntireClass) {
                $allowedSectionIds = $allocations->pluck('section_id')->filter()->unique()->values()->all();
                $studentSectionId = Student::whereKey($studentId)->value('section_id');
                if (! in_array($studentSectionId, $allowedSectionIds, true)) {
                    return;
                }
            }
        }

        if (! $this->term || ! $this->session) {
            return;
        }

        $row = $this->scores[$studentId] ?? [];
        $ca1 = (int) ($row['ca1'] ?? 0);
        $ca2 = (int) ($row['ca2'] ?? 0);
        $exam = (int) ($row['exam'] ?? 0);

        $maxMarks = $this->maxMarks();
        if (
            $ca1 < 0 || $ca1 > $maxMarks['ca1']
            || $ca2 < 0 || $ca2 > $maxMarks['ca2']
            || $exam < 0 || $exam > $maxMarks['exam']
        ) {
            return;
        }

        if ($user->role === 'teacher') {
            $studentSectionId = Student::whereKey($studentId)->value('section_id');
            $activeSectionId = $this->sectionId ? (int) $this->sectionId : ($studentSectionId ? (int) $studentSectionId : null);

            $existing = Score::query()
                ->where('student_id', $studentId)
                ->where('subject_id', $this->subjectId)
                ->where('class_id', $this->classId)
                ->where('term', $this->term)
                ->where('session', $this->session)
                ->first();

            if (ResultPublication::isCa1Published((int) $this->classId, (int) $this->term, (string) $this->session, $activeSectionId) && $existing) {
                $ca1 = (int) $existing->ca1;
            }
            if (ResultPublication::isCa2Published((int) $this->classId, (int) $this->term, (string) $this->session, $activeSectionId) && $existing) {
                $ca2 = (int) $existing->ca2;
            }
            if (ResultPublication::isExamPublished((int) $this->classId, (int) $this->term, (string) $this->session, $activeSectionId) && $existing) {
                $exam = (int) $existing->exam;
            }
        }

        Score::query()->updateOrCreate(
            [
                'student_id' => $studentId,
                'subject_id' => $this->subjectId,
                'class_id' => $this->classId,
                'term' => $this->term,
                'session' => $this->session,
            ],
            [
                'ca1' => $ca1,
                'ca2' => $ca2,
                'exam' => $exam,
            ]
        );

        Score::recalculatePositions($this->classId, $this->subjectId, (int) $this->term, (string) $this->session);
    }


    public function save(): void
    {
        if (! $this->classId || ! $this->subjectId) {
            throw ValidationException::withMessages([
                'classId' => 'Select a class and subject.',
            ]);
        }

        $user = auth()->user();
        abort_unless($user && $user->hasPermission('results.entry'), 403);

        if ($this->isPublished()) {
            throw ValidationException::withMessages([
                'scores' => 'Results have been published and are locked. Ask admin to unpublish to make changes.',
            ]);
        }

        if ($user?->role === 'teacher') {
            $submission = $this->submission();
            if ($submission && $submission->status === 'submitted') {
                throw ValidationException::withMessages([
                    'scores' => 'This score entry has already been submitted to admin and is currently pending review.',
                ]);
            }
            if ($this->isCa1Published() && $this->isCa2Published() && $this->isExamPublished()) {
                throw ValidationException::withMessages([
                    'scores' => 'All assessment components (CA1, CA2, Exam) are released and locked.',
                ]);
            }
        }

        if (! in_array($user?->role, ['admin', 'proprietor'], true)) {
            $allocQuery = SubjectAllocation::query()
                ->where('teacher_id', $user->id)
                ->where('class_id', $this->classId)
                ->where('subject_id', $this->subjectId);

            if ($this->sectionId) {
                $allocQuery->where(fn($q) => $q->where('section_id', $this->sectionId)->orWhereNull('section_id'));
            }

            abort_unless($allocQuery->exists(), 403);
        }

        $this->validate([
            'term' => ['required', 'integer', 'between:1,3'],
            'session' => ['required', 'string', 'max:9'],
        ]);

        $maxMarks = $this->maxMarks();
        $maxTotal = $maxMarks['ca1'] + $maxMarks['ca2'] + $maxMarks['exam'];
        if ($maxTotal <= 0) {
            throw ValidationException::withMessages([
                'scores' => 'Invalid scoring settings. Please update max marks in Settings.',
            ]);
        }

        DB::transaction(function () use ($maxMarks, $user) {
            foreach ($this->students as $student) {
                $row = $this->scores[$student->id] ?? [];

                $ca1 = (int) ($row['ca1'] ?? 0);
                $ca2 = (int) ($row['ca2'] ?? 0);
                $exam = (int) ($row['exam'] ?? 0);

                if (
                    $ca1 < 0 || $ca1 > $maxMarks['ca1']
                    || $ca2 < 0 || $ca2 > $maxMarks['ca2']
                    || $exam < 0 || $exam > $maxMarks['exam']
                ) {
                    throw ValidationException::withMessages([
                        'scores' => "Invalid score range for {$student->full_name}.",
                    ]);
                }

                $secId = $student->section_id ? (int) $student->section_id : ($this->sectionId ? (int) $this->sectionId : null);
                if (ResultPublication::isPublished((int) $this->classId, (int) $this->term, (string) $this->session, $secId)) {
                    continue;
                }

                $existing = Score::query()
                    ->where('student_id', $student->id)
                    ->where('subject_id', $this->subjectId)
                    ->where('class_id', $this->classId)
                    ->where('term', $this->term)
                    ->where('session', $this->session)
                    ->first();

                if ($user?->role === 'teacher') {
                    if (ResultPublication::isCa1Published((int) $this->classId, (int) $this->term, (string) $this->session, $secId) && $existing) {
                        $ca1 = (int) $existing->ca1;
                    }
                    if (ResultPublication::isCa2Published((int) $this->classId, (int) $this->term, (string) $this->session, $secId) && $existing) {
                        $ca2 = (int) $existing->ca2;
                    }
                    if (ResultPublication::isExamPublished((int) $this->classId, (int) $this->term, (string) $this->session, $secId) && $existing) {
                        $exam = (int) $existing->exam;
                    }
                }

                Score::query()->updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'subject_id' => $this->subjectId,
                        'class_id' => $this->classId,
                        'term' => $this->term,
                        'session' => $this->session,
                    ],
                    [
                        'ca1' => $ca1,
                        'ca2' => $ca2,
                        'exam' => $exam,
                    ]
                );
            }
        });

        Score::recalculatePositions($this->classId, $this->subjectId, (int) $this->term, (string) $this->session);

        $this->dispatch('alert', message: 'Scores saved.', type: 'success');
        $this->validationErrors = []; // Clear all validation errors after successful save
        $this->loadExistingScores();
    }

    public function submitScores(): void
    {
        $this->save();

        $user = auth()->user();
        abort_unless($user?->role === 'teacher' && $user->hasPermission('results.entry'), 403);

        $submission = ScoreSubmission::query()->updateOrCreate(
            [
                'teacher_id' => $user->id,
                'class_id' => $this->classId,
                'section_id' => $this->sectionId ? (int) $this->sectionId : null,
                'subject_id' => $this->subjectId,
                'term' => $this->term,
                'session' => $this->session,
            ],
            [
                'status' => 'submitted',
                'note' => null,
                'submitted_at' => now(),
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]
        );

        Audit::log('results.submission_created', $submission, [
            'teacher_id' => $submission->teacher_id,
            'class_id' => $submission->class_id,
            'section_id' => $submission->section_id,
            'subject_id' => $submission->subject_id,
            'term' => $submission->term,
            'session' => $submission->session,
        ]);

        $adminIds = User::query()
            ->where('role', 'admin')
            ->where('is_active', true)
            ->pluck('id');

        $className = SchoolClass::query()->whereKey($this->classId)->value('name') ?? 'Class';
        $sectionName = $submission->section_id ? \App\Models\Section::query()->whereKey($submission->section_id)->value('name') : null;
        $classDisplay = $sectionName ? "{$className} ({$sectionName})" : $className;
        $subjectName = Subject::query()->whereKey($this->subjectId)->value('name') ?? 'Subject';

        $queryParams = [
            'class' => $submission->class_id,
            'subject' => $submission->subject_id,
            'term' => $submission->term,
            'session' => $submission->session,
        ];
        if ($submission->section_id) {
            $queryParams['section'] = $submission->section_id;
        }

        foreach ($adminIds as $adminId) {
            InAppNotification::query()->create([
                'user_id' => $adminId,
                'title' => 'Score submission',
                'body' => "{$user->name} submitted scores for {$classDisplay} / {$subjectName} ({$this->session} T{$this->term}).",
                'link' => '/results/entry?' . http_build_query($queryParams),
            ]);
        }

        $this->dispatch('alert', message: 'Submitted to admin.', type: 'success');
        $this->dispatch('$refresh');
    }

    public function approveSubmission(int $id): void
    {
        $user = auth()->user();
        abort_unless($user?->hasPermission('results.review'), 403);

        $submission = ScoreSubmission::query()->with('teacher:id,name')->findOrFail($id);

        if ($submission->status === 'approved') {
            $this->dispatch('alert', message: 'This submission is already approved.', type: 'info');
            return;
        }

        $submission->status = 'approved';
        $submission->note = null;
        $submission->reviewed_by = $user->id;
        $submission->reviewed_at = now();
        $submission->save();

        Audit::log('results.submission_approved', $submission, [
            'reviewed_by' => $submission->reviewed_by,
        ]);

        $queryParams = [
            'class' => $submission->class_id,
            'subject' => $submission->subject_id,
            'term' => $submission->term,
            'session' => $submission->session,
        ];
        if ($submission->section_id) {
            $queryParams['section'] = $submission->section_id;
        }

        InAppNotification::query()->create([
            'user_id' => $submission->teacher_id,
            'title' => 'Score submission approved',
            'body' => "Your score submission was approved ({$submission->session} T{$submission->term}).",
            'link' => '/results/entry?' . http_build_query($queryParams),
        ]);

        if ($this->rejectingId === $id) {
            $this->rejectingId = null;
            $this->rejectNote = '';
            $this->resetValidation();
        }

        unset($this->submissions);
        unset($this->sectionSubmissions);
        $this->dispatch('alert', message: 'Submission approved.', type: 'success');
        $this->dispatch('$refresh');
    }

    public function startReject(int $id): void
    {
        $user = auth()->user();
        abort_unless($user?->hasPermission('results.review'), 403);

        $submission = ScoreSubmission::query()->findOrFail($id);
        if ($submission->status === 'rejected') {
            $this->dispatch('alert', message: 'This submission has already been returned for revision.', type: 'info');
            return;
        }

        $this->rejectingId = $id;
        $this->rejectNote = '';
        $this->resetValidation();
    }

    public function cancelReject(): void
    {
        $user = auth()->user();
        abort_unless($user?->hasPermission('results.review'), 403);

        $this->rejectingId = null;
        $this->rejectNote = '';
        $this->resetValidation();
    }

    public function confirmReject(): void
    {
        $user = auth()->user();
        abort_unless($user?->hasPermission('results.review'), 403);

        $id = (int) ($this->rejectingId ?? 0);
        if ($id <= 0) {
            return;
        }

        $this->validate([
            'rejectNote' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $submission = ScoreSubmission::query()->findOrFail($id);
        if ($submission->status === 'rejected') {
            $this->dispatch('alert', message: 'This submission has already been returned for revision.', type: 'info');
            $this->cancelReject();
            return;
        }

        $wasApproved = $submission->status === 'approved';
        $submission->status = 'rejected';
        $submission->note = trim($this->rejectNote);
        $submission->reviewed_by = $user->id;
        $submission->reviewed_at = now();
        $submission->save();

        Audit::log($wasApproved ? 'results.submission_disapproved' : 'results.submission_rejected', $submission, [
            'reviewed_by' => $submission->reviewed_by,
            'note' => $submission->note,
            'was_approved' => $wasApproved,
        ]);

        $queryParams = [
            'class' => $submission->class_id,
            'subject' => $submission->subject_id,
            'term' => $submission->term,
            'session' => $submission->session,
        ];
        if ($submission->section_id) {
            $queryParams['section'] = $submission->section_id;
        }

        InAppNotification::query()->create([
            'user_id' => $submission->teacher_id,
            'title' => $wasApproved ? 'Score submission returned for revision' : 'Score submission rejected',
            'body' => $wasApproved
                ? "Your previously approved score submission has been returned for revision: {$submission->note}"
                : "Your score submission was rejected: {$submission->note}",
            'link' => '/results/entry?' . http_build_query($queryParams),
        ]);

        $this->rejectingId = null;
        $this->rejectNote = '';
        $this->resetValidation();
        unset($this->submissions);
        unset($this->sectionSubmissions);
        $this->dispatch('alert', message: $wasApproved ? 'Submission disapproved and returned for revision.' : 'Submission returned for revision.', type: 'warning');
        $this->dispatch('$refresh');
    }

    public function toggleReleaseComponent(string $component): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->role === 'admin' || $user->hasPermission('results.publish') || $user->hasPermission('results.review')), 403);

        if (! $this->classId || ! $this->session || ! $this->term) {
            $this->dispatch('alert', message: 'Please select a class, term, and session first.', type: 'warning');
            return;
        }

        $comp = strtolower(trim($component));
        if (! in_array($comp, ['ca1', 'ca2', 'exam'], true)) {
            return;
        }

        $field = "{$comp}_published_at";
        $label = strtoupper($comp);
        $targetSectionIds = $this->targetSectionIds();

        // Decide direction uniformly up front so "All Arms" never flips mixed sections
        $currentlyReleased = $this->checkAllTargetSectionsPublished($field);
        $shouldRelease = ! $currentlyReleased;
        $now = now();

        foreach ($targetSectionIds as $secId) {
            $pub = ResultPublication::query()->firstOrCreate(
                [
                    'class_id'   => (int) $this->classId,
                    'section_id' => $secId,
                    'term'       => (int) $this->term,
                    'session'    => (string) $this->session,
                ],
                [
                    'tenant_id'    => $user->tenant_id,
                    'published_by' => $user->id,
                ]
            );

            if ($shouldRelease) {
                $pub->{$field} = $now;
                $pub->published_by = $user->id;
                $pub->save();
            } else {
                if ($pub->published_at !== null) {
                    // Full terminal results were published; un-releasing this component keeps the others published
                    $pub->published_at      = null;
                    $pub->ca1_published_at  = $comp === 'ca1' ? null : ($pub->ca1_published_at ?? $now);
                    $pub->ca2_published_at  = $comp === 'ca2' ? null : ($pub->ca2_published_at ?? $now);
                    $pub->exam_published_at = $comp === 'exam' ? null : ($pub->exam_published_at ?? $now);
                } else {
                    $pub->{$field} = null;
                }
                $pub->save();
            }

            Audit::log($shouldRelease ? "results.{$comp}_published" : "results.{$comp}_unpublished", null, [
                'class_id'   => $this->classId,
                'section_id' => $secId,
                'term'       => $this->term,
                'session'    => $this->session,
                'component'  => $comp,
            ]);
        }

        // Remove any legacy section_id=NULL row when this class uses sections
        if ($targetSectionIds !== [null]) {
            ResultPublication::query()
                ->where('class_id', (int) $this->classId)
                ->whereNull('section_id')
                ->where('term', (int) $this->term)
                ->where('session', (string) $this->session)
                ->delete();
        }

        $this->clearPublicationCache();

        $sectionLabel = '';
        if ($this->sectionId) {
            $secName = Section::whereKey($this->sectionId)->value('name');
            $sectionLabel = $secName ? " for {$secName}" : '';
        }

        if ($shouldRelease) {
            $this->dispatch('alert', message: "{$label} released to parents and locked for teachers{$sectionLabel}.", type: 'success');
        } else {
            $this->dispatch('alert', message: "{$label} unreleased{$sectionLabel}. Teachers can now edit {$label} scores.", type: 'info');
        }

        $this->dispatch('$refresh');
    }

    public function togglePublishResults(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->role === 'admin' || $user->hasPermission('results.publish') || $user->hasPermission('results.review')), 403);

        if (! $this->classId || ! $this->session || ! $this->term) {
            $this->dispatch('alert', message: 'Please select a class, term, and session first.', type: 'warning');
            return;
        }

        $targetSectionIds = $this->targetSectionIds();
        $isCurrentlyPublished = $this->isPublished();
        $shouldPublish = ! $isCurrentlyPublished;
        $now = now();

        foreach ($targetSectionIds as $secId) {
            if ($shouldPublish) {
                ResultPublication::query()->updateOrCreate(
                    [
                        'class_id'   => (int) $this->classId,
                        'section_id' => $secId,
                        'term'       => (int) $this->term,
                        'session'    => (string) $this->session,
                    ],
                    [
                        'tenant_id'         => $user->tenant_id,
                        'published_at'      => $now,
                        'ca1_published_at'  => $now,
                        'ca2_published_at'  => $now,
                        'exam_published_at' => $now,
                        'published_by'      => $user->id,
                    ]
                );

                Audit::log('results.published', null, [
                    'class_id'   => $this->classId,
                    'section_id' => $secId,
                    'term'       => $this->term,
                    'session'    => $this->session,
                ]);
            } else {
                $existing = ResultPublication::query()
                    ->where('class_id', (int) $this->classId)
                    ->when($secId, fn ($q) => $q->where('section_id', $secId), fn ($q) => $q->whereNull('section_id'))
                    ->where('term', (int) $this->term)
                    ->where('session', (string) $this->session)
                    ->first();

                if ($existing) {
                    $existing->published_at      = null;
                    $existing->ca1_published_at  = null;
                    $existing->ca2_published_at  = null;
                    $existing->exam_published_at = null;
                    $existing->save();
                }

                Audit::log('results.unpublished', null, [
                    'class_id'   => $this->classId,
                    'section_id' => $secId,
                    'term'       => $this->term,
                    'session'    => $this->session,
                ]);
            }
        }

        // Remove any legacy section_id=NULL row when this class uses sections
        if ($targetSectionIds !== [null]) {
            ResultPublication::query()
                ->where('class_id', (int) $this->classId)
                ->whereNull('section_id')
                ->where('term', (int) $this->term)
                ->where('session', (string) $this->session)
                ->delete();
        }

        $this->clearPublicationCache();

        if (! $shouldPublish) {
            $this->dispatch('alert', message: 'All results unpublished. Parents and students cannot view scores until re-released.', type: 'info');
        } else {
            $this->dispatch('alert', message: 'All results released! Parents and students can now view grades and download report cards.', type: 'success');
        }

        $this->dispatch('$refresh');
    }

    protected function clearPublicationCache(): void
    {
        unset(
            $this->isPublished,
            $this->currentPublication,
            $this->isCa1Published,
            $this->isCa2Published,
            $this->isExamPublished
        );
    }

    private function loadExistingScores(): void
    {
        try {
            $this->scores = [];
            $this->bulkPsychomotorScores = [];

            if (! $this->classId || ! $this->session) {
                return;
            }

            if ($this->activeTab === 'scores' && $this->subjectId) {
                $existing = Score::query()
                    ->where('class_id', $this->classId)
                    ->where('subject_id', $this->subjectId)
                    ->where('term', $this->term)
                    ->where('session', $this->session)
                    ->get()
                    ->keyBy('student_id');

                $students = $this->students();
                foreach ($students as $student) {
                    $score = $existing->get($student->id);
                    $this->scores[$student->id] = [
                        'ca1'  => $score !== null && $score->ca1 !== null ? (int) $score->ca1 : 0,
                        'ca2'  => $score !== null && $score->ca2 !== null ? (int) $score->ca2 : 0,
                        'exam' => $score !== null && $score->exam !== null ? (int) $score->exam : 0,
                    ];
                }
            }

            if ($this->activeTab === 'psychomotor') {
                $existing = \App\Models\PsychomotorScore::where('class_id', $this->classId)
                    ->where('term', $this->term)
                    ->where('session', $this->session)
                    ->get()
                    ->keyBy('student_id');

                $students = $this->students();
                foreach ($students as $student) {
                    $ps     = $existing->get($student->id);
                    $traits = $ps?->traits ?? [];

                    $mapped = [];
                    foreach ($this->traitMap() as $slug => $label) {
                        $mapped[$slug] = $traits[$label] ?? $traits[$slug] ?? $this->traitDefault($label);
                    }
                    $this->bulkPsychomotorScores[$student->id] = $mapped;
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('ScoreEntry::loadExistingScores failed', ['error' => $e->getMessage()]);
            $this->dispatch('alert', message: 'Could not load scores. Please refresh the page.', type: 'error');
        }
    }

    public function saveBulkPsychomotor(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('results.entry'), 403);

        if (! $this->classId || ! $this->term || ! $this->session) {
            $this->dispatch('alert', message: 'Please select a class, term, and session first.', type: 'warning');
            return;
        }

        if ($this->isPublished()) {
            $this->dispatch('alert', message: 'Results are published and locked.', type: 'error');
            return;
        }

        $allowedStudentIds = null;
        if ($user->role === 'teacher') {
            $allocations = SubjectAllocation::query()
                ->where('teacher_id', $user->id)
                ->where('class_id', $this->classId)
                ->get();
            $hasEntireClass = $allocations->contains(fn($a) => is_null($a->section_id));
            if (! $hasEntireClass && $allocations->isNotEmpty()) {
                $allowedSectionIds = $allocations->pluck('section_id')->filter()->unique()->values()->all();
                $allowedStudentIds = Student::where('class_id', $this->classId)
                    ->whereIn('section_id', $allowedSectionIds)
                    ->pluck('id')
                    ->all();
            }
        }

        DB::transaction(function () use ($allowedStudentIds) {
            foreach ($this->bulkPsychomotorScores as $studentId => $mappedTraits) {
                if ($allowedStudentIds !== null && ! in_array((int) $studentId, $allowedStudentIds, true)) {
                    continue;
                }
                $dbTraits = [];
                foreach ($this->traitMap() as $slug => $label) {
                    $dbTraits[$label] = $mappedTraits[$slug] ?? $this->traitDefault($label);
                }
                \App\Models\PsychomotorScore::updateOrCreate(
                    [
                        'student_id' => $studentId,
                        'class_id' => $this->classId,
                        'term' => $this->term,
                        'session' => $this->session,
                    ],
                    [
                        'traits' => $dbTraits,
                    ]
                );
            }
        });

        $this->dispatch('alert', message: 'All psychomotor scores saved!', type: 'success');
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



    public function render()
    {
        $user = auth()->user();
        abort_unless($user && ($user->hasPermission('results.entry') || $user->hasPermission('results.review')), 403);

        return view('livewire.results.entry');
    }
}
