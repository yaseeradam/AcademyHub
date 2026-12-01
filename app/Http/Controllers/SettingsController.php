<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Support\CertificatePdf;
use App\Support\TenantSettings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Fluent;

class SettingsController extends Controller
{
    private const CERTIFICATE_TEMPLATES = ['modern', 'classic', 'elegant', 'vibrant', 'minimal', 'royal', 'obsidian', 'sahara', 'oceanic', 'crimson', 'ivory'];
    private const REPORT_CARD_TEMPLATES = ['compact', 'elegant', 'classic', 'heritage', 'nordic', 'signature', 'riverdale', 'greenwood'];

    private function settingsPath(): string
    {
        return TenantSettings::settingsPath();
    }

    private function settingsCacheKey(): string
    {
        return TenantSettings::settingsCacheKey();
    }

    private function loadSettings(string $settingsPath): array
    {
        if (! File::exists($settingsPath)) {
            return [];
        }

        $existing = json_decode(File::get($settingsPath), true);

        return is_array($existing) ? $existing : [];
    }

    private function persistSettings(string $settingsPath, array $settings): void
    {
        TenantSettings::persist($settingsPath, $settings);
    }

    private function refreshSettingsCache(): void
    {
        Cache::forget($this->settingsCacheKey());
    }

    public function updateSchool(Request $request)
    {
        $data = $request->validate([
            'school_name' => ['required', 'string', 'max:255'],
            'school_address' => ['nullable', 'string', 'max:255'],
            'school_phone' => ['nullable', 'string', 'max:50'],
            'school_email' => ['nullable', 'email', 'max:255'],
            'school_logo' => ['nullable', 'image', 'max:2048'],
            'school_motto' => ['nullable', 'string', 'max:255'],
        ]);

        $settingsPath = $this->settingsPath();
        $settings = $this->loadSettings($settingsPath);

        $settings['school_name'] = $data['school_name'];
        $settings['school_address'] = $data['school_address'] ?? null;
        $settings['school_phone'] = $data['school_phone'] ?? null;
        $settings['school_email'] = $data['school_email'] ?? null;
        $settings['school_motto'] = $data['school_motto'] ?? null;

        if ($request->hasFile('school_logo')) {
            $file = $request->file('school_logo');
            $ext = $file->getClientOriginalExtension() ?: 'png';
            $filename = 'school-logo-' . now()->format('YmdHis') . '.' . $ext;
            $path = $file->storeAs(TenantSettings::uploadsSubdir('school-assets'), $filename, 'uploads');
            $path = str_replace('\\', '/', (string) $path);

            $old = $settings['school_logo'] ?? null;
            if ($old && $old !== $path) {
                Storage::disk('uploads')->delete($old);
            }

            $settings['school_logo'] = $path;
        }

        $this->persistSettings($settingsPath, $settings);
        
        $this->refreshSettingsCache();

        // Update database to keep in sync
        $tenantId = TenantSettings::tenantId();
        if ($tenantId) {
            $tenant = \App\Models\Tenant::find($tenantId);
            if ($tenant) {
                $tenant->update([
                    'name' => $data['school_name'],
                    'contact_email' => $data['school_email'] ?? null,
                    'contact_phone' => $data['school_phone'] ?? null,
                    'logo' => $settings['school_logo'] ?? null,
                ]);
            }
        }
        
        // Force config reload by clearing config cache
        \Illuminate\Support\Facades\Artisan::call('config:clear');

        return back()->with('status', 'School settings saved.');
    }

    public function updateResults(Request $request)
    {
        $data = $request->validate([
            'results_ca1_max' => ['required', 'integer', 'min:0', 'max:200'],
            'results_ca2_max' => ['required', 'integer', 'min:0', 'max:200'],
            'results_exam_max' => ['required', 'integer', 'min:0', 'max:200'],
        ]);

        $total = (int) $data['results_ca1_max'] + (int) $data['results_ca2_max'] + (int) $data['results_exam_max'];
        if ($total <= 0) {
            throw ValidationException::withMessages([
                'results_ca1_max' => 'At least one assessment component must be greater than 0.',
            ]);
        }

        $settingsPath = $this->settingsPath();
        $settings = $this->loadSettings($settingsPath);

        $settings['results_ca1_max'] = (int) $data['results_ca1_max'];
        $settings['results_ca2_max'] = (int) $data['results_ca2_max'];
        $settings['results_exam_max'] = (int) $data['results_exam_max'];

        $this->persistSettings($settingsPath, $settings);
        
        $this->refreshSettingsCache();
        
        // Force config reload by clearing config cache
        \Illuminate\Support\Facades\Artisan::call('config:clear');

        return back()->with('status', 'Result scoring marks saved.');
    }

