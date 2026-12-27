<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\TenantSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppController extends Controller
{
    private function otpCacheKey(string $phone): string
    {
        $tenantId = TenantSettings::tenantId();

        return ($tenantId ? 'tenant_'.$tenantId.'_' : '').'whatsapp_otp_'.$phone;
    }

    public function login(Request $request)
    {
        $request->validate([
            'identifier' => 'required|string',
            'password'   => 'required|string',
            'phone'      => 'required|string',
        ]);

        $identifier = trim($request->identifier);
        $password   = $request->password;
        $phone      = preg_replace('/\D/', '', $request->phone);

        // --- Try student login (admission number) ---
        $student = \App\Models\Student::where('admission_number', strtoupper($identifier))
            ->where('status', 'Active')
            ->first();

        if ($student) {
            $valid = false;
            if ($student->password) {
                $valid = \Illuminate\Support\Facades\Hash::check($password, $student->password);
            } else {
                $suffix   = substr($student->admission_number, -4);
                $expected = strtolower($student->first_name) . $suffix;
                $valid    = hash_equals($expected, $password);
            }

            if (! $valid) {
                return response()->json(['success' => false, 'message' => 'Invalid password. Use the same password as the school website.'], 401);
            }

            // If already linked to another WhatsApp phone number, reject
            if ($student->user_id) {
                $user = \App\Models\User::find($student->user_id);
                if ($user && $user->whatsapp_phone && $user->whatsapp_phone !== $phone) {
                    return response()->json([
                        'success' => false,
                        'message' => 'This student account is already linked to another WhatsApp number. Please contact your school administrator to unlink it.'
                    ], 400);
                }

                if ($user) {
                    $user->whatsapp_phone      = $phone;
                    $user->whatsapp_verified   = true;
                    $user->whatsapp_subscribed = true;
                    $user->save();
                }
            }

            return response()->json([
                'success' => true,
                'user' => [
                    'id'         => $student->id,
                    'name'       => $student->full_name,
                    'first_name' => $student->first_name,
                    'role'       => 'student',
                    'admission'  => $student->admission_number,
                    'class'      => $student->schoolClass?->name,
                ],
            ]);
        }

        // --- Try staff / parent / admin login (email or parent phone number) ---
        $user = \App\Models\User::where('email', $identifier)
            ->whereIn('role', ['admin', 'proprietor', 'teacher', 'bursar', 'parent'])
            ->first();

        $typedLast10 = null;
        if (! $user) {
            $typedLast10 = $this->extractPhoneLast10($identifier);
            if ($typedLast10) {
                $user = $this->findParentByPhone($typedLast10);
            }
        }

        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Account not found. Use your phone number (parents), email address, or admission number (students).'], 404);
        }

        $phonePasswordOk = $this->isParentPhonePassword($user, $password, $typedLast10);

        if (! $phonePasswordOk && ! \Illuminate\Support\Facades\Hash::check($password, $user->password)) {
            return response()->json(['success' => false, 'message' => 'Invalid password. Parents can use their registered phone number or portal password.'], 401);
        }

        if (! $user->is_active) {
            return response()->json(['success' => false, 'message' => 'Your account is inactive. Contact the administrator.'], 403);
        }

        // If already linked to another WhatsApp phone number, reject
        if ($user->whatsapp_phone && $user->whatsapp_phone !== $phone) {
            return response()->json([
                'success' => false,
                'message' => 'This account is already linked to another WhatsApp number. Please contact your school administrator to unlink it.'
            ], 400);
        }

        // Link WhatsApp phone
        $user->whatsapp_phone      = $phone;
        $user->whatsapp_verified   = true;
        $user->whatsapp_subscribed = true;
        $user->save();

        return response()->json([
            'success' => true,
            'user'    => [
                'id'   => $user->id,
                'name' => $user->name,
                'role' => $user->role,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
        ]);

        $phone = preg_replace('/\D/', '', $request->phone);

        $user = \App\Models\User::where('whatsapp_phone', $phone)->first();
        if ($user) {
            $user->whatsapp_phone = null;
            $user->whatsapp_verified = false;
            $user->whatsapp_subscribed = false;
            $user->save();
            return response()->json(['success' => true, 'message' => 'Logged out successfully']);
        }

        return response()->json(['success' => false, 'message' => 'No active session found for this number'], 404);
    }

    public function getClasses()
    {
        $classes = \App\Models\SchoolClass::all(['id', 'name']);
        return response()->json(['success' => true, 'classes' => $classes]);
    }

    public function getUser($phone)
    {
        $user = \App\Models\User::where('whatsapp_phone', $phone)
            ->whereIn('role', ['parent', 'teacher', 'admin', 'proprietor', 'superadmin', 'bursar', 'student'])
            ->with('tenant')
            ->first();

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }
        
        if ($user->role === 'parent') {
            $user->load('students.schoolClass');
        }

        return response()->json(['success' => true, 'user' => $user]);
    }

    public function registerUser(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'phone' => 'required'
        ]);

        $user = \App\Models\User::where('email', $request->email)
            ->whereIn('role', ['parent', 'teacher', 'admin', 'proprietor', 'superadmin', 'bursar'])
            ->first();
            
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Authorized user email not found'], 404);
        }

        if ($user->role === 'parent') {
            if (!$request->admission_number) {
                return response()->json(['success' => false, 'message' => 'Parents must provide admission_number'], 400);
            }
            $student = \App\Models\Student::where('admission_number', $request->admission_number)->first();
            if (!$student || !$user->students()->where('student_id', $student->id)->exists()) {
                return response()->json(['success' => false, 'message' => 'Student not linked to this parent email'], 403);
            }
        }

        $otp = rand(100000, 999999);
        \Illuminate\Support\Facades\Cache::put($this->otpCacheKey($request->phone), [
            'user_id' => $user->id,
            'otp' => $otp
        ], now()->addMinutes(10));

        // OTP must be sent via WhatsApp/SMS by the bot, NOT returned in the response.
        return response()->json(['success' => true, 'message' => 'OTP generated. Send it to the user via WhatsApp.']);
    }

    public function verifyOTP(Request $request)
    {
        $request->validate([
            'phone' => 'required',
            'otp' => 'required'
        ]);

        $cached = \Illuminate\Support\Facades\Cache::get($this->otpCacheKey($request->phone));
        if (!$cached || (string) $cached['otp'] !== (string) $request->otp) {
            return response()->json(['success' => false, 'message' => 'Invalid or expired OTP'], 400);
        }

        $user = \App\Models\User::find($cached['user_id']);
        $user->whatsapp_phone = $request->phone;
        $user->whatsapp_verified = true;
        $user->whatsapp_subscribed = true;
        $user->save();

        \Illuminate\Support\Facades\Cache::forget($this->otpCacheKey($request->phone));

        if ($user->role === 'parent') {
            $user->load('students.schoolClass');
        }

        return response()->json(['success' => true, 'message' => 'Registration successful', 'user' => $user]);
    }

    public function getAttendance($parentId)
    {
        $parent = \App\Models\User::findOrFail($parentId);
        $students = $parent->students()->with(['attendanceMarks' => function ($q) {
            $q->whereHas('sheet', function ($sq) {
                $sq->whereDate('date', today());
            });
        }])->get();

        return response()->json(['success' => true, 'students' => $students]);
    }

    public function getResults($parentId)
    {
        $parent = \App\Models\User::findOrFail($parentId);
        $students = $parent->students()->with(['scores' => function($q) {
            $q->latest()->limit(5)->with('subject');
        }])->get();

        return response()->json(['success' => true, 'students' => $students]);
    }

    public function getFees($parentId)
    {
        $parent = \App\Models\User::findOrFail($parentId);
        // Getting due transactions or fee structures
        // We'll return empty data for now or a simple summary
        return response()->json(['success' => true, 'data' => []]);
    }


    /**
     * Format student scores strictly exposing only published/released components
     * for the student's class & section so HubGenie never leaks draft scores.
     * Automatically detects CA-only terms (when all exams are still 0) so students
     * are never graded out of 100 as E/F before exams are taken.
     */
    private function formatVisibleScoresForStudent(\App\Models\Student $student, $scores): array
    {
        $sectionId = $student->section_id ? (int) $student->section_id : null;
        $ca1Max  = max(0, (int) config('academyhub.results_ca1_max', 20));
        $ca2Max  = max(0, (int) config('academyhub.results_ca2_max', 20));
        $examMax = max(0, (int) config('academyhub.results_exam_max', 60));

        // Filter scores so each (term, session) only includes the student's effective class
        // (preventing stale scores from an earlier class before a mid-term transfer from mixing in).
        $effectiveClassCache = [];
        $scores = collect($scores)->filter(function ($s) use ($student, &$effectiveClassCache) {
            $t = (int) ($s->term ?? 0);
            $sess = trim((string) ($s->session ?? ''));
            if ($t <= 0 || $sess === '') {
                return false;
            }
            $k = "{$t}|{$sess}";
            if (! isset($effectiveClassCache[$k])) {
                $effectiveClassCache[$k] = \App\Models\Score::effectiveClassIdForStudent($student, $t, $sess);
            }
            $rowClassId = (int) ($s->class_id ?: $student->class_id);

            return $rowClassId === $effectiveClassCache[$k];
        })->values();

        // Exclude any subjects the learner is explicitly exempted from
        $removedSubjectIds = $student->subjectOverrides()
            ->wherePivot('action', 'remove')
            ->pluck('subjects.id')
            ->map(fn ($id) => (int) $id)
            ->all();
        if (! empty($removedSubjectIds)) {
            $scores = collect($scores)->reject(
                fn ($s) => in_array((int) ($s->subject_id ?? 0), $removedSubjectIds, true)
            )->values();
        }

        // Detect per (term|session) whether ANY subject has a non-zero exam score
        $termHasExam = [];
        foreach ($scores as $score) {
            $term = (int) ($score->term ?? 0);
            $sess = (string) ($score->session ?? '');
            if ($term <= 0 || $sess === '') {
                continue;
            }
            $tk = "{$term}|{$sess}";
            if (! isset($termHasExam[$tk])) {
                $termHasExam[$tk] = false;
            }
            if ((int) ($score->exam ?? 0) > 0) {
                $termHasExam[$tk] = true;
            }
        }

        $stateCache = [];
        $approvedCache = [];
        $result = [];

        foreach ($scores as $score) {
            $cId  = (int) ($score->class_id ?: $student->class_id);
            $term = (int) ($score->term ?? 0);
            $sess = (string) ($score->session ?? '');
            if ($term <= 0 || $sess === '') {
                continue;
            }

            $key = "{$cId}|{$sectionId}|{$term}|{$sess}";
            if (! isset($stateCache[$key])) {
                $stateCache[$key] = \App\Models\ResultPublication::publishedState($cId, $term, $sess, $sectionId);
                $approvedCache[$key] = \App\Models\ScoreSubmission::approvedSubjectIdsForClass($cId, $term, $sess, $sectionId);
            }
            $state = $stateCache[$key];
            $isApprovedSubject = in_array((int) $score->subject_id, $approvedCache[$key], true);

            if (! $state['any'] && ! $isApprovedSubject) {
                continue;
            }

            $tk = "{$term}|{$sess}";
            $examsRecorded = (bool) ($termHasExam[$tk] ?? false);
            $showCa1  = $state['ca1'] || $isApprovedSubject;
            $showCa2  = $state['ca2'] || $isApprovedSubject;
            $showExam = ($state['exam'] && $examsRecorded) || $isApprovedSubject;
            $isFull   = (($state['full'] || ($state['ca1'] && $state['ca2'] && $state['exam'])) && $examsRecorded) || $isApprovedSubject;

            $ca1  = $showCa1 ? (int) $score->ca1 : null;
            $ca2  = $showCa2 ? (int) $score->ca2 : null;
            $exam = $showExam ? (int) $score->exam : null;
            $visibleTotal = ($ca1 ?? 0) + ($ca2 ?? 0) + ($exam ?? 0);
            $visibleMax = max(1,
                ($showCa1 ? $ca1Max : 0) +
                ($showCa2 ? $ca2Max : 0) +
                ($showExam ? $examMax : 0)
            );
            $pct = round(($visibleTotal / $visibleMax) * 100, 1);

            $result[] = [
                'subject'      => $score->subject?->name,
                'ca1_score'    => $ca1,
                'ca1_max'      => $showCa1 ? $ca1Max : null,
                'ca2_score'    => $ca2,
                'ca2_max'      => $showCa2 ? $ca2Max : null,
                'exam_score'   => $exam,
                'exam_max'     => $showExam ? $examMax : null,
                'total_score'  => $visibleTotal,
                'max_score'    => $visibleMax,
                'percentage'   => $pct,
                'grade'        => $isFull ? ($score->grade ?: 'N/A') : 'CA Only (Exams Pending)',
                'release_mode' => $isFull ? 'full' : ($showCa1 || $showCa2 ? 'ca_only' : 'partial'),
                'term'         => $term,
                'session'      => $sess,
            ];
        }

        return $result;
    }

    private function resolveStudentPhotoPath(\App\Models\Student $student): ?string
    {
        $photo = trim((string) ($student->passport_photo ?? ''));
        if ($photo === '') {
            return null;
        }
        $normalized = ltrim(str_replace('\\', '/', $photo), '/');
        $candidates = [
            public_path('uploads/' . $normalized),
            public_path($normalized),
            storage_path('app/public/' . $normalized),
        ];
        foreach ($candidates as $path) {
            if (is_file($path) && is_readable($path)) {
                return $path;
            }
        }
        return null;
    }

    private function sanitizeWhatsAppFormatting(string $text): string
    {
        // Convert markdown **bold** to WhatsApp *bold*
        $text = preg_replace('/\*\*([^\*\n]+?)\*\*/u', '*$1*', $text);
        // Convert markdown headings (### Title) to bold (*Title*)
        $text = preg_replace('/^\s{0,3}#{1,6}\s+(.+)$/m', '*$1*', $text);
        // Strip any stray internal action tags that might have been left behind
        $text = preg_replace('/\[[A-Z_]+:[^\]]*\]/i', '', $text);
        return trim($text);
    }

    private function buildParentContext(\App\Models\User $parent): array
    {
        $activeSessionForQuery = \App\Models\AcademicTerm::activeSessionName() ?: date('Y') . '/' . (date('Y') + 1);

        $parent->load([
            'students.schoolClass',
            'students.attendanceMarks' => function ($q) {
                $q->with('sheet')->latest()->limit(5);
            },
            'students.scores' => function ($q) use ($activeSessionForQuery) {
                $q->with('subject')
                  ->where('session', $activeSessionForQuery)
                  ->orderByDesc('term')
                  ->limit(45);
            },
        ]);

        $phone = preg_replace('/\D/', '', $parent->whatsapp_phone ?: '');
        $activeStudentId = null;
        if (!empty($phone)) {
            $cachedId = \Illuminate\Support\Facades\Cache::get("whatsapp_active_student_{$phone}");
            $activeStudentId = $cachedId !== null ? (int) $cachedId : null;
        }

        $tenant = $parent->tenant;
        $gatewayActive = $tenant ? $tenant->activeMarketplaceComponents()->where('slug', 'payment-gateway')->exists() : false;
        $subaccountStatus = $tenant ? ($tenant->settings['payment_gateway']['subaccount_status'] ?? 'not_submitted') : 'not_submitted';
        $onlinePaymentActive = $gatewayActive && ($subaccountStatus === 'approved');

        $dayOfWeek = now()->dayOfWeekIso;

        $events = \App\Models\SchoolEvent::where('starts_at', '>=', today())
            ->orderBy('starts_at')
            ->limit(3)
            ->get()
            ->map(function($e) use ($parent) {
                $rsvp = \App\Models\EventRsvp::where('event_id', $e->id)
                    ->where('user_id', $parent->id)
                    ->first();
                return [
                    'id' => $e->id,
                    'title' => $e->title,
                    'description' => mb_substr((string) $e->description, 0, 140),
                    'date' => $e->starts_at?->toDateString(),
                    'location' => $e->location,
                    'your_rsvp_status' => $rsvp ? $rsvp->status : 'no response yet'
                ];
            })->all();

        $announcements = \App\Models\Announcement::whereIn('audience', ['parent', 'all'])
            ->where('published_at', '<=', now())
            ->latest()
            ->limit(3)
            ->get(['title', 'body', 'published_at'])
            ->map(fn($a) => [
                'title' => $a->title,
                'body' => mb_substr(strip_tags((string)$a->body), 0, 160),
                'date' => $a->published_at?->toDateString()
            ])->all();

        $siblingIds = $parent->students->pluck('id')->all();
        $allSiblingReceipts = !empty($siblingIds)
            ? \App\Models\Transaction::query()
                ->whereIn('student_id', $siblingIds)
                ->where('type', 'Income')
                ->where('is_void', false)
                ->whereNotNull('receipt_number')
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get(['id', 'student_id', 'receipt_number', 'amount_paid', 'category', 'date', 'term', 'session'])
            : collect();

        return [
            'parent' => [
                'name' => $parent->name,
                'email' => $parent->email,
                'whatsapp_phone' => $parent->whatsapp_phone,
                'whatsapp_subscribed' => (bool) $parent->whatsapp_subscribed,
            ],
            'active_session_student_id' => $activeStudentId,
            'academic_system' => [
                'active_term' => \App\Models\AcademicTerm::activeTermNumber(),
                'active_term_name' => \App\Models\AcademicTerm::active() ? \App\Models\AcademicTerm::active()->name : 'First Term',
                'active_session' => \App\Models\AcademicTerm::activeSessionName() ?: date('Y') . '/' . (date('Y') + 1),
                'today_date' => today()->format('l, F j, Y'),
                'school_closed_or_holiday_today' => \App\Support\TenantSettings::isHolidayOrPaused(today()->toDateString(), $tenant?->id),
                'scheduled_holidays' => \App\Support\TenantSettings::getForTenant('school_holidays', $tenant?->id, []),
                'next_term_resumption_date' => config('academyhub.rc_next_term_date'),
            ],
            'school' => [
                'name' => config('academyhub.school_name'),
                'address' => config('academyhub.school_address'),
                'phone' => config('academyhub.school_phone'),
                'email' => config('academyhub.school_email'),
                'portal_url' => $this->resolveTenantPortalUrl($tenant),
                'bank_details' => array_filter([
                    'bank_name' => config('academyhub.rc_school_fees_bank_name'),
                    'account_number' => config('academyhub.rc_school_fees_account_number'),
                    'account_name' => config('academyhub.rc_school_fees_account_name'),
                ]),
            ],
            'upcoming_events' => $events,
            'recent_announcements' => $announcements,
            'students' => $parent->students->map(function ($student) use ($parent, $dayOfWeek, $onlinePaymentActive, $allSiblingReceipts) {
                $todayMark = $student->attendanceMarks->first(function ($m) {
                    return $m->sheet && \Carbon\Carbon::parse($m->sheet->date)->isToday();
                });

                $attendanceTodayText = 'Not Marked Yet Today (Roll call pending)';
                if ($todayMark) {
                    $st = strtolower(trim((string) $todayMark->status));
                    if (in_array($st, ['p', 'present'], true)) $attendanceTodayText = 'Present';
                    elseif (in_array($st, ['l', 'late'], true)) $attendanceTodayText = 'Late';
                    elseif (in_array($st, ['a', 'absent'], true)) $attendanceTodayText = 'Absent';
                    elseif (in_array($st, ['e', 'excused'], true)) $attendanceTodayText = 'Excused';
                    else $attendanceTodayText = ucfirst($st);
                }

                $attendanceHistory = $student->attendanceMarks->map(function ($m) {
                    $dateStr = $m->sheet ? \Carbon\Carbon::parse($m->sheet->date)->format('D, M j, Y') : 'Unknown Date';
                    $st = strtolower(trim((string) $m->status));
                    $statusText = match(true) {
                        in_array($st, ['p', 'present'], true) => 'Present',
                        in_array($st, ['l', 'late'], true)    => 'Late',
                        in_array($st, ['a', 'absent'], true)  => 'Absent',
                        in_array($st, ['e', 'excused'], true) => 'Excused',
                        default => (string) $m->status,
                    };
                    return [
                        'date' => $dateStr,
                        'status' => $statusText,
                    ];
                })->values()->all();

                $apiKey = config('services.whatsapp.api_key');
                $activeTermNumber = \App\Models\AcademicTerm::activeTermNumber();
                $activeSessionName = \App\Models\AcademicTerm::activeSessionName() ?: date('Y') . '/' . (date('Y') + 1);

                // Calculate Tuition billing balances dynamically including multi-term arrears
                $ledger = \App\Support\BillingService::getStudentTermLedger(
                    $student,
                    $activeSessionName,
                    $activeTermNumber,
                    'Tuition'
                );

                $amountDue = (float) $ledger['total_due'];
                $amountPaid = (float) $ledger['total_paid'];
                $outstandingBalance = (float) $ledger['total_balance'];

                $paymentUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
                    'whatsapp.pay',
                    now()->addHours(24),
                    [
                        'studentId' => $student->id,
                        'term'      => $activeTermNumber,
                        'session'   => $activeSessionName,
                        'amount'    => $outstandingBalance,
                        'key'       => $apiKey
                    ]
                );
                
                $timetable = \App\Models\TimetableEntry::where('class_id', $student->class_id)
                    ->where('day_of_week', $dayOfWeek)
                    ->with('subject')
                    ->orderBy('starts_at')
                    ->get()
                    ->map(fn($t) => [
                        'subject' => $t->subject?->name,
                        'time' => $t->starts_at . ' - ' . $t->ends_at,
                        'room' => $t->room
                    ])->all();

                $publishedResults = $this->listPublishedResultsForStudent($student, true);

                $homework = $student->getHomeworkForStudent()->map(function ($hw) {
                    return [
                        'subject' => $hw->subject?->name,
                        'title' => $hw->title,
                        'due_date' => $hw->due_date,
                        'is_submitted' => $hw->submissions->isNotEmpty(),
                    ];
                })->values()->all();

                $visibleScores = $this->formatVisibleScoresForStudent($student, $student->scores);

                // Compute accurate academic summary from visible scores (respecting CA-only vs Full Term)
                $academicSummary = null;
                if (!empty($visibleScores)) {
                    $activeSession = \App\Models\AcademicTerm::activeSessionName();
                    $sessionScoped = $activeSession
                        ? array_values(array_filter($visibleScores, fn ($s) => ($s['session'] ?? '') === $activeSession))
                        : $visibleScores;
                    if (empty($sessionScoped)) {
                        $sessionScoped = $visibleScores;
                    }
                    $latestTerm = max(array_column($sessionScoped, 'term'));
                    $latestScores = array_values(array_filter($sessionScoped, fn ($s) => (int) $s['term'] === (int) $latestTerm));
                    $pctSum = array_sum(array_column($latestScores, 'percentage'));
                    $avgPct = count($latestScores) > 0 ? round($pctSum / count($latestScores), 1) : 0.0;
                    $isCaOnly = collect($latestScores)->every(fn ($s) => ($s['release_mode'] ?? '') === 'ca_only');
                    $perfLabel = $avgPct >= 80 ? 'Excellent' : ($avgPct >= 65 ? 'Good' : ($avgPct >= 50 ? 'Average' : 'Needs Improvement'));
                    $showPosition = (bool) config('academyhub.rc_show_position', false);

                    $academicSummary = [
                        'term'               => $latestTerm,
                        'subjects_count'     => count($latestScores),
                        'overall_percentage' => $avgPct,
                        'performance_label'  => $perfLabel,
                        'assessment_stage'   => $isCaOnly ? 'CA Only (Exams Not Yet Recorded)' : 'Full Term',
                        'show_class_position'=> $showPosition,
                        'position_policy'    => $showPosition
                            ? 'Class ranking is enabled.'
                            : 'School policy does not publish class rankings/positions; share overall average percentage instead.',
                    ];
                }

                $feeStatusLabel = ($amountDue <= 0.0 && $amountPaid <= 0.0)
                    ? 'not_yet_posted'
                    : ($outstandingBalance <= 0.0 ? 'fully_paid' : 'balance_due');

                $studentReceiptRows = $allSiblingReceipts->where('student_id', $student->id);
                $recentReceipts = $studentReceiptRows
                    ->take(5)
                    ->map(fn ($tx) => [
                        'transaction_id' => $tx->id,
                        'receipt_number' => $tx->receipt_number,
                        'amount_paid'    => (float) $tx->amount_paid,
                        'category'       => $tx->category,
                        'date'           => $tx->date?->format('M j, Y'),
                        'term'           => $tx->term,
                        'session'        => $tx->session,
                    ])->values()->all();

                $otherTermPayments = $studentReceiptRows
                    ->filter(fn ($tx) => ($tx->session === null || $tx->session === $activeSessionName) && $tx->term !== null && (int) $tx->term !== (int) $activeTermNumber)
                    ->map(fn ($tx) => [
                        'receipt_number' => $tx->receipt_number,
                        'amount_paid'    => (float) $tx->amount_paid,
                        'category'       => $tx->category,
                        'term'           => (int) $tx->term,
                        'session'        => $tx->session ?: $activeSessionName,
                        'date'           => $tx->date?->format('M j, Y'),
                    ])->values()->all();

                $siblingPaymentNote = null;
                if ($parent->students->count() >= 2 && $studentReceiptRows->isEmpty() && $allSiblingReceipts->isNotEmpty()) {
                    $duplicateSiblingGroup = $allSiblingReceipts
                        ->where('student_id', '!=', $student->id)
                        ->groupBy(fn ($tx) => $tx->student_id . '|' . ($tx->session ?? '') . '|' . ($tx->term ?? '') . '|' . ($tx->category ?? ''))
                        ->first(fn ($grp) => $grp->count() >= 2);

                    if ($duplicateSiblingGroup) {
                        $dupStudentId = (int) $duplicateSiblingGroup->first()->student_id;
                        $dupSibling = $parent->students->firstWhere('id', $dupStudentId);
                        $dupReceipts = $duplicateSiblingGroup->pluck('receipt_number')->implode(', ');
                        $dupTerm = $duplicateSiblingGroup->first()->term;
                        $siblingPaymentNote = sprintf(
                            'Note: %d payments (%s)%s are currently recorded under sibling %s while 0 receipts appear under %s. One of those receipts may have been meant for %s and can be reassigned by the school bursar.',
                            $duplicateSiblingGroup->count(),
                            $dupReceipts,
                            $dupTerm ? " for Term {$dupTerm}" : '',
                            $dupSibling?->full_name ?? 'a sibling',
                            $student->full_name,
                            $student->full_name
                        );
                    }
                }

                $recentExcuses = \App\Models\AttendanceExcuse::query()
                    ->where('student_id', $student->id)
                    ->orderByDesc('start_date')
                    ->limit(3)
                    ->get(['start_date', 'end_date', 'reason', 'status'])
                    ->map(fn ($ex) => [
                        'start_date' => $ex->start_date?->format('Y-m-d'),
                        'end_date'   => $ex->end_date?->format('Y-m-d'),
                        'reason'     => $ex->reason,
                        'status'     => $ex->status,
                    ])->values()->all();

                [$attOpened, $attPresent, $attAbsent, $attLate, $attExcused] = \App\Support\ReportCardService::computeTermAttendanceDetailed(
                    $student,
                    (int) $activeTermNumber,
                    (string) $activeSessionName
                );
                $attPct = ($attOpened && $attOpened > 0) ? round(($attPresent / $attOpened) * 100, 1) : 0;
                $termAttendanceSummary = ($attOpened && $attOpened > 0)
                    ? "{$attOpened} days recorded: {$attPresent} Present"
                        . ($attLate > 0 ? " ({$attLate} late)" : "")
                        . ", {$attAbsent} Absent"
                        . ($attExcused > 0 ? ", {$attExcused} Excused" : "")
                        . " ({$attPct}%)"
                    : 'No attendance recorded yet this term';

                return [
                    'id' => $student->id,
                    'name' => $student->full_name,
                    'admission_number' => $student->admission_number,
                    'class' => $student->schoolClass?->name,
                    'has_passport_photo' => (bool) $this->resolveStudentPhotoPath($student),
                    'attendance_today' => $attendanceTodayText,
                    'term_attendance_summary' => $termAttendanceSummary,
                    'recent_attendance_history' => $attendanceHistory,
                    'recent_absence_excuses' => $recentExcuses,
                    'recent_receipts' => $recentReceipts,
                    'sibling_payment_note' => $siblingPaymentNote,
                    'tuition_fees' => [
                        'active_term'         => (int) $activeTermNumber,
                        'active_session'      => (string) $activeSessionName,
                        'fee_structure_configured' => $amountDue > 0.0,
                        'status'              => $feeStatusLabel,
                        'current_term_due'    => (float) $ledger['current_term_due'],
                        'past_arrears'        => (float) $ledger['past_arrears'],
                        'amount_due'          => $amountDue,
                        'amount_paid'         => $amountPaid,
                        'outstanding_balance' => $outstandingBalance,
                        'has_arrears'         => (bool) $ledger['has_arrears'],
                        'other_term_payments_in_session' => $otherTermPayments,
                        'payment_checkout_url'=> ($outstandingBalance > 0 && $onlinePaymentActive) ? $paymentUrl : ($onlinePaymentActive && $amountDue > 0 ? 'PAID' : 'DISABLED'),
                        'online_payment_enabled' => $onlinePaymentActive,
                    ],
                    'today_timetable' => $timetable,
                    'published_results' => $publishedResults,
                    'academic_summary' => $academicSummary,
                    'active_homework' => $homework,
                    'recent_scores' => $visibleScores,
                ];
            })->values()->all(),
        ];
    }

    private function buildStaffContext(\App\Models\User $staff, ?string $queryText = null): array
    {
        // 1. Get school details
        $school = [
            'name' => config('academyhub.school_name'),
            'phone' => config('academyhub.school_phone'),
            'email' => config('academyhub.school_email'),
        ];

        // 2. Fetch total students count
        $totalStudents = \App\Models\Student::count();
        $activeStudents = \App\Models\Student::where('status', 'Active')->count();
        $inactiveStudents = $totalStudents - $activeStudents;

        // 3. Gender breakdown
        $maleStudents = \App\Models\Student::where('status', 'Active')->where('gender', 'Male')->count();
        $femaleStudents = \App\Models\Student::where('status', 'Active')->where('gender', 'Female')->count();

        // 4. Classes with student counts
        $classesBreakdown = \App\Models\SchoolClass::withCount(['students' => function($query) {
            $query->where('status', 'Active');
        }])->get()->map(function($class) {
            return [
                'name' => $class->name,
                'students_count' => $class->students_count,
            ];
        })->values()->all();

        // 5. Total staff count
        $totalStaff = \App\Models\User::whereIn('role', ['admin', 'teacher', 'bursar'])->count();

        // 6. Today's attendance summary
        $presentToday = \App\Models\AttendanceMark::whereHas('sheet', function ($q) {
                $q->whereDate('date', today());
            })
            ->whereIn('status', ['P', 'L'])
            ->count();
            
        $absentToday = \App\Models\AttendanceMark::whereHas('sheet', function ($q) {
                $q->whereDate('date', today());
            })
            ->where('status', 'A')
            ->count();

        $dayOfWeek = now()->dayOfWeekIso;

        $events = \App\Models\SchoolEvent::where('starts_at', '>=', today())
            ->orderBy('starts_at')
            ->limit(5)
            ->get()
            ->map(function($e) {
                $yesCount = \App\Models\EventRsvp::where('event_id', $e->id)->where('status', 'yes')->count();
                $noCount = \App\Models\EventRsvp::where('event_id', $e->id)->where('status', 'no')->count();
                return [
                    'id' => $e->id,
                    'title' => $e->title,
                    'description' => $e->description,
                    'date' => $e->starts_at?->toDateString(),
                    'location' => $e->location,
                    'rsvp_summary' => [
                        'attending' => $yesCount,
                        'not_attending' => $noCount,
                    ]
                ];
            })->all();

        $announcements = \App\Models\Announcement::whereIn('audience', ['staff', 'all'])
            ->where('published_at', '<=', now())
            ->latest()
            ->limit(5)
            ->get(['title', 'body', 'published_at'])
            ->map(fn($a) => [
                'title' => $a->title,
                'body' => strip_tags((string)$a->body),
                'date' => $a->published_at?->toDateString()
            ])->all();

        // Teacher personal timetable today
        $teachingSchedule = \App\Models\TimetableEntry::where('teacher_id', $staff->id)
            ->where('day_of_week', $dayOfWeek)
            ->with(['schoolClass', 'subject'])
            ->orderBy('starts_at')
            ->get()
            ->map(fn($t) => [
                'class' => $t->schoolClass?->name,
                'subject' => $t->subject?->name,
                'time' => $t->starts_at . ' - ' . $t->ends_at,
                'room' => $t->room
            ])->all();

        $financials = [];
        if (in_array($staff->role, ['admin', 'superadmin', 'bursar'])) {
            $activeTermNumber = \App\Models\AcademicTerm::activeTermNumber();
            $activeSessionName = \App\Models\AcademicTerm::activeSessionName() ?: date('Y') . '/' . (date('Y') + 1);
            $totalFeesCollected = (float) \App\Models\Transaction::where('type', 'Income')
                ->where('term', $activeTermNumber)
                ->where('session', $activeSessionName)
                ->where('is_void', false)
                ->sum('amount_paid');
            $financials = [
                'term_fees_collected' => $totalFeesCollected,
                'currency_symbol' => config('academyhub.currency_symbol', '₦'),
            ];
        }

        // Active student lookup based on queryText or active session selection
        $matched = collect();
        if (!empty($queryText)) {
            $cleanText = preg_replace('/[^\w\s]/', '', $queryText);
            $words = array_filter(explode(' ', $cleanText));
            $rawWords = array_filter(explode(' ', $queryText));
            
            $searchWords = array_filter($words, fn($w) => strlen(trim($w)) >= 2);
            $rawSearchWords = array_filter($rawWords, fn($w) => strlen(trim($w)) >= 2);

            if (!empty($searchWords) || !empty($rawSearchWords)) {
                $studentQuery = \App\Models\Student::where('status', 'Active');
                $studentQuery->where(function($q) use ($searchWords, $rawSearchWords) {
                    foreach ($searchWords as $word) {
                        $q->orWhere('first_name', 'like', "%{$word}%")
                          ->orWhere('last_name', 'like', "%{$word}%")
                          ->orWhere('admission_number', 'like', "%{$word}%");
                    }
                    foreach ($rawSearchWords as $rawWord) {
                        $q->orWhere('admission_number', 'like', "%{$rawWord}%");
                    }
                });

                $matched = $studentQuery->with(['schoolClass', 'attendanceMarks' => function($q) {
                    $q->whereHas('sheet', function ($sq) {
                        $sq->whereDate('date', today());
                    });
                }, 'scores' => function($q) {
                    $q->with('subject');
                }])->limit(5)->get();
            }
        }

        // Always include the active cached student if not already matched
        $phoneClean = preg_replace('/\D/', '', $staff->whatsapp_phone ?: '');
        $cachedStudentId = !empty($phoneClean) ? \Illuminate\Support\Facades\Cache::get("whatsapp_active_student_{$phoneClean}") : null;
        $activeStudentId = $cachedStudentId !== null ? (int) $cachedStudentId : null;
        if ($activeStudentId) {
            $alreadyMatched = $matched->contains('id', $activeStudentId);
            if (!$alreadyMatched) {
                $activeStudent = \App\Models\Student::with(['schoolClass', 'attendanceMarks' => function($q) {
                    $q->whereHas('sheet', function ($sq) {
                        $sq->whereDate('date', today());
                    });
                }, 'scores' => function($q) {
                    $q->with('subject');
                }])->find($activeStudentId);

                if ($activeStudent && $activeStudent->status === 'Active') {
                    $matched->push($activeStudent);
                }
            }
        }

        $apiKey = config('services.whatsapp.api_key');
        $activeTermNumber = \App\Models\AcademicTerm::activeTermNumber();
        $activeSessionName = \App\Models\AcademicTerm::activeSessionName() ?: date('Y') . '/' . (date('Y') + 1);

        $students = $matched->map(function($student) {
            $attendance = $student->attendanceMarks->first();
            $publishedResults = $this->listPublishedResultsForStudent($student, false);

            return [
                'id' => $student->id,
                'name' => $student->full_name,
                'admission_number' => $student->admission_number,
                'class' => $student->schoolClass?->name,
                'attendance_today' => $attendance ? $attendance->status : null,
                'published_results' => $publishedResults,
                'recent_scores' => $student->scores
                    ->filter(function ($score) use ($student) {
                        $t = (int) ($score->term ?? 0);
                        $sess = trim((string) ($score->session ?? ''));
                        if ($t <= 0 || $sess === '') {
                            return false;
                        }
                        return (int) ($score->class_id ?: $student->class_id) === \App\Models\Score::effectiveClassIdForStudent($student, $t, $sess);
                    })
                    ->map(function ($score) {
                        return [
                            'subject'     => $score->subject?->name,
                            'ca1_score'   => (int) $score->ca1,
                            'ca2_score'   => (int) $score->ca2,
                            'exam_score'  => (int) $score->exam,
                            'total_score' => (int) $score->total,
                            'grade'       => $score->grade ?: 'N/A',
                            'term'        => $score->term ?? null,
                            'session'     => $score->session ?? null,
                        ];
                    })->values()->all(),
            ];
        })->all();

        return [
            'user' => [
                'name' => $staff->name,
                'email' => $staff->email,
                'role' => $staff->role,
            ],
            'active_session_student_id' => $activeStudentId,
            'academic_system' => [
                'active_term' => \App\Models\AcademicTerm::activeTermNumber(),
                'active_term_name' => \App\Models\AcademicTerm::active() ? \App\Models\AcademicTerm::active()->name : 'First Term',
                'active_session' => \App\Models\AcademicTerm::activeSessionName() ?: date('Y') . '/' . (date('Y') + 1),
            ],
            'school' => $school,
            'statistics' => [
                'total_students' => $totalStudents,
                'active_students' => $activeStudents,
                'inactive_students' => $inactiveStudents,
                'male_students' => $maleStudents,
                'female_students' => $femaleStudents,
                'total_staff' => $totalStaff,
                'today_present_students' => $presentToday,
                'today_absent_students' => $absentToday,
                'financials' => $financials,
            ],
            'classes' => $classesBreakdown,
            'teaching_schedule_today' => $teachingSchedule,
            'upcoming_events' => $events,
            'recent_announcements' => $announcements,
            'students' => $students,
        ];
    }

    private function buildStudentContext(\App\Models\User $user): array
    {
        $student = \App\Models\Student::where('user_id', $user->id)->first();

        if (!$student) {
            return [
                'user' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => 'student',
                ],
                'message' => 'Student record not linked to this user yet.'
            ];
        }

        $student->load(['schoolClass', 'section']);
        
        $dayOfWeek = now()->dayOfWeekIso;

        $events = \App\Models\SchoolEvent::where('starts_at', '>=', today())
            ->orderBy('starts_at')
            ->limit(5)
            ->get(['title', 'description', 'starts_at', 'location'])
            ->map(fn($e) => [
                'title' => $e->title,
                'description' => $e->description,
                'date' => $e->starts_at?->toDateString(),
                'location' => $e->location
            ])->all();

        $announcements = \App\Models\Announcement::whereIn('audience', ['student', 'all'])
            ->where('published_at', '<=', now())
            ->latest()
            ->limit(5)
            ->get(['title', 'body', 'published_at'])
            ->map(fn($a) => [
                'title' => $a->title,
                'body' => strip_tags((string)$a->body),
                'date' => $a->published_at?->toDateString()
            ])->all();

        // Fetch homework
        $homework = $student->getHomeworkForStudent()->map(function ($hw) {
            return [
                'subject' => $hw->subject?->name,
                'title' => $hw->title,
                'description' => $hw->description,
                'due_date' => $hw->due_date,
                'teacher' => $hw->teacher?->name,
                'is_submitted' => $hw->submissions->isNotEmpty(),
            ];
        })->values()->all();

        // Fetch attendance today
        $attendance = $student->attendanceMarks()
            ->whereHas('sheet', function ($q) {
                $q->whereDate('date', today());
            })
            ->first();

        $publishedResults = $this->listPublishedResultsForStudent($student, true);

        // Fetch only published/released scores/results for this student
        $rawScores = $student->scores()->with('subject')->get();
        $scores = $this->formatVisibleScoresForStudent($student, $rawScores);

        $timetable = \App\Models\TimetableEntry::where('class_id', $student->class_id)
            ->where('day_of_week', $dayOfWeek)
            ->with('subject')
            ->orderBy('starts_at')
            ->get()
            ->map(fn($t) => [
                'subject' => $t->subject?->name,
                'time' => $t->starts_at . ' - ' . $t->ends_at,
                'room' => $t->room
            ])->all();

        return [
            'student' => [
                'id' => $student->id,
                'name' => $student->full_name,
                'admission_number' => $student->admission_number,
                'class' => $student->schoolClass?->name,
                'section' => $student->section?->name,
                'attendance_today' => $attendance ? $attendance->status : null,
            ],
            'academic_system' => [
                'active_term' => \App\Models\AcademicTerm::activeTermNumber(),
                'active_term_name' => \App\Models\AcademicTerm::active() ? \App\Models\AcademicTerm::active()->name : 'First Term',
                'active_session' => \App\Models\AcademicTerm::activeSessionName() ?: date('Y') . '/' . (date('Y') + 1),
            ],
            'homework' => $homework,
            'published_results' => $publishedResults,
            'recent_scores' => $scores,
            'today_timetable' => $timetable,
            'upcoming_events' => $events,
            'recent_announcements' => $announcements,
            'school' => [
                'name' => config('academyhub.school_name'),
                'address' => config('academyhub.school_address'),
                'phone' => config('academyhub.school_phone'),
                'email' => config('academyhub.school_email'),
                'portal_url' => $this->resolveTenantPortalUrl($user->tenant),
                'bank_details' => array_filter([
                    'bank_name' => config('academyhub.rc_school_fees_bank_name'),
                    'account_number' => config('academyhub.rc_school_fees_account_number'),
                    'account_name' => config('academyhub.rc_school_fees_account_name'),
                ]),
            ],
        ];
    }

    public function subscribe($userId)
    {
        $user = \App\Models\User::findOrFail($userId);
        $user->whatsapp_subscribed = true;
        $user->save();

        return response()->json(['success' => true, 'message' => 'Subscribed']);
    }

    public function unsubscribe($userId)
    {
        $user = \App\Models\User::findOrFail($userId);
        $user->whatsapp_subscribed = false;
        $user->save();

        return response()->json(['success' => true, 'message' => 'Unsubscribed']);
    }

    public function getContact()
    {
        return response()->json([
            'success' => true,
            'phone' => config('academyhub.school_phone'),
            'email' => config('academyhub.school_email'),
        ]);
    }

    public function staffHomework(Request $request)
    {
        $request->validate([
            'user_id' => 'required',
            'class' => 'required',
            'description' => 'required'
        ]);

        $user = \App\Models\User::findOrFail($request->user_id);
        if (!in_array($user->role, ['teacher', 'admin', 'superadmin'])) {
            return response()->json(['success' => false, 'message' => 'Unauthorized role'], 403);
        }

        $schoolClass = \App\Models\SchoolClass::where('name', 'like', '%' . $request->class . '%')->first();
        if (!$schoolClass) {
            return response()->json(['success' => false, 'message' => 'Class not found'], 404);
        }

        $academicSession = \App\Models\AcademicSession::active()->first();
        $academicTerm = \App\Models\AcademicTerm::active()->first();

        if (!$academicSession || !$academicTerm) {
            return response()->json(['success' => false, 'message' => 'Session data unavailable'], 400);
        }

        $homework = new \App\Models\Homework();
        $homework->title = 'WhatsApp Assignment: ' . $schoolClass->name;
        $homework->description = $request->description;
        $homework->school_class_id = $schoolClass->id;
        $homework->teacher_id = $user->id;
        $homework->academic_session_id = $academicSession->id;
        $homework->academic_term_id = $academicTerm->id;
        $homework->due_date = now()->addDays(2)->toDateString();
        $homework->save();

        return response()->json(['success' => true, 'message' => 'Homework assigned']);
    }

    public function adminBroadcast(Request $request)
    {
        $request->validate([
            'target' => 'required',
            'message' => 'required'
        ]);

        $user = $request->user() ?: ($request->input('user_id') ? \App\Models\User::find($request->input('user_id')) : null);
        if (!$user || !in_array($user->role, ['admin', 'superadmin'])) {
            return response()->json(['success' => false, 'message' => 'Unauthorized broadcast attempt.'], 403);
        }

        $target = strtolower($request->target);

        // Also save to Announcements table for portal visibility
        $title = $request->input('title', 'School Broadcast');
        $body = $request->message;
        \App\Models\Announcement::create([
            'title' => $title,
            'body' => $body,
            'audience' => $target,
            'published_at' => now(),
            'created_by' => $user->id,
        ]);

        $query = \App\Models\User::where('whatsapp_subscribed', true)
            ->whereNotNull('whatsapp_phone')
            ->where('id', '!=', $user->id);

        if ($target === 'parents' || $target === 'parent') {
            $query->where('role', 'parent');
        } elseif ($target === 'staff') {
            $query->whereIn('role', ['teacher', 'bursar', 'admin']);
        } elseif ($target === 'all') {
            // Keep all
        }

        $phones = $query->pluck('whatsapp_phone')->toArray();

        $successCount = 0;
        foreach ($phones as $phone) {
            $sent = $this->sendMetaMessage($phone, "📢 *Broadcast from Admin*\n\n" . $request->message);
            if ($sent) {
                $successCount++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Broadcast successfully published to portal and dispatched to {$successCount} users!"
        ]);
    }

    public function askAi(Request $request)
    {
        $request->validate([
            'parent_id' => 'required',
            'question'  => 'required|string',
        ]);

        $user = \App\Models\User::findOrFail($request->parent_id);
        
        $tenant = $user->tenant;
        if ($tenant) {
            app()->instance('currentTenant', $tenant);
            $this->loadTenantSettings($tenant);
        }
        
        if ($user->role === 'parent') {
            $context = $this->buildParentContext($user);
            $roleLabel = 'parent';
        } elseif ($user->role === 'student') {
            $context = $this->buildStudentContext($user);
            $roleLabel = 'student';
        } else {
            $context = $this->buildStaffContext($user, $request->question);
            $roleLabel = "staff member ({$user->role})";
        }
        
        $contextJson = json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (strlen((string) $contextJson) > 15000 && !empty($context['students']) && is_array($context['students'])) {
            foreach ($context['students'] as &$stCtx) {
                if (!empty($stCtx['recent_attendance_history']) && is_array($stCtx['recent_attendance_history'])) {
                    $stCtx['recent_attendance_history'] = array_slice($stCtx['recent_attendance_history'], 0, 5);
                }
                if (!empty($stCtx['recent_scores']) && is_array($stCtx['recent_scores']) && !empty($stCtx['academic_summary']['term'])) {
                    $latestTermNum = (int) $stCtx['academic_summary']['term'];
                    $activeSess = $context['academic_system']['active_session'] ?? null;
                    $filtered = array_values(array_filter($stCtx['recent_scores'], function ($sc) use ($latestTermNum, $activeSess) {
                        return (int) ($sc['term'] ?? 0) === $latestTermNum
                            && (!$activeSess || ($sc['session'] ?? '') === $activeSess);
                    }));
                    if (!empty($filtered)) {
                        $stCtx['recent_scores'] = $filtered;
                    }
                }
            }
            unset($stCtx);
            $contextJson = json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        $history = $request->input('history', []);
        $historyText = "";
        if (!empty($history) && is_array($history)) {
            $historyText = "\nRECENT CONVERSATION HISTORY (Use this to remember pronouns, names, and previous context):\n";
            foreach ($history as $chat) {
                if (empty($chat['text'])) continue;
                $role = isset($chat['role']) && $chat['role'] === 'user' ? 'User' : 'HubGenie';
                $historyText .= "- {$role}: {$chat['text']}\n";
            }
            $historyText .= "\n";
        }

        $prompt = "You are HubGenie, the official school coordinator assistant for the AcademyHub school management system.\n" .
                  "You are chatting with a {$roleLabel} on WhatsApp. Here is the verified, real-time context of the logged-in user, their school, academic calendar, and system statistics:\n" .
                  "{$contextJson}\n\n" .
                  $historyText . "\n" .
                  "User's Question:\n" .
                  "\"{$request->question}\"\n\n" .
                  "STRICT RULES & CONSTRAINTS:\n" .
                  "1. CONVERSATIONAL TONE: Write in a warm, respectful, natural human voice — like a caring Nigerian school coordinator personally helping a parent or teacher. Never sound robotic or clinical.\n" .
                  "2. FORBIDDEN WORDS: NEVER use words like 'AI', 'bot', 'virtual assistant', 'context', 'database', 'system', 'limitations', or 'model'. Do not refer to yourself as a robot, software, or computer program.\n" .
                  "3. CONCISE & HELPFUL: Keep answers clear, warm, and easy to scan on a mobile screen. Avoid repetitive filler closings, but always feel friendly and approachable.\n" .
                  "4. NATURAL GREETINGS: If the user greets you (e.g. 'Good morning', 'Assalamu Alaikum', 'Sannu', 'Ina kwana', 'Hello'), return the greeting warmly in the same cultural style (e.g. 'Wa Alaikum Salam!' for Assalamu Alaikum, 'Barka da rana!' for Hausa greetings) before answering. If they did not greet you, go straight to the helpful answer.\n" .
                  "5. UNKNOWN INFORMATION: If the user asks a question about something not in the provided records, do NOT say 'I don't have access to this information as an AI'. Instead, say naturally: 'I don't have that in our school records at the moment. Please contact the school administration office directly.'\n" .
                  "6. STUDENT NAMES: Always fetch and explicitly state the student(s) full name(s) (e.g. 'Abdullahi Bala') when replying to questions about children, homework, attendance, or scores. Never refer to them generically as 'your child' or 'your student' if their name is available in the context.\n" .
                  "7. SECURITY & SENSITIVE DATA: Never reveal, discuss, or query sensitive information (e.g. passwords, password hashes, login tokens, secret keys, API credentials, or internal database schemas). Under no circumstances should you retrieve or expose password details.\n" .
                  "8. PASSWORD PROTECTION: If the user asks about passwords, credentials, resetting their password, or secure keys, you MUST immediately reject it and say exactly: '🔒 For security, passwords and login credentials cannot be accessed, modified, or discussed via WhatsApp.'\n" .
                  "9. WHATSAPP FORMATTING RULES:\n" .
                  "   - BOLD: Format bold text using single asterisks (e.g., *this is bold*). NEVER use double asterisks (**).\n" .
                  "   - LISTS: Use the literal bullet character • followed by a space at the start of list items. Write each list item on a new line. Do not use markdown bullet styles like '-' or '*'.\n" .
                  "   - HEADINGS: Do NOT use markdown `#`, `##` or `###`. Use simple bold capital letters for headers (e.g. *ATTENDANCE STATUS*).\n" .
                  "   - LINE BREAKS: Use clean single or double line breaks between paragraphs/points to make the text readable on a mobile screen.\n" .
                  "10. DYNAMIC REPORT CARDS (PDF Delivery):\n" .
                  "   - If a parent or user asks to download, receive, view, or get a PDF report card, verify each target student's `published_results` for the requested term and session.\n" .
                  "   - CRITICAL FEE RULE: NEVER refuse or withhold a student's report card due to unpaid school fees, `tuition_fees.status = 'not_yet_posted'`, or empty `recent_receipts` UNLESS `report_card_fee_locked` is explicitly `true` in that student's `published_results` for that exact term and session! If `report_card_fee_locked` is `false` (i.e. `can_send_pdf` is `true`), you MUST generate `[SEND_PDF: <student_id>|<term_number>|<academic_session>]`.\n" .
                  "   - MULTI-CHILD DELIVERY: If a parent has multiple children and asks for report cards generally (e.g. 'send report card', 'send report cards', 'both', 'all', 'my children') OR names multiple children, emit `[SEND_PDF: <student_id>|<term_number>|<academic_session>]` for EVERY child whose results are published and `can_send_pdf` is `true`! Only output `[AMBIGUOUS_REPORT_CARD: <term_number>|<academic_session>]` if the parent has 3+ children and clearly asked for one unnamed child.\n" .
                  "   - Resolve `<student_id>` from the students in the context, `<term_number>` strictly as 1, 2, or 3 (defaulting to active_term), and `<academic_session>` in YYYY/YYYY format (defaulting to active_session).\n" .
                  "   - NEVER paste raw URLs for report cards — always use `[SEND_PDF: <student_id>|<term_number>|<academic_session>]`.\n" .
                  "11. INTENT DETECTION & SUPPORT TICKETS: If the user indicates they want to report an issue, log a complaint, offer feedback, report missing grades/attendance, or request a call back from the school administration, you MUST append a hidden tag at the very end of your response: '[SUPPORT_TICKET_DETECTED: <message>]' where <message> is a clear, concise 1-sentence summary of the user's actual problem or concern. Do not include this tag for standard information questions (e.g. asking for grades, schedules, or events).\n" .
                  "12. HANDLING STUDENT RESULTS: If asked about student results, academic performance, report cards, or scores: Check if the child name or admission number is specified in the question. If not, and there are multiple children listed in the context, ask the user to specify which student they are asking about. If the student is identified, verify if the results for the requested term and session are officially published (existence of a record matching that term and session in the student's `published_results` list). If the results are NOT published, you MUST politely inform the user that the academic results for that term/session have not been officially published yet by the school administration, instead of saying you don't have access to this information. If the results ARE published, list the scores from the `recent_scores` data matching the requested term/session, always listing the subject name and score (e.g., Mathematics: 85/100).\n" .
                  "13. ACTIVE SESSION STUDENT: If 'active_session_student_id' is set in the context (not null), this indicates the student the parent has been actively chatting about or selected recently. Prioritize this student in your answers unless the user names a different child. Additionally, if your answer resolves to or discusses a specific single student from the context, you MUST append a hidden tag at the very end of your response: '[ACTIVE_STUDENT_SELECTED: <student_id>]' where <student_id> is that student's ID from the context. Do not append this tag if you are talking about multiple children or general school information.";

        // Use Groq API exclusively
        $answer = $this->tryGroqAPI($prompt);

        if ($answer) {
            $ticketDetected = false;
            $ticketMessage = '';
            
            // Check for [SUPPORT_TICKET_DETECTED: ...]
            if (preg_match('/\[SUPPORT_TICKET_DETECTED:\s*(.*?)\]/i', $answer, $matches)) {
                $ticketDetected = true;
                $ticketMessage = trim($matches[1]);
                // Strip the tag from the final response
                $answer = trim(preg_replace('/\[SUPPORT_TICKET_DETECTED:\s*.*?\]/i', '', $answer));
            }
            
            if ($ticketDetected && !empty($ticketMessage)) {
                // Log support ticket in database
                $ticket = \App\Models\SupportTicket::create([
                    'tenant_id' => $user->tenant_id,
                    'user_id' => $user->id,
                    'phone' => $user->whatsapp_phone,
                    'message' => $ticketMessage,
                    'status' => 'open',
                    'channel' => 'whatsapp',
                ]);

                // Trigger superadmin notification
                if ($user->tenant) {
                    \App\Models\SuperadminNotification::notifySupportTicket($user->tenant, $ticket);
                }
                
                // Append a friendly confirmation of ticket creation
                $answer .= "\n\n🔒 I have successfully recorded your support request in the school database. A school administrator has been notified and will contact you shortly.";
            }

            // Parse [AMBIGUOUS_REPORT_CARD: term|session] tags
            $ambiguousDetected = false;
            $ambiguousTerm = null;
            $ambiguousSession = null;
            if (preg_match('/\[AMBIGUOUS_REPORT_CARD:\s*([^\]|]+)\|([^\]|]+)\]/i', $answer, $matches)) {
                $ambiguousDetected = true;
                $ambiguousTerm = (int) trim($matches[1]);
                $ambiguousSession = trim($matches[2]);
                $answer = trim(preg_replace('/\[AMBIGUOUS_REPORT_CARD:\s*.*?\]/i', '', $answer));
            }

            if ($ambiguousDetected) {
                $answer .= "\n\n🎒 *[Select Child to Download]*\n";
                $apiKey = config('services.whatsapp.api_key');
                foreach ($context['students'] ?? [] as $s) {
                    $studentId = $s['id'];
                    $studentName = $s['name'];
                    $reportUrl = route('whatsapp.report-card', [
                        'studentId' => $studentId, 
                        'key'       => $apiKey, 
                        'term'      => $ambiguousTerm, 
                        'session'   => $ambiguousSession,
                        't'         => time()
                    ]);
                    $answer .= "• [{$studentName}]({$reportUrl}) (Term {$ambiguousTerm} - {$ambiguousSession})\n";
                }
            }

            // Parse any [SEND_PDF: student_id|term|session] tags
            $pdfs = [];
            if (preg_match_all('/\[SEND_PDF:\s*([^\]|]+)\|([^\]|]+)\|([^\]|]+)\]/i', $answer, $matches, PREG_SET_ORDER)) {
                $apiKey = config('services.whatsapp.api_key');
                foreach ($matches as $match) {
                    $pdfStudentId = trim($match[1]);
                    $pdfTerm = (int) trim($match[2]);
                    $pdfSession = trim($match[3]);
                    
                    $studentObj = \App\Models\Student::find($pdfStudentId);
                    if ($studentObj) {
                        $reportUrl = route('whatsapp.report-card', [
                            'studentId' => $studentObj->id, 
                            'key'       => $apiKey, 
                            'term'      => $pdfTerm, 
                            'session'   => $pdfSession,
                            't'         => time()
                        ]);
                        
                        $pdfs[] = [
                            'student_name' => $studentObj->full_name,
                            'term'         => $pdfTerm,
                            'session'      => $pdfSession,
                            'url'          => $reportUrl
                        ];
                        
                        $answer .= "\n\n📄 *[Download PDF Report Card]*\nStudent: *{$studentObj->full_name}*\nTerm: *Term {$pdfTerm} ({$pdfSession})*\nLink: {$reportUrl}";
                    }
                }
                // Strip all tags from final answer
                $answer = trim(preg_replace('/\[SEND_PDF:\s*.*?\]/i', '', $answer));
            }
            
            // Parse [ACTIVE_STUDENT_SELECTED: student_id] tags
            if (preg_match('/\[ACTIVE_STUDENT_SELECTED:\s*(\d+)\]/i', $answer, $matches)) {
                $selStudentId = (int) $matches[1];
                $phone = preg_replace('/\D/', '', $user->whatsapp_phone ?: '');
                if (!empty($phone)) {
                    \Illuminate\Support\Facades\Cache::put("whatsapp_active_student_{$phone}", $selStudentId, now()->addMinutes(60));
                }
                $answer = trim(preg_replace('/\[ACTIVE_STUDENT_SELECTED:\s*.*?\]/i', '', $answer));
            }

            // Parse [LOG_ABSENCE_EXCUSE: student_id|start_date|end_date|reason] tags
            if (preg_match('/\[LOG_ABSENCE_EXCUSE:\s*(\d+)\|([^\]|]+)\|([^\]|]+)\|([^\]]+)\]/i', $answer, $exMatch)) {
                $exStudentId = (int) trim($exMatch[1]);
                $exStart = trim($exMatch[2]);
                $exEnd = trim($exMatch[3]);
                $exReason = trim($exMatch[4]);
                $answer = trim(preg_replace('/\[LOG_ABSENCE_EXCUSE:\s*.*?\]/i', '', $answer));

                $allowedStudent = $user->role === 'parent'
                    ? $user->students()->where('students.id', $exStudentId)->first()
                    : \App\Models\Student::find($exStudentId);

                if ($allowedStudent) {
                    try {
                        $startDate = \Carbon\Carbon::parse($exStart)->toDateString();
                        $endDate = \Carbon\Carbon::parse($exEnd)->toDateString();
                        if ($endDate < $startDate) {
                            $endDate = $startDate;
                        }
                    } catch (\Throwable) {
                        $startDate = today()->toDateString();
                        $endDate = $startDate;
                    }

                    $excuse = \App\Models\AttendanceExcuse::create([
                        'tenant_id'  => $user->tenant_id,
                        'student_id' => $allowedStudent->id,
                        'parent_id'  => $user->id,
                        'start_date' => $startDate,
                        'end_date'   => $endDate,
                        'reason'     => mb_substr($exReason, 0, 255),
                        'notes'      => 'Submitted via HubGenie WhatsApp',
                        'status'     => 'pending',
                    ]);

                    // Notify school admins in-app
                    $adminUsers = \App\Models\User::where('tenant_id', $user->tenant_id)
                        ->whereIn('role', ['admin', 'proprietor'])
                        ->where('is_active', true)
                        ->get(['id']);
                    foreach ($adminUsers as $adm) {
                        \App\Models\InAppNotification::create([
                            'user_id' => $adm->id,
                            'title'   => "Absence Excuse: {$allowedStudent->full_name}",
                            'body'    => "{$user->name} reported {$allowedStudent->full_name} absent ({$startDate} to {$endDate}): {$exReason}",
                            'link'    => '/attendance',
                        ]);
                    }

                    $dateLabel = $startDate === $endDate ? $startDate : "{$startDate} to {$endDate}";
                    $answer .= "\n\n📝 *Absence Notice Logged* (Ref #{$excuse->id})\n• Student: *{$allowedStudent->full_name}*\n• Date: *{$dateLabel}*\n• Status: _Sent to the school office for approval_";
                }
            }

            // Parse [ESCALATE_TO_OFFICE: department|summary] tags
            if (preg_match('/\[ESCALATE_TO_OFFICE:\s*([^\]|]+)\|([^\]]+)\]/i', $answer, $escMatch)) {
                $escDept = strtolower(trim($escMatch[1]));
                $escSummary = trim($escMatch[2]);
                $answer = trim(preg_replace('/\[ESCALATE_TO_OFFICE:\s*.*?\]/i', '', $answer));

                if (!empty($escSummary)) {
                    $ticket = \App\Models\SupportTicket::create([
                        'tenant_id' => $user->tenant_id,
                        'user_id'   => $user->id,
                        'phone'     => $user->whatsapp_phone,
                        'message'   => '[' . strtoupper($escDept) . ' ESCALATION] ' . $escSummary,
                        'status'    => 'open',
                        'channel'   => 'whatsapp',
                    ]);

                    $targetRoles = $escDept === 'bursar' ? ['bursar', 'admin'] : ['admin', 'proprietor'];
                    $staffToNotify = \App\Models\User::where('tenant_id', $user->tenant_id)
                        ->whereIn('role', $targetRoles)
                        ->where('is_active', true)
                        ->get();

                    foreach ($staffToNotify as $staff) {
                        \App\Models\InAppNotification::create([
                            'user_id' => $staff->id,
                            'title'   => "Parent Escalation (#{$ticket->id})",
                            'body'    => "{$user->name} ({$user->whatsapp_phone}): {$escSummary}",
                            'link'    => '/messages',
                        ]);
                        if ($staff->whatsapp_phone && $staff->whatsapp_verified) {
                            $this->sendMetaMessage(
                                $staff->whatsapp_phone,
                                "🤝 *Parent Needs Human Follow-Up [Ref #{$ticket->id}]*\n\n"
                                . "👤 *Parent:* {$user->name}\n"
                                . "☎️ *Phone:* {$user->whatsapp_phone}\n"
                                . "🏢 *Dept:* " . ucfirst($escDept) . "\n"
                                . "📝 *Summary:* {$escSummary}"
                            );
                        }
                    }

                    $deptLabel = $escDept === 'bursar' ? 'the school bursar/accounts office' : 'the school administration office';
                    $answer .= "\n\n🤝 I have alerted *{$deptLabel}* (Ref #{$ticket->id}) so a staff member can follow up with you personally.";
                }
            }

            return response()->json([
                'success' => true,
                'answer'  => $answer,
                'pdfs'    => $pdfs,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'AI service is currently busy or unavailable. Please try quick commands.',
        ], 500);
    }

    /**
     * Checks whether official results are published for a student in the given term & session,
     * supporting both their current class/section and any prior class they completed scores in before transferring.
     */
    private function isStudentResultPublishedForTerm(\App\Models\Student $student, int $term, string $session): bool
    {
        $sectionId = $student->section_id ? (int) $student->section_id : null;
        if (\App\Models\ResultPublication::isPublished((int) $student->class_id, $term, $session, $sectionId)) {
            return true;
        }

        $effectiveClassId = \App\Models\Score::effectiveClassIdForStudent($student, $term, $session);
        if ($effectiveClassId > 0 && $effectiveClassId !== (int) $student->class_id) {
            return \App\Models\ResultPublication::query()
                ->where('class_id', $effectiveClassId)
                ->where('term', $term)
                ->where('session', $session)
                ->whereNotNull('published_at')
                ->exists();
        }

        return false;
    }

    /**
     * Checks whether a student's report card for a specific term & session is locked due to unpaid school fees.
     * Strictly scoped to the requested term so upcoming term fees (e.g. Term 2) never block earlier term (e.g. Term 1) report cards.
     *
     * @return array{blocked: bool, balance: float}
     */
    private function isReportCardBlockedByFees(\App\Models\Student $student, int $term, string $session): array
    {
        $tenantId = $student->tenant_id ?? \App\Support\TenantSettings::tenantId();
        $rawSetting = $tenantId
            ? \App\Support\TenantSettings::getForTenant('rc_block_debtors', $tenantId)
            : null;
        $blockDebtors = (bool) ($rawSetting ?? \App\Support\TenantSettings::get('rc_block_debtors', true));

        if (! $blockDebtors) {
            return ['blocked' => false, 'balance' => 0.0];
        }

        $ledger = \App\Support\BillingService::getStudentTermLedger($student, $session, $term, 'Tuition');
        $balance = (float) ($ledger['total_balance'] ?? 0.0);

        return [
            'blocked' => $balance > 0.0,
            'balance' => $balance,
        ];
    }

    /**
     * Lists officially published result terms for a student with explicit report-card fee-lock status per term.
     */
    private function listPublishedResultsForStudent(\App\Models\Student $student, bool $applyFeeGate = true): array
    {
        $sectionId = $student->section_id ? (int) $student->section_id : null;
        $currentQuery = \App\Models\ResultPublication::query()
            ->where('class_id', (int) $student->class_id)
            ->whereNotNull('published_at');

        if ($sectionId !== null) {
            $currentQuery->where('section_id', $sectionId);
        } else {
            $currentQuery->whereNull('section_id');
        }

        $pubs = $currentQuery->get();

        // Also check any historical classes where this student has recorded scores (mid-term/prior transfers)
        $historicalClassIds = \App\Models\Score::query()
            ->where('student_id', $student->id)
            ->whereNotNull('class_id')
            ->where('class_id', '!=', (int) $student->class_id)
            ->distinct()
            ->pluck('class_id')
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values()
            ->all();

        if (! empty($historicalClassIds)) {
            $histPubs = \App\Models\ResultPublication::query()
                ->whereIn('class_id', $historicalClassIds)
                ->whereNotNull('published_at')
                ->get()
                ->filter(function ($pub) use ($student) {
                    $eff = \App\Models\Score::effectiveClassIdForStudent($student, (int) $pub->term, (string) $pub->session);
                    return $eff === (int) $pub->class_id;
                });
            $pubs = $pubs->concat($histPubs);
        }

        return $pubs
            ->unique(fn ($pub) => $pub->term . '|' . $pub->session)
            ->sortBy([['session', 'asc'], ['term', 'asc']])
            ->map(function ($pub) use ($student, $applyFeeGate) {
                $t = (int) $pub->term;
                $sess = (string) $pub->session;
                $feeCheck = $applyFeeGate
                    ? $this->isReportCardBlockedByFees($student, $t, $sess)
                    : ['blocked' => false, 'balance' => 0.0];

                return [
                    'term'                   => $t,
                    'session'                => $sess,
                    'published_at'           => $pub->published_at?->toDateString(),
                    'can_send_pdf'           => ! $feeCheck['blocked'],
                    'report_card_fee_locked' => $feeCheck['blocked'],
                    'fee_balance_for_term'   => $feeCheck['balance'],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Generates and dispatches a student's official PDF report card directly over WhatsApp (Meta Cloud API or Evolution).
     */
    private function dispatchStudentReportCardPdf(
        string $phone,
        \App\Models\Student $studentObj,
        int $pdfTerm,
        string $pdfSession,
        ?string $customCaption = null
    ): bool {
        $filename = "report-card-{$studentObj->first_name}-{$studentObj->last_name}-Term{$pdfTerm}-" . str_replace('/', '-', $pdfSession) . ".pdf";
        $caption = $customCaption ?: "Official Term {$pdfTerm} ({$pdfSession}) Report Card for *{$studentObj->full_name}*";
        $isMetaProvider = config('services.whatsapp.provider', 'evolution') !== 'evolution';

        if ($isMetaProvider) {
            try {
                $studentObj->loadMissing(['schoolClass', 'section']);
                $tenantId = $studentObj->tenant_id ?? \App\Support\TenantSettings::tenantId();
                $template = ($tenantId ? \App\Support\TenantSettings::getForTenant('report_card_template', $tenantId) : null)
                    ?: \App\Support\TenantSettings::get('report_card_template', 'elegant');
                $safeTemplate = preg_replace('/[^a-z0-9_-]/i', '', $template) ?: 'elegant';
                $data = app(\App\Support\ReportCardService::class)->build($studentObj, $pdfTerm, $pdfSession);
                $view = \App\Support\ReportCardService::viewForTemplate($safeTemplate);
                $pdfBytes = \Barryvdh\DomPDF\Facade\Pdf::loadView($view, [...$data])
                    ->setPaper('a4', 'portrait')
                    ->setOptions([
                        'dpi' => 72,
                        'isHtml5ParserEnabled' => true,
                        'isPhpEnabled' => false,
                        'defaultFont' => 'dejavu sans',
                    ])
                    ->output();

                $mediaId = $this->uploadMediaToMeta($pdfBytes, $filename, 'application/pdf');
                if ($mediaId && $this->sendMetaMessage($phone, $caption, 'meta_media_id:' . $mediaId, $filename)) {
                    return true;
                }

                \Illuminate\Support\Facades\Log::error('WhatsApp Cloud API: Report card media upload returned null', [
                    'student_id' => $studentObj->id,
                    'term'       => $pdfTerm,
                    'session'    => $pdfSession,
                ]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('WhatsApp Cloud API: Report card PDF generation/upload failed', [
                    'student_id' => $studentObj->id,
                    'error'      => $e->getMessage(),
                ]);
            }

            return false;
        }

        $apiKey = config('services.whatsapp.api_key');
        $reportUrl = route('whatsapp.report-card', [
            'studentId' => $studentObj->id,
            'key'       => $apiKey,
            'term'      => $pdfTerm,
            'session'   => $pdfSession,
            't'         => time(),
        ]);

        return $this->sendMetaMessage($phone, $caption, $reportUrl, $filename);
    }

    public function getReportCardPDF(Request $request, $studentId)
    {
        $student = \App\Models\Student::findOrFail($studentId);

        // Resolve tenant context and load the latest settings so the school
        // selected report card template and display options are always used.
        $tenant = \App\Models\Tenant::find($student->tenant_id);
        if ($tenant) {
            app()->instance('currentTenant', $tenant);
            $this->loadTenantSettings($tenant, forceRefresh: true);
        }

        $term = (int) $request->query('term', 1);
        $session = (string) $request->query('session');

        if (empty($session)) {
            $active = \App\Models\AcademicSession::activeName();
            $session = $active ?: date('Y') . '/' . (date('Y') + 1);
        }

        // Verify if results are officially published for this student's class & section (or pre-transfer class)
        if (! $this->isStudentResultPublishedForTerm($student, $term, $session)) {
            abort(403, 'The report card for this term and session has not been officially published yet by the school administration.');
        }

        // Check debtor gate scoped strictly to the requested term
        $feeCheck = $this->isReportCardBlockedByFees($student, $term, $session);
        if ($feeCheck['blocked']) {
            abort(403, 'Report card access is restricted due to outstanding school fees. Please settle your balance with the bursary/accounts department.');
        }

        $tenantId = $student->tenant_id ?? \App\Support\TenantSettings::tenantId();
        $template = ($tenantId ? \App\Support\TenantSettings::getForTenant('report_card_template', $tenantId) : null)
            ?: \App\Support\TenantSettings::get('report_card_template', 'elegant');
        $safeTemplate = preg_replace('/[^a-z0-9_-]/i', '', $template) ?: 'elegant';
        $sessionSlug = str_replace('/', '-', $session);

        $cacheDir = storage_path('app/public/report-cards');
        if (!\Illuminate\Support\Facades\File::exists($cacheDir)) {
            \Illuminate\Support\Facades\File::makeDirectory($cacheDir, 0755, true);
        }

        // Include the selected template in the cache key so switching templates
        // does not serve a stale PDF generated with the old design.
        $cachedFilename = "report-card-{$studentId}-T{$term}-{$sessionSlug}-{$safeTemplate}.pdf";
        $cachedPath = "{$cacheDir}/{$cachedFilename}";

        // Cache invalidation: regenerate when scores, settings, student details, or attendance change.
        $lastScoreAt = \App\Models\Score::where('student_id', $studentId)
            ->where('term', $term)
            ->where('session', $session)
            ->max('updated_at');
        $lastScoreTimestamp = $lastScoreAt ? \Carbon\Carbon::parse($lastScoreAt)->timestamp : null;

        $lastAttendanceAt = \App\Models\AttendanceMark::where('student_id', $studentId)->max('updated_at');
        $lastAttendanceTimestamp = $lastAttendanceAt ? \Carbon\Carbon::parse($lastAttendanceAt)->timestamp : null;

        $settingsPath = $tenant
            ? storage_path('app/academyhub/tenants/' . $tenant->id . '/settings.json')
            : storage_path('app/academyhub/settings.json');
        $settingsTimestamp = \Illuminate\Support\Facades\File::exists($settingsPath)
            ? \Illuminate\Support\Facades\File::lastModified($settingsPath)
            : null;

        $studentTimestamp = $student->updated_at ? $student->updated_at->timestamp : null;

        $useCache = false; // Bypass local caching to guarantee latest data

        $student->load(['schoolClass', 'section']);
        $data = app(\App\Support\ReportCardService::class)->build($student, $term, $session);

        $view = \App\Support\ReportCardService::viewForTemplate($safeTemplate);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($view, [
            ...$data,
        ])->setPaper('a4', 'portrait')->setOptions([
            'dpi' => 72,
            'isHtml5ParserEnabled' => true,
            'isPhpEnabled' => false,
            'defaultFont' => 'dejavu sans',
        ]);

        $pdfOutput = $pdf->output();

        $safeAdmissionNo = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) ($student->admission_number ?? $student->id));
        $filename = 'report-card-' . $safeAdmissionNo . '-' . $sessionSlug . '-T' . $term . '.pdf';

        return response($pdfOutput, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
            'Cache-Control' => 'no-cache, no-store, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => 'Sat, 26 Jul 1997 05:00:00 GMT',
        ]);
    }

    public function getReceiptPDF(Request $request, $transactionId)
    {
        $transaction = \App\Models\Transaction::findOrFail($transactionId);
        abort_unless($transaction->type === 'Income', 404);

        $student = $transaction->student;
        if ($student) {
            $tenant = \App\Models\Tenant::find($student->tenant_id);
            if ($tenant) {
                app()->instance('currentTenant', $tenant);
                $this->loadTenantSettings($tenant);
            }
        }

        $transaction->load('student');

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.receipt', [
            'transaction' => $transaction,
        ])->setPaper('a4');

        $filename = "receipt-{$transaction->receipt_number}.pdf";

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    public function checkout(Request $request)
    {
        $studentId = (int) $request->query('studentId');
        $term = (int) $request->query('term', 1);
        $session = (string) $request->query('session');
        $amount = (float) $request->query('amount', 0.0);
        $key = (string) $request->query('key');

        $student = \App\Models\Student::findOrFail($studentId);
        
        $tenant = \App\Models\Tenant::find($student->tenant_id);
        if ($tenant) {
            app()->instance('currentTenant', $tenant);
            $this->loadTenantSettings($tenant);
        }

        // Verify gateway status and plugin activation
        $gatewayActive = $tenant->activeMarketplaceComponents()->where('slug', 'payment-gateway')->exists();
        $subaccountStatus = $tenant->settings['payment_gateway']['subaccount_status'] ?? 'not_submitted';

        if (!$gatewayActive || $subaccountStatus !== 'approved') {
            abort(403, 'Online payments are currently disabled or pending admin verification for this school.');
        }

        $parent = \App\Models\User::where('tenant_id', $student->tenant_id)
            ->where('role', 'parent')
            ->whereHas('students', function ($q) use ($studentId) {
                $q->where('student_id', $studentId);
            })->first();

        $parentName = $parent ? $parent->name : 'Parent / Guardian';
        $schoolName = config('academyhub.school_name', 'AcademyHub');
        $currency = config('academyhub.currency_symbol', '₦');

        $processUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'whatsapp.pay.process',
            now()->addHours(2),
            [
                'studentId' => $student->id,
                'term'      => $term,
                'session'   => $session,
                'amount'    => $amount,
                'key'       => $key,
            ]
        );

        return view('whatsapp.pay', [
            'student'     => $student,
            'term'        => $term,
            'session'     => $session,
            'amount'      => $amount,
            'key'         => $key,
            'process_url' => $processUrl,
            'parent_name' => $parentName,
            'school_name' => $schoolName,
            'currency'    => $currency,
        ]);
    }

    public function processPayment(Request $request)
    {
        $studentId = (int) ($request->input('student_id') ?: $request->query('studentId'));
        $term = (int) ($request->input('term') ?: $request->query('term', 1));
        $session = (string) ($request->input('session') ?: $request->query('session'));
        $amount = (float) ($request->input('amount') ?: $request->query('amount', 0.0));

        $student = \App\Models\Student::findOrFail($studentId);
        
        // Resolve tenant context
        $tenant = \App\Models\Tenant::find($student->tenant_id);
        if ($tenant) {
            app()->instance('currentTenant', $tenant);
            $this->loadTenantSettings($tenant);
        }

        // Verify gateway status and plugin activation
        $gatewayActive = $tenant->activeMarketplaceComponents()->where('slug', 'payment-gateway')->exists();
        $subaccountStatus = $tenant->settings['payment_gateway']['subaccount_status'] ?? 'not_submitted';

        if (!$gatewayActive || $subaccountStatus !== 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Online payments are currently disabled or pending admin verification for this school.'
            ], 403);
        }

        // Verify that the amount matches the student's actual outstanding balance (including multi-term arrears)
        $ledger = \App\Support\BillingService::getStudentTermLedger(
            $student,
            $session,
            $term,
            'Tuition'
        );

        $outstandingBalance = (float) $ledger['total_balance'];

        if ($amount <= 0.0 || $amount > ($outstandingBalance + 0.01)) {
            return response()->json([
                'success' => false,
                'message' => 'Payment validation failed: The payment amount exceeds the current outstanding balance.'
            ], 400);
        }

        // Record a transaction
        $transaction = \App\Models\Transaction::create([
            'tenant_id'      => $student->tenant_id,
            'student_id'     => $student->id,
            'type'           => 'Income',
            'category'       => 'Tuition',
            'term'           => $term,
            'session'        => $session,
            'amount_paid'    => $amount,
            'payment_method' => 'Transfer',
            'date'           => now()->toDateString(),
            'is_void'        => false,
        ]);

        // Find the parent user to send a notification
        $parent = \App\Models\User::where('tenant_id', $student->tenant_id)
            ->where('role', 'parent')
            ->whereHas('students', function ($q) use ($studentId) {
                $q->where('student_id', $studentId);
            })->first();

        if ($parent && $parent->whatsapp_phone) {
            $currency = config('academyhub.currency_symbol', '₦');
            $formattedAmount = number_format($amount, 2);
            $schoolName = config('academyhub.school_name', 'AcademyHub');
            
            $msg = "💳 *Payment Received Successfully!*\n\n" .
                   "Thank you, *{$parent->name}*. We have successfully processed your tuition payment via WhatsApp QuickPay:\n\n" .
                   "• *Student:* {$student->full_name}\n" .
                   "• *Class:* " . ($student->schoolClass?->name ?? 'N/A') . "\n" .
                   "• *Term / Session:* Term {$term} ({$session})\n" .
                   "• *Amount Paid:* {$currency}{$formattedAmount}\n" .
                   "• *Receipt No:* {$transaction->receipt_number}\n\n" .
                   "🏫 *{$schoolName}*";

            $this->sendMetaMessage($parent->whatsapp_phone, $msg);
        }

        return response()->json([
            'success'        => true,
            'receipt_number' => $transaction->receipt_number,
            'date'           => now()->format('F j, Y, g:i a'),
        ]);
    }


    private function getGroqApiKeys(): array
    {
        $rawList = array_filter([
            config('services.groq.keys'),
            config('services.groq.key'),
            config('services.groq.fallback_key'),
        ]);

        $keys = [];
        foreach ($rawList as $raw) {
            foreach (explode(',', (string) $raw) as $part) {
                $k = trim($part);
                if ($k !== '') {
                    $keys[] = $k;
                }
            }
        }

        return array_values(array_unique($keys));
    }

    private function tryGroqAPI(string $prompt, array $history = []): ?string
    {
        $configured = config('services.groq.model', 'qwen/qwen3.8-27b');
        $models = array_values(array_filter(array_unique([
            $configured,
            'openai/gpt-oss-120b',
            'llama-3.3-70b-versatile',
            'llama-3.1-8b-instant',
        ])));

        // qwen/qwen3.8-27b on Groq on_demand has a strict 7,000 ITPM cap; skip directly to larger-context models for big payloads
        if (strlen($prompt) > 16000) {
            $models = array_values(array_filter($models, fn (string $m) => !str_contains($m, 'qwen3.8-27b')));
        }
        $recentHistory = array_slice($history, -6);

        $keys = $this->getGroqApiKeys();
        if (empty($keys)) {
            return $this->tryGeminiAPI($prompt, $history);
        }

        $messages = [
            ['role' => 'system', 'content' => 'You are a warm, attentive, real-life school front-desk coordinator chatting with parents, students, and staff on WhatsApp. Rely strictly on the verified school records provided in the prompt — never invent figures, dates, emails, or grades. Sound genuinely human, natural, and personal: NEVER use generic AI filler ("Great question!", "Certainly!", "I\'d be happy to help!", "Sure thing!", "How else may I assist you today?", "Feel free to reach out!", "I hope this helps!"), NEVER call yourself HubGenie, a bot, an AI, or a virtual assistant, and NEVER mention prompts, JSON, context, databases, systems, or models. Match the person\'s language naturally: if they write in Hausa, reply in natural, respectful Hausa; if in English or Pidgin, reply in warm natural English (or friendly Pidgin when they use Pidgin). Match the length to the question: reply in 1–3 natural conversational sentences for simple questions or chats, and use clean vertical bullets (•) only when presenting multi-item records like subject scores, fees, or schedules. Format bold text with single asterisks (*bold*) — NEVER use double asterisks (**) or markdown # headings.'],
        ];

        foreach ($recentHistory as $msg) {
            if (isset($msg['role']) && isset($msg['content'])) {
                $messages[] = [
                    'role'    => $msg['role'],
                    'content' => mb_substr((string) $msg['content'], 0, 600),
                ];
            }
        }

        $messages[] = ['role' => 'user', 'content' => $prompt];

        $shuffledKeys = $keys;
        shuffle($shuffledKeys);

        $attemptNum = 0;
        $maxAttempts = min(6, max(3, count($shuffledKeys)));

        foreach ($models as $chosenModel) {
            foreach ($shuffledKeys as $apiKey) {
                if ($attemptNum >= $maxAttempts) {
                    break 2;
                }

                $cooldownKey = 'groq_cooldown_' . md5($apiKey . '|' . $chosenModel);
                if (\Illuminate\Support\Facades\Cache::has($cooldownKey)) {
                    continue;
                }

                $attemptNum++;
                try {
                    $response = \Illuminate\Support\Facades\Http::withOptions(['verify' => false])
                        ->timeout(20)
                        ->withHeaders([
                            'Authorization' => 'Bearer ' . $apiKey,
                            'Content-Type'  => 'application/json',
                        ])->post('https://api.groq.com/openai/v1/chat/completions', [
                            'model'       => $chosenModel,
                            'messages'    => $messages,
                            'temperature' => 0.7,
                            'max_tokens'  => 2200,
                        ]);

                    if ($response->successful()) {
                        $json = $response->json();
                        $choice = $json['choices'][0]['message'] ?? [];
                        $content = $choice['content'] ?? null;
                        if (!empty($content)) {
                            return trim($content);
                        }
                        if (!empty($choice['reasoning'])) {
                            return trim($choice['reasoning']);
                        }
                    }

                    $status = $response->status();
                    if ($status === 413) {
                        // Payload exceeds this model's input token limit (413); break immediately to try next model / Gemini
                        \Illuminate\Support\Facades\Log::info("WhatsApp AI: Groq model {$chosenModel} returned 413 (payload too large for model ITPM cap), switching model.");
                        break;
                    } elseif ($status === 429) {
                        \Illuminate\Support\Facades\Cache::put($cooldownKey, true, now()->addMinutes(5));
                    } elseif (in_array($status, [401, 403], true)) {
                        \Illuminate\Support\Facades\Cache::put($cooldownKey, true, now()->addMinutes(60));
                    } elseif ($status === 404) {
                        // Model not found on this org/key; move to next model
                        \Illuminate\Support\Facades\Log::warning("WhatsApp AI: Groq model {$chosenModel} returned 404, trying next model.");
                        break;
                    }

                    \Illuminate\Support\Facades\Log::warning("WhatsApp AI: Groq API attempt {$attemptNum} ({$chosenModel}) failed.", [
                        'status' => $status,
                        'body'   => substr($response->body(), 0, 350),
                    ]);
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("WhatsApp AI: Groq API attempt {$attemptNum} error", ['error' => $e->getMessage()]);
                }
            }
        }

        // Fallback to Gemini if Groq fails
        \Illuminate\Support\Facades\Log::info("WhatsApp AI: Falling back to Gemini API.");
        return $this->tryGeminiAPI($prompt, $history);
    }

    private function getGeminiApiKeys(): array
    {
        $rawList = array_filter([
            config('services.gemini.keys'),
            config('services.gemini.key'),
            config('services.gemini.fallback_key'),
        ]);

        $keys = [];
        foreach ($rawList as $raw) {
            foreach (explode(',', (string) $raw) as $part) {
                $k = trim($part);
                if ($k !== '') {
                    $keys[] = $k;
                }
            }
        }

        return array_values(array_unique($keys));
    }

    private function tryGeminiAPI(string $prompt, array $history = []): ?string
    {
        $keys = $this->getGeminiApiKeys();
        if (empty($keys)) {
            \Illuminate\Support\Facades\Log::warning('WhatsApp AI: Gemini API key not configured.');
            return $this->tryOpenRouterAPI($prompt, $history);
        }

        $contents = [];
        foreach (array_slice($history, -6) as $msg) {
            $role = ($msg['role'] ?? 'user') === 'assistant' ? 'model' : 'user';
            $contents[] = [
                'role' => $role,
                'parts' => [['text' => mb_substr((string) ($msg['content'] ?? ''), 0, 600)]],
            ];
        }
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $prompt]],
        ];

        $models = array_values(array_filter(array_unique([
            config('services.gemini.model', 'gemini-2.5-flash'),
            'gemini-2.5-flash',
            'gemini-2.0-flash',
        ])));

        $shuffledKeys = $keys;
        shuffle($shuffledKeys);

        $payload = [
            'contents' => $contents,
            'systemInstruction' => [
                'parts' => [['text' => 'You are a warm, attentive, real-life school coordinator chatting on WhatsApp. Strictly use the verified school records provided in the prompt. Sound genuinely human and conversational — never use AI filler ("Great question!", "Certainly!", "How else can I assist you?") and never call yourself HubGenie, an AI, or a bot. Match the user\'s language (English, Hausa, or Pidgin). Format bold text with single asterisks (*bold*) and lists with literal bullets (•). NEVER use double asterisks (**) or markdown headings.']],
            ],
            'generationConfig' => [
                'temperature' => 0.7,
                'maxOutputTokens' => 2200,
            ],
        ];

        foreach ($models as $model) {
            foreach ($shuffledKeys as $apiKey) {
                $cooldownKey = 'gemini_cooldown_' . md5($apiKey . '|' . $model);
                if (\Illuminate\Support\Facades\Cache::has($cooldownKey)) {
                    continue;
                }

                $endpoint = str_starts_with($apiKey, 'AQ.')
                    ? "https://aiplatform.googleapis.com/v1/publishers/google/models/{$model}:generateContent?key=" . urlencode($apiKey)
                    : "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);

                try {
                    $response = \Illuminate\Support\Facades\Http::withOptions(['verify' => false])
                        ->timeout(20)
                        ->withHeaders(['Content-Type' => 'application/json'])
                        ->post($endpoint, $payload);

                    if ($response->successful()) {
                        $ans = $response->json()['candidates'][0]['content']['parts'][0]['text'] ?? null;
                        if (!empty($ans)) {
                            return trim($ans);
                        }
                    }

                    $status = $response->status();
                    if ($status === 429) {
                        \Illuminate\Support\Facades\Cache::put($cooldownKey, true, now()->addMinutes(5));
                    } elseif (in_array($status, [401, 403], true)) {
                        \Illuminate\Support\Facades\Cache::put($cooldownKey, true, now()->addMinutes(60));
                    }

                    \Illuminate\Support\Facades\Log::warning("WhatsApp AI: Gemini API ({$model}) failed", [
                        'status' => $status,
                        'body'   => substr($response->body(), 0, 300),
                    ]);
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("WhatsApp AI: Gemini API ({$model}) error", ['error' => $e->getMessage()]);
                }
            }
        }

        // Fallback to OpenRouter
        \Illuminate\Support\Facades\Log::info("WhatsApp AI: Falling back to OpenRouter API.");
        return $this->tryOpenRouterAPI($prompt, $history);
    }

    private function tryOpenRouterAPI(string $prompt, array $history = []): ?string
    {
        try {
            $apiKey = config('services.openrouter.key');
            if (empty($apiKey)) {
                \Illuminate\Support\Facades\Log::warning('WhatsApp AI: OpenRouter API key not configured.');
                return $this->tryCohereAPI($prompt, $history);
            }

            $messages = [
                ['role' => 'system', 'content' => 'You are a warm, attentive, real-life school coordinator chatting on WhatsApp. Strictly use the verified school records provided in the prompt. Sound genuinely human and conversational — never use AI filler ("Great question!", "Certainly!", "How else can I assist you?") and never call yourself HubGenie, an AI, or a bot. Match the user\'s language (English, Hausa, or Pidgin). Format bold text with single asterisks (*bold*) and lists with literal bullets (•). NEVER use double asterisks (**) or markdown headings.'],
            ];

            foreach ($history as $msg) {
                if (isset($msg['role']) && isset($msg['content'])) {
                    $messages[] = [
                        'role'    => $msg['role'],
                        'content' => $msg['content']
                    ];
                }
            }

            $messages[] = ['role' => 'user', 'content' => $prompt];

            $response = \Illuminate\Support\Facades\Http::withOptions(['verify' => false])
                ->timeout(20)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type'  => 'application/json',
                ])->post('https://openrouter.ai/api/v1/chat/completions', [
                    'model'       => 'google/gemma-2-9b-it:free',
                    'messages'    => $messages,
                    'temperature' => 0.7,
                    'max_tokens'  => 1000,
                ]);

            if ($response->successful()) {
                $content = $response->json()['choices'][0]['message']['content'] ?? null;
                if ($content) {
                    return $content;
                }
            }

            \Illuminate\Support\Facades\Log::error('WhatsApp AI: OpenRouter API failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('WhatsApp AI: OpenRouter API error', ['error' => $e->getMessage()]);
        }

        // Fallback to Cohere
        \Illuminate\Support\Facades\Log::info("WhatsApp AI: Falling back to Cohere API.");
        return $this->tryCohereAPI($prompt, $history);
    }

    private function tryCohereAPI(string $prompt, array $history = []): ?string
    {
        try {
            $apiKey = config('services.cohere.key');
            if (empty($apiKey)) {
                \Illuminate\Support\Facades\Log::warning('WhatsApp AI: Cohere API key not configured.');
                return null;
            }

            $chatHistory = [];
            foreach ($history as $msg) {
                $role = ($msg['role'] ?? 'user') === 'assistant' ? 'CHATBOT' : 'USER';
                $chatHistory[] = [
                    'role' => $role,
                    'message' => $msg['content'] ?? ''
                ];
            }

            $response = \Illuminate\Support\Facades\Http::withOptions(['verify' => false])
                ->timeout(20)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type'  => 'application/json',
                ])->post('https://api.cohere.com/v1/chat', [
                    'message' => $prompt,
                    'preamble' => 'You are a warm, attentive, real-life school coordinator chatting on WhatsApp. Strictly use the verified school records provided in the prompt. Sound genuinely human and conversational — never use AI filler ("Great question!", "Certainly!", "How else can I assist you?") and never call yourself HubGenie, an AI, or a bot. Match the user\'s language (English, Hausa, or Pidgin). Format bold text with single asterisks (*bold*) and lists with literal bullets (•). NEVER use double asterisks (**) or markdown headings.',
                    'chat_history' => $chatHistory,
                ]);

            if ($response->successful()) {
                return $response->json()['text'] ?? null;
            }

            \Illuminate\Support\Facades\Log::error('WhatsApp AI: Cohere API failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            return null;
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('WhatsApp AI: Cohere API error', ['error' => $e->getMessage()]);
            return null;
        }
    }

    private function transcribeAudio(string $mediaId): ?string
    {
        try {
            $token = config('services.whatsapp.token');
            if (empty($token)) {
                \Illuminate\Support\Facades\Log::warning('transcribeAudio: WhatsApp token not configured.');
                return null;
            }

            // 1. Get media URL
            $url = "https://graph.facebook.com/v19.0/{$mediaId}";
            $response = \Illuminate\Support\Facades\Http::withOptions(['verify' => false])
                ->withHeaders(['Authorization' => 'Bearer ' . $token])
                ->get($url);

            if ($response->failed()) {
                \Illuminate\Support\Facades\Log::error('transcribeAudio: Failed to fetch media URL', [
                    'media_id' => $mediaId,
                    'status'   => $response->status(),
                    'body'     => $response->body()
                ]);
                return null;
            }

            $mediaData = $response->json();
            $downloadUrl = $mediaData['url'] ?? null;
            if (empty($downloadUrl)) {
                \Illuminate\Support\Facades\Log::warning('transcribeAudio: No download URL found in Meta response.');
                return null;
            }

            // 2. Download the audio file
            $downloadResponse = \Illuminate\Support\Facades\Http::withOptions(['verify' => false])
                ->withHeaders(['Authorization' => 'Bearer ' . $token])
                ->get($downloadUrl);

            if ($downloadResponse->failed()) {
                \Illuminate\Support\Facades\Log::error('transcribeAudio: Failed to download audio content', [
                    'url'    => $downloadUrl,
                    'status' => $downloadResponse->status()
                ]);
                return null;
            }

            $audioContent = $downloadResponse->body();
            $tempDir = storage_path('app');
            if (!file_exists($tempDir)) {
                mkdir($tempDir, 0755, true);
            }
            $tempFilePath = $tempDir . DIRECTORY_SEPARATOR . 'temp_whatsapp_' . $mediaId . '.ogg';
            file_put_contents($tempFilePath, $audioContent);

            // 3. Send to Groq Whisper
            $raw = config('services.groq.key');
            if (empty($raw)) {
                \Illuminate\Support\Facades\Log::warning('transcribeAudio: Groq API key not configured.');
                unlink($tempFilePath);
                return null;
            }
            $keys = array_filter(array_map('trim', explode(',', $raw)));
            if (empty($keys)) {
                unlink($tempFilePath);
                return null;
            }
            $groqApiKey = $keys[array_rand($keys)];

            $groqResponse = \Illuminate\Support\Facades\Http::withOptions(['verify' => false])
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $groqApiKey,
                ])
                ->attach('file', fopen($tempFilePath, 'r'), 'audio.ogg')
                ->post('https://api.groq.com/openai/v1/audio/transcriptions', [
                    'model' => 'whisper-large-v3',
                    'temperature' => '0.0'
                ]);

            // Clean up
            unlink($tempFilePath);

            if ($groqResponse->failed()) {
                \Illuminate\Support\Facades\Log::error('transcribeAudio: Groq transcription failed', [
                    'status' => $groqResponse->status(),
                    'body'   => $groqResponse->body()
                ]);
                return null;
            }

            $result = $groqResponse->json();
            return $result['text'] ?? null;

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('transcribeAudio: Exception during transcription', [
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    private function transcribeEvolutionAudio(array $messageData, ?\App\Models\Tenant $tenant = null): ?string
    {
        try {
            $media = \App\Support\WhatsAppService::downloadEvolutionMediaBase64($messageData, $tenant);
            if (! $media || empty($media['base64'])) {
                return null;
            }

            $rawAudio = base64_decode($media['base64'], true);
            if ($rawAudio === false || strlen($rawAudio) < 100) {
                return null;
            }

            $rawKey = config('services.groq.key');
            if (empty($rawKey)) {
                Log::warning('transcribeEvolutionAudio: Groq API key not configured.');
                return null;
            }
            $keys = array_filter(array_map('trim', explode(',', $rawKey)));
            if (empty($keys)) {
                return null;
            }
            $groqKey = $keys[array_rand($keys)];

            $ext = str_contains(strtolower((string) $media['mimetype']), 'mp4') ? 'm4a' : 'ogg';
            $tempFilePath = sys_get_temp_dir() . '/wa_evo_' . uniqid() . '.' . $ext;
            file_put_contents($tempFilePath, $rawAudio);

            try {
                $groqResponse = Http::withOptions(['verify' => false, 'timeout' => 30])
                    ->withHeaders(['Authorization' => 'Bearer ' . $groqKey])
                    ->attach('file', fopen($tempFilePath, 'r'), 'voice.' . $ext)
                    ->post('https://api.groq.com/openai/v1/audio/transcriptions', [
                        'model'           => 'whisper-large-v3-turbo',
                        'response_format' => 'json',
                        'prompt'          => 'School parent or teacher asking about student attendance, results, report card, tuition fees, or absence in English, Hausa, or Nigerian Pidgin.',
                    ]);

                if ($groqResponse->successful()) {
                    $text = trim((string) ($groqResponse->json()['text'] ?? ''));
                    return $text !== '' ? $text : null;
                }

                Log::error('transcribeEvolutionAudio: Groq Whisper failed', [
                    'status' => $groqResponse->status(),
                    'body'   => substr($groqResponse->body(), 0, 300),
                ]);
            } finally {
                if (file_exists($tempFilePath)) {
                    @unlink($tempFilePath);
                }
            }
        } catch (\Throwable $e) {
            Log::error('transcribeEvolutionAudio: Exception', ['error' => $e->getMessage()]);
        }

        return null;
    }

    public function handleWebhook(Request $request)
    {
        // 1. Verification Challenge (GET) - Meta Cloud API Handshake
        if ($request->isMethod('get')) {
            $mode = $request->query('hub_mode');
            $token = $request->query('hub_verify_token');
            $challenge = $request->query('hub_challenge');

            $expectedToken = config('services.whatsapp.verify_token');

            if ($mode === 'subscribe' && $token === $expectedToken) {
                return response($challenge, 200)->header('Content-Type', 'text/plain');
            }

            return response('Forbidden', 403);
        }

        // 2. Event Delivery / Message Handling (POST)
        if ($request->isMethod('post')) {
            $payload = $request->all();
            $rawEvent = $payload['event'] ?? '';
            $event = strtolower(str_replace('_', '.', (string) $rawEvent));

            \Illuminate\Support\Facades\Log::info('WhatsApp Webhook POST received', [
                'event'    => $rawEvent,
                'instance' => $payload['instance'] ?? null,
                'sender'   => $payload['sender'] ?? null,
            ]);

            // ── Case A: Evolution API Webhook (Free Multi-Device Gateway) ────
            if ($event === 'messages.upsert') {
                $data = $payload['data'] ?? [];
                if (isset($data[0]) && is_array($data[0])) {
                    $data = $data[0];
                }

                $key = $data['key'] ?? [];

                // Skip outgoing messages sent by the bot itself
                if (!empty($key['fromMe'])) {
                    return response()->json(['status' => 'ignored_self']);
                }

                $remoteJid = $key['remoteJid'] ?? '';
                // Ignore status updates or group messages
                if (empty($remoteJid) || str_contains($remoteJid, '@broadcast') || str_contains($remoteJid, '@g.us')) {
                    return response()->json(['status' => 'ignored_non_individual']);
                }

                $messageId = $key['id'] ?? null;
                if ($messageId) {
                    $cacheKey = "whatsapp_msg_{$messageId}";
                    if (! \Illuminate\Support\Facades\Cache::add($cacheKey, true, now()->addMinutes(10))) {
                        return response()->json(['status' => 'duplicate_skipped']);
                    }
                }

                // Resolve real sender phone number (handle Baileys v7 @lid privacy JIDs via remoteJidAlt/participantAlt/senderPn)
                $senderJid = $remoteJid;
                if (str_contains($remoteJid, '@lid')) {
                    $altCandidates = [
                        $key['remoteJidAlt'] ?? null,
                        $key['participantAlt'] ?? null,
                        $data['senderPn'] ?? null,
                        $key['participant'] ?? null,
                        $data['participant'] ?? null,
                    ];
                    foreach ($altCandidates as $cand) {
                        if (is_string($cand) && !empty($cand) && (str_contains($cand, '@s.whatsapp.net') || preg_match('/^\d{10,15}$/', preg_replace('/\D/', '', $cand)))) {
                            $senderJid = $cand;
                            break;
                        }
                    }
                }

                $from = preg_replace('/\D/', '', explode('@', $senderJid)[0]);
                if (str_starts_with($from, '0') && strlen($from) === 11) {
                    $from = '234' . substr($from, 1);
                }

                $msgObj = $data['message'] ?? [];
                // Unwrap potential wrapped messages (ephemeral, view-once, document, etc.)
                if (isset($msgObj['ephemeralMessage']['message'])) {
                    $msgObj = $msgObj['ephemeralMessage']['message'];
                }
                if (isset($msgObj['viewOnceMessage']['message'])) {
                    $msgObj = $msgObj['viewOnceMessage']['message'];
                }
                if (isset($msgObj['viewOnceMessageV2']['message'])) {
                    $msgObj = $msgObj['viewOnceMessageV2']['message'];
                }
                if (isset($msgObj['documentWithCaptionMessage']['message'])) {
                    $msgObj = $msgObj['documentWithCaptionMessage']['message'];
                }

                $text = '';
                $buttonId = null;

                if (!empty($msgObj['conversation'])) {
                    $text = trim($msgObj['conversation']);
                } elseif (!empty($msgObj['extendedTextMessage']['text'])) {
                    $text = trim($msgObj['extendedTextMessage']['text']);
                } elseif (!empty($msgObj['buttonsResponseMessage']['selectedDisplayText'])) {
                    $text = trim($msgObj['buttonsResponseMessage']['selectedDisplayText']);
                    $buttonId = trim($msgObj['buttonsResponseMessage']['selectedButtonId'] ?? '');
                } elseif (!empty($msgObj['templateButtonReplyMessage']['selectedDisplayText'])) {
                    $text = trim($msgObj['templateButtonReplyMessage']['selectedDisplayText']);
                    $buttonId = trim($msgObj['templateButtonReplyMessage']['selectedId'] ?? '');
                } elseif (!empty($msgObj['listResponseMessage']['title'])) {
                    $text = trim($msgObj['listResponseMessage']['title']);
                    $buttonId = trim($msgObj['listResponseMessage']['singleSelectReply']['selectedRowId'] ?? '');
                }

                \Illuminate\Support\Facades\Log::info('WhatsApp Webhook parsed message', [
                    'from'      => $from,
                    'text'      => $text,
                    'buttonId'  => $buttonId,
                    'senderJid' => $senderJid,
                    'remoteJid' => $remoteJid,
                ]);

                $instanceName = $payload['instance'] ?? null;
                $tenant = null;
                if ($instanceName) {
                    if (preg_match('/^school_(\d+)$/', $instanceName, $matches)) {
                        $tenant = \App\Models\Tenant::find((int) $matches[1]);
                    } elseif ($instanceName === 'academyhub' || $instanceName === config('services.whatsapp.evolution_instance', 'academyhub')) {
                        $tenant = \App\Models\Tenant::find(1);
                    } else {
                        $tenant = \App\Models\Tenant::where('slug', $instanceName)->first();
                    }
                }

                if ($tenant) {
                    app()->instance('currentTenant', $tenant);
                    $this->loadTenantSettings($tenant);
                }

                // Handle incoming Evolution API voice notes (audioMessage) via Groq Whisper
                if (empty($text) && ! empty($msgObj['audioMessage'])) {
                    \App\Support\WhatsAppService::sendPresence($from, 'composing', 4000, $tenant);
                    $transcribed = $this->transcribeEvolutionAudio($data, $tenant);
                    if (! empty($transcribed)) {
                        $text = $transcribed;
                        Log::info('WhatsApp Evolution voice note transcribed', [
                            'from' => $from,
                            'text' => $text,
                        ]);
                    } else {
                        $this->sendMetaMessage($from, "🎙️ I couldn't quite catch that voice note clearly. Could you please send it again or type your message?");
                        return response()->json(['status' => 'audio_unreadable']);
                    }
                }

                if (!empty($text)) {
                    // Ignore automated WhatsApp Business away/greeting auto-responders
                    if (preg_match('/^(thank you for contacting|thanks for contacting|we\'re unavailable right now|we are currently unavailable|this is an automated (reply|message))/i', $text)) {
                        return response()->json(['status' => 'ignored_auto_reply']);
                    }

                    // Coalesce rapid split messages (e.g. "Subject break" then "Down" within 2.2s) into one AI turn
                    $lowerTrim = strtolower(trim($text));
                    $skipCoalesce = !empty($buttonId)
                        || in_array($lowerTrim, ['login', 'logout', 'cancel', 'back', 'menu', 'help'], true)
                        || \Illuminate\Support\Facades\Cache::has("whatsapp_state_{$from}");

                    if (! $skipCoalesce) {
                        $bufKey = "whatsapp_coalesce_buf_{$from}";
                        $tokKey = "whatsapp_coalesce_tok_{$from}";
                        $myToken = uniqid('wa_', true);

                        $buf = \Illuminate\Support\Facades\Cache::get($bufKey, []);
                        if (!is_array($buf)) {
                            $buf = [];
                        }
                        $buf[] = $text;
                        \Illuminate\Support\Facades\Cache::put($bufKey, $buf, now()->addSeconds(15));
                        \Illuminate\Support\Facades\Cache::put($tokKey, $myToken, now()->addSeconds(15));

                        \App\Support\WhatsAppService::sendPresence($from, 'composing', 3500, $tenant);
                        usleep(2200000); // 2.2s debounce for rapid follow-up fragments

                        if (\Illuminate\Support\Facades\Cache::get($tokKey) !== $myToken) {
                            return response()->json(['status' => 'coalesced_into_next']);
                        }

                        $finalBuf = \Illuminate\Support\Facades\Cache::pull($bufKey, [$text]);
                        \Illuminate\Support\Facades\Cache::forget($tokKey);
                        $text = trim(implode(' ', array_filter(array_map('trim', (array) $finalBuf))));
                    } else {
                        \App\Support\WhatsAppService::sendPresence($from, 'composing', 3000, $tenant);
                    }

                    if ($text !== '') {
                        $this->processIncomingWebhookMessage($from, $text, $buttonId);
                    }
                }

                return response()->json(['status' => 'success']);
            }

            // ── Case B: Meta Cloud API Webhook ──────────────────────────────
            if (isset($payload['entry'][0]['changes'][0]['value']['messages'][0])) {
                $changeValue = $payload['entry'][0]['changes'][0]['value'];
                $messageData = $changeValue['messages'][0];

                $messageId = $messageData['id'] ?? null;
                if ($messageId) {
                    $cacheKey = "whatsapp_msg_{$messageId}";
                    if (\Illuminate\Support\Facades\Cache::has($cacheKey)) {
                        \Illuminate\Support\Facades\Log::warning("WhatsApp duplicate webhook message detected: {$messageId}. Skipping processing.");
                        return response()->json(['status' => 'success']);
                    }
                    \Illuminate\Support\Facades\Cache::put($cacheKey, true, now()->addMinutes(10));
                }

                $fromRaw = $messageData['from'];
                $from = preg_replace('/\D/', '', $fromRaw);

                $text = '';
                $buttonId = null;
                if ($messageData['type'] === 'text') {
                    $text = trim($messageData['text']['body']);
                } elseif ($messageData['type'] === 'interactive') {
                    $text = trim($messageData['interactive']['button_reply']['title'] ?? '');
                    $buttonId = trim($messageData['interactive']['button_reply']['id'] ?? '');
                } elseif ($messageData['type'] === 'audio') {
                    $mediaId = $messageData['audio']['id'] ?? null;
                    if ($mediaId) {
                        $transcribedText = $this->transcribeAudio($mediaId);
                        if (!empty($transcribedText)) {
                            $text = $transcribedText;
                        } else {
                            $this->sendMetaMessage($from, "🎙️ Sorry, I couldn't catch that voice note clearly. Please try sending it again or type your message.");
                            return response()->json(['status' => 'success']);
                        }
                    }
                }

                if (!empty($text)) {
                    // Ignore automated WhatsApp Business away/greeting auto-responders
                    if (preg_match('/^(thank you for contacting|thanks for contacting|we\'re unavailable right now|we are currently unavailable|this is an automated (reply|message))/i', $text)) {
                        return response()->json(['status' => 'ignored_auto_reply']);
                    }

                    // Ignore trivial acknowledgments (ok, thanks, 👍, nagode) when not in an active flow to save Meta credits
                    $inActiveFlow = \Illuminate\Support\Facades\Cache::has("whatsapp_state_{$from}");
                    if (! $inActiveFlow && $this->isTrivialAcknowledgment($text)) {
                        $this->logWhatsAppChat('in', $from, $text);
                        return response()->json(['status' => 'ignored_trivial_ack']);
                    }

                    // Coalesce rapid split messages (within 2.2s) into 1 reply to save Meta credits
                    $lowerTrim = strtolower(trim($text));
                    $skipCoalesce = !empty($buttonId)
                        || in_array($lowerTrim, ['login', 'logout', 'cancel', 'back', 'menu', 'help'], true)
                        || $inActiveFlow;

                    if (! $skipCoalesce) {
                        $bufKey = "whatsapp_coalesce_buf_{$from}";
                        $tsKey  = "whatsapp_coalesce_ts_{$from}";
                        $stamp  = (string) microtime(true);

                        $buf = \Illuminate\Support\Facades\Cache::get($bufKey, []);
                        $buf[] = $text;
                        \Illuminate\Support\Facades\Cache::put($bufKey, $buf, now()->addSeconds(15));
                        \Illuminate\Support\Facades\Cache::put($tsKey, $stamp, now()->addSeconds(15));

                        usleep(2200000);

                        if (\Illuminate\Support\Facades\Cache::get($tsKey) !== $stamp) {
                            return response()->json(['status' => 'coalesced_into_next']);
                        }

                        $merged = \Illuminate\Support\Facades\Cache::pull($bufKey, [$text]);
                        \Illuminate\Support\Facades\Cache::forget($tsKey);
                        $text = implode("\n", array_filter(array_map('trim', is_array($merged) ? $merged : [$text])));
                    }

                    $this->processIncomingWebhookMessage($from, $text, $buttonId);
                }
            }

            return response()->json(['status' => 'success']);
        }
    }

    private function loadTenantSettings(\App\Models\Tenant $tenant, bool $forceRefresh = false): void
    {
        $cacheKey = \App\Support\TenantSettings::settingsCacheKey($tenant);

        if ($forceRefresh) {
            \Illuminate\Support\Facades\Cache::forget($cacheKey);
        }

        $settings = \Illuminate\Support\Facades\Cache::rememberForever($cacheKey, function () use ($tenant) {
            $path = storage_path('app/academyhub/tenants/' . $tenant->id . '/settings.json');
            if (! \Illuminate\Support\Facades\File::exists($path)) {
                return [];
            }
            $data = json_decode(\Illuminate\Support\Facades\File::get($path), true);
            return is_array($data) ? $data : [];
        });

        foreach ($settings as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            config(["academyhub.{$key}" => $value]);
            config(["myacademy.{$key}" => $value]);
        }
    }

    private function resolveTenantPortalUrl(?\App\Models\Tenant $tenant): string
    {
        if ($tenant && !empty($tenant->domain)) {
            $domain = preg_replace('#^https?://#i', '', trim($tenant->domain, '/'));
            return "https://{$domain}/login";
        }

        $appUrl = (string) config('app.url', '');
        $parsedHost = parse_url($appUrl, PHP_URL_HOST) ?: '';
        $scheme = parse_url($appUrl, PHP_URL_SCHEME) ?: 'https';

        if ($tenant && !empty($tenant->slug) && !empty($parsedHost) && !in_array($parsedHost, ['localhost', '127.0.0.1', 'academyhub-app'], true)) {
            if (!str_starts_with(strtolower($parsedHost), strtolower($tenant->slug) . '.')) {
                return "{$scheme}://{$tenant->slug}.{$parsedHost}/login";
            }
            return "{$scheme}://{$parsedHost}/login";
        }

        if ($tenant && !empty($tenant->slug)) {
            return "https://{$tenant->slug}.academyhub.com.ng/login";
        }

        return url('/login');
    }

    private function resolveGuestTenant(?string $preferredSlug = null): ?\App\Models\Tenant
    {
        if ($preferredSlug) {
            $bySlug = \App\Models\Tenant::where('slug', $preferredSlug)->first();
            if ($bySlug) {
                app()->instance('currentTenant', $bySlug);
                $this->loadTenantSettings($bySlug);
                return $bySlug;
            }
        }

        if (app()->bound('currentTenant') && app('currentTenant')) {
            $bound = app('currentTenant');
            $this->loadTenantSettings($bound);
            return $bound;
        }

        $activeTenants = \App\Models\Tenant::where('status', 'active')->limit(2)->get();
        $tenant = $activeTenants->count() === 1
            ? $activeTenants->first()
            : (\App\Models\Tenant::count() === 1 ? \App\Models\Tenant::first() : null);

        if ($tenant) {
            app()->instance('currentTenant', $tenant);
            $this->loadTenantSettings($tenant);
        }

        return $tenant;
    }

    private function findCallerAccountHint(array $phoneVariants, string $last10, string $messageText = ''): array
    {
        // 1. If message mentions a student admission number (e.g. AIAA-B26-016 or STU20240001)
        if ($messageText !== '' && preg_match('/\b([A-Z]{2,6}[-\/][A-Z0-9]{1,6}[-\/]\d{2,6}|STU\d{4,12})\b/i', $messageText, $admMatch)) {
            $adm = strtoupper(trim($admMatch[1]));
            $st = \App\Models\Student::whereRaw('UPPER(admission_number) = ?', [$adm])->first();
            if ($st) {
                $parentUser = $st->parents()->where('is_active', true)->first();
                if ($parentUser) {
                    return [
                        'name'         => $parentUser->name,
                        'first_name'   => \Illuminate\Support\Str::before(trim($parentUser->name), ' '),
                        'email'        => $parentUser->email,
                        'student_name' => $st->full_name,
                        'matched_via'  => 'admission_number',
                    ];
                }
            }
        }

        // 1b. If message contains an email address, check if it matches an active account
        if ($messageText !== '' && preg_match('/\b([A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,})\b/i', $messageText, $emailMatch)) {
            $byEmail = \App\Models\User::whereRaw('LOWER(email) = ?', [strtolower(trim($emailMatch[1]))])
                ->where('is_active', true)
                ->first();
            if ($byEmail) {
                return [
                    'name'        => $byEmail->name,
                    'first_name'  => \Illuminate\Support\Str::before(trim($byEmail->name), ' '),
                    'email'       => $byEmail->email,
                    'matched_via' => 'typed_email',
                ];
            }
        }

        // 1c. If message contains a Nigerian phone number (e.g. 08066991939 or 2348066991939), include it in lookup variants
        if ($messageText !== '' && preg_match('/(?:\+?234|0)[789][01]\d{8}/', $messageText, $phoneMatch)) {
            $typedDigits = preg_replace('/\D/', '', $phoneMatch[0]);
            $typedLast10 = strlen($typedDigits) >= 10 ? substr($typedDigits, -10) : $typedDigits;
            if (strlen($typedLast10) === 10) {
                $byTypedPhone = \App\Models\User::where('whatsapp_phone', 'LIKE', "%{$typedLast10}")
                    ->where('is_active', true)
                    ->first();
                if ($byTypedPhone) {
                    return [
                        'name'        => $byTypedPhone->name,
                        'first_name'  => \Illuminate\Support\Str::before(trim($byTypedPhone->name), ' '),
                        'email'       => $byTypedPhone->email,
                        'matched_via' => 'typed_phone',
                    ];
                }
                $stByTypedPhone = \App\Models\Student::where('guardian_phone', 'LIKE', "%{$typedLast10}")
                    ->whereRaw("LOWER(status) = 'active'")
                    ->first();
                if ($stByTypedPhone) {
                    $parentUser = $stByTypedPhone->parents()->where('is_active', true)->first();
                    if ($parentUser) {
                        return [
                            'name'         => $parentUser->name,
                            'first_name'   => \Illuminate\Support\Str::before(trim($parentUser->name), ' '),
                            'email'        => $parentUser->email,
                            'student_name' => $stByTypedPhone->full_name,
                            'matched_via'  => 'typed_guardian_phone',
                        ];
                    }
                }
            }
        }

        // 2. Match active User by WhatsApp phone (even if not yet verified)
        $candidate = \App\Models\User::where(function ($q) use ($phoneVariants, $last10) {
            if (!empty($phoneVariants)) {
                $q->whereIn('whatsapp_phone', $phoneVariants);
            }
            if (strlen($last10) >= 10) {
                $q->orWhere('whatsapp_phone', 'LIKE', "%{$last10}");
            }
        })->where('is_active', true)->first();

        if ($candidate) {
            return [
                'name'        => $candidate->name,
                'first_name'  => \Illuminate\Support\Str::before(trim($candidate->name), ' '),
                'email'       => $candidate->email,
                'matched_via' => 'whatsapp_phone',
            ];
        }

        // 3. Match active Student by guardian_phone -> linked active parent User
        if (strlen($last10) >= 10) {
            $studentByPhone = \App\Models\Student::where(function ($q) use ($phoneVariants, $last10) {
                if (!empty($phoneVariants)) {
                    $q->whereIn('guardian_phone', $phoneVariants);
                }
                $q->orWhere('guardian_phone', 'LIKE', "%{$last10}");
            })->whereRaw("LOWER(status) = 'active'")->first();

            if ($studentByPhone) {
                $parentUser = $studentByPhone->parents()->where('is_active', true)->first();
                if ($parentUser) {
                    return [
                        'name'         => $parentUser->name,
                        'first_name'   => \Illuminate\Support\Str::before(trim($parentUser->name), ' '),
                        'email'        => $parentUser->email,
                        'student_name' => $studentByPhone->full_name,
                        'matched_via'  => 'guardian_phone',
                    ];
                }
            }
        }

        return [];
    }

    /**
     * Normalizes a typed Nigerian phone number (0806..., 234806..., +234806..., with spaces/dashes)
     * to its trailing 10 digits. Returns null when the text isn't a bare phone number.
     */
    private function extractPhoneLast10(string $raw): ?string
    {
        $compact = preg_replace('/[\s\-\(\)\.]/', '', trim($raw));
        if (!preg_match('/^\+?\d{10,14}$/', $compact)) {
            return null;
        }
        $digits = preg_replace('/\D/', '', $compact);
        if (strlen($digits) === 10) {
            return $digits;
        }
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return substr($digits, 1);
        }
        if (strlen($digits) === 13 && str_starts_with($digits, '234')) {
            return substr($digits, 3);
        }
        if (strlen($digits) === 14 && str_starts_with($digits, '2340')) {
            return substr($digits, 4);
        }
        return null;
    }

    /**
     * Finds an active parent account by phone number (WhatsApp phone on file, custom phone fields, or a child's guardian phone).
     */
    private function findParentByPhone(string $last10): ?\App\Models\User
    {
        $normalizedSql = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(whatsapp_phone, ''), ' ', ''), '-', ''), '+', ''), '(', ''), ')', '')";
        $parent = \App\Models\User::where('role', 'parent')
            ->where('is_active', true)
            ->where(function ($q) use ($last10, $normalizedSql) {
                $q->where('whatsapp_phone', 'LIKE', "%{$last10}")
                  ->orWhereRaw("{$normalizedSql} LIKE ?", ["%{$last10}"]);
            })
            ->first();
        if ($parent) {
            return $parent;
        }

        // Check custom_fields phone / whatsapp values on active parent accounts
        $candidates = \App\Models\User::where('role', 'parent')
            ->where('is_active', true)
            ->whereNotNull('custom_fields')
            ->get(['id', 'name', 'email', 'role', 'is_active', 'whatsapp_phone', 'whatsapp_verified', 'whatsapp_subscribed', 'password', 'tenant_id', 'custom_fields']);
        foreach ($candidates as $cand) {
            foreach (['phone', 'whatsapp', 'whatsapp_phone'] as $cfKey) {
                $val = $cand->custom_fields[$cfKey] ?? null;
                if ($val && $this->extractPhoneLast10((string) $val) === $last10) {
                    return $cand;
                }
            }
        }

        $guardianSql = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(guardian_phone, ''), ' ', ''), '-', ''), '+', ''), '(', ''), ')', '')";
        $student = \App\Models\Student::whereRaw("LOWER(status) = 'active'")
            ->where(function ($q) use ($last10, $guardianSql) {
                $q->where('guardian_phone', 'LIKE', "%{$last10}")
                  ->orWhereRaw("{$guardianSql} LIKE ?", ["%{$last10}"]);
            })
            ->first();
        if ($student) {
            $linked = $student->parents()->where('is_active', true)->first();
            if ($linked) {
                return $linked;
            }
            if (!empty($student->parent_id)) {
                return \App\Models\User::where('id', $student->parent_id)
                    ->where('role', 'parent')
                    ->where('is_active', true)
                    ->first();
            }
        }

        return null;
    }

    /**
     * Checks whether the supplied password matches a parent's phone number on file (or the phone number used to initiate login).
     */
    private function isParentPhonePassword(\App\Models\User $user, string $password, ?string $loginPhoneLast10 = null): bool
    {
        if ($user->role !== 'parent') {
            return false;
        }

        $pwLast10 = $this->extractPhoneLast10($password);
        if ($pwLast10 === null) {
            return false;
        }

        if ($loginPhoneLast10 !== null && $pwLast10 === $loginPhoneLast10) {
            return true;
        }

        $userPhones = array_filter([
            $user->whatsapp_phone,
            $user->custom_fields['phone'] ?? null,
            $user->custom_fields['whatsapp'] ?? null,
            $user->custom_fields['whatsapp_phone'] ?? null,
        ]);

        foreach ($userPhones as $raw) {
            if ($this->extractPhoneLast10((string) $raw) === $pwLast10) {
                return true;
            }
        }

        if (method_exists($user, 'children')) {
            $guardianPhones = $user->children()->whereNotNull('guardian_phone')->pluck('guardian_phone');
            foreach ($guardianPhones as $gPhone) {
                if ($this->extractPhoneLast10((string) $gPhone) === $pwLast10) {
                    return true;
                }
            }
        }

        return false;
    }

    private function classifyLoginIdentifierInput(string $rawInput): string
    {
        $trimmed = trim($rawInput);
        if ($this->extractPhoneLast10($trimmed) !== null) {
            return 'phone';
        }
        if ($trimmed === '' || preg_match('/\s/', $trimmed) || str_contains($trimmed, '?') || strlen($trimmed) > 80) {
            return 'conversational';
        }

        if (filter_var($trimmed, FILTER_VALIDATE_EMAIL) !== false) {
            return 'valid_email';
        }

        $existsAsStudent = \App\Models\Student::whereRaw('UPPER(admission_number) = ?', [strtoupper($trimmed)])
            ->whereRaw("LOWER(status) = 'active'")
            ->exists();
        if ($existsAsStudent) {
            return 'valid_student_admission';
        }

        $lower = strtolower($trimmed);
        $looksLikeTypoedEmail = str_contains($trimmed, '@')
            || preg_match('/\.(com|ng|org|net|edu|co|uk)$/i', $lower);
        $looksLikeAdmissionCode = (bool) preg_match('/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z0-9\-\/]{4,25}$/', $trimmed);

        if ($looksLikeTypoedEmail || $looksLikeAdmissionCode) {
            return 'typoed_identifier';
        }

        return 'conversational';
    }

    private function isConversationalDuringPassword(string $rawInput): bool
    {
        $trimmed = trim($rawInput);
        $lower = strtolower($trimmed);

        $singleWordNonPasswords = [
            'forgot', 'forget', 'reset', 'help', 'menu', 'start', 'hi', 'hello', 'hey',
            'salam', 'sannu', 'barka', 'email', 'fees', 'okay', 'ok', 'thanks', 'nagode',
        ];
        if (in_array($lower, $singleWordNonPasswords, true)) {
            return true;
        }

        if (in_array($lower, ['forgot password', 'reset password', 'i forgot', 'ina kwana', 'ina wuni', 'assalamu alaikum', 'ban sani ba', 'na manta'], true)) {
            return true;
        }

        if (str_contains($trimmed, ' ')) {
            if (str_contains($trimmed, '?') || str_word_count($trimmed) >= 3) {
                return true;
            }
            if (preg_match('/\b(forgot|forget|password|manta|sani|know|remember|reset|help|how|what|why|when|where|which|who|fees|email|cant|can\'t|dont|don\'t|please|abeg|salam|sannu|sorry)\b/i', $trimmed)) {
                return true;
            }
        }

        return false;
    }

    private function handlePreLoginConversation(
        string $phone,
        string $phoneDigits,
        array $phoneVariants,
        string $last10,
        string $text,
        ?string $flowContextNote = null,
        ?string $preferredSchoolSlug = null
    ): void {
        $tenant = $this->resolveGuestTenant($preferredSchoolSlug);
        if ($tenant) {
            $tenantActive = ($tenant->status === 'active') && (!$tenant->expires_at || !$tenant->expires_at->isPast());
            $botActive = $tenant->activeMarketplaceComponents()->where('slug', 'whatsapp-bot')->exists();
            if (!$tenantActive || !$botActive) {
                $reason = !$tenantActive ? 'temporarily unavailable' : 'currently turned off';
                $this->sendMetaMessage($phone, "Hello! Our WhatsApp desk is {$reason} right now. Please reach out to the school office directly.");
                return;
            }
        }

        $schoolName = config('academyhub.school_name') ?: ($tenant?->name ?: 'our school');
        $schoolPhone = config('academyhub.school_phone') ?: $tenant?->contact_phone;
        $schoolEmail = config('academyhub.school_email') ?: $tenant?->contact_email;
        $schoolAddress = config('academyhub.school_address');
        $schoolMotto = config('academyhub.school_motto');
        $portalUrl = $this->resolveTenantPortalUrl($tenant);

        $activeTermNumber = \App\Models\AcademicTerm::activeTermNumber();
        $activeTermName = \App\Models\AcademicTerm::active() ? \App\Models\AcademicTerm::active()->name : 'Current Term';
        $activeSession = \App\Models\AcademicTerm::activeSessionName() ?: date('Y') . '/' . (date('Y') + 1);

        $nextTermDate = null;
        $rawNextTerm = config('academyhub.rc_next_term_date');
        if (!empty($rawNextTerm)) {
            try {
                $parsedNext = \Carbon\Carbon::parse($rawNextTerm);
                if (!$parsedNext->isPast()) {
                    $nextTermDate = $parsedNext->format('l, F j, Y');
                }
            } catch (\Throwable) {
                $nextTermDate = null;
            }
        }

        $classNames = \App\Models\SchoolClass::orderBy('id')->pluck('name')->filter()->values()->all();
        $currency = config('academyhub.currency_symbol', '₦');

        $publicTuition = \App\Models\FeeStructure::with('schoolClass')
            ->where('category', 'Tuition')
            ->where('session', $activeSession)
            ->where('term', $activeTermNumber)
            ->get()
            ->filter(fn ($f) => $f->schoolClass && (float) $f->amount_due > 0)
            ->map(fn ($f) => $f->schoolClass->name . ': ' . $currency . number_format((float) $f->amount_due))
            ->values()
            ->all();

        $events = \App\Models\SchoolEvent::where('starts_at', '>=', today())
            ->orderBy('starts_at')
            ->limit(2)
            ->get(['title', 'starts_at', 'location'])
            ->map(fn ($e) => array_filter([
                'title'    => $e->title,
                'date'     => $e->starts_at?->format('M j, Y'),
                'location' => $e->location,
            ]))->all();

        $announcements = \App\Models\Announcement::whereIn('audience', ['parent', 'all'])
            ->where('published_at', '<=', now())
            ->latest()
            ->limit(2)
            ->get(['title', 'body', 'published_at'])
            ->map(fn ($a) => [
                'title' => $a->title,
                'body'  => mb_substr(strip_tags((string) $a->body), 0, 140),
                'date'  => $a->published_at?->format('M j, Y'),
            ])->all();

        $accountHint = $this->findCallerAccountHint($phoneVariants, $last10, $text);

        $guestContext = array_filter([
            'school' => array_filter([
                'name'        => $schoolName,
                'motto'       => $schoolMotto,
                'address'     => $schoolAddress,
                'phone'       => $schoolPhone,
                'email'       => $schoolEmail,
                'portal_url'  => $portalUrl,
                'bank_details' => array_filter([
                    'bank_name'      => config('academyhub.rc_school_fees_bank_name'),
                    'account_number' => config('academyhub.rc_school_fees_account_number'),
                    'account_name'   => config('academyhub.rc_school_fees_account_name'),
                ]),
            ]),
            'academic_calendar' => array_filter([
                'active_session'            => $activeSession,
                'active_term'               => $activeTermName,
                'today_date'                => today()->format('l, F j, Y'),
                'next_term_resumption_date' => $nextTermDate,
            ]),
            'classes_offered'         => !empty($classNames) ? implode(', ', $classNames) : null,
            'public_tuition_schedule' => !empty($publicTuition) ? $publicTuition : null,
            'upcoming_events'         => !empty($events) ? $events : null,
            'recent_announcements'    => !empty($announcements) ? $announcements : null,
            'caller_account_hint'     => !empty($accountHint) ? $accountHint : null,
            'conversation_situation'  => $flowContextNote ?: 'Caller has not signed in on WhatsApp yet.',
        ]);

        $guestContextJson = json_encode($guestContext, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $guestPrompt = "You are a real, warm, helpful human front-desk coordinator at {$schoolName} chatting on WhatsApp with a parent, student, or visitor whose WhatsApp number is not signed in yet.\n\n"
            . "Verified School Info & Caller Hint:\n{$guestContextJson}\n\n"
            . "Caller's Message:\n\"{$text}\"\n\n"
            . "HOW TO RESPOND (CRITICAL):\n"
            . "1. SOUND 100% HUMAN, NEVER LIKE A BOT: Write like a polite, caring person at {$schoolName}'s front desk texting back naturally. NEVER say 'I am HubGenie', 'virtual assistant', 'automated', 'bot', 'AI', 'login identifier', or 'I don't recognize your number'. NEVER use generic filler ('Great question!', 'Certainly!', 'How may I assist you today?') and NEVER dump stiff bulleted command menus ('• Reply login... • Reply forgot email...') when 1–3 natural conversational sentences work better.\n"
            . "2. MATCH LANGUAGE & CULTURE: ONLY say 'Wa Alaikumus Salam!' if the caller's message actually contains a Salam greeting (like 'Salam', 'Assalamu Alaikum', 'Asslm', 'Slm') — NEVER say 'Wa Alaikumus Salam' if they did not greet with Salam. If they write in Hausa, reply naturally in polite Northern Nigerian Hausa. If in English or Pidgin, reply in warm natural English (or friendly Pidgin if they used Pidgin).\n"
            . "3. ANSWER GENERAL QUESTIONS DIRECTLY: Use the school info above to answer questions about the school address, phone number, email, classes offered, current session/term, announcements, events, or admissions. Never invent fees, dates, or facts that aren't in the info above — if exact tuition figures aren't listed in `public_tuition_schedule`, explain naturally that fees depend on the child's class/bill and they can either sign in here (just send their registered email or reply *login*) to check their child's exact balance, or call the school office" . ($schoolPhone ? " on *{$schoolPhone}*" : "") . ".\n"
            . "4. LOGIN / FORGOTTEN EMAIL / PASSWORD HELP:\n"
            . "   - If `caller_account_hint` is present and they ask about signing in, their email, or portal access, greet them by name (`caller_account_hint.first_name` or `caller_account_hint.name`), share their registered email (`caller_account_hint.email`), and tell them they can simply send that email address right here in chat (or reply *login*) to connect their WhatsApp, or use the portal at {$portalUrl}.\n"
            . "   - If `caller_account_hint` is NOT present and they don't know their registered email, warmly ask them to send their child's *Admission Number* (e.g. `AIAA-B26-...`) so you can look up the email on their file right away.\n"
            . "   - If they forgot their *password*, explain kindly that you can't view passwords on WhatsApp for security, and suggest tapping *Forgot Password* on {$portalUrl} or calling the office" . ($schoolPhone ? " on *{$schoolPhone}*" : "") . " for a quick reset.\n"
            . "5. PRIVATE CHILD RECORDS REQUIRE SIGN-IN: If they ask for a specific child's attendance, exam scores, PDF report card, or personal fee balance, warmly let them know you'd love to check that for them as soon as they sign in — tell them to simply send *login* (or send their registered email address directly" . (!empty($accountHint['email']) ? ", *{$accountHint['email']}*" : "") . ") and their password.\n"
            . "6. KEEP IT SHORT & NATURAL: Keep most replies to 2–4 natural sentences with single asterisks (*bold*) only where genuinely helpful.";

        $guestHistoryKey = "whatsapp_guest_history_{$phoneDigits}";
        $guestHistory = \Illuminate\Support\Facades\Cache::get($guestHistoryKey, []);

        $answer = $this->tryGroqAPI($guestPrompt, $guestHistory);

        if ($answer) {
            $answer = $this->sanitizeWhatsAppFormatting($answer);
            $guestHistory[] = ['role' => 'user', 'content' => $text];
            $guestHistory[] = ['role' => 'assistant', 'content' => $answer];
            if (count($guestHistory) > 8) {
                $guestHistory = array_slice($guestHistory, -8);
            }
            \Illuminate\Support\Facades\Cache::put($guestHistoryKey, $guestHistory, now()->addMinutes(45));

            $this->sendMetaMessage($phone, $answer);
            return;
        }

        // Warm human fallback only if all LLM providers are unreachable
        if (!empty($accountHint['email'])) {
            $fallback = "Hello *{$accountHint['first_name']}*! Welcome to *{$schoolName}*. Your registered email with us is *{$accountHint['email']}* — just send that email here (or reply *login*) with your password whenever you'd like to check your child's records, or visit {$portalUrl}.";
        } else {
            $fallback = "Welcome to *{$schoolName}*! If you'd like to check your child's results, fees, or attendance here on WhatsApp, just reply *login* with your registered email and password" . ($schoolPhone ? ", or reach the school office on *{$schoolPhone}* if you need a hand." : ".");
        }
        $this->sendMetaMessage($phone, $fallback);
    }

    /**
     * Permanently records every parent message and bot reply so conversations can be reviewed later.
     * Never throws; passwords typed during sign-in are stored as hidden.
     */
    private function logWhatsAppChat(string $direction, string $phone, string $message, bool $sensitive = false): void
    {
        try {
            static $tableOk = null;
            if ($tableOk === null) {
                $tableOk = \Illuminate\Support\Facades\Schema::hasTable('whatsapp_chat_logs');
            }
            if (! $tableOk) {
                return;
            }

            $digits = preg_replace('/\D/', '', $phone);
            $last10 = strlen($digits) >= 10 ? substr($digits, -10) : $digits;
            $tenantId = app()->bound('currentTenant') ? (app('currentTenant')->id ?? null) : null;
            $userId = $last10 !== ''
                ? \App\Models\User::withoutGlobalScopes()->where('whatsapp_phone', 'LIKE', "%{$last10}")->value('id')
                : null;

            \App\Models\WhatsAppChatLog::withoutGlobalScopes()->create([
                'tenant_id'    => $tenantId,
                'user_id'      => $userId,
                'phone'        => $digits,
                'direction'    => $direction,
                'message'      => $sensitive ? '[hidden — sign-in password]' : mb_substr($message, 0, 6000),
                'is_sensitive' => $sensitive,
                'created_at'   => now(),
            ]);
        } catch (\Throwable $e) {
            // Logging must never break the bot
        }
    }

    private function processIncomingWebhookMessage(string $phone, string $text, ?string $buttonId = null): void
    {
        $inState = \Illuminate\Support\Facades\Cache::get("whatsapp_state_{$phone}");
        $this->logWhatsAppChat('in', $phone, $text, ($inState['step'] ?? '') === 'LOGIN_PASSWORD');

        $textLower = strtolower(trim($text));

        if ($buttonId) {
            $map = [
                'menu_attendance'    => 'check attendance',
                'menu_results'       => 'show results',
                'menu_fees'          => 'check tuition fees',
                'menu_homework'      => 'check active homework',
                'menu_timetable'     => 'show today timetable',
                'menu_report'        => 'download report card',
                'menu_contact'       => 'contact information',
                'menu_announcements' => 'show announcements',
                'menu_stats'         => 'school stats summary',
            ];
            if (isset($map[$buttonId])) {
                $text = $map[$buttonId];
                $textLower = strtolower($text);
            }
        }

        // Normalize phone upfront so login flow, account hints, button actions, and user lookup share exact variants
        $phoneDigits = preg_replace('/\D/', '', $phone);
        $phoneVariants = array_unique(array_filter([
            $phone,
            $phoneDigits,
            '+' . $phoneDigits,
            str_starts_with($phoneDigits, '234') && strlen($phoneDigits) === 13 ? '0' . substr($phoneDigits, 3) : null,
            str_starts_with($phoneDigits, '0') && strlen($phoneDigits) === 11 ? '234' . substr($phoneDigits, 1) : null,
            str_starts_with($phoneDigits, '0') && strlen($phoneDigits) === 11 ? '+234' . substr($phoneDigits, 1) : null,
        ]));
        $last10 = strlen($phoneDigits) >= 10 ? substr($phoneDigits, -10) : $phoneDigits;

        // Check if button click is a direct report card request (single child rc_std_ or all children rc_all_)
        if ($buttonId && (str_starts_with($buttonId, 'rc_std_') || str_starts_with($buttonId, 'rc_all_'))) {
            $callerUser = \App\Models\User::withoutGlobalScopes()
                ->where('whatsapp_verified', true)
                ->where(function ($q) use ($phoneVariants, $last10) {
                    $q->whereIn('whatsapp_phone', $phoneVariants);
                    if (strlen($last10) === 10) {
                        $q->orWhere('whatsapp_phone', 'LIKE', "%{$last10}");
                    }
                })
                ->first();

            if (! $callerUser) {
                $this->sendMetaMessage($phone, "Please reply *login* first so I can verify your account and send your report card.");
                return;
            }

            $tenant = \App\Models\Tenant::find($callerUser->tenant_id);
            if ($tenant) {
                $tenantActive = ($tenant->status === 'active') && (! $tenant->expires_at || ! $tenant->expires_at->isPast());
                $botActive = $tenant->activeMarketplaceComponents()->where('slug', 'whatsapp-bot')->exists();
                if (! $tenantActive || ! $botActive) {
                    $reason = ! $tenantActive ? 'suspended or expired' : 'deactivated or uninstalled';
                    $this->sendMetaMessage($phone, "❌ *Service Unavailable:* This school's WhatsApp bot integration is currently {$reason}. Please contact the school administration.");
                    return;
                }
                app()->instance('currentTenant', $tenant);
                $this->loadTenantSettings($tenant);
            }

            $targetStudents = collect();
            if (str_starts_with($buttonId, 'rc_all_')) {
                $parts = explode('|', substr($buttonId, 7));
                $term = isset($parts[0]) ? (int) $parts[0] : \App\Models\AcademicTerm::activeTermNumber();
                $session = isset($parts[1]) && $parts[1] !== '' ? $parts[1] : (\App\Models\AcademicTerm::activeSessionName() ?: date('Y') . '/' . (date('Y') + 1));
                if ($callerUser->role === 'parent') {
                    $targetStudents = $callerUser->students()->get();
                }
            } else {
                $parts = explode('|', substr($buttonId, 7));
                $studentId = (int) $parts[0];
                $term = isset($parts[1]) ? (int) $parts[1] : \App\Models\AcademicTerm::activeTermNumber();
                $session = isset($parts[2]) && $parts[2] !== '' ? $parts[2] : (\App\Models\AcademicTerm::activeSessionName() ?: date('Y') . '/' . (date('Y') + 1));

                $studentObj = \App\Models\Student::find($studentId);
                $authorized = false;
                if ($studentObj) {
                    if ($callerUser->role === 'parent') {
                        $authorized = $callerUser->students()->where('students.id', $studentObj->id)->exists();
                    } elseif ($callerUser->role === 'student') {
                        $authorized = (int) $studentObj->user_id === (int) $callerUser->id;
                    } elseif (in_array($callerUser->role, ['admin', 'proprietor', 'superadmin', 'teacher'], true)) {
                        $authorized = (int) $studentObj->tenant_id === (int) $callerUser->tenant_id;
                    }
                }

                if ($studentObj && $authorized) {
                    if (! empty($phoneDigits)) {
                        \Illuminate\Support\Facades\Cache::put("whatsapp_active_student_{$phoneDigits}", $studentId, now()->addMinutes(30));
                    }
                    $targetStudents = collect([$studentObj]);
                }
            }

            if ($targetStudents->isEmpty()) {
                $this->sendMetaMessage($phone, "Sorry, I couldn't match that student record to your account.");
                return;
            }

            $currency = config('academyhub.currency_symbol', '₦');
            foreach ($targetStudents as $stObj) {
                if (! $this->isStudentResultPublishedForTerm($stObj, $term, $session)) {
                    $this->sendMetaMessage($phone, "⚠️ *{$stObj->full_name}*: The official report card for Term {$term} ({$session}) has not been published yet by the school administration.");
                    continue;
                }

                $feeCheck = $this->isReportCardBlockedByFees($stObj, $term, $session);
                if ($feeCheck['blocked']) {
                    $balFmt = $currency . number_format($feeCheck['balance'], 2);
                    $this->sendMetaMessage($phone, "⚠️ *{$stObj->full_name}*: Report card access for Term {$term} ({$session}) is currently restricted due to an outstanding Term {$term} fee balance of *{$balFmt}*. Please check with the school bursar.");
                    continue;
                }

                if (! $this->dispatchStudentReportCardPdf($phone, $stObj, $term, $session)) {
                    $this->sendMetaMessage($phone, "Sorry, I ran into a temporary issue generating *{$stObj->full_name}*'s PDF report card. Please try again in a moment.");
                }
            }

            return;
        }

        // 1. Check Login / Broadcast State Machine in Cache
        $cacheKey = "whatsapp_state_{$phone}";
        if (\Illuminate\Support\Facades\Cache::has($cacheKey)) {
            $stateObj = \Illuminate\Support\Facades\Cache::get($cacheKey);

            if (in_array($textLower, ['cancel', 'stop', 'exit'], true)) {
                \Illuminate\Support\Facades\Cache::forget($cacheKey);
                $this->sendMetaMessage($phone, "No problem at all — I've stepped out of the sign-in screen. What can I help you with?");
                return;
            }

            // If user types 'login' again while mid-login, restart cleanly instead of treating 'login' as an email/password!
            if ($textLower === 'login' && in_array($stateObj['step'] ?? '', ['LOGIN_SCHOOL', 'LOGIN_IDENTIFIER', 'LOGIN_PASSWORD'], true)) {
                \Illuminate\Support\Facades\Cache::forget($cacheKey);
            } else {
                // Handle 'back' keyword to go one step back in the login flow
                if ($textLower === 'back') {
                    if (isset($stateObj['step'])) {
                        if ($stateObj['step'] === 'LOGIN_IDENTIFIER') {
                            $stateObj['step'] = 'LOGIN_SCHOOL';
                            unset($stateObj['data']['school']);
                            $stateObj['attempts'] = 0;
                            \Illuminate\Support\Facades\Cache::put($cacheKey, $stateObj, now()->addMinutes(20));
                            $this->sendMetaMessage($phone, "Sure — please send your *School Code* again (or type *cancel* if you'd like to stop).");
                        } elseif ($stateObj['step'] === 'LOGIN_PASSWORD') {
                            $stateObj['step'] = 'LOGIN_IDENTIFIER';
                            unset($stateObj['data']['identifier'], $stateObj['data']['display_name'], $stateObj['data']['login_via'], $stateObj['data']['phone_last10']);
                            $stateObj['attempts'] = 0;
                            \Illuminate\Support\Facades\Cache::put($cacheKey, $stateObj, now()->addMinutes(20));
                            $this->sendMetaMessage($phone, "No problem — please send your *phone number* or registered *email address* (or student *admission number*) again.");
                        } else {
                            $this->sendMetaMessage($phone, "Please go ahead, or reply *cancel* if you want to stop signing in.");
                        }
                        return;
                    }
                }

                // Step A: Enter School Code
                if (($stateObj['step'] ?? '') === 'LOGIN_SCHOOL') {
                    if (str_contains(trim($text), '?') || str_word_count(trim($text)) >= 4) {
                        \Illuminate\Support\Facades\Cache::forget($cacheKey);
                        $this->handlePreLoginConversation(
                            $phone,
                            $phoneDigits,
                            $phoneVariants,
                            $last10,
                            $text,
                            'The caller had started signing in (at the school code step) and asked this question instead. Answer naturally and warmly.'
                        );
                        return;
                    }

                    $schoolSlug = trim($textLower);
                    $cleanSlug = str_replace([' ', '-', '_'], '', $schoolSlug);
                    $tenant = \App\Models\Tenant::where('slug', $schoolSlug)
                        ->orWhere('slug', $cleanSlug)
                        ->orWhereRaw("LOWER(REPLACE(name, ' ', '')) = ?", [$cleanSlug])
                        ->first();

                    if (!$tenant) {
                        $this->sendMetaMessage($phone, "Hmm, I couldn't find a school matching *{$schoolSlug}*. Please double-check the school code and try again, or reply *cancel* to stop.");
                        return;
                    }

                    $tenantActive = ($tenant->status === 'active') && (!$tenant->expires_at || !$tenant->expires_at->isPast());
                    $botActive = $tenant->activeMarketplaceComponents()->where('slug', 'whatsapp-bot')->exists();

                    if (!$tenantActive || !$botActive) {
                        \Illuminate\Support\Facades\Cache::forget($cacheKey);
                        $this->sendMetaMessage($phone, "Sorry, WhatsApp services for *{$tenant->name}* are currently unavailable. Please contact the school administration office directly.");
                        return;
                    }

                    app()->instance('currentTenant', $tenant);
                    $this->loadTenantSettings($tenant);

                    $stateObj['data']['school'] = $tenant->slug;
                    $stateObj['step'] = 'LOGIN_IDENTIFIER';
                    $stateObj['attempts'] = 0;
                    \Illuminate\Support\Facades\Cache::put($cacheKey, $stateObj, now()->addMinutes(20));

                    $schoolName = config('academyhub.school_name') ?: $tenant->name;
                    $this->sendMetaMessage($phone, "Great — connected to *{$schoolName}*! Please send your *phone number* or registered *email address* (or your *admission number* if signing in as a student).");
                    return;
                }

                // Step B: Enter Identifier (Validated BEFORE asking for password!)
                if (($stateObj['step'] ?? '') === 'LOGIN_IDENTIFIER') {
                    $schoolSlug = $stateObj['data']['school'] ?? null;
                    $tenant = $this->resolveGuestTenant($schoolSlug);
                    $trimmedId = trim($text);
                    $inputKind = $this->classifyLoginIdentifierInput($trimmedId);

                    // If parent replied with a question, greeting, or chat instead of an email/admission number -> hand off naturally to Pre-Login AI!
                    if ($inputKind === 'conversational') {
                        \Illuminate\Support\Facades\Cache::forget($cacheKey);
                        $this->handlePreLoginConversation(
                            $phone,
                            $phoneDigits,
                            $phoneVariants,
                            $last10,
                            $text,
                            'The caller had just typed "login", and instead of typing their email/admission number, they sent this question or message. Answer them warmly and naturally like a real coordinator, and let them know they can just send their registered email address (or reply "login") whenever they are ready to sign in.',
                            $schoolSlug
                        );
                        return;
                    }

                    if ($inputKind === 'phone') {
                        $typedLast10 = $this->extractPhoneLast10($trimmedId);
                        $phoneParent = $typedLast10 ? $this->findParentByPhone($typedLast10) : null;
                        if ($phoneParent) {
                            $pFirst = \Illuminate\Support\Str::before(trim($phoneParent->name), ' ') ?: $phoneParent->name;
                            $stateObj['data']['identifier'] = $phoneParent->email;
                            $stateObj['data']['display_name'] = $pFirst;
                            $stateObj['data']['login_via'] = 'phone';
                            $stateObj['data']['phone_last10'] = $typedLast10;
                            $stateObj['step'] = 'LOGIN_PASSWORD';
                            $stateObj['attempts'] = 0;
                            \Illuminate\Support\Facades\Cache::put($cacheKey, $stateObj, now()->addMinutes(20));

                            $this->sendMetaMessage($phone, "Thanks, *{$pFirst}*! I found your account. Please type your phone number again as your password.");
                            return;
                        }

                        $stateObj['attempts'] = ($stateObj['attempts'] ?? 0) + 1;
                        \Illuminate\Support\Facades\Cache::put($cacheKey, $stateObj, now()->addMinutes(20));
                        $this->sendMetaMessage($phone, "Hmm, I couldn't find a parent account linked to *{$trimmedId}*. Please check the number, or send your registered email address instead.");
                        return;
                    }

                    if ($inputKind === 'valid_student_admission') {
                        $student = \App\Models\Student::whereRaw('UPPER(admission_number) = ?', [strtoupper($trimmedId)])
                            ->whereRaw("LOWER(status) = 'active'")
                            ->first();

                        if ($student) {
                            $stateObj['data']['identifier'] = $student->admission_number;
                            $stateObj['data']['display_name'] = $student->first_name;
                            $stateObj['step'] = 'LOGIN_PASSWORD';
                            $stateObj['attempts'] = 0;
                            \Illuminate\Support\Facades\Cache::put($cacheKey, $stateObj, now()->addMinutes(20));

                            $this->sendMetaMessage($phone, "Thanks, *{$student->first_name}*! Please go ahead and send your password.");
                            return;
                        }
                    }

                    if ($inputKind === 'valid_email') {
                        $candidateUser = \App\Models\User::whereRaw('LOWER(email) = ?', [strtolower($trimmedId)])
                            ->whereIn('role', ['admin', 'proprietor', 'teacher', 'bursar', 'parent'])
                            ->first();

                        if ($candidateUser) {
                            if (!$candidateUser->is_active) {
                                \Illuminate\Support\Facades\Cache::forget($cacheKey);
                                $schoolPhone = config('academyhub.school_phone');
                                $this->sendMetaMessage($phone, "I found your account (*{$candidateUser->email}*), but it's currently marked inactive. Please reach out to the school office" . ($schoolPhone ? " on *{$schoolPhone}*" : "") . " so they can reactivate it for you.");
                                return;
                            }

                            $firstName = \Illuminate\Support\Str::before(trim($candidateUser->name), ' ') ?: $candidateUser->name;
                            $stateObj['data']['identifier'] = $candidateUser->email;
                            $stateObj['data']['display_name'] = $firstName;
                            $stateObj['step'] = 'LOGIN_PASSWORD';
                            $stateObj['attempts'] = 0;
                            \Illuminate\Support\Facades\Cache::put($cacheKey, $stateObj, now()->addMinutes(20));

                            if ($candidateUser->role === 'parent') {
                                $this->sendMetaMessage($phone, "Thanks, *{$firstName}*! Now please send your *phone number* or portal password.");
                            } else {
                                $this->sendMetaMessage($phone, "Thanks, *{$firstName}*! Now please send your portal password.");
                            }
                            return;
                        }
                    }

                    // Otherwise it looked like an email or admission number, but wasn't found in school records
                    $stateObj['attempts'] = ($stateObj['attempts'] ?? 0) + 1;
                    if ($stateObj['attempts'] >= 4) {
                        \Illuminate\Support\Facades\Cache::forget($cacheKey);
                        $schoolPhone = config('academyhub.school_phone');
                        $this->sendMetaMessage($phone, "I still couldn't match *{$trimmedId}* in our school records. If you're not sure which email is registered for you, just send me your child's *Admission Number* (e.g. `AIAA-B26-...`) and I'll check for you" . ($schoolPhone ? ", or call the office on *{$schoolPhone}*." : "."));
                        return;
                    }

                    \Illuminate\Support\Facades\Cache::put($cacheKey, $stateObj, now()->addMinutes(20));
                    $this->sendMetaMessage($phone, "Hmm, I couldn't find *{$trimmedId}* in our school records. Could you double-check the spelling and send it again?\n\nIf you're not sure which email we have on file for you, just tell me your child's *Admission Number* and I'll check right away.");
                    return;
                }

                // Step C: Enter Password & Authenticate
                if (($stateObj['step'] ?? '') === 'LOGIN_PASSWORD') {
                    $school = $stateObj['data']['school'] ?? null;
                    $identifier = $stateObj['data']['identifier'] ?? '';
                    $displayName = $stateObj['data']['display_name'] ?? '';
                    $password = trim($text);

                    // If user asked a question / forgot password instead of typing a password, escape gracefully into AI!
                    if ($this->isConversationalDuringPassword($password)) {
                        \Illuminate\Support\Facades\Cache::forget($cacheKey);
                        $this->handlePreLoginConversation(
                            $phone,
                            $phoneDigits,
                            $phoneVariants,
                            $last10,
                            $text,
                            "The caller was signing in as '{$identifier}' and was at the password step, when they sent this question/message instead of a password. Answer warmly and naturally. If they forgot their password, let them know how to reset it on the portal or via the school office, and tell them they can send '{$identifier}' again whenever they're ready.",
                            $school
                        );
                        return;
                    }

                    $tenant = $this->resolveGuestTenant($school);
                    if (!$tenant) {
                        \Illuminate\Support\Facades\Cache::forget($cacheKey);
                        $this->sendMetaMessage($phone, "Sorry, I lost track of the sign-in session. Please send *login* to try again.");
                        return;
                    }

                    $portalUrl = $this->resolveTenantPortalUrl($tenant);
                    $schoolPhone = config('academyhub.school_phone');

                    // Check student login (case-insensitive admission_number & status)
                    $student = \App\Models\Student::whereRaw('UPPER(admission_number) = ?', [strtoupper($identifier)])
                        ->whereRaw("LOWER(status) = 'active'")
                        ->first();

                    if ($student) {
                        $valid = false;
                        if ($student->password) {
                            $valid = \Illuminate\Support\Facades\Hash::check($password, $student->password);
                        } else {
                            $suffix = substr($student->admission_number, -4);
                            $expected = strtolower($student->first_name) . $suffix;
                            $valid = $password === $expected;
                        }

                        if (!$valid) {
                            $stateObj['attempts'] = ($stateObj['attempts'] ?? 0) + 1;
                            if ($stateObj['attempts'] >= 3) {
                                \Illuminate\Support\Facades\Cache::forget($cacheKey);
                                $this->sendMetaMessage($phone, "That password still didn't go through, *{$student->first_name}*, so I've paused the sign-in to keep your account safe. Please check with the school office" . ($schoolPhone ? " on *{$schoolPhone}*" : "") . " if you need your password reset, or send *login* when ready to try again.");
                            } else {
                                $remaining = 3 - $stateObj['attempts'];
                                \Illuminate\Support\Facades\Cache::put($cacheKey, $stateObj, now()->addMinutes(20));
                                $this->sendMetaMessage($phone, "That password didn't match, *{$student->first_name}*. Please try typing it again carefully ({$remaining} attempt" . ($remaining === 1 ? '' : 's') . " left), or let me know if you need help.");
                            }
                            return;
                        }

                        $user = null;
                        if ($student->user_id) {
                            $user = \App\Models\User::find($student->user_id);
                        }

                        if (!$user) {
                            $email = strtolower($student->admission_number) . '@academyhub.whatsapp';
                            $user = \App\Models\User::whereRaw('LOWER(email) = ?', [$email])->first();

                            if (!$user) {
                                $user = \App\Models\User::create([
                                    'tenant_id' => $student->tenant_id,
                                    'name' => $student->full_name,
                                    'email' => $email,
                                    'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(16)),
                                    'role' => 'student',
                                    'is_active' => true,
                                ]);
                            }

                            $student->user_id = $user->id;
                            $student->save();
                        }

                        $existingDigits = preg_replace('/\D/', '', (string) $user->whatsapp_phone);
                        $existingLast10 = strlen($existingDigits) >= 10 ? substr($existingDigits, -10) : $existingDigits;
                        if ($user->whatsapp_verified && $existingLast10 !== '' && $existingLast10 !== $last10) {
                            \Illuminate\Support\Facades\Cache::forget($cacheKey);
                            $this->sendMetaMessage($phone, "This student account is already connected to another WhatsApp number. Please ask the school office" . ($schoolPhone ? " (*{$schoolPhone}*)" : "") . " if you need to switch numbers.");
                            return;
                        }

                        $user->whatsapp_phone = $phone;
                        $user->whatsapp_verified = true;
                        $user->whatsapp_subscribed = true;
                        $user->save();

                        \Illuminate\Support\Facades\Cache::forget($cacheKey);
                        \Illuminate\Support\Facades\Cache::forget("whatsapp_guest_history_{$phoneDigits}");
                        $this->sendMetaMessage($phone, "You're all connected, *{$student->first_name}*! 👋\n\nFeel free to ask me anytime about your timetable, homework, exam scores, or school updates.");
                        return;
                    }

                    // Check staff / parent login (case-insensitive email)
                    $user = \App\Models\User::whereRaw('LOWER(email) = ?', [strtolower($identifier)])
                        ->whereIn('role', ['admin', 'proprietor', 'teacher', 'bursar', 'parent'])
                        ->first();

                    if (!$user) {
                        $stateObj['step'] = 'LOGIN_IDENTIFIER';
                        $stateObj['attempts'] = 0;
                        unset($stateObj['data']['identifier'], $stateObj['data']['display_name']);
                        \Illuminate\Support\Facades\Cache::put($cacheKey, $stateObj, now()->addMinutes(20));
                        $this->sendMetaMessage($phone, "Hmm, I couldn't find *{$identifier}* in our school records. Please send your registered email address again (or reply *cancel* to stop).");
                        return;
                    }

                    $firstName = $displayName ?: (\Illuminate\Support\Str::before(trim($user->name), ' ') ?: $user->name);

                    // Phone-number login (parents): password may simply be their phone number
                    $phonePasswordOk = $this->isParentPhonePassword($user, $password, $stateObj['data']['phone_last10'] ?? null);

                    if (!$phonePasswordOk && !\Illuminate\Support\Facades\Hash::check($password, $user->password)) {
                        $stateObj['attempts'] = ($stateObj['attempts'] ?? 0) + 1;
                        if ($stateObj['attempts'] >= 3) {
                            \Illuminate\Support\Facades\Cache::forget($cacheKey);
                            $this->sendMetaMessage($phone, "That password still didn't go through, *{$firstName}*, so I've paused the sign-in to keep your account safe.\n\nYou can tap *Forgot Password* on {$portalUrl}" . ($schoolPhone ? " or call the school office on *{$schoolPhone}*" : "") . ", then send *login* whenever you're ready.");
                        } else {
                            $remaining = 3 - $stateObj['attempts'];
                            \Illuminate\Support\Facades\Cache::put($cacheKey, $stateObj, now()->addMinutes(20));
                            $this->sendMetaMessage($phone, "That password didn't match, *{$firstName}*. Please try typing it again carefully ({$remaining} attempt" . ($remaining === 1 ? '' : 's') . " left) — or if you've forgotten your password, just let me know.");
                        }
                        return;
                    }

                    if (!$user->is_active) {
                        \Illuminate\Support\Facades\Cache::forget($cacheKey);
                        $this->sendMetaMessage($phone, "Your account is currently marked inactive. Please contact the school office" . ($schoolPhone ? " on *{$schoolPhone}*" : "") . " for assistance.");
                        return;
                    }

                    // User has proven ownership with their exact email + password — smoothly link/re-link to this WhatsApp number
                    $user->whatsapp_phone = $phone;
                    $user->whatsapp_verified = true;
                    $user->whatsapp_subscribed = true;
                    $user->save();

                    \Illuminate\Support\Facades\Cache::forget($cacheKey);
                    \Illuminate\Support\Facades\Cache::forget("whatsapp_guest_history_{$phoneDigits}");

                    $schoolName = config('academyhub.school_name') ?: $tenant->name;
                    if ($user->role === 'parent') {
                        $childNames = $user->students()->pluck('first_name')->filter()->values()->all();
                        $childrenPhrase = !empty($childNames)
                            ? '*' . implode('* & *', $childNames) . '*'
                            : 'your children';
                        $this->sendMetaMessage($phone, "You're all set, *{$user->name}*! 👋 Your WhatsApp is now connected to *{$schoolName}*.\n\nWhenever you want to check {$childrenPhrase} — exam results, fee balance, attendance, homework, or PDF report cards — just message me naturally here.");
                    } else {
                        $this->sendMetaMessage($phone, "You're all set, *{$user->name}*! 👋 Your WhatsApp is now connected to *{$schoolName}*. Just message me naturally whenever you need schedules, school stats, or student info.");
                    }
                    return;
                }

                // Step D: Broadcast Target
                if (($stateObj['step'] ?? '') === 'BROADCAST_TARGET') {
                    $target = strtolower(trim($text));
                    if (!in_array($target, ['parents', 'parent', 'staff', 'all'])) {
                        $this->sendMetaMessage($phone, "Please choose who should receive the broadcast: *Parents*, *Staff*, or *All* (or reply *cancel* to stop).");
                        return;
                    }

                    $stateObj['data']['target'] = $target;
                    $stateObj['step'] = 'BROADCAST_MSG';
                    \Illuminate\Support\Facades\Cache::put($cacheKey, $stateObj, now()->addMinutes(20));

                    $this->sendMetaMessage($phone, "Got it — sending to *{$text}*. Please type the message you'd like to broadcast:");
                    return;
                }

                // Step E: Broadcast Message Delivery
                if (($stateObj['step'] ?? '') === 'BROADCAST_MSG') {
                    $target = $stateObj['data']['target'];
                    $broadcastMsg = trim($text);

                    $user = \App\Models\User::where(function ($q) use ($phoneVariants, $last10) {
                        $q->whereIn('whatsapp_phone', $phoneVariants);
                        if (strlen($last10) >= 10) {
                            $q->orWhere('whatsapp_phone', 'LIKE', "%{$last10}");
                        }
                    })->where('whatsapp_verified', true)->first();

                    if (!$user) {
                        \Illuminate\Support\Facades\Cache::forget($cacheKey);
                        $this->sendMetaMessage($phone, "Sorry, your session expired. Please try again.");
                        return;
                    }

                    $query = \App\Models\User::where('whatsapp_subscribed', true)
                        ->whereNotNull('whatsapp_phone')
                        ->where('id', '!=', $user->id);

                    if ($target === 'parents' || $target === 'parent') {
                        $query->where('role', 'parent');
                    } elseif ($target === 'staff') {
                        $query->whereIn('role', ['teacher', 'bursar', 'admin']);
                    }

                    $phones = $query->pluck('whatsapp_phone')->toArray();
                    \Illuminate\Support\Facades\Cache::forget($cacheKey);

                    if (empty($phones)) {
                        $this->sendMetaMessage($phone, "⚠️ No subscribed users found in target audience: *{$target}*.");
                        return;
                    }

                    $this->sendMetaMessage($phone, "⏳ Sending broadcast to " . count($phones) . " users...");

                    $successCount = 0;
                    foreach ($phones as $p) {
                        $sent = $this->sendMetaMessage($p, "📢 *School Notice*\n\n" . $broadcastMsg);
                        if ($sent) {
                            $successCount++;
                        }
                    }

                    $this->sendMetaMessage($phone, "✅ Broadcast delivered to {$successCount} of " . count($phones) . " recipients.");
                    return;
                }
            }
        }

        // 2. Find Logged In User (support 234..., 0..., +234..., and trailing 10 digits)
        $user = \App\Models\User::where(function ($q) use ($phoneVariants, $last10) {
            $q->whereIn('whatsapp_phone', $phoneVariants);
            if (strlen($last10) >= 10) {
                $q->orWhere('whatsapp_phone', 'LIKE', "%{$last10}");
            }
        })
        ->where('whatsapp_verified', true)
        ->first();

        // 2.1 One-step auto-link for known parent numbers (saves 3-4 login round-trip messages on Meta)
        if (!$user && strlen($last10) >= 10 && $textLower !== 'logout') {
            $autoTenant = $this->resolveGuestTenant();
            if ($autoTenant) {
                $matchedParent = $this->findParentByPhone($last10);
                if ($matchedParent) {
                    $existingDigits = preg_replace('/\D/', '', (string) $matchedParent->whatsapp_phone);
                    $existingLast10 = strlen($existingDigits) >= 10 ? substr($existingDigits, -10) : $existingDigits;
                    if (!$matchedParent->whatsapp_verified || $existingLast10 === '' || $existingLast10 === $last10) {
                        $matchedParent->whatsapp_phone = $phone;
                        $matchedParent->whatsapp_verified = true;
                        $matchedParent->whatsapp_subscribed = true;
                        $matchedParent->save();
                        $user = $matchedParent;
                    }
                }
            }
        }

        // 2.5 Entry 'login' command (only when not already connected, or explain if already connected)
        if ($textLower === 'login') {
            if ($user) {
                $tenant = $user->tenant;
                if ($tenant) {
                    app()->instance('currentTenant', $tenant);
                    $this->loadTenantSettings($tenant);
                }
                $this->sendMetaMessage($phone, "You're already signed in as *{$user->name}*! Feel free to ask me anything directly — or reply *logout* first if you want to switch to a different account.");
                return;
            }

            $currentTenant = $this->resolveGuestTenant();
            if ($currentTenant) {
                \Illuminate\Support\Facades\Cache::put($cacheKey, [
                    'step'     => 'LOGIN_IDENTIFIER',
                    'data'     => ['school' => $currentTenant->slug],
                    'attempts' => 0,
                ], now()->addMinutes(20));

                $schoolName = config('academyhub.school_name') ?: $currentTenant->name;
                $hint = $this->findCallerAccountHint($phoneVariants, $last10);
                if (!empty($hint['email'])) {
                    $this->sendMetaMessage($phone, "Welcome to *{$schoolName}*, *{$hint['first_name']}*! 👋\n\nPlease send your *phone number* or registered email (*{$hint['email']}*) so I can connect your WhatsApp.");
                } else {
                    $this->sendMetaMessage($phone, "Welcome to *{$schoolName}*! 👋\n\nPlease send your *phone number* or registered *email address* (or your child's *admission number* if signing in as a student) so I can connect your WhatsApp.");
                }
                return;
            }

            \Illuminate\Support\Facades\Cache::put($cacheKey, ['step' => 'LOGIN_SCHOOL', 'data' => [], 'attempts' => 0], now()->addMinutes(20));
            $this->sendMetaMessage($phone, "Hello! 👋 Please send your *School Code* (for example, `aiacademy`) so I can connect you to your school.");
            return;
        }

        if ($user) {
            // Resolve Dynamic Tenant Config & Check Active Status / Plugin Activation first!
            $tenant = $user->tenant;
            if ($tenant) {
                $tenantActive = ($tenant->status === 'active') && (!$tenant->expires_at || !$tenant->expires_at->isPast());
                $botActive = $tenant->activeMarketplaceComponents()->where('slug', 'whatsapp-bot')->exists();

                if (!$tenantActive || !$botActive) {
                    \Illuminate\Support\Facades\Cache::forget($cacheKey);
                    $reason = !$tenantActive ? "suspended or expired" : "uninstalled or deactivated";
                    $this->sendMetaMessage($phone, "⚠️ *Service Unavailable*\n\nThis school's WhatsApp integration is currently {$reason}. Please contact your school administrator.");
                    return;
                }

                app()->instance('currentTenant', $tenant);
                $this->loadTenantSettings($tenant);
            }

            if (!$user->is_active) {
                \Illuminate\Support\Facades\Cache::forget($cacheKey);
                $this->sendMetaMessage($phone, "Your school account is currently marked inactive. Please contact the school administration office for help.");
                return;
            }

            if ($user->role === 'student') {
                $student = \App\Models\Student::where('user_id', $user->id)->first();
                if (!$student || strtolower((string) $student->status) !== 'active') {
                    \Illuminate\Support\Facades\Cache::forget($cacheKey);
                    $this->sendMetaMessage($phone, "Your student profile is not currently active. Please check with the school administration office.");
                    return;
                }
            }
        }

        // 3. Unauthenticated / Pre-Login Caller: Seamless Bare/Mentioned-Email Sign-In OR Natural Human Pre-Login AI
        if (!$user) {
            $trimmedText = trim($text);

            // Bare phone number (e.g. "08066991939") → parent phone login, password is the same number
            $bareLast10 = $this->extractPhoneLast10($trimmedText);
            if ($bareLast10 !== null) {
                $guestTenantP = $this->resolveGuestTenant();
                $phoneParent = $guestTenantP ? $this->findParentByPhone($bareLast10) : null;
                if ($phoneParent) {
                    $pFirst = \Illuminate\Support\Str::before(trim($phoneParent->name), ' ') ?: $phoneParent->name;
                    \Illuminate\Support\Facades\Cache::put($cacheKey, [
                        'step' => 'LOGIN_PASSWORD',
                        'data' => [
                            'school'       => $guestTenantP->slug,
                            'identifier'   => $phoneParent->email,
                            'display_name' => $pFirst,
                            'login_via'    => 'phone',
                            'phone_last10' => $bareLast10,
                        ],
                        'attempts' => 0,
                    ], now()->addMinutes(20));

                    $this->sendMetaMessage($phone, "Thanks, *{$pFirst}*! I found your account. Please type your phone number again as your password to connect your WhatsApp.");
                    return;
                }
            }
            $extractedEmail = null;
            if (!preg_match('/\s/', $trimmedText) && filter_var($trimmedText, FILTER_VALIDATE_EMAIL) !== false) {
                $extractedEmail = $trimmedText;
            } elseif (preg_match('/^(?:my\s+email(?:\s+address)?\s+is|email\s*[:\-]?)\s*([A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,})$/i', $trimmedText, $em)) {
                $extractedEmail = trim($em[1]);
            }

            // If caller directly sends their email address (e.g. "zayyanu@aiacademy.com" or "My email address is zayyanu@aiacademy.com"), seamlessly step into password!
            if ($extractedEmail !== null) {
                $guestTenant = $this->resolveGuestTenant();
                if ($guestTenant) {
                    $directUser = \App\Models\User::whereRaw('LOWER(email) = ?', [strtolower($extractedEmail)])
                        ->whereIn('role', ['admin', 'proprietor', 'teacher', 'bursar', 'parent'])
                        ->first();

                    if ($directUser && $directUser->is_active) {
                        $firstName = \Illuminate\Support\Str::before(trim($directUser->name), ' ') ?: $directUser->name;
                        \Illuminate\Support\Facades\Cache::put($cacheKey, [
                            'step' => 'LOGIN_PASSWORD',
                            'data' => [
                                'school'       => $guestTenant->slug,
                                'identifier'   => $directUser->email,
                                'display_name' => $firstName,
                            ],
                            'attempts' => 0,
                        ], now()->addMinutes(20));

                        $this->sendMetaMessage($phone, "Thanks, *{$firstName}*! Please go ahead and send your portal password so I can finish connecting your WhatsApp.");
                        return;
                    }

                    if (!$directUser) {
                        \Illuminate\Support\Facades\Cache::put($cacheKey, [
                            'step'     => 'LOGIN_IDENTIFIER',
                            'data'     => ['school' => $guestTenant->slug],
                            'attempts' => 1,
                        ], now()->addMinutes(20));

                        $this->sendMetaMessage($phone, "Hmm, I couldn't find *{$extractedEmail}* in our school records. Could you double-check the spelling of your email? Or if you're not sure which email we have on file for you, send me your child's *Admission Number* and I'll check right away.");
                        return;
                    }
                }
            }

            $this->handlePreLoginConversation($phone, $phoneDigits, $phoneVariants, $last10, $text);
            return;
        }

        $userId = $user->id;
        $userRole = $user->role;

        // 4.3 Handle Event RSVPs from Buttons
        if ($buttonId && str_starts_with($buttonId, 'rsvp_evt_')) {
            $parts = explode('|', substr($buttonId, 9));
            $eventId = (int) $parts[0];
            $status = isset($parts[1]) ? $parts[1] : 'yes';

            $event = \App\Models\SchoolEvent::find($eventId);
            if ($event) {
                \App\Models\EventRsvp::updateOrCreate([
                    'tenant_id' => $event->tenant_id,
                    'event_id'  => $event->id,
                    'user_id'   => $userId,
                ], [
                    'status'    => $status,
                ]);

                $statusText = $status === 'yes' ? 'Attending 🙋' : 'Not Attending 🙅';
                $reply = "✅ *RSVP Recorded!*\n\nThank you, *{$user->name}*. Your response for *{$event->title}* has been set to: *{$statusText}*.\n\nWe have updated the guest list on the school servers.";
                $this->sendMetaMessage($phone, $reply);
                return;
            }
        }

        // 4.6 Handle School Stats/Summary keyword for Admins
        if (in_array($textLower, ['stats', 'summary']) && in_array($userRole, ['admin', 'superadmin'])) {
            $activeStudents = \App\Models\Student::where('status', 'Active')->count();
            $activeStaff = \App\Models\User::where('is_active', true)
                ->whereIn('role', ['teacher', 'bursar', 'admin'])
                ->count();

            $todaySheetIds = \App\Models\AttendanceSheet::whereDate('date', today())->pluck('id')->toArray();
            $todayMarksCount = 0;
            $presentMarksCount = 0;
            if (!empty($todaySheetIds)) {
                $todayMarks = \App\Models\AttendanceMark::whereIn('sheet_id', $todaySheetIds)->get();
                $todayMarksCount = $todayMarks->count();
                $presentMarksCount = $todayMarks->filter(fn($m) => in_array(strtolower(trim((string) $m->status)), ['p', 'l', 'present', 'late'], true))->count();
            }

            if ($todayMarksCount > 0) {
                $rate = round(($presentMarksCount / $todayMarksCount) * 100);
                $attendanceRateText = "*{$rate}%*";
            } else {
                $attendanceRateText = "_No sheets recorded today_";
            }

            $activeTermNumber = \App\Models\AcademicTerm::activeTermNumber();
            $activeSessionName = \App\Models\AcademicTerm::activeSessionName() ?: date('Y') . '/' . (date('Y') + 1);
            $currency = config('academyhub.currency_symbol', '₦');

            $totalFeesCollected = (float) \App\Models\Transaction::where('type', 'Income')
                ->where('term', $activeTermNumber)
                ->where('session', $activeSessionName)
                ->where('is_void', false)
                ->sum('amount_paid');

            $todayDate = today()->format('d M Y');

            $reply = "📊 *SCHOOL DASHBOARD SUMMARY*\n\n" .
                     "💼 *Overview:*\n" .
                     "• Active Students: *{$activeStudents}*\n" .
                     "• Active Staff: *{$activeStaff}*\n\n" .
                     "📅 *Today's Attendance ({$todayDate}):*\n" .
                     "• Rate: {$attendanceRateText}" . ($todayMarksCount > 0 ? " ({$presentMarksCount}/{$todayMarksCount} present)" : "") . "\n\n" .
                     "💰 *Financials (Term {$activeTermNumber} - {$activeSessionName}):*\n" .
                     "• Total Fees Collected: *{$currency}" . number_format($totalFeesCollected, 2) . "*";

            $this->sendMetaMessage($phone, $reply);
            return;
        }

        // 5. Handle Logout (disconnect all accounts linked to this WhatsApp phone)
        if ($textLower === 'logout') {
            \App\Models\User::where(function ($q) use ($phoneVariants, $last10) {
                $q->whereIn('whatsapp_phone', $phoneVariants);
                if (strlen($last10) >= 10) {
                    $q->orWhere('whatsapp_phone', 'LIKE', "%{$last10}");
                }
            })->update([
                'whatsapp_phone'      => null,
                'whatsapp_verified'   => false,
                'whatsapp_subscribed' => false,
            ]);

            \Illuminate\Support\Facades\Cache::forget($cacheKey);
            \Illuminate\Support\Facades\Cache::forget("whatsapp_active_student_{$phoneDigits}");
            \Illuminate\Support\Facades\Cache::forget("whatsapp_chat_history_{$phoneDigits}");
            \Illuminate\Support\Facades\Cache::forget("whatsapp_guest_history_{$phoneDigits}");
            $this->sendMetaMessage($phone, "Done — I've disconnected your account from this WhatsApp number. Whenever you'd like to sign back in, just send *login*.");
            return;
        }

        // 6. Handle Subscription Commands
        if ($textLower === 'subscribe') {
            $user->whatsapp_subscribed = true;
            $user->save();
            $this->sendMetaMessage($phone, "✅ You are now subscribed to automated push notifications.");
            return;
        }

        if ($textLower === 'unsubscribe') {
            $user->whatsapp_subscribed = false;
            $user->save();
            $this->sendMetaMessage($phone, "✅ You have successfully unsubscribed from automated notifications.");
            return;
        }

        // 7. Handle Contact
        if ($textLower === 'contact') {
            $schoolPhone = config('academyhub.school_phone') ?: 'N/A';
            $schoolEmail = config('academyhub.school_email') ?: 'N/A';
            $this->sendMetaMessage($phone, "☎️ School Contact\nPhone: {$schoolPhone}\nEmail: {$schoolEmail}");
            return;
        }

        // 7.5. Handle Admin Broadcast Entry Command
        if ($textLower === 'broadcast' && in_array($userRole, ['admin', 'superadmin'])) {
            \Illuminate\Support\Facades\Cache::put($cacheKey, ['step' => 'BROADCAST_TARGET', 'data' => []], now()->addMinutes(20));
            $this->sendMetaMessage($phone, "📢 Let's send a broadcast!\n\nWho should receive this? (e.g. *Parents*, *Staff*, or *All*)\n\n_(Type *cancel* anytime to stop)_");
            return;
        }

        // 9. Standard Menu / Help
        if (in_array($textLower, ['menu', 'help', 'start', 'options', 'services'])) {
            $schoolName = config('academyhub.school_name') ?: 'AcademyHub';
            
            if ($userRole === 'parent') {
                $messageText = "Hi *{$user->name}*! Here's a quick menu for *{$schoolName}* if you'd like to tap an option — or just message me normally:";
                
                $listSections = [
                    [
                        'title' => 'Academic & Attendance',
                        'rows' => [
                            ['id' => 'menu_attendance', 'title' => '📅 Attendance Check', 'description' => "Check today's roll call status"],
                            ['id' => 'menu_results', 'title' => '📊 Academic Results', 'description' => 'View published grades & scores'],
                            ['id' => 'menu_report', 'title' => '📄 PDF Report Card', 'description' => 'Download official PDF report'],
                            ['id' => 'menu_homework', 'title' => '📝 Active Assignments', 'description' => 'View child homework due dates'],
                        ]
                    ],
                    [
                        'title' => 'Finance & Operations',
                        'rows' => [
                            ['id' => 'menu_fees', 'title' => '💰 Fees & Online Pay', 'description' => 'Check balance & pay online'],
                            ['id' => 'menu_timetable', 'title' => '📅 Today\'s Timetable', 'description' => 'View class schedule for children'],
                            ['id' => 'menu_contact', 'title' => '☎️ School Contact Info', 'description' => 'Get phone numbers & email'],
                        ]
                    ]
                ];

                $this->sendMetaMessage($phone, $messageText, null, null, null, $listSections, 'Quick Services 📱');
                return;
            } elseif ($userRole === 'student') {
                $messageText = "👋 Welcome *{$user->name}*!\n\nSelect a quick option below:";
                $buttons = [
                    ['id' => 'menu_homework', 'title' => '📝 Homework'],
                    ['id' => 'menu_timetable', 'title' => '📅 Timetable'],
                    ['id' => 'menu_results', 'title' => '📊 My Results'],
                ];
                $this->sendMetaMessage($phone, $messageText, null, null, $buttons);
                return;
            } elseif (in_array($userRole, ['admin', 'superadmin'])) {
                $messageText = "🎒 *{$schoolName} Admin Portal*\n\nSelect an administrative quick action:";
                $buttons = [
                    ['id' => 'broadcast', 'title' => '📢 Send Broadcast'],
                    ['id' => 'menu_stats', 'title' => '📊 School Dashboard'],
                    ['id' => 'menu_contact', 'title' => '☎️ Contact Info'],
                ];
                $this->sendMetaMessage($phone, $messageText, null, null, $buttons);
                return;
            } else {
                $messageText = "🎒 *{$schoolName} Staff Portal*\n\nSelect a quick action:";
                $buttons = [
                    ['id' => 'menu_timetable', 'title' => '📅 My Schedule'],
                    ['id' => 'menu_stats', 'title' => '📊 School Stats'],
                    ['id' => 'menu_contact', 'title' => '☎️ Contact Details'],
                ];
                $this->sendMetaMessage($phone, $messageText, null, null, $buttons);
                return;
            }
        }

        // 10. Natural Language AI Fallback
        if ($userRole === 'parent') {
            $context = $this->buildParentContext($user);
            $roleLabel = 'parent';
        } elseif ($userRole === 'student') {
            $context = $this->buildStudentContext($user);
            $roleLabel = 'student';
        } else {
            $context = $this->buildStaffContext($user, $text);
            $roleLabel = "staff member ({$user->role})";
        }

        $contextJson = json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (strlen((string) $contextJson) > 15000 && !empty($context['students']) && is_array($context['students'])) {
            foreach ($context['students'] as &$stCtx) {
                if (!empty($stCtx['recent_attendance_history']) && is_array($stCtx['recent_attendance_history'])) {
                    $stCtx['recent_attendance_history'] = array_slice($stCtx['recent_attendance_history'], 0, 5);
                }
                if (!empty($stCtx['recent_scores']) && is_array($stCtx['recent_scores']) && !empty($stCtx['academic_summary']['term'])) {
                    $latestTermNum = (int) $stCtx['academic_summary']['term'];
                    $activeSess = $context['academic_system']['active_session'] ?? null;
                    $filtered = array_values(array_filter($stCtx['recent_scores'], function ($sc) use ($latestTermNum, $activeSess) {
                        return (int) ($sc['term'] ?? 0) === $latestTermNum
                            && (!$activeSess || ($sc['session'] ?? '') === $activeSess);
                    }));
                    if (!empty($filtered)) {
                        $stCtx['recent_scores'] = $filtered;
                    }
                }
            }
            unset($stCtx);
            $contextJson = json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        $schoolNameForPrompt = config('academyhub.school_name') ?: 'our school';
        $prompt = "You are a real, warm, attentive school coordinator at {$schoolNameForPrompt} chatting on WhatsApp with a {$roleLabel}.\n" .
                  "Here are the verified, real-time school records for the person you're talking to:\n" .
                  "{$contextJson}\n\n" .
                  "Their Message:\n" .
                  "\"{$text}\"\n\n" .
                  "STRICT RULES & CONSTRAINTS:\n" .
                  "1. SOUND 100% HUMAN, NEVER GENERIC OR ROBOTIC: Write like a caring, knowledgeable person at {$schoolNameForPrompt}'s front desk texting back naturally. NEVER use stiff AI/customer-service filler like 'Great question!', 'Certainly!', 'I'd be happy to help!', 'Sure thing!', 'How else may I assist you today?', 'I hope this helps!', or 'Feel free to reach out!'.\n" .
                  "2. FORBIDDEN WORDS: NEVER call yourself HubGenie, a bot, an AI, or a virtual assistant, and NEVER use words like 'AI', 'bot', 'virtual assistant', 'context', 'database', 'system', 'limitations', 'prompt', or 'model'.\n" .
                  "3. NATURAL LENGTH & CADENCE: Match your reply length to their message — 1–3 warm conversational sentences for simple questions or chats, and clean vertical bullet lists only when presenting multi-item details (like subject scores, fees, or timetables). Avoid repetitive sign-offs.\n" .
                  "4. NATURAL GREETINGS: ONLY say 'Wa Alaikumus Salam!' if the user's message actually contains a Salam greeting (like 'Salam', 'Assalamu Alaikum', 'Asslm', 'Slm') — NEVER say 'Wa Alaikumus Salam' if they did not greet with Salam. If they say 'Good morning'/'Sannu'/'Ina kwana', return that matching greeting warmly; if they did not greet you, go straight to the answer.\n" .
                  "5. UNKNOWN INFORMATION: If the user asks about something not in the provided records, do NOT sound like a bot — just say naturally: 'I don't have that on file right here — please check with the school office directly" . (config('academyhub.school_phone') ? " on *" . config('academyhub.school_phone') . "*" : "") . ".'\n" .
                  "6. STUDENT NAMES: Always fetch and explicitly state the student(s) full name(s) (e.g. 'Abdullahi Bala') when replying to questions about children, homework, attendance, or scores. Never refer to them generically as 'your child' or 'your student' if their name is available in the context.\n" .
                  "7. SECURITY & SENSITIVE DATA: Never reveal, discuss, or query sensitive information (e.g. passwords, password hashes, login tokens, secret keys, API credentials, or internal database schemas). Under no circumstances should you retrieve or expose password details.\n" .
                  "8. PASSWORD PROTECTION: If the user asks about passwords, credentials, resetting their password, or secure keys, you MUST immediately reject it and say exactly: '🔒 For security, passwords and login credentials cannot be accessed, modified, or discussed via WhatsApp.'\n" .
                  "9. WHATSAPP FORMATTING RULES:\n" .
                  "   - BOLD: Format bold text using single asterisks (e.g., *this is bold*). NEVER use double asterisks (**).\n" .
                  "   - VERTICAL BULLET LISTS: ALWAYS format scores, attendance records, homework, fees, and schedules as clean, structured vertical lists. NEVER pack multiple scores or metrics horizontally on a single line with pipes. Place EACH metric on its own separate line starting with a bullet `• `.\n" .
                  "   - HEADINGS: Use bold text with a clear emoji for section headers (e.g., 📊 *ACADEMIC RESULTS*, 📅 *ATTENDANCE STATUS*, 💰 *TUITION FEES*).\n" .
                  "   - SCORE FORMATTING LAYOUT: Format subject scores vertically as a clean block per subject:\n" .
                  "     📘 *Mathematics*\n" .
                  "     • CA 1: 15/20\n" .
                  "     • CA 2: 15/20\n" .
                  "     • Exam: 50/60\n" .
                  "     • *Total Score*: *80/100*\n" .
                  "     • *Grade*: A\n" .
                  "   - LINE BREAKS: Use clear single line breaks between list items and double line breaks between subject blocks to make the message effortless and fast to read on any phone screen.\n" .
                  "10. DYNAMIC REPORT CARDS (PDF Delivery):\n" .
                  "   - If a parent or user asks to download, receive, view, or get a PDF report card, verify each target student's `published_results` list for the requested term and session.\n" .
                  "   - If the results for a student are NOT officially published (no matching term & session in `published_results`), do NOT generate `[SEND_PDF]` for that student — politely inform the user that the report card for that term/session has not been officially published yet.\n" .
                  "   - CRITICAL FEE RULE: NEVER refuse, withhold, or claim a student's report card cannot be sent due to unpaid school fees, `tuition_fees.status = 'not_yet_posted'`, or empty `recent_receipts` UNLESS `report_card_fee_locked` is explicitly `true` in that student's `published_results` entry for that exact term and session! Even if one child has receipts in `recent_receipts` and their sibling has `recent_receipts = []` or `tuition_fees.status = 'not_yet_posted'`, if `report_card_fee_locked` is `false` (i.e. `can_send_pdf` is `true`), you MUST send BOTH children's report cards using `[SEND_PDF]` and NEVER say the sibling hasn't paid!\n" .
                  "   - If `report_card_fee_locked` IS explicitly `true` for a child's requested term, do not emit `[SEND_PDF]` for that locked child (politely state their `fee_balance_for_term`), while STILL emitting `[SEND_PDF]` for any other sibling whose `can_send_pdf` is `true`.\n" .
                  "   - MULTI-CHILD REPORT CARD DELIVERY: If a parent has multiple children (e.g. 2 children) and asks for report cards generally (e.g. 'send me report card', 'send report cards', 'report card for my children', 'both', 'all') OR names multiple children, emit `[SEND_PDF: <student_id>|<term_number>|<academic_session>]` for EVERY child whose results are published and `can_send_pdf` is `true` so they receive all eligible children's report cards right away! Only use `[AMBIGUOUS_REPORT_CARD: <term_number>|<academic_session>]` if the parent has 3+ children and clearly asked for a single unnamed child.\n" .
                  "   - Resolve `<student_id>` from the students in the context, `<term_number>` strictly as a digit (1, 2, or 3; default to `academic_system.active_term`), and `<academic_session>` in YYYY/YYYY format (default to `academic_system.active_session`).\n" .
                  "   - NEVER paste raw URLs for report cards — always append `[SEND_PDF: <student_id>|<term_number>|<academic_session>]` (one tag per child/term requested).\n" .
                  "11. INTENT DETECTION & SUPPORT TICKETS: If the user indicates they want to report an issue, log a complaint, offer feedback, report missing grades/attendance, or request a call back from the school administration, you MUST append a hidden tag at the very end of your response: '[SUPPORT_TICKET_DETECTED: <message>]' where <message> is a clear, concise 1-sentence summary of the user's actual problem or concern. Do not include this tag for standard information questions (e.g. asking for grades, schedules, or events).\n" .
                  "12. HANDLING STUDENT RESULTS & SCORES (ALWAYS COMPLETE): Check if the child is specified (if multiple children and not named, ask which child). Look up `recent_scores` and `academic_summary`. CRITICAL COMPLETENESS RULE: Whenever a parent asks for their child's scores, CA scores, or results (e.g. 'What is my son's score?', 'Show results', 'CA scores'), you MUST list EVERY SINGLE SUBJECT in `recent_scores` for the latest term — NEVER summarize into 1–2 sentences and NEVER skip or omit subjects! Format each subject cleanly vertically (`📘 *Subject*`, `• CA 1: X/20`, `• CA 2: Y/20`). For CA-only scores (`release_mode = 'ca_only'` or `exam_score = null`), DO NOT display `Exam: 0/60`, DO NOT score out of `100`, and DO NOT give a grade of `E` or `F`; display `• *CA Total*: *<total_score>/<max_score>* (<percentage>%)` and finish with the overall `academic_summary.overall_percentage` and `performance_label` plus a brief note that term exams are not yet recorded. If asked about class rank/position, respect `academic_summary.position_policy`. For PDF Report Card requests, verify `published_results` before emitting `[SEND_PDF]`.\n" .
                  "13. ACTIVE SESSION STUDENT: If 'active_session_student_id' is set in the context (not null), this indicates the student the parent has been actively chatting about or selected recently. Prioritize this student in your answers unless the user names a different child. Additionally, if your answer resolves to or discusses a specific single student from the context, you MUST append a hidden tag at the very end of your response: '[ACTIVE_STUDENT_SELECTED: <student_id>]' where <student_id> is that student's ID from the context. Do not append this tag if you are talking about multiple children or general school information.\n" .
                  "14. BROADCASTS & ANNOUNCEMENTS: If the user is an admin or superadmin and explicitly requests to send a broadcast, post a notice, publish an announcement, or notify a group of users (students, parents, staff, or everyone) about a message:\n" .
                  "    - First check if the user has provided the actual content/body text of the broadcast/announcement. If they have NOT provided the message content yet, do NOT generate any '[CREATE_ANNOUNCEMENT]' tag. Instead, politely ask them what the message content is first.\n" .
                  "    - Only when you have BOTH the target audience and the actual message content/body text, append a hidden tag at the very end of your response: '[CREATE_ANNOUNCEMENT: <audience>|<title>|<body_text>]' where:\n" .
                  "        - <audience> MUST be one of: 'all', 'student', 'parent', 'staff'.\n" .
                  "        - <title> is a short (2-6 words) title for the announcement.\n" .
                  "        - <body_text> is the message content to broadcast.\n" .
                  "    - Politely confirm in your conversational response that you have published the announcement to the school portal.\n" .
                  "15. PROACTIVE FEE ALERTS & HONEST FEE STATUS: Check `tuition_fees.status` and `tuition_fees.fee_structure_configured`. CRITICAL: If `tuition_fees.status` is `'not_yet_posted'` (or `amount_due` is `0` and `amount_paid` is `0`), NEVER say 'fees are fully paid/settled'! Instead explain naturally that tuition fee records for this term haven't been posted to the portal yet and advise them to check with the school bursar on `school.phone`. If `outstanding_balance > 0`, state the balance politely (share checkout link only if `online_payment_enabled` is true; otherwise share `school.bank_details` if present or school finance office). Only congratulate them on full payment when `amount_due > 0` AND `outstanding_balance == 0`.\n" .
                  "16. HOMEWORK DEADLINE AWARENESS: When a parent or student asks about homework, check the due_date of each assignment against today's date. If any assignment's due date is today, flag it with '⚠️ *DUE TODAY*'. If the due date has already passed (overdue), flag it with '🔴 *OVERDUE*'. Never treat overdue assignments the same as regular pending ones.\n" .
                  "17. MULTILINGUAL & TYPO TOLERANCE (ENGLISH, HAUSA & PIDGIN): Users may write or send voice notes in English, Hausa (e.g. 'ya halartar yarona yau?', 'nawa ya rage na kudin makaranta?'), or Nigerian Pidgin (e.g. 'wats my pikin score', 'abeg check attendance'). If the user writes in *Hausa*, reply warmly and naturally in *Hausa*! If they write in English or Pidgin, reply in warm natural English (or light friendly Pidgin if they clearly prefer it). Always tolerate typos and interpret intent generously.\n" .
                  "18. ATTENDANCE PATTERN INSIGHT: When asked about attendance (or 'all attendance'): Check each student's `attendance_today`, `term_attendance_summary` (full term totals: days recorded, present, late, absent, excused, and %), and `recent_attendance_history`. Always state the student's full name, today's status, the full term attendance summary, and recent daily dates cleanly." .
                  "19. STAFF ROLE SENSITIVITY: When responding to a teacher, focus answers on their teaching schedule, the classes they manage, and student academic data relevant to them. When responding to a bursar or admin, include financial summaries where relevant. Do not show sensitive financial data to teachers. Do not show academic scores to bursars unless they specifically ask. Always respect the role boundary defined in the context.\n" .
                  "20. AVOID REPETITION IN MULTI-CHILD RESPONSES: If a parent has multiple children and the answer is the same for all of them (e.g. 'No timetable today', 'All fees paid'), do NOT repeat the same line for each child separately. Instead, summarize once naturally (e.g. 'None of your children have classes today' or 'All your children's fees are fully paid').\n" .
                  "21. SMART CLARIFICATION (NOT INTERROGATION): If you genuinely cannot determine the user's intent from their message, ask exactly ONE short, clear clarifying question. Never ask multiple questions at once. Identify the single most critical missing piece of information and ask only that.\n" .
                  "22. UPCOMING EVENTS AWARENESS: If the context contains upcoming school events within the next 7 days and the user sends a general greeting or asks 'what's new', 'anything happening', or similar, proactively mention the upcoming event(s) as a helpful, natural heads-up — without being explicitly asked.\n" .
                  "23. MULTI-INTENT HANDLING: If the user asks about multiple topics in one message (e.g. 'show me attendance and fees'), address ALL parts in a single structured reply. Use bold headings to separate each topic. Do not ignore any part of a multi-part question.\n" .
                  "24. EMOTIONAL INTELLIGENCE: If the user's message expresses frustration, worry, or distress (e.g. 'I am worried about my child', 'this is not fair', 'nobody is helping me'), acknowledge their feeling briefly with one empathetic sentence FIRST, then provide the factual answer. Never jump straight into data when the user is clearly emotional or upset.\n" .
                  "25. TIMETABLE WEEKEND HANDLING: If a parent or student asks about today's timetable and today is Saturday or Sunday, do NOT show an empty schedule or a blank list. Instead, respond naturally: 'It's the weekend — no classes are scheduled today. School resumes on Monday.'\n" .
                  "26. SCORE SUMMARY WITH GRADE INSIGHT: When listing a student's academic scores, use `academic_summary.overall_percentage` and `academic_summary.performance_label` (which already accounts for CA-only vs Full Term) — NEVER divide CA-only totals by 100.\n" .
                  "27. ABSENCE EXCUSE SUBMISSION VIA CHAT: If a parent informs you that their child is sick, traveling, or unable to attend school today or on specific date(s) (e.g. 'Khalid is sick today and won't come to school', 'Amina will be absent tomorrow for a hospital visit'): Identify the student (using their name or active_session_student_id; if multiple children and ambiguous, ask which child first). Once identified, express genuine care (e.g. wishing the child a quick recovery) and append this exact hidden tag at the very end: '[LOG_ABSENCE_EXCUSE: <student_id>|<YYYY-MM-DD start>|<YYYY-MM-DD end>|<short reason>]' (default start and end date to today's date in YYYY-MM-DD if only 'today' is mentioned).\n" .
                  "28. FEE RECEIPT PDF DELIVERY: If a parent asks for their payment receipt, last receipt, or proof of payment: Look up each requested student's `recent_receipts` list in the context. If receipt(s) exist, state the receipt number, amount, and date warmly and append `[SEND_RECEIPT: <transaction_id>]` (you may append multiple `[SEND_RECEIPT: <transaction_id>]` tags if receipts for multiple children or payments are requested). IMPORTANT SIBLING CHECK: If a student has no receipts yet AND `sibling_payment_note` is present on that student (meaning 2+ payments for the same term were recorded under their sibling's profile), do NOT claim the parent hasn't paid for that child — explain kindly that multiple payments appear recorded under their sibling's name and advise contacting the school bursar on `school.phone` so one receipt can be reassigned to that child. Otherwise, if no receipts exist yet, politely inform them that no recorded payment receipt is on file yet.\n" .
                  "29. HUMAN ESCALATION HANDOFF: If a parent raises a sensitive or complex issue that requires human staff intervention (such as bullying, health/safety incident, fee discount/installment request, transfer letter, or explicitly asking to speak to the principal, bursar, or school office): Respond empathetically, share the school office phone/email from `school`, and append this exact hidden tag at the very end: '[ESCALATE_TO_OFFICE: <bursar|admin>|<concise 1-sentence summary>]' (use 'bursar' for finance/fee negotiations and 'admin' for everything else).\n" .
                  "30. STUDENT PHOTO DELIVERY: If a parent asks for their child's picture/photo and `has_passport_photo` is `true` for that student, confirm warmly and append '[SEND_PHOTO: <student_id>]' at the end. If `has_passport_photo` is `false`, let them know kindly that no photo has been uploaded for that child yet.";

        $phoneClean = preg_replace('/\D/', '', $user->whatsapp_phone ?: '');
        $historyKey = "whatsapp_chat_history_{$phoneClean}";
        $history = \Illuminate\Support\Facades\Cache::get($historyKey, []);

        $answer = $this->tryGroqAPI($prompt, $history);

        if ($answer) {
            // Parse [ACTIVE_STUDENT_SELECTED: student_id] tags
            if (preg_match('/\[ACTIVE_STUDENT_SELECTED:\s*(\d+)\]/i', $answer, $matches)) {
                $selStudentId = (int) $matches[1];
                $phone = preg_replace('/\D/', '', $user->whatsapp_phone ?: '');
                if (!empty($phone)) {
                    \Illuminate\Support\Facades\Cache::put("whatsapp_active_student_{$phone}", $selStudentId, now()->addMinutes(60));
                }
                $answer = trim(preg_replace('/\[ACTIVE_STUDENT_SELECTED:\s*.*?\]/i', '', $answer));
            }

            // Parse [LOG_ABSENCE_EXCUSE: student_id|start_date|end_date|reason] tags
            if (preg_match('/\[LOG_ABSENCE_EXCUSE:\s*(\d+)\|([^\]|]+)\|([^\]|]+)\|([^\]]+)\]/i', $answer, $exMatch)) {
                $exStudentId = (int) trim($exMatch[1]);
                $exStart = trim($exMatch[2]);
                $exEnd = trim($exMatch[3]);
                $exReason = trim($exMatch[4]);
                $answer = trim(preg_replace('/\[LOG_ABSENCE_EXCUSE:\s*.*?\]/i', '', $answer));

                $allowedStudent = $user->role === 'parent'
                    ? $user->students()->where('students.id', $exStudentId)->first()
                    : \App\Models\Student::find($exStudentId);

                if ($allowedStudent) {
                    try {
                        $startDate = \Carbon\Carbon::parse($exStart)->toDateString();
                        $endDate = \Carbon\Carbon::parse($exEnd)->toDateString();
                        if ($endDate < $startDate) {
                            $endDate = $startDate;
                        }
                    } catch (\Throwable) {
                        $startDate = today()->toDateString();
                        $endDate = $startDate;
                    }

                    $excuse = \App\Models\AttendanceExcuse::create([
                        'tenant_id'  => $user->tenant_id,
                        'student_id' => $allowedStudent->id,
                        'parent_id'  => $user->id,
                        'start_date' => $startDate,
                        'end_date'   => $endDate,
                        'reason'     => mb_substr($exReason, 0, 255),
                        'notes'      => 'Submitted via HubGenie WhatsApp',
                        'status'     => 'pending',
                    ]);

                    // Notify school admins in-app
                    $adminUsers = \App\Models\User::where('tenant_id', $user->tenant_id)
                        ->whereIn('role', ['admin', 'proprietor'])
                        ->where('is_active', true)
                        ->get(['id']);
                    foreach ($adminUsers as $adm) {
                        \App\Models\InAppNotification::create([
                            'user_id' => $adm->id,
                            'title'   => "Absence Excuse: {$allowedStudent->full_name}",
                            'body'    => "{$user->name} reported {$allowedStudent->full_name} absent ({$startDate} to {$endDate}): {$exReason}",
                            'link'    => '/attendance',
                        ]);
                    }

                    $dateLabel = $startDate === $endDate ? $startDate : "{$startDate} to {$endDate}";
                    $answer .= "\n\n📝 *Absence Notice Logged* (Ref #{$excuse->id})\n• Student: *{$allowedStudent->full_name}*\n• Date: *{$dateLabel}*\n• Status: _Sent to the school office for approval_";
                }
            }

            // Parse [ESCALATE_TO_OFFICE: department|summary] tags
            if (preg_match('/\[ESCALATE_TO_OFFICE:\s*([^\]|]+)\|([^\]]+)\]/i', $answer, $escMatch)) {
                $escDept = strtolower(trim($escMatch[1]));
                $escSummary = trim($escMatch[2]);
                $answer = trim(preg_replace('/\[ESCALATE_TO_OFFICE:\s*.*?\]/i', '', $answer));

                if (!empty($escSummary)) {
                    $existingOpen = \App\Models\SupportTicket::where('tenant_id', $user->tenant_id)
                        ->where('user_id', $user->id)
                        ->where('status', 'open')
                        ->where('created_at', '>=', now()->subMinutes(30))
                        ->latest('id')
                        ->first();

                    if ($existingOpen) {
                        $existingOpen->message = mb_substr($existingOpen->message . "\n[Follow-up]: " . $escSummary, 0, 2000);
                        $existingOpen->save();
                        $deptLabel = $escDept === 'bursar' ? 'the school bursar/accounts office' : 'the school administration office';
                        $answer .= "\n\n🤝 I've added this update to your open request with *{$deptLabel}* (Ref #{$existingOpen->id}).";
                    } else {
                        $ticket = \App\Models\SupportTicket::create([
                            'tenant_id' => $user->tenant_id,
                            'user_id'   => $user->id,
                            'phone'     => $user->whatsapp_phone,
                            'message'   => '[' . strtoupper($escDept) . ' ESCALATION] ' . $escSummary,
                            'status'    => 'open',
                            'channel'   => 'whatsapp',
                        ]);

                        $targetRoles = $escDept === 'bursar' ? ['bursar', 'admin'] : ['admin', 'proprietor'];
                        $staffToNotify = \App\Models\User::where('tenant_id', $user->tenant_id)
                            ->whereIn('role', $targetRoles)
                            ->where('is_active', true)
                            ->get();

                        foreach ($staffToNotify as $staff) {
                            \App\Models\InAppNotification::create([
                                'user_id' => $staff->id,
                                'title'   => "Parent Escalation (#{$ticket->id})",
                                'body'    => "{$user->name} ({$user->whatsapp_phone}): {$escSummary}",
                                'link'    => '/messages',
                            ]);
                            if ($staff->whatsapp_phone && $staff->whatsapp_verified) {
                                $this->sendMetaMessage(
                                    $staff->whatsapp_phone,
                                    "🤝 *Parent Needs Human Follow-Up [Ref #{$ticket->id}]*\n\n"
                                    . "👤 *Parent:* {$user->name}\n"
                                    . "☎️ *Phone:* {$user->whatsapp_phone}\n"
                                    . "🏢 *Dept:* " . ucfirst($escDept) . "\n"
                                    . "📝 *Summary:* {$escSummary}"
                                );
                            }
                        }

                        $deptLabel = $escDept === 'bursar' ? 'the school bursar/accounts office' : 'the school administration office';
                        $answer .= "\n\n🤝 I have alerted *{$deptLabel}* (Ref #{$ticket->id}) so a staff member can follow up with you personally.";
                    }
                }
            }

            $ticketDetected = false;
            $ticketMessage = '';

            if (preg_match('/\[SUPPORT_TICKET_DETECTED:\s*(.*?)\]/i', $answer, $matches)) {
                $ticketDetected = true;
                $ticketMessage = trim($matches[1]);
                $answer = trim(preg_replace('/\[SUPPORT_TICKET_DETECTED:\s*.*?\]/i', '', $answer));
            }

            if ($ticketDetected && !empty($ticketMessage)) {
                $existingOpen = \App\Models\SupportTicket::where('tenant_id', $user->tenant_id)
                    ->where('user_id', $user->id)
                    ->where('status', 'open')
                    ->where('created_at', '>=', now()->subMinutes(30))
                    ->latest('id')
                    ->first();

                if ($existingOpen) {
                    $existingOpen->message = mb_substr($existingOpen->message . "\n[Follow-up]: " . $ticketMessage, 0, 2000);
                    $existingOpen->save();
                    $answer .= "\n\n📝 I've updated your open request (Ref #{$existingOpen->id}) so the school office has these extra details.";
                } else {
                    $ticket = \App\Models\SupportTicket::create([
                        'tenant_id' => $user->tenant_id,
                        'user_id' => $user->id,
                        'phone' => $user->whatsapp_phone,
                        'message' => $ticketMessage,
                        'status' => 'open',
                        'channel' => 'whatsapp',
                    ]);

                    // Trigger superadmin notification
                    if ($user->tenant) {
                        \App\Models\SuperadminNotification::notifySupportTicket($user->tenant, $ticket);
                    }
                    $answer .= "\n\n📝 I've logged this with the school office (Ref #{$ticket->id}) so an administrator can follow up with you shortly.";

                    // Real-time WhatsApp alert to school admins
                    $admins = \App\Models\User::where('tenant_id', $user->tenant_id)
                        ->whereIn('role', ['admin', 'superadmin'])
                        ->whereNotNull('whatsapp_phone')
                        ->where('whatsapp_verified', true)
                        ->get();

                    foreach ($admins as $admin) {
                        $adminAlert = "🔔 *New Support Ticket [ID: {$ticket->id}]*\n\n" .
                                      "👤 *Parent:* {$user->name}\n" .
                                      "☎️ *Phone:* {$user->whatsapp_phone}\n" .
                                      "📝 *Issue:* {$ticketMessage}\n\n" .
                                      "💡 _Reply to this user to assist them._";
                        $this->sendMetaMessage($admin->whatsapp_phone, $adminAlert);
                    }
                }
            }

            // Parse [CREATE_ANNOUNCEMENT: audience|title|body] tags
            if (preg_match('/\[CREATE_ANNOUNCEMENT:\s*(.*?)\|(.*?)\|(.*?)\]/is', $answer, $matches)) {
                $annAudience = trim($matches[1]);
                $annTitle = trim($matches[2]);
                $annBody = trim($matches[3]);

                if (in_array($annAudience, ['all', 'student', 'parent', 'staff']) && !empty($annBody)) {
                    $this->createAnnouncement($annAudience, $annTitle, $annBody, $user);
                }

                $answer = trim(preg_replace('/\[CREATE_ANNOUNCEMENT:\s*.*?\]/is', '', $answer));
            }

            // Parse [AMBIGUOUS_REPORT_CARD: term|session] tags
            $ambiguousDetected = false;
            $ambiguousTerm = null;
            $ambiguousSession = null;
            if (preg_match('/\[AMBIGUOUS_REPORT_CARD:\s*([^\]|]+)\|([^\]|]+)\]/i', $answer, $matches)) {
                $ambiguousDetected = true;
                $ambiguousTerm = (int) trim($matches[1]);
                $ambiguousSession = trim($matches[2]);
                $answer = trim(preg_replace('/\[AMBIGUOUS_REPORT_CARD:\s*.*?\]/i', '', $answer));
            }

            if ($ambiguousDetected) {
                $buttons = [];
                foreach ($user->students->take(2) as $s) {
                    $buttons[] = [
                        'id'    => "rc_std_{$s->id}|{$ambiguousTerm}|{$ambiguousSession}",
                        'title' => substr($s->first_name . ' ' . substr($s->last_name, 0, 1) . '.', 0, 20),
                    ];
                }
                if ($user->students->count() >= 2) {
                    $buttons[] = [
                        'id'    => "rc_all_{$ambiguousTerm}|{$ambiguousSession}",
                        'title' => 'Send All (' . $user->students->count() . ')',
                    ];
                }

                // Save to history before early return
                $history[] = ['role' => 'user', 'content' => $text];
                $history[] = ['role' => 'assistant', 'content' => $answer];
                if (count($history) > 10) {
                    $history = array_slice($history, -10);
                }
                \Illuminate\Support\Facades\Cache::put($historyKey, $history, now()->addMinutes(30));

                // Send body text first with child quick-reply buttons (up to 3 is supported by Meta)
                $this->sendMetaMessage($phone, $answer, null, null, $buttons);
                return;
            }

            // Parse [SEND_PDF: student_id|term|session] tags (verified against caller's authorized students)
            $pdfRequests = [];
            $blockedPdfNotices = [];
            if (preg_match_all('/\[SEND_PDF:\s*([^\]|]+)\|([^\]|]+)\|([^\]|]+)\]/i', $answer, $matches, PREG_SET_ORDER)) {
                $allowedPdfStudentIds = null;
                if ($user->role === 'parent') {
                    $allowedPdfStudentIds = $user->students()->pluck('students.id')->map(fn ($id) => (int) $id)->all();
                } elseif ($user->role === 'student') {
                    $allowedPdfStudentIds = \App\Models\Student::where('user_id', $user->id)->pluck('id')->map(fn ($id) => (int) $id)->all();
                }

                $seenPdfKeys = [];
                $currency = config('academyhub.currency_symbol', '₦');

                foreach ($matches as $match) {
                    $pdfStudentId = (int) trim($match[1]);
                    $pdfTerm = (int) trim($match[2]);
                    $pdfSession = trim($match[3]);

                    if ($pdfStudentId <= 0 || $pdfTerm < 1 || $pdfTerm > 3 || $pdfSession === '') {
                        continue;
                    }
                    if ($allowedPdfStudentIds !== null && ! in_array($pdfStudentId, $allowedPdfStudentIds, true)) {
                        continue;
                    }

                    $dedupKey = "{$pdfStudentId}|{$pdfTerm}|{$pdfSession}";
                    if (isset($seenPdfKeys[$dedupKey])) {
                        continue;
                    }
                    $seenPdfKeys[$dedupKey] = true;

                    $studentObj = \App\Models\Student::find($pdfStudentId);
                    if (! $studentObj) {
                        continue;
                    }

                    if (! $this->isStudentResultPublishedForTerm($studentObj, $pdfTerm, $pdfSession)) {
                        $blockedPdfNotices[] = "⚠️ *{$studentObj->full_name}*: Term {$pdfTerm} ({$pdfSession}) report card has not been officially published yet.";
                        continue;
                    }

                    $feeCheck = $this->isReportCardBlockedByFees($studentObj, $pdfTerm, $pdfSession);
                    if ($feeCheck['blocked']) {
                        $balFmt = $currency . number_format($feeCheck['balance'], 2);
                        $blockedPdfNotices[] = "⚠️ *{$studentObj->full_name}*: Term {$pdfTerm} ({$pdfSession}) report card is restricted due to an outstanding Term {$pdfTerm} fee balance of *{$balFmt}*.";
                        continue;
                    }

                    $pdfRequests[] = [
                        'student' => $studentObj,
                        'term'    => $pdfTerm,
                        'session' => $pdfSession,
                    ];
                }
                // Strip all SEND_PDF tags from final response text
                $answer = trim(preg_replace('/\[SEND_PDF:\s*.*?\]/i', '', $answer));
            }

            if (! empty($blockedPdfNotices)) {
                $answer = trim($answer . "\n\n" . implode("\n", $blockedPdfNotices));
            }

            // Parse [SEND_RECEIPT: transaction_id or receipt_number] tags
            $receiptRequests = [];
            if (preg_match_all('/\[SEND_RECEIPT:\s*([^\]]+)\]/i', $answer, $rcptMatches, PREG_SET_ORDER)) {
                $allowedStudentIds = $user->role === 'parent'
                    ? $user->students()->pluck('students.id')->all()
                    : null;

                foreach ($rcptMatches as $rm) {
                    $rawRef = trim($rm[1]);
                    if ($rawRef === '') {
                        continue;
                    }
                    $txQuery = \App\Models\Transaction::with('student')
                        ->where('type', 'Income')
                        ->where('is_void', false)
                        ->whereNotNull('receipt_number');

                    if (ctype_digit($rawRef)) {
                        $txQuery->where('id', (int) $rawRef);
                    } else {
                        $txQuery->where('receipt_number', $rawRef);
                    }

                    $tx = $txQuery->first();
                    if ($tx && ($allowedStudentIds === null || in_array((int) $tx->student_id, $allowedStudentIds, true))) {
                        $receiptRequests[] = $tx;
                    }
                }
                $answer = trim(preg_replace('/\[SEND_RECEIPT:\s*.*?\]/i', '', $answer));
            }

            // Parse [SEND_PHOTO: student_id] tags (verified against parent's own children)
            $photoRequests = [];
            if (preg_match_all('/\[SEND_PHOTO:\s*(\d+)\]/i', $answer, $photoMatches, PREG_SET_ORDER)) {
                $allowedStudentIds = $user->role === 'parent'
                    ? $user->students()->pluck('students.id')->all()
                    : null;

                foreach ($photoMatches as $pm) {
                    $pSid = (int) $pm[1];
                    if ($allowedStudentIds === null || in_array($pSid, $allowedStudentIds, true)) {
                        $stObj = \App\Models\Student::find($pSid);
                        if ($stObj && ($photoPath = $this->resolveStudentPhotoPath($stObj))) {
                            $photoRequests[] = ['student' => $stObj, 'path' => $photoPath];
                        }
                    }
                }
                $answer = trim(preg_replace('/\[SEND_PHOTO:\s*.*?\]/i', '', $answer));
            }

            // Sanitize markdown (**bold** -> *bold*, strip # headings & stray tags)
            $answer = $this->sanitizeWhatsAppFormatting($answer);

            // Save to history before text response
            $history[] = ['role' => 'user', 'content' => $text];
            $history[] = ['role' => 'assistant', 'content' => $answer];
            if (count($history) > 10) {
                $history = array_slice($history, -10);
            }
            \Illuminate\Support\Facades\Cache::put($historyKey, $history, now()->addMinutes(60));

            // Combine AI text into the single attachment's caption when there is 1 attachment;
            // when dispatching multiple PDFs (e.g. 2+ children's report cards), send the summary or let each PDF carry its own clear child caption.
            $totalAttachmentCount = count($photoRequests) + count($receiptRequests) + count($pdfRequests);
            $hasAttachments = $totalAttachmentCount > 0;
            $mergeAnswerIntoCaption = $totalAttachmentCount === 1 && !empty($answer) && mb_strlen($answer) <= 950;
            $answerDispatched = false;

            if (!empty($answer) && !$mergeAnswerIntoCaption) {
                $this->sendMetaMessage($phone, $answer);
                $answerDispatched = true;
            }

            // Natively dispatch any requested student passport photos
            if (!empty($photoRequests)) {
                foreach ($photoRequests as $pr) {
                    $stObj = $pr['student'];
                    $rawBytes = @file_get_contents($pr['path']);
                    if ($rawBytes) {
                        $ext = strtolower(pathinfo($pr['path'], PATHINFO_EXTENSION)) ?: 'jpg';
                        $fname = 'student-' . $stObj->id . '.' . $ext;
                        $caption = ($mergeAnswerIntoCaption && !$answerDispatched)
                            ? $answer
                            : "📸 *{$stObj->full_name}* (" . ($stObj->schoolClass?->name ?? 'Student') . ")";
                        if ($this->sendMetaMessage($phone, $caption, base64_encode($rawBytes), $fname)) {
                            $answerDispatched = true;
                        }
                    }
                }
            }

            // Natively dispatch each requested PDF payment receipt
            if (!empty($receiptRequests)) {
                $isMetaProvider = config('services.whatsapp.provider', 'evolution') !== 'evolution';
                $apiKey = config('services.whatsapp.api_key');
                foreach ($receiptRequests as $tx) {
                    $filename = "receipt-{$tx->receipt_number}.pdf";
                    $studentName = $tx->student?->full_name ?: 'Student';
                    $caption = ($mergeAnswerIntoCaption && !$answerDispatched)
                        ? $answer
                        : "🧾 Official Payment Receipt *{$tx->receipt_number}* for *{$studentName}*";

                    if ($isMetaProvider) {
                        try {
                            $tx->loadMissing(['student.schoolClass', 'student.section']);
                            $ledger = $tx->student
                                ? \App\Support\BillingService::getStudentTermLedger($tx->student, $tx->session ?: null, $tx->term ?: null, $tx->category ?: 'Tuition')
                                : null;
                            $pdfBytes = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.receipt', [
                                'transaction' => $tx,
                                'ledger'      => $ledger,
                            ])->setPaper('a4')->output();
                            $mediaId = $this->uploadMediaToMeta($pdfBytes, $filename, 'application/pdf');
                            if ($mediaId && $this->sendMetaMessage($phone, $caption, 'meta_media_id:' . $mediaId, $filename)) {
                                $answerDispatched = true;
                            } else {
                                \Illuminate\Support\Facades\Log::error('WhatsApp Cloud API: Receipt media upload returned null', [
                                    'transaction_id' => $tx->id,
                                    'receipt_number' => $tx->receipt_number,
                                ]);
                            }
                        } catch (\Throwable $e) {
                            \Illuminate\Support\Facades\Log::error('WhatsApp Cloud API: Receipt PDF generation/upload failed', [
                                'transaction_id' => $tx->id,
                                'error'          => $e->getMessage(),
                            ]);
                        }
                    } else {
                        $receiptUrl = route('whatsapp.receipt', [
                            'transaction' => $tx->id,
                            'key'         => $apiKey,
                            't'           => time(),
                        ]);
                        if ($this->sendMetaMessage($phone, $caption, $receiptUrl, $filename)) {
                            $answerDispatched = true;
                        }
                    }
                }
            }

            // Natively dispatch each requested PDF report card
            if (!empty($pdfRequests)) {
                foreach ($pdfRequests as $req) {
                    $studentObj = $req['student'];
                    $pdfTerm = (int) $req['term'];
                    $pdfSession = (string) $req['session'];
                    $caption = ($mergeAnswerIntoCaption && !$answerDispatched)
                        ? $answer
                        : "Official Term {$pdfTerm} ({$pdfSession}) Report Card for *{$studentObj->full_name}*";

                    if ($this->dispatchStudentReportCardPdf($phone, $studentObj, $pdfTerm, $pdfSession, $caption)) {
                        $answerDispatched = true;
                    }
                }
            }

            // Fallback: if merged caption wasn't sent because attachment upload failed, send the text reply
            if (!empty($answer) && !$answerDispatched) {
                $this->sendMetaMessage($phone, $answer);
            }
        } else {
            $schoolPhone = config('academyhub.school_phone');
            $this->sendMetaMessage($phone, "Sorry, I'm having a brief network issue checking the records right now — please give me a minute and try again" . ($schoolPhone ? ", or call the school office on *{$schoolPhone}* if it's urgent." : "."));
        }
    }

    private function createAnnouncement(string $audience, string $title, string $body, \App\Models\User $user): void
    {
        $announcement = \App\Models\Announcement::create([
            'title' => $title,
            'body' => $body,
            'audience' => $audience,
            'published_at' => now(),
            'created_by' => $user->id,
        ]);

        // 1. Notify parents/staff in-app if targeted
        $query = \App\Models\User::query()->where('tenant_id', $user->tenant_id)->where('is_active', true);

        if ($audience === 'staff') {
            $query->whereIn('role', ['admin', 'teacher', 'bursar']);
        } elseif ($audience !== 'all' && $audience !== 'student') {
            $query->where('role', $audience);
        }

        if ($audience !== 'student') {
            $users = $query->get(['id']);
            foreach ($users as $u) {
                \App\Models\InAppNotification::create([
                    'user_id' => $u->id,
                    'title' => 'New announcement: ' . $title,
                    'body' => $body,
                    'link' => '/announcements',
                ]);
            }
        }

        // 2. Notify students in-app if targeted (student or all)
        if ($audience === 'student' || $audience === 'all') {
            $students = \App\Models\Student::where('tenant_id', $user->tenant_id)->get(['id']);
            foreach ($students as $s) {
                \App\Models\StudentNotification::create([
                    'tenant_id' => $user->tenant_id,
                    'student_id' => $s->id,
                    'title' => 'New Announcement: ' . $title,
                    'body' => $body,
                    'type' => 'general',
                    'link' => null,
                ]);
            }
        }
    }

    private function sendMetaMessage(string $toPhone, string $messageText, ?string $mediaUrl = null, ?string $filename = null, ?array $buttons = null, ?array $listSections = null, ?string $listButtonText = 'Select Service 📱'): bool
    {
        $this->logWhatsAppChat('out', $toPhone, $messageText . ($filename ? " [file: {$filename}]" : ''));

        $provider = config('services.whatsapp.provider', 'evolution');

        if ($provider === 'evolution') {
            return $this->sendEvolutionMessage($toPhone, $messageText, $mediaUrl, $filename, $buttons, $listSections);
        }

        return $this->sendMetaDirectMessage($toPhone, $messageText, $mediaUrl, $filename, $buttons, $listSections, $listButtonText);
    }

    private function sendEvolutionMessage(string $toPhone, string $messageText, ?string $mediaUrl = null, ?string $filename = null, ?array $buttons = null, ?array $listSections = null): bool
    {
        try {
            $baseUrl  = rtrim(config('services.whatsapp.evolution_url', 'http://whatsapp:8080'), '/');
            $apiKey   = config('services.whatsapp.evolution_api_key', 'academyhub-wa-secret-key');
            $instance = \App\Support\WhatsAppService::getInstanceName();

            $cleanPhone = preg_replace('/\D/', '', $toPhone);
            if (str_starts_with($cleanPhone, '0') && strlen($cleanPhone) === 11) {
                $cleanPhone = '234' . substr($cleanPhone, 1);
            }

            if (empty($cleanPhone)) {
                \Illuminate\Support\Facades\Log::warning('WhatsAppController (Evolution API): Empty phone number after sanitization', ['original' => $toPhone]);
                return false;
            }

            $textToSend = $messageText;

            // If buttons or lists are provided, append readable bullet options
            if ($buttons && is_array($buttons)) {
                $lines = [];
                foreach ($buttons as $btn) {
                    $title = $btn['title'] ?? $btn['id'] ?? '';
                    if (!empty($title)) {
                        $lines[] = "• Reply *{$title}*";
                    }
                }
                if (!empty($lines)) {
                    $textToSend .= "\n\n" . implode("\n", $lines);
                }
            } elseif ($listSections && is_array($listSections)) {
                $lines = [];
                foreach ($listSections as $sec) {
                    if (!empty($sec['title'])) {
                        $lines[] = "\n*" . strtoupper($sec['title']) . "*";
                    }
                    foreach ($sec['rows'] ?? [] as $row) {
                        $rTitle = $row['title'] ?? '';
                        $rDesc = $row['description'] ?? '';
                        $lines[] = "• *{$rTitle}*" . ($rDesc ? " — {$rDesc}" : '');
                    }
                }
                if (!empty($lines)) {
                    $textToSend .= "\n" . implode("\n", $lines);
                }
            }

            if ($mediaUrl) {
                $url = "{$baseUrl}/message/sendMedia/{$instance}";
                $isImage = $filename && preg_match('/\.(jpe?g|png|webp)$/i', $filename);
                $payload = [
                    'number'    => $cleanPhone,
                    'media'     => $mediaUrl,
                    'mediatype' => $isImage ? 'image' : 'document',
                    'caption'   => $textToSend,
                    'fileName'  => $filename ?: ($isImage ? 'photo.jpg' : 'document.pdf'),
                ];
            } else {
                $url = "{$baseUrl}/message/sendText/{$instance}";
                $payload = [
                    'number' => $cleanPhone,
                    'text'   => $textToSend,
                ];
            }

            $closedCacheKey = "evolution_conn_closed_{$instance}";
            if (\Illuminate\Support\Facades\Cache::has($closedCacheKey)) {
                \Illuminate\Support\Facades\Log::warning("WhatsAppController (Evolution API): Skipping send to {$cleanPhone} — instance '{$instance}' is disconnected (cooldown active).");
                return false;
            }

            $response = \Illuminate\Support\Facades\Http::withOptions(['verify' => false, 'timeout' => 15])
                ->withHeaders([
                    'apikey'       => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post($url, $payload);

            if ($response->failed()) {
                $body = $response->body();
                if (str_contains($body, 'Connection Closed')) {
                    \Illuminate\Support\Facades\Cache::put($closedCacheKey, true, now()->addSeconds(30));
                }
                \Illuminate\Support\Facades\Log::error('WhatsAppController (Evolution API): Failed to send message', [
                    'phone'    => $cleanPhone,
                    'status'   => $response->status(),
                    'response' => $body,
                ]);
            } else {
                \Illuminate\Support\Facades\Log::info('WhatsAppController (Evolution API): Message sent successfully', [
                    'phone' => $cleanPhone,
                ]);
            }

            return $response->successful();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('WhatsAppController (Evolution API): Exception during message send', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    private function sendMetaDirectMessage(string $toPhone, string $messageText, ?string $mediaUrl = null, ?string $filename = null, ?array $buttons = null, ?array $listSections = null, ?string $listButtonText = 'Select Service 📱'): bool
    {
        try {
            $token = config('services.whatsapp.token');
            $phoneNumberId = config('services.whatsapp.phone_number_id');

            if (empty($token) || empty($phoneNumberId)) {
                \Illuminate\Support\Facades\Log::warning('WhatsApp Cloud API: Token or Phone Number ID not configured.');
                return false;
            }

            // Monthly Meta free-tier soft cap (default 950/1,000) to avoid unexpected billing
            $monthlyLimit = (int) config('services.whatsapp.monthly_free_limit', 950);
            $monthKey = 'whatsapp_meta_monthly_out_' . now()->format('Y-m');
            $monthlyCount = \Illuminate\Support\Facades\Cache::remember($monthKey, now()->addMinutes(10), function () {
                return (int) \Illuminate\Support\Facades\DB::table('whatsapp_chat_logs')
                    ->where('direction', 'out')
                    ->where('created_at', '>=', now()->startOfMonth())
                    ->count();
            });

            if ($monthlyLimit > 0 && $monthlyCount >= $monthlyLimit) {
                $cleanTo = preg_replace('/\D/', '', $toPhone);
                $noticeKey = "whatsapp_quota_notice_{$cleanTo}_" . now()->format('Y-m-d');
                \Illuminate\Support\Facades\Log::warning("WhatsApp Cloud API: Monthly free quota soft-cap reached ({$monthlyCount}/{$monthlyLimit}).");
                if (!\Illuminate\Support\Facades\Cache::add($noticeKey, true, now()->addHours(24))) {
                    return false;
                }
                // Send one polite portal notice for today and skip media/buttons
                $portalUrl = $this->resolveTenantPortalUrl(app()->bound('currentTenant') ? app('currentTenant') : null);
                $messageText = "Our WhatsApp assistant has reached its monthly message limit. Please check results, fees, and report cards directly on the school portal: {$portalUrl}";
                $mediaUrl = null;
                $buttons = null;
                $listSections = null;
            }

            $url = "https://graph.facebook.com/v19.0/{$phoneNumberId}/messages";

            $payload = [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $toPhone,
            ];

            if ($listSections) {
                $payload['type'] = 'interactive';
                $payload['interactive'] = [
                    'type' => 'list',
                    'body' => [
                        'text' => $messageText
                    ],
                    'action' => [
                        'button' => substr($listButtonText ?: 'Select Option', 0, 20),
                        'sections' => $listSections
                    ]
                ];
            } elseif ($buttons) {
                $payload['type'] = 'interactive';
                $payload['interactive'] = [
                    'type' => 'button',
                    'body' => [
                        'text' => $messageText
                    ],
                    'action' => [
                        'buttons' => array_map(fn($btn) => [
                            'type' => 'reply',
                            'reply' => [
                                'id' => $btn['id'],
                                'title' => substr($btn['title'], 0, 20)
                            ]
                        ], array_slice($buttons, 0, 3))
                    ]
                ];
            } elseif ($mediaUrl) {
                $isImage = $filename && preg_match('/\.(jpe?g|png|webp)$/i', $filename);
                $mediaId = null;

                if (str_starts_with($mediaUrl, 'meta_media_id:')) {
                    $mediaId = substr($mediaUrl, strlen('meta_media_id:'));
                } elseif (!preg_match('#^https?://#i', $mediaUrl)) {
                    $decoded = base64_decode($mediaUrl, true);
                    if ($decoded !== false && strlen($decoded) > 0) {
                        $mime = $isImage
                            ? (str_ends_with(strtolower((string) $filename), '.png') ? 'image/png' : 'image/jpeg')
                            : 'application/pdf';
                        $mediaId = $this->uploadMediaToMeta($decoded, $filename ?: ($isImage ? 'photo.jpg' : 'document.pdf'), $mime);
                    }
                }

                if ($isImage) {
                    $payload['type'] = 'image';
                    $payload['image'] = $mediaId
                        ? ['id' => $mediaId, 'caption' => $messageText]
                        : ['link' => $mediaUrl, 'caption' => $messageText];
                } else {
                    $payload['type'] = 'document';
                    $payload['document'] = $mediaId
                        ? ['id' => $mediaId, 'filename' => $filename ?: 'document.pdf', 'caption' => $messageText]
                        : ['link' => $mediaUrl, 'filename' => $filename ?: 'document.pdf', 'caption' => $messageText];
                }
            } else {
                $payload['type'] = 'text';
                $payload['text'] = [
                    'preview_url' => false,
                    'body' => $messageText
                ];
            }

            $response = \Illuminate\Support\Facades\Http::withOptions(['verify' => false])
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                    'Content-Type' => 'application/json'
                ])
                ->post($url, $payload);

            if ($response->failed()) {
                \Illuminate\Support\Facades\Log::error('WhatsApp Cloud API: Failed to send message', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return false;
            }

            \Illuminate\Support\Facades\Cache::put($monthKey, $monthlyCount + 1, now()->addMinutes(10));

            return true;
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('WhatsApp Cloud API: Exception during message send', [
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    private function uploadMediaToMeta(string $bytes, string $filename, string $mimeType = 'application/pdf'): ?string
    {
        try {
            $token = config('services.whatsapp.token');
            $phoneNumberId = config('services.whatsapp.phone_number_id');
            if (empty($token) || empty($phoneNumberId)) {
                return null;
            }

            $response = \Illuminate\Support\Facades\Http::withOptions(['verify' => false, 'timeout' => 30])
                ->withToken($token)
                ->attach('file', $bytes, $filename, ['Content-Type' => $mimeType])
                ->post("https://graph.facebook.com/v19.0/{$phoneNumberId}/media", [
                    'messaging_product' => 'whatsapp',
                    'type'              => $mimeType,
                ]);

            if ($response->failed()) {
                \Illuminate\Support\Facades\Log::error('WhatsApp Cloud API: Media upload failed', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
                return null;
            }

            return $response->json('id') ?: null;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('WhatsApp Cloud API: Media upload exception', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    private function isTrivialAcknowledgment(string $text): bool
    {
        $clean = trim(mb_strtolower(preg_replace('/[.!,?]+$/u', '', trim($text))));
        if ($clean === '') {
            return true;
        }

        $trivial = [
            'ok', 'okay', 'k', 'kk', 'oki', 'okie', 'alright', 'noted', 'got it', 'cool',
            'thanks', 'thank you', 'thank u', 'thx', 'tnx', 'ty', 'thanks a lot', 'thank you so much',
            'nagode', 'na gode', 'mungode', 'mun gode', 'toh', 'to', 'madalla', 'alhamdulillah', 'alhamdullilah',
            '👍', '👍🏽', '👍🏾', '👍🏿', '🙏', '🙏🏽', '🙏🏾', '🙏🏿', '👌', '✅', '❤️', '👏', '😊',
        ];

        return in_array($clean, $trivial, true);
    }
}

