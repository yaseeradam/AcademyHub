<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        // 'is_super_admin' — intentionally excluded to prevent mass-assignment privilege escalation.
        // Set explicitly via artisan commands or seeders only.
        // 'tenant_id' — intentionally excluded. Tenant assignment is handled by the BelongsToTenant
        // trait and the creating() model event only. Never set via user-supplied input.
        'profile_photo',
        'permissions',
        'custom_fields',
        'whatsapp_phone',
        'whatsapp_verified',
        'whatsapp_subscribed',
        'is_class_teacher',
        'shift',
        'k40_uid',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'whatsapp_ai_key_hash',
    ];

    /**
     * Get the tenant that the user belongs to.
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at'  => 'datetime',
        'password'           => 'hashed',
        'is_active'          => 'boolean',
        'is_super_admin'     => 'boolean',
        'tenant_id'          => 'integer',
        'permissions'        => 'array',
        'custom_fields'      => 'array',
        'whatsapp_verified'   => 'boolean',
        'whatsapp_subscribed' => 'boolean',
        'is_class_teacher'    => 'boolean',
        'k40_uid'             => 'integer',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder) {
            if (app()->bound('request') && request()->is('superadmin', 'superadmin/*')) {
                return;
            }

            if (! app()->bound('currentTenant')) {
                return;
            }

            $tenant = app('currentTenant');
            $tenantId = $tenant && isset($tenant->id) ? (int) $tenant->id : null;
            if (! $tenantId) {
                return;
            }

            // Strict tenant isolation — super admins are intentionally excluded from tenant queries.
            $builder->where($builder->getModel()->getTable() . '.tenant_id', $tenantId);
        });

        static::creating(function (self $user) {
            if ($user->is_super_admin) {
                return;
            }

            if (! empty($user->tenant_id)) {
                return;
            }

            if (! app()->bound('currentTenant')) {
                return;
            }

            $tenant = app('currentTenant');
            if ($tenant && isset($tenant->id)) {
                $user->tenant_id = (int) $tenant->id;
            }
        });
    }

    public function hasPermission(string $permission): bool
    {
        $permission = trim($permission);
        if ($permission === '') {
            return false;
        }

        $definitions = (array) config('permissions.definitions', []);
        $defaultRoles = (array) ($definitions[$permission]['roles'] ?? []);

        $allowed = in_array($this->role, $defaultRoles, true);

        $overrides = $this->permissions;
        if (! is_array($overrides)) {
            $overrides = [];
        }

        $grants = $overrides['grant'] ?? [];
        if (! is_array($grants)) {
            $grants = [];
        }
        $revokes = $overrides['revoke'] ?? [];
        if (! is_array($revokes)) {
            $revokes = [];
        }

        $grants = array_values(array_unique(array_filter(array_map('strval', $grants))));
        $revokes = array_values(array_unique(array_filter(array_map('strval', $revokes))));

        if (in_array($permission, $revokes, true)) {
            return false;
        }

        if (in_array($permission, $grants, true)) {
            return true;
        }

        return $allowed;
    }

    public function getProfilePhotoUrlAttribute(): ?string
    {
        if (! $this->profile_photo) {
            if ($this->role === 'admin' || $this->role === 'proprietor' || $this->is_super_admin) {
                return asset('avatars/Admin.png');
            }
            if ($this->role === 'parent') {
                return asset('avatars/student_blue.png');
            }
            return asset('avatars/teachers.png');
        }

        $photo = str_replace('\\', '/', $this->profile_photo);

        if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://')) {
            return $photo;
        }

        $photo = ltrim($photo, '/');

        if (str_starts_with($photo, 'uploads/')) {
            return asset($photo);
        }

        if (str_starts_with($photo, 'storage/')) {
            return asset($photo);
        }

        return asset('uploads/' . $photo);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    public function isProprietor(): bool
    {
        return $this->role === 'proprietor';
    }

    public function isBursar(): bool
    {
        return $this->role === 'bursar';
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function isParent(): bool
    {
        return $this->role === 'parent';
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'parent_student', 'user_id', 'student_id')
            ->withTimestamps();
    }

    public function children()
    {
        return $this->students();
    }

    public function submittedAbsenceRequests()
    {
        return $this->hasMany(AttendanceExcuse::class, 'parent_id');
    }

    /**
     * Returns 'Islamic' or 'Western' based on user assignment.
     */
    public function getShift(): string
    {
        $shift = $this->custom_fields['shift'] ?? $this->shift;
        return \App\Support\AttendanceShiftConfig::normalizeShift($shift);
    }

    /**
     * Returns human-readable shift label for staff.
     */
    public function getShiftLabel(): string
    {
        return $this->getShift() . ' Shift';
    }

    /**
     * Get mapping of [class_id => null|array of section_ids] for a teacher.
     * null indicates the teacher teaches all arms/sections of that class.
     * An array indicates the teacher is restricted to those specific arms/subclasses.
     */
    public function teacherClassSectionScope(): array
    {
        if ($this->role !== 'teacher') {
            return [];
        }

        $allocations = SubjectAllocation::query()
            ->where('teacher_id', $this->id)
            ->select('class_id', 'section_id')
            ->distinct()
            ->get();

        $scope = [];
        foreach ($allocations as $alloc) {
            $classId = (int) $alloc->class_id;
            if (! array_key_exists($classId, $scope)) {
                $scope[$classId] = [];
            }

            if (is_null($alloc->section_id)) {
                $scope[$classId] = null; // Class-wide / all arms
            } elseif (is_array($scope[$classId])) {
                $scope[$classId][] = (int) $alloc->section_id;
            }
        }

        foreach ($scope as $classId => $sectionIds) {
            if (is_array($sectionIds)) {
                $scope[$classId] = array_values(array_unique($sectionIds));
            }
        }

        return $scope;
    }

    /**
     * Returns matching hardware biometric UID on K40 device.
     * Explicitly avoids fallback to auto-increment DB id to prevent cross-teacher overwrite bugs.
     */
    public function getK40Uid(): ?int
    {
        if ($this->k40_uid !== null) {
            return (int) $this->k40_uid;
        }

        if (isset($this->custom_fields['k40_uid']) && is_numeric($this->custom_fields['k40_uid'])) {
            return (int) $this->custom_fields['k40_uid'];
        }

        return null;
    }

    /**
     * Get the next available unique K40 hardware UID for staff (range: 1 - 199).
     */
    public static function getNextAvailableK40Uid(?int $tenantId = null): int
    {
        $tenantId = $tenantId ?? (auth()->user()?->tenant_id ?? 1);

        $usedStaffUids = static::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereNotNull('k40_uid')
            ->pluck('k40_uid')
            ->map(fn($v) => (int) $v)
            ->toArray();

        $usedStudentUids = \App\Models\Student::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereNotNull('k40_uid')
            ->pluck('k40_uid')
            ->map(fn($v) => (int) $v)
            ->toArray();

        $allUsed = array_unique(array_merge($usedStaffUids, $usedStudentUids));

        for ($uid = 1; $uid < 200; $uid++) {
            if (!in_array($uid, $allUsed)) {
                return $uid;
            }
        }

        return max(1, (!empty($allUsed) ? max($allUsed) + 1 : 1));
    }

    /**
     * Get clean international digits for WhatsApp (e.g. 2348012345678).
     */
    public function getCleanWhatsappPhoneAttribute(): ?string
    {
        $phone = $this->whatsapp_phone ?? ($this->custom_fields['phone'] ?? ($this->custom_fields['whatsapp'] ?? ($this->custom_fields['whatsapp_phone'] ?? null)));
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', (string) $phone);
        if (empty($digits)) {
            return null;
        }

        // Convert local Nigerian numbers starting with '0' (e.g. 08012345678) to international prefix 234
        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = '234' . substr($digits, 1);
        }

        return $digits;
    }

    /**
     * Get human-friendly formatted WhatsApp phone display (e.g. +234 801 234 5678).
     */
    public function getFormattedWhatsappPhoneAttribute(): ?string
    {
        $clean = $this->clean_whatsapp_phone;
        if (! $clean) {
            return null;
        }

        if (str_starts_with($clean, '234') && strlen($clean) === 13) {
            return '+234 ' . substr($clean, 3, 3) . ' ' . substr($clean, 6, 3) . ' ' . substr($clean, 9);
        }

        return '+' . $clean;
    }

    /**
     * Generate direct WhatsApp click-to-chat URL with optional pre-filled greeting.
     */
    public function getWhatsappChatUrl(?string $message = null): ?string
    {
        $clean = $this->clean_whatsapp_phone;
        if (! $clean) {
            return null;
        }

        $url = "https://wa.me/{$clean}";
        if ($message !== null && trim($message) !== '') {
            $url .= '?text=' . rawurlencode(trim($message));
        }

        return $url;
    }

    /**
     * Multi-token, punctuation- and phone-tolerant user search (staff, teachers, parents, admins).
     * When $includeLinkedStudents is true, also matches parents by their children's name, class/section, or admission #.
     */
    public function scopeMatchingSearch($query, ?string $rawSearch, bool $includeLinkedStudents = false)
    {
        $trimmed = trim((string) $rawSearch);
        if ($trimmed === '') {
            return $query;
        }

        $tokens = array_values(array_filter(
            preg_split('/[\s,;]+/u', $trimmed) ?: [],
            fn ($tok) => mb_strlen($tok) >= 1
        ));

        if (empty($tokens)) {
            return $query;
        }

        $nameNorm = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(COALESCE(users.name, '')), '''', ''), '’', ''), '`', ''), '-', ''), '.', ''), ' ', '')";
        $phoneNorm = "REPLACE(REPLACE(REPLACE(COALESCE(users.whatsapp_phone, ''), ' ', ''), '+', ''), '-', '')";

        return $query->where(function ($outer) use ($tokens, $nameNorm, $phoneNorm, $includeLinkedStudents) {
            foreach ($tokens as $token) {
                $rawLower = mb_strtolower($token);
                $cleanToken = preg_replace('/[\'’`\-\/\.\(\)\s]/u', '', $rawLower) ?? $rawLower;
                $digitsOnly = preg_replace('/\D/', '', $token) ?? '';
                $phoneTail = strlen($digitsOnly) >= 7 ? substr($digitsOnly, -10) : '';

                $outer->where(function ($q) use ($token, $cleanToken, $phoneTail, $nameNorm, $phoneNorm, $includeLinkedStudents) {
                    $q->where('users.name', 'like', "%{$token}%")
                      ->orWhere('users.email', 'like', "%{$token}%")
                      ->orWhere('users.role', 'like', "%{$token}%")
                      ->orWhere('users.k40_uid', 'like', "%{$token}%");

                    if ($cleanToken !== '') {
                        $q->orWhereRaw("{$nameNorm} LIKE ?", ["%{$cleanToken}%"]);
                    }

                    if ($phoneTail !== '') {
                        $q->orWhereRaw("{$phoneNorm} LIKE ?", ["%{$phoneTail}%"]);
                    }

                    if ($includeLinkedStudents) {
                        $q->orWhereHas('students', fn ($sq) => $sq->matchingSearch($token));
                    }
                });
            }
        });
    }

    /**
     * Ranks exact name/prefix matches ahead of partial matches.
     */
    public function scopeOrderBySearchRelevance($query, ?string $rawSearch)
    {
        $trimmed = trim((string) $rawSearch);
        if ($trimmed === '') {
            return $query->orderBy('users.name');
        }

        $lowerFull = mb_strtolower($trimmed);
        $firstToken = mb_strtolower((string) (preg_split('/[\s,;]+/u', $trimmed)[0] ?? $trimmed));

        return $query
            ->orderByRaw(
                "CASE
                    WHEN LOWER(COALESCE(users.name, '')) = ? THEN 0
                    WHEN LOWER(COALESCE(users.name, '')) LIKE ? THEN 1
                    WHEN LOWER(COALESCE(users.email, '')) LIKE ? THEN 2
                    ELSE 3
                END ASC",
                [$lowerFull, "{$firstToken}%", "{$firstToken}%"]
            )
            ->orderBy('users.name');
    }
}

