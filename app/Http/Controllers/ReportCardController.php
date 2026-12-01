<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Student;
use App\Models\SubjectAllocation;
use App\Models\ResultPublication;
use App\Support\Audit;
use App\Support\ReportCardService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReportCardController extends Controller
{
    public function download(Request $request, Student $student): Response
    {
        $user = $request->user();
        abort_unless($user, 401);

        $tenant = $user->tenant;

        if ($tenant && $tenant->isSubscriptionExpired()) {
            abort(403, 'Your school\'s subscription has expired. Please contact school administration.');
        }

        if ($user->role === 'parent') {
            abort_unless($user->students()->where('students.id', $student->id)->exists(), 403);

            // Check if child's class is allowed by student-dashboard
            if ($tenant) {
                $dbComponent = $tenant->activeMarketplaceComponents()->where('slug', 'student-dashboard')->first();
                if (!$dbComponent) {
                    abort(403, 'Student Dashboard is not active.');
                }
                $allowedClassIds = $dbComponent->pivot->allowed_class_ids ?? [];
                if (is_string($allowedClassIds)) {
                    $allowedClassIds = json_decode($allowedClassIds, true) ?: [];
                }
                $allowedClassIds = is_array($allowedClassIds) ? array_filter($allowedClassIds) : [];
                if (! empty($allowedClassIds)) {
                    abort_unless(in_array($student->class_id, $allowedClassIds), 403, 'Student Dashboard is not active for your child\'s class.');
                }
            }
        } else {
            abort_unless($user && $user->hasPermission('results.broadsheet'), 403);

            if ($user->role === 'teacher') {
                $allowed = SubjectAllocation::query()
                    ->where('teacher_id', $user->id)
                    ->where('class_id', $student->class_id)
                    ->exists();

                abort_unless($allowed, 403);
            }
        }

        $term = (int) $request->query('term', 1);
        $session = (string) $request->query('session', $this->defaultSession());

        abort_unless($term >= 1 && $term <= 3, 422);
        abort_unless(preg_match('/^\d{4}\/\d{4}$/', $session) === 1, 422);

        if (in_array($user->role, ['teacher', 'parent', 'student'], true)) {
            $sectionId = $student->section_id ? (int) $student->section_id : null;
            $published = ResultPublication::isPublished((int) $student->class_id, $term, $session, $sectionId);

            abort_unless($published, 403, 'Academic results for this term have not yet been published.');
        }

        if (in_array($user->role, ['parent', 'student'], true)) {
            $blockDebtors = (bool) \App\Support\TenantSettings::get('rc_block_debtors', true);
            if ($blockDebtors) {
                $ledger = \App\Support\BillingService::getStudentTermLedger($student, $session, $term);
                if (($ledger['total_balance'] ?? 0.0) > 0) {
                    abort(403, 'Academic report card access is restricted due to outstanding school fees. Please settle the balance with the bursary/accounts department.');
                }
            }
        }

        $student->load(['schoolClass', 'section']);

        $data = app(ReportCardService::class)->build($student, $term, $session);

        $tenantId = $student->tenant_id ?? \App\Support\TenantSettings::tenantId();
        $selectedTemplate = $tenantId ? \App\Support\TenantSettings::getForTenant('report_card_template', $tenantId) : null;
        $defaultTemplate = $selectedTemplate ?: \App\Support\TenantSettings::get('report_card_template', 'elegant');
        $template = (string) $request->query('template', $defaultTemplate);
        $safeTemplate = preg_replace('/[^a-z0-9_-]/i', '', $template) ?: $defaultTemplate;
        $optionsHash = substr(md5(json_encode($data['rcOptions'] ?? [])), 0, 10);
        $safeAdmissionNo = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) ($student->admission_number ?? $student->id));
        $filename = "report-card-{$safeAdmissionNo}-term-{$term}-{$safeTemplate}-{$optionsHash}.pdf";
        $tenantId = $student->tenant_id ?? \App\Support\TenantSettings::tenantId() ?? 'global';
        $storageDir = storage_path("app/academyhub/tenants/{$tenantId}/report_cards");
        $fullPath = "{$storageDir}/{$filename}";

        $view = ReportCardService::viewForTemplate($safeTemplate);
        $viewPath = resource_path('views/' . str_replace('.', '/', $view) . '.blade.php');
        $viewTimestamp = file_exists($viewPath) ? filemtime($viewPath) : null;
        $servicePath = app_path('Support/ReportCardService.php');
        $serviceTimestamp = file_exists($servicePath) ? filemtime($servicePath) : null;

        // Cache invalidation: regenerate when scores, psychomotor, settings, student details, view template, or attendance change.
        $lastScoreAt = \App\Models\Score::where('student_id', $student->id)
            ->where('term', $term)
            ->where('session', $session)
            ->max('updated_at');
        $lastScoreTimestamp = $lastScoreAt ? \Carbon\Carbon::parse($lastScoreAt)->timestamp : null;

        $lastPsychomotorAt = \App\Models\PsychomotorScore::where('student_id', $student->id)
            ->where('term', $term)
            ->where('session', $session)
            ->max('updated_at');
        $lastPsychomotorTimestamp = $lastPsychomotorAt ? \Carbon\Carbon::parse($lastPsychomotorAt)->timestamp : null;

        $lastAttendanceMarkAt = \App\Models\AttendanceMark::where('student_id', $student->id)->max('updated_at');
        $lastAttendanceMarkTimestamp = $lastAttendanceMarkAt ? \Carbon\Carbon::parse($lastAttendanceMarkAt)->timestamp : null;

        // Also watch attendance sheets: a new school day (new sheet) for the student's class
        // should invalidate the cached report card even if no marks have changed yet.
        $lastAttendanceSheetAt = \App\Models\AttendanceSheet::where('class_id', $student->class_id)
            ->where('term', $term)
            ->where('session', $session)
            ->max('updated_at');
        $lastAttendanceSheetTimestamp = $lastAttendanceSheetAt ? \Carbon\Carbon::parse($lastAttendanceSheetAt)->timestamp : null;

        $lastAttendanceTimestamp = max(
            $lastAttendanceMarkTimestamp ?? 0,
            $lastAttendanceSheetTimestamp ?? 0
        ) ?: null;

        $settingsPath = storage_path('app/academyhub/tenants/' . $student->tenant_id . '/settings.json');
        if (!file_exists($settingsPath)) {
            $settingsPath = storage_path('app/academyhub/settings.json');
        }
        $settingsTimestamp = file_exists($settingsPath) ? filemtime($settingsPath) : null;

        $studentTimestamp = $student->updated_at ? $student->updated_at->timestamp : null;

        $useCache = false;
        if (file_exists($fullPath) && app()->environment() !== 'testing' && !$request->has('nocache')) {
            $cacheTimestamp = filemtime($fullPath);
            $stale = false;

            if ($lastScoreTimestamp !== null && $cacheTimestamp < $lastScoreTimestamp) {
                $stale = true;
            }

            if ($lastPsychomotorTimestamp !== null && $cacheTimestamp < $lastPsychomotorTimestamp) {
                $stale = true;
            }

            if ($lastAttendanceTimestamp !== null && $cacheTimestamp < $lastAttendanceTimestamp) {
                $stale = true;
            }

            if ($settingsTimestamp !== null && $cacheTimestamp < $settingsTimestamp) {
                $stale = true;
            }

            if ($studentTimestamp !== null && $cacheTimestamp < $studentTimestamp) {
                $stale = true;
            }

            if ($viewTimestamp !== null && $cacheTimestamp < $viewTimestamp) {
                $stale = true;
            }

            if ($serviceTimestamp !== null && $cacheTimestamp < $serviceTimestamp) {
                $stale = true;
            }

            if (!$stale) {
                $useCache = true;
            }
        }

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        if ($useCache && file_exists($fullPath)) {
            Audit::log('results.report_card_downloaded_from_cache', $student, [
                'term' => $term,
                'session' => $session,
            ]);

            return response()->file($fullPath, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
            ]);
        }

        $view = ReportCardService::viewForTemplate($safeTemplate);

        if ($request->boolean('html')) {
            return response(view($view, $data));
        }

        $pdf = Pdf::loadView($view, [
            ...$data,
        ])->setPaper('a4', 'portrait')->setOptions([
            'dpi' => 72,
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'isPhpEnabled' => false,
            'defaultFont' => 'dejavu sans',
        ]);

        $output = $pdf->output();

        // Write the PDF cache file for subsequent millisecond serving
        \Illuminate\Support\Facades\File::ensureDirectoryExists(dirname($fullPath));
        @file_put_contents($fullPath, $output);

        Audit::log('results.report_card_downloaded', $student, [
            'term' => $term,
            'session' => $session,
        ]);

        return response($output, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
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
}