    public function updateCertificates(Request $request)
    {
        $data = $request->validate([
            'certificate_orientation' => ['required', 'string', 'in:landscape,portrait'],
            'certificate_border_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'certificate_accent_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'certificate_show_logo' => ['required', 'boolean'],
            'certificate_show_watermark' => ['required', 'boolean'],
            'certificate_watermark_image' => ['nullable', 'image', 'max:4096'],
            'certificate_watermark_remove' => ['nullable', 'boolean'],

            'certificate_signature_label' => ['nullable', 'string', 'max:50'],
            'certificate_signature_name' => ['nullable', 'string', 'max:100'],
            'certificate_signature_image' => ['nullable', 'image', 'max:4096'],
            'certificate_signature_remove' => ['nullable', 'boolean'],

            'certificate_signature2_label' => ['nullable', 'string', 'max:50'],
            'certificate_signature2_name' => ['nullable', 'string', 'max:100'],
            'certificate_signature2_image' => ['nullable', 'image', 'max:4096'],
            'certificate_signature2_remove' => ['nullable', 'boolean'],

            'certificate_default_type' => ['nullable', 'string', 'max:50'],
            'certificate_default_title' => ['nullable', 'string', 'max:255'],
            'certificate_default_body' => ['nullable', 'string', 'max:8000'],
            'certificate_template' => ['required', 'string', 'in:' . implode(',', self::CERTIFICATE_TEMPLATES)],
        ]);

        $settingsPath = $this->settingsPath();
        $settings = $this->loadSettings($settingsPath);

        $settings['certificate_orientation'] = $data['certificate_orientation'];
        $settings['certificate_border_color'] = $data['certificate_border_color'];
        $settings['certificate_accent_color'] = $data['certificate_accent_color'];
        $settings['certificate_show_logo'] = $request->has('certificate_show_logo') && $request->input('certificate_show_logo') == '1';
        $settings['certificate_show_watermark'] = $request->has('certificate_show_watermark') && $request->input('certificate_show_watermark') == '1';

        // All templates are now free
        $settings['certificate_template'] = (string) $data['certificate_template'];

        if ($request->boolean('certificate_watermark_remove')) {
            $old = $settings['certificate_watermark_image'] ?? null;
            if ($old) {
                Storage::disk('uploads')->delete((string) $old);
            }
            $settings['certificate_watermark_image'] = null;
        }

        if ($request->hasFile('certificate_watermark_image')) {
            $file = $request->file('certificate_watermark_image');
            $ext = $file->getClientOriginalExtension() ?: 'png';
            $filename = 'certificate-watermark-' . now()->format('YmdHis') . '.' . $ext;
            $path = $file->storeAs(TenantSettings::uploadsSubdir('school-assets'), $filename, 'uploads');
            $path = str_replace('\\', '/', (string) $path);

            $old = $settings['certificate_watermark_image'] ?? null;
            if ($old && $old !== $path) {
                Storage::disk('uploads')->delete((string) $old);
            }

            $settings['certificate_watermark_image'] = $path;
        }

        $settings['certificate_signature_label'] = $data['certificate_signature_label'] ?: null;
        $settings['certificate_signature_name'] = $data['certificate_signature_name'] ?: null;

        if ($request->boolean('certificate_signature_remove')) {
            $old = $settings['certificate_signature_image'] ?? null;
            if ($old) {
                Storage::disk('uploads')->delete((string) $old);
            }
            $settings['certificate_signature_image'] = null;
        }

        if ($request->hasFile('certificate_signature_image')) {
            $file = $request->file('certificate_signature_image');
            $ext = $file->getClientOriginalExtension() ?: 'png';
            $filename = 'certificate-signature-' . now()->format('YmdHis') . '.' . $ext;
            $path = $file->storeAs(TenantSettings::uploadsSubdir('school-assets'), $filename, 'uploads');
            $path = str_replace('\\', '/', (string) $path);

            $old = $settings['certificate_signature_image'] ?? null;
            if ($old && $old !== $path) {
                Storage::disk('uploads')->delete((string) $old);
            }

            $settings['certificate_signature_image'] = $path;
        }

        $settings['certificate_signature2_label'] = $data['certificate_signature2_label'] ?: null;
        $settings['certificate_signature2_name'] = $data['certificate_signature2_name'] ?: null;

        if ($request->boolean('certificate_signature2_remove')) {
            $old = $settings['certificate_signature2_image'] ?? null;
            if ($old) {
                Storage::disk('uploads')->delete((string) $old);
            }
            $settings['certificate_signature2_image'] = null;
        }

        if ($request->hasFile('certificate_signature2_image')) {
            $file = $request->file('certificate_signature2_image');
            $ext = $file->getClientOriginalExtension() ?: 'png';
            $filename = 'certificate-signature2-' . now()->format('YmdHis') . '.' . $ext;
            $path = $file->storeAs(TenantSettings::uploadsSubdir('school-assets'), $filename, 'uploads');
            $path = str_replace('\\', '/', (string) $path);

            $old = $settings['certificate_signature2_image'] ?? null;
            if ($old && $old !== $path) {
                Storage::disk('uploads')->delete((string) $old);
            }

            $settings['certificate_signature2_image'] = $path;
        }

        $settings['certificate_default_type'] = $data['certificate_default_type'] ?: null;
        $settings['certificate_default_title'] = $data['certificate_default_title'] ?: null;
        $settings['certificate_default_body'] = $data['certificate_default_body'] ?: null;

        $this->persistSettings($settingsPath, $settings);
        
        $this->refreshSettingsCache();
        
        // Force config reload by clearing config cache
        \Illuminate\Support\Facades\Artisan::call('config:clear');

        return back()->with('status', 'Certificate settings saved.');
    }

    public function showTemplates()
    {
        $classes = SchoolClass::query()->orderBy('level')->orderBy('name')->get();
        $psychomotorDefaults = \App\Support\PsychomotorService::defaultProfiles();
        $psychomotorScales = \App\Support\PsychomotorService::scales();
        $tenantId = \App\Support\TenantSettings::tenantId();
        $savedProfiles = \App\Support\TenantSettings::getForTenant('rc_psychomotor_profiles', $tenantId) ?: $psychomotorDefaults;
        if (is_string($savedProfiles)) {
            $savedProfiles = json_decode($savedProfiles, true) ?: $psychomotorDefaults;
        }

        return view('pages.settings.templates', compact('classes', 'psychomotorDefaults', 'psychomotorScales', 'savedProfiles'));
    }

    public function updateTemplates(Request $request)
    {
        try {
            $data = $request->validate([
                'report_card_template' => ['required', 'string', 'in:' . implode(',', self::REPORT_CARD_TEMPLATES)],
                // Toggle options
                'rc_show_position' => ['nullable', 'boolean'],
                'rc_show_attendance' => ['nullable', 'boolean'],
                'rc_show_grading_key' => ['nullable', 'boolean'],
                'rc_show_class_average' => ['nullable', 'boolean'],
                'rc_show_watermark' => ['nullable', 'boolean'],
                'rc_show_next_term_date' => ['nullable', 'boolean'],
                'rc_show_teacher_remarks' => ['nullable', 'boolean'],
                'rc_show_principal_remarks' => ['nullable', 'boolean'],
                'rc_show_psychomotor' => ['nullable', 'boolean'],
                'rc_psychomotor_style' => ['nullable', 'string', 'in:progress,grid,numeric'],
                'rc_psychomotor_scale' => ['nullable', 'string', 'in:5_point,letter,descriptive'],
                'rc_psychomotor_profiles' => ['nullable', 'array'],
                'rc_show_school_fees' => ['nullable', 'boolean'],
                'rc_school_fees_account_number' => ['nullable', 'string', 'max:50'],
                'rc_school_fees_bank_name' => ['nullable', 'string', 'max:100'],
                'rc_school_fees_account_name' => ['nullable', 'string', 'max:150'],
                'rc_school_fees_by_class' => ['nullable', 'array'],
                'rc_school_fees_by_class.*' => ['nullable', 'numeric', 'min:0'],
                'rc_show_signatures' => ['nullable', 'boolean'],
                'rc_principal_signature_image' => ['nullable', 'image', 'max:2048'],
                'rc_teacher_signature_image' => ['nullable', 'image', 'max:2048'],
                'rc_principal_signature_remove' => ['nullable', 'boolean'],
                'rc_teacher_signature_remove' => ['nullable', 'boolean'],
                'rc_show_class_highest_lowest' => ['nullable', 'boolean'],
                'rc_show_subject_teacher_remarks' => ['nullable', 'boolean'],
                'rc_show_qr_code' => ['nullable', 'boolean'],
                'rc_show_cumulative_summary' => ['nullable', 'boolean'],
                'rc_show_color_badges' => ['nullable', 'boolean'],
                'rc_block_debtors' => ['nullable', 'boolean'],
                'rc_next_term_date' => ['nullable', 'string', 'max:50'],
                'rc_principal_name' => ['nullable', 'string', 'max:150'],
                'rc_principal_title' => ['nullable', 'string', 'max:100'],
            ]);

            $settingsPath = $this->settingsPath();
            $settings = $this->loadSettings($settingsPath);

            // All templates are now free
            $settings['report_card_template'] = (string) $data['report_card_template'];
            $settings['rc_principal_name'] = $data['rc_principal_name'] ?? null;
            $settings['rc_principal_title'] = $data['rc_principal_title'] ?? null;
            $settings['rc_show_performance'] = false;
            if ($request->has('rc_next_term_date')) {
                $val = trim((string) $request->input('rc_next_term_date'));
                $settings['rc_next_term_date'] = $val !== '' ? $val : null;
            }

            // Boolean toggles - explicitly handle unchecked state
            $boolKeys = [
                'rc_show_position', 'rc_show_attendance', 'rc_show_grading_key',
                'rc_show_class_average', 'rc_show_watermark', 'rc_show_next_term_date',
                'rc_show_teacher_remarks', 'rc_show_principal_remarks',
                'rc_show_psychomotor', 'rc_show_school_fees', 'rc_show_signatures',
                'rc_show_class_highest_lowest', 'rc_show_subject_teacher_remarks',
                'rc_show_qr_code', 'rc_show_cumulative_summary', 'rc_show_color_badges',
                'rc_block_debtors',
            ];
            foreach ($boolKeys as $key) {
                // A hidden input with value="0" is submitted when unchecked; the checkbox
                // with value="1" is submitted when checked. Compare flexibly.
                $val = $request->input($key);
                $settings[$key] = ($val === '1' || $val === 1 || $val === true || $val === 'on');
            }

            // Psychomotor Style & Scale
            $settings['rc_psychomotor_style'] = $data['rc_psychomotor_style'] ?? 'progress';
            $settings['rc_psychomotor_scale'] = $data['rc_psychomotor_scale'] ?? '5_point';

            // Custom Psychomotor & Affective Profiles per Educational Stage
            if ($request->has('rc_psychomotor_profiles')) {
                $profiles = $request->input('rc_psychomotor_profiles');
                if (is_array($profiles)) {
                    $cleanProfiles = [];
                    foreach (['early_years', 'primary', 'secondary'] as $stg) {
                        $aff = isset($profiles[$stg]['affective']) && is_array($profiles[$stg]['affective'])
                            ? array_values(array_filter(array_map('trim', $profiles[$stg]['affective'])))
                            : [];
                        $psy = isset($profiles[$stg]['psychomotor']) && is_array($profiles[$stg]['psychomotor'])
                            ? array_values(array_filter(array_map('trim', $profiles[$stg]['psychomotor'])))
                            : [];
                        $cleanProfiles[$stg] = [
                            'affective'   => $aff,
                            'psychomotor' => $psy,
                        ];
                    }
                    $settings['rc_psychomotor_profiles'] = $cleanProfiles;
                }
            }

            // School fees details
            $settings['rc_school_fees_account_number'] = $data['rc_school_fees_account_number'] ?? null;
            $settings['rc_school_fees_bank_name'] = $data['rc_school_fees_bank_name'] ?? null;
            $settings['rc_school_fees_account_name'] = $data['rc_school_fees_account_name'] ?? null;

            // School fees per class (stored as JSON object)
            if (isset($data['rc_school_fees_by_class']) && is_array($data['rc_school_fees_by_class'])) {
                $fees = [];
                foreach ($data['rc_school_fees_by_class'] as $classId => $amount) {
                    if ($amount !== null && $amount !== '') {
                        $fees[(string) $classId] = (float) $amount;
                    }
                }
                $settings['rc_school_fees_by_class'] = !empty($fees) ? $fees : null;
            }

            // Principal signature image
            if ($request->boolean('rc_principal_signature_remove')) {
                $old = $settings['rc_principal_signature_image'] ?? null;
                if ($old) {
                    Storage::disk('uploads')->delete((string) $old);
                }
                $settings['rc_principal_signature_image'] = null;
            }
            if ($request->hasFile('rc_principal_signature_image')) {
                $file = $request->file('rc_principal_signature_image');
                $ext = $file->getClientOriginalExtension() ?: 'png';
                $filename = 'rc-principal-signature-' . now()->format('YmdHis') . '.' . $ext;
                $path = $file->storeAs(TenantSettings::uploadsSubdir('school-assets'), $filename, 'uploads');
                $path = str_replace('\\', '/', (string) $path);
                $old = $settings['rc_principal_signature_image'] ?? null;
                if ($old && $old !== $path) {
                    Storage::disk('uploads')->delete((string) $old);
                }
                $settings['rc_principal_signature_image'] = $path;
            }

            // Teacher signature image
            if ($request->boolean('rc_teacher_signature_remove')) {
                $old = $settings['rc_teacher_signature_image'] ?? null;
                if ($old) {
                    Storage::disk('uploads')->delete((string) $old);
                }
                $settings['rc_teacher_signature_image'] = null;
            }
            if ($request->hasFile('rc_teacher_signature_image')) {
                $file = $request->file('rc_teacher_signature_image');
                $ext = $file->getClientOriginalExtension() ?: 'png';
                $filename = 'rc-teacher-signature-' . now()->format('YmdHis') . '.' . $ext;
                $path = $file->storeAs(TenantSettings::uploadsSubdir('school-assets'), $filename, 'uploads');
                $path = str_replace('\\', '/', (string) $path);
                $old = $settings['rc_teacher_signature_image'] ?? null;
                if ($old && $old !== $path) {
                    Storage::disk('uploads')->delete((string) $old);
                }
                $settings['rc_teacher_signature_image'] = $path;
            }

            $this->persistSettings($settingsPath, $settings);

            $this->refreshSettingsCache();
            TenantSettings::clearCache();
            TenantSettings::loadToConfig();

            // Clear cached report card PDFs across all cache locations so new configuration takes effect immediately
            $tenantId = TenantSettings::tenantId();
            $cacheDirs = [
                storage_path('app/public/report-cards'),
                storage_path('app/academyhub/report_cards'),
                storage_path('app/academyhub/report_booklets'),
                storage_path('app/report-cards'),
            ];
            if ($tenantId) {
                $cacheDirs[] = storage_path('app/academyhub/tenants/' . $tenantId . '/report_cards');
                $cacheDirs[] = storage_path('app/academyhub/tenants/' . $tenantId . '/report_booklets');
            }
            foreach ($cacheDirs as $dir) {
                try {
                    if (File::isDirectory($dir)) {
                        File::cleanDirectory($dir);
                    } else {
                        File::ensureDirectoryExists($dir, 0775);
                    }
                } catch (\Throwable $e) {
                    \Log::warning('Could not clear report card cache in ' . $dir . ': ' . $e->getMessage());
                }
            }

            return back()->with('status', 'Report card settings saved.');
            
        } catch (\Exception $e) {
            \Log::error('Template settings update error: ' . $e->getMessage(), [
                'request_keys' => array_keys($request->all()),
                'trace' => $e->getTraceAsString()
            ]);
            
            return back()->withErrors(['error' => 'Failed to save settings: ' . $e->getMessage()]);
        }
    }

    public function previewTemplate(string $type, string $template): \Illuminate\Http\Response
    {
        $type = strtolower(trim($type));
        $template = strtolower(trim($template));

        if ($type === 'certificate') {
            abort_unless(in_array($template, self::CERTIFICATE_TEMPLATES, true), 404);

            $view = match ($template) {
                'classic' => 'pdf.certificate-classic',
                'elegant' => 'pdf.certificate-elegant',
                'vibrant' => 'pdf.certificate-vibrant',
                'minimal' => 'pdf.certificate-minimal',
                'royal' => 'pdf.certificate-royal',
                'obsidian' => 'pdf.certificate-obsidian',
                'sahara' => 'pdf.certificate-sahara',
                'oceanic' => 'pdf.certificate-oceanic',
                'crimson' => 'pdf.certificate-crimson',
                'ivory' => 'pdf.certificate-ivory',
                default => 'pdf.certificate',
            };

            $student = new Fluent([
                'full_name' => 'Jane Doe',
                'admission_number' => 'ADM/001',
                'schoolClass' => new Fluent(['name' => 'JSS 1']),
                'section' => new Fluent(['name' => 'A']),
            ]);

            $certificate = new Fluent([
                'title' => 'Certificate of Achievement',
                'type' => 'General',
                'body' => 'This certificate is proudly presented to {student_name} for outstanding performance and dedication.',
                'serial_number' => 'CERT-0001',
                'issued_on' => Carbon::now(),
            ]);

            $orientation = (string) config('academyhub.certificate_orientation', 'landscape');
            $orientation = in_array($orientation, ['landscape', 'portrait'], true) ? $orientation : 'landscape';

            $data = [
                'certificate' => $certificate,
                'student' => $student,
            ];

            if (request()->boolean('html') || !request()->has('pdf')) {
                return response(view($view, $data));
            }

            $pdfContent = CertificatePdf::fromView($view, $data, $orientation);

            return response($pdfContent, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="certificate-template-preview.pdf"',
            ]);
        }

        if ($type === 'report-card') {
            abort_unless(in_array($template, self::REPORT_CARD_TEMPLATES, true), 404);

            $view = \App\Support\ReportCardService::viewForTemplate($template);
            $activeTermNum = \App\Models\AcademicTerm::activeTermNumber();
            $activeSession = \App\Models\AcademicTerm::activeSessionName() ?: (date('Y') . '/' . (date('Y') + 1));

            // Use a real scored student from this school so the preview displays real scores & real attendance
            $realStudentId = \App\Models\Score::query()
                ->where('term', $activeTermNum)
                ->where('session', $activeSession)
                ->value('student_id');

            $realStudent = $realStudentId
                ? \App\Models\Student::with(['schoolClass', 'section'])->find($realStudentId)
                : \App\Models\Student::with(['schoolClass', 'section'])->whereRaw("(status IS NULL OR LOWER(status) = 'active')")->first();

            if ($realStudent) {
                $student = $realStudent;
                [$pOpened, $pPresent, $pAbsent, $pLate, $pExcused] = \App\Support\ReportCardService::computeTermAttendanceDetailed(
                    $realStudent,
                    $activeTermNum,
                    $activeSession
                );
                $realScores = \App\Models\Score::with('subject')
                    ->where('student_id', $realStudent->id)
                    ->where('term', $activeTermNum)
                    ->where('session', $activeSession)
                    ->get();

                if ($realScores->isNotEmpty()) {
                    $rows = $realScores->map(fn ($sc, $idx) => [
                        'subject'        => $sc->subject ?? new Fluent(['id' => $sc->subject_id, 'name' => 'Subject']),
                        'ca1'            => $sc->ca1,
                        'ca2'            => $sc->ca2,
                        'exam'           => $sc->exam,
                        'total'          => $sc->total,
                        'grade'          => $sc->grade,
                        'class_avg'      => $sc->total,
                        'highest'        => $sc->total,
                        'lowest'         => $sc->total,
                        'position'       => $idx + 1,
                        'teacher_remark' => $sc->remarks ?? 'Good',
                    ]);
                } else {
                    $rows = collect([
                        ['subject' => new Fluent(['id' => 1, 'name' => 'Mathematics']), 'ca1' => 18, 'ca2' => 19, 'exam' => 55, 'total' => 92, 'grade' => 'A', 'class_avg' => 70, 'highest' => 95, 'lowest' => 40, 'position' => 1, 'teacher_remark' => 'Excellent'],
                        ['subject' => new Fluent(['id' => 2, 'name' => 'English']), 'ca1' => 16, 'ca2' => 18, 'exam' => 50, 'total' => 84, 'grade' => 'A', 'class_avg' => 68, 'highest' => 90, 'lowest' => 45, 'position' => 2, 'teacher_remark' => 'Very Good'],
                    ]);
                }
            } else {
                $student = new Fluent([
                    'full_name' => 'Jane Doe',
                    'first_name' => 'Jane',
                    'last_name' => 'Doe',
                    'admission_number' => 'ADM/001',
                    'gender' => 'Female',
                    'class_id' => 1,
                    'section_id' => 1,
                    'schoolClass' => new Fluent(['name' => 'JSS 1']),
                    'section' => new Fluent(['name' => 'A']),
                ]);
                $pOpened = 48;
                $pPresent = 46;
                $pAbsent = 2;
                $pLate = 1;
                $pExcused = 0;

                $rows = collect([
                    ['subject' => new Fluent(['id' => 1, 'name' => 'Mathematics']), 'ca1' => 18, 'ca2' => 19, 'exam' => 55, 'total' => 92, 'grade' => 'A', 'class_avg' => 70, 'highest' => 95, 'lowest' => 40, 'position' => 1, 'teacher_remark' => 'Excellent'],
                    ['subject' => new Fluent(['id' => 2, 'name' => 'English']), 'ca1' => 16, 'ca2' => 18, 'exam' => 50, 'total' => 84, 'grade' => 'A', 'class_avg' => 68, 'highest' => 90, 'lowest' => 45, 'position' => 2, 'teacher_remark' => 'Very Good'],
                    ['subject' => new Fluent(['id' => 3, 'name' => 'Basic Science']), 'ca1' => 15, 'ca2' => 14, 'exam' => 49, 'total' => 78, 'grade' => 'B', 'class_avg' => 65, 'highest' => 88, 'lowest' => 35, 'position' => 5, 'teacher_remark' => 'Good'],
                    ['subject' => new Fluent(['id' => 4, 'name' => 'Social Studies']), 'ca1' => 17, 'ca2' => 15, 'exam' => 45, 'total' => 77, 'grade' => 'B', 'class_avg' => 62, 'highest' => 85, 'lowest' => 40, 'position' => 6, 'teacher_remark' => 'Good'],
                    ['subject' => new Fluent(['id' => 5, 'name' => 'Computer Studies']), 'ca1' => 19, 'ca2' => 18, 'exam' => 52, 'total' => 89, 'grade' => 'A', 'class_avg' => 72, 'highest' => 92, 'lowest' => 50, 'position' => 1, 'teacher_remark' => 'Excellent'],
                ]);
            }

            $grandTotal = (int) $rows->sum(fn($r) => (int) ($r['total'] ?? 0));
            $subjectCount = max(1, (int) $rows->count());
            $average = round($grandTotal / $subjectCount, 2);

            $savedSettings = $this->loadSettings($this->settingsPath());
            $settingBool = function (string $key, bool $default = false) use ($savedSettings): bool {
                if (! array_key_exists($key, $savedSettings)) {
                    return $default;
                }
                $val = $savedSettings[$key];
                return is_bool($val) ? $val : filter_var($val, FILTER_VALIDATE_BOOLEAN);
            };

            $rawNextTermDate = $savedSettings['rc_next_term_date'] ?? null;
            if ($rawNextTermDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string) $rawNextTermDate))) {
                try {
                    $rawNextTermDate = \Carbon\Carbon::parse($rawNextTermDate)->format('d M, Y');
                } catch (\Throwable) {
                }
            }

            $feesByClass = $savedSettings['rc_school_fees_by_class'] ?? [];
            if (is_string($feesByClass)) {
                $feesByClass = json_decode($feesByClass, true) ?? [];
            }
            $sampleFeeAmount = 45000.00;
            if (is_array($feesByClass) && ! empty($feesByClass)) {
                $firstFee = reset($feesByClass);
                if (is_numeric($firstFee) && (float) $firstFee > 0) {
                    $sampleFeeAmount = (float) $firstFee;
                }
            }

            $principalSig = $savedSettings['rc_principal_signature_image'] ?? null;
            $teacherSig = $savedSettings['rc_teacher_signature_image'] ?? null;

            $data = [
                'student' => $student,
                'term' => $activeTermNum,
                'session' => $activeSession,
                'rows' => $rows,
                'grandTotal' => $grandTotal,
                'average' => $average,
                'position' => 1,
                'classAverage' => $average,
                'highestAverage' => 95,
                'lowestAverage' => 65,
                'totalStudents' => 35,
                'timesOpened' => $pOpened,
                'timesPresent' => $pPresent,
                'timesAbsent' => $pAbsent,
                'timesLate' => $pLate,
                'timesExcused' => $pExcused,
                'teacherRemarks' => 'An excellent student with outstanding academic performance.',
                'principalRemarks' => 'A commendable result. Continue to strive for excellence.',
                'nextTermDate' => $rawNextTermDate ?: 'To be announced',
                'principalName' => $savedSettings['rc_principal_name'] ?? config('academyhub.rc_principal_name', ''),
                'principalTitle' => $savedSettings['rc_principal_title'] ?? config('academyhub.rc_principal_title', 'Principal'),
                'psychomotorTraits' => [
                    'Handwriting' => 4,
                    'Creativity' => 5,
                    'Sports' => 3,
                    'Punctuality' => 5,
                ],
                'cumulativeSummary' => [
                    'term_1' => ['total' => 420, 'average' => 84.0],
                    'term_2' => ['total' => 410, 'average' => 82.0],
                    'term_3' => ['total' => 430, 'average' => 86.0],
                ],
                'rcOptions' => [
                    'show_position' => $settingBool('rc_show_position', true),
                    'show_attendance' => $settingBool('rc_show_attendance', true),
                    'show_grading_key' => $settingBool('rc_show_grading_key', true),
                    'show_class_average' => $settingBool('rc_show_class_average', true),
                    'show_watermark' => $settingBool('rc_show_watermark', true),
                    'show_next_term_date' => $settingBool('rc_show_next_term_date', true),
                    'show_teacher_remarks' => $settingBool('rc_show_teacher_remarks', true),
                    'show_principal_remarks' => $settingBool('rc_show_principal_remarks', true),
                    'show_psychomotor' => $settingBool('rc_show_psychomotor', false),
                    'psychomotor_style' => (string) ($savedSettings['rc_psychomotor_style'] ?? 'progress'),
                    'show_school_fees' => $settingBool('rc_show_school_fees', false),
                    'show_signatures' => $settingBool('rc_show_signatures', false),
                    'show_class_highest_lowest' => $settingBool('rc_show_class_highest_lowest', false),
                    'show_subject_teacher_remarks' => $settingBool('rc_show_subject_teacher_remarks', false),
                    'show_qr_code' => $settingBool('rc_show_qr_code', true),
                    'show_cumulative_summary' => $settingBool('rc_show_cumulative_summary', false),
                    'show_color_badges' => $settingBool('rc_show_color_badges', true),
                ],

                'schoolFees' => [
                    'amount'         => $sampleFeeAmount,
                    'account_number' => ($savedSettings['rc_school_fees_account_number'] ?? '') ?: '1023456789',
                    'bank_name'      => ($savedSettings['rc_school_fees_bank_name'] ?? '') ?: 'Zenith Bank',
                    'account_name'   => ($savedSettings['rc_school_fees_account_name'] ?? '') ?: config('academyhub.school_name', 'AcademyHub School'),
                    'currency'       => $savedSettings['currency_symbol'] ?? config('academyhub.currency_symbol', '₦'),
                ],
                'signatureImages' => [
                    'principal' => $principalSig ? public_path('uploads/' . str_replace('\\', '/', $principalSig)) : null,
                    'teacher'   => $teacherSig ? public_path('uploads/' . str_replace('\\', '/', $teacherSig)) : null,
                ],
                'qrCodeUri' => \App\Support\QrCodeGenerator::generatePng(url('/results/verify/ADM001')),
            ];

            if (request()->boolean('html') || !request()->has('pdf')) {
                return response(view($view, $data));
            }

            $pdf = Pdf::loadView($view, $data)->setPaper('a4', 'portrait')->setOptions([
                'dpi' => 72,
                'isHtml5ParserEnabled' => true,
                'isPhpEnabled' => false,
                'defaultFont' => 'dejavu sans',
            ]);

            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="report-card-template-preview.pdf"',
            ]);
        }

        if ($type === 'booklet') {
            abort_unless(in_array($template, self::REPORT_CARD_TEMPLATES, true), 404);

            $student = \App\Models\Student::with(['schoolClass', 'section'])->where('status', 'Active')->first()
                ?? \App\Models\Student::first();

            if ($student) {
                $service = app(\App\Support\StudentDossierService::class);
                $session = \App\Models\AcademicSession::activeName() ?: (now()->format('Y') . '/' . (now()->format('Y') + 1));
                $html = $service->compileBookletHtml($student, $session, ['template' => $template], false);

                if (request()->boolean('html') || !request()->has('pdf')) {
                    return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
                }

                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('a4', 'portrait')->setOptions([
                    'dpi' => 72,
                    'isHtml5ParserEnabled' => true,
                    'isPhpEnabled' => false,
                    'defaultFont' => 'dejavu sans',
                ]);

                return response($pdf->output(), 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="booklet-' . $template . '-preview.pdf"',
                ]);
            }
        }

        abort(404);
    }

    public function showAttendance()
    {
        $western = \App\Support\AttendanceShiftConfig::getShiftConfig(\App\Support\AttendanceShiftConfig::SHIFT_WESTERN);
        $islamic = \App\Support\AttendanceShiftConfig::getShiftConfig(\App\Support\AttendanceShiftConfig::SHIFT_ISLAMIC);

        $classes = SchoolClass::query()
            ->with(['sections' => fn ($q) => $q->orderBy('name')])
            ->orderBy('level')
            ->orderBy('name')
            ->get();

        $allowWeekends = (bool) \App\Support\TenantSettings::get('allow_weekend_attendance', false);

        return view('pages.settings.attendance', compact('western', 'islamic', 'classes', 'allowWeekends'));
    }

    public function updateAttendance(Request $request)
    {
        $data = $request->validate([
            'western_start_time'       => ['required', 'string'],
            'western_late_threshold'   => ['required', 'string'],
            'western_end_time'         => ['required', 'string'],
            'islamic_start_time'       => ['required', 'string'],
            'islamic_late_threshold'   => ['required', 'string'],
            'islamic_end_time'         => ['required', 'string'],
            'allow_weekend_attendance' => ['nullable', 'boolean'],
            'section_shifts'           => ['nullable', 'array'],
            'section_shifts.*'         => ['nullable', 'string', 'in:Western,Islamic'],
        ]);

        try {
            $settingsPath = $this->settingsPath();
            $settings = $this->loadSettings($settingsPath);

            $settings['western_start_time']     = \App\Support\AttendanceShiftConfig::standardizeTime($data['western_start_time'], '07:00:00');
            $settings['western_late_threshold'] = \App\Support\AttendanceShiftConfig::standardizeTime($data['western_late_threshold'], '08:15:00');
            $settings['western_end_time']       = \App\Support\AttendanceShiftConfig::standardizeTime($data['western_end_time'], '12:30:00');

            $settings['islamic_start_time']     = \App\Support\AttendanceShiftConfig::standardizeTime($data['islamic_start_time'], '12:00:00');
            $settings['islamic_late_threshold'] = \App\Support\AttendanceShiftConfig::standardizeTime($data['islamic_late_threshold'], '12:45:00');
            $settings['islamic_end_time']       = \App\Support\AttendanceShiftConfig::standardizeTime($data['islamic_end_time'], '17:00:00');

            $settings['allow_weekend_attendance'] = $request->boolean('allow_weekend_attendance');

            // Also update general fallbacks
            $settings['attendance_start_time'] = $settings['western_start_time'];
            $settings['late_threshold_time']   = $settings['western_late_threshold'];
            $settings['attendance_end_time']   = $settings['islamic_end_time'];

            $this->persistSettings($settingsPath, $settings);
            $this->refreshSettingsCache();

            // Update section shifts if submitted
            if (!empty($data['section_shifts'])) {
                foreach ($data['section_shifts'] as $sectionId => $shift) {
                    if (in_array($shift, ['Western', 'Islamic'], true)) {
                        \App\Models\Section::where('id', $sectionId)->update(['shift' => $shift]);
                    }
                }
            }

            try {
                \Illuminate\Support\Facades\Artisan::call('config:clear');
            } catch (\Throwable $e) {
                // Cache clear warning suppressed
            }

            return back()->with('status', 'Attendance shift parameters & section assignments saved successfully.');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Failed to update attendance settings: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            return back()->withErrors(['settings' => 'Failed to save attendance settings: ' . $e->getMessage()]);
        }
    }

    // License functionality removed - all features are free
}
