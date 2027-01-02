<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class TenantSettings
{
    /**
     * Resiliently write settings to disk with atomic replace and permission fallback.
     */
    public static function persist(string $path, array $settings): void
    {
        $dir = dirname($path);
        File::ensureDirectoryExists($dir);
        if (function_exists('chmod')) {
            @chmod($dir, 0775);
        }

        $json = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        $tempPath = $dir . '/.settings_' . uniqid('', true) . '.tmp';
        try {
            File::put($tempPath, $json);
            if (function_exists('chmod')) {
                @chmod($tempPath, 0666);
            }

            // If an un-writable file already exists (e.g. created by root), remove it first
            // since www-data has directory write permissions.
            if (File::exists($path) && !is_writable($path)) {
                @unlink($path);
            }

            if (!@rename($tempPath, $path)) {
                File::put($path, $json);
            }

            if (function_exists('chmod')) {
                @chmod($path, 0666);
            }
        } catch (\Throwable $e) {
            if (File::exists($path) && !is_writable($path)) {
                @unlink($path);
            }
            File::put($path, $json);
            if (function_exists('chmod')) {
                @chmod($path, 0666);
            }
        } finally {
            if (File::exists($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    public static function tenantId(): ?int
    {
        if (! app()->bound('currentTenant')) {
            return null;
        }

        $tenant = app('currentTenant');
        if (! $tenant || ! isset($tenant->id)) {
            return null;
        }

        $id = (int) $tenant->id;

        return $id > 0 ? $id : null;
    }

    public static function settingsPath(): string
    {
        $tenantId = self::tenantId();

        return $tenantId
            ? storage_path('app/academyhub/tenants/'.$tenantId.'/settings.json')
            : storage_path('app/academyhub/settings.json');
    }

    public static function settingsCacheKey(?\App\Models\Tenant $tenant = null): string
    {
        $tenantId = $tenant?->id ?? self::tenantId();

        return $tenantId
            ? 'academyhub_settings_cache_tenant_'.$tenantId
            : 'academyhub_settings_cache_global';
    }

    public static function clearCache(?\App\Models\Tenant $tenant = null): void
    {
        $tenantId = $tenant?->id ?? self::tenantId();
        \Illuminate\Support\Facades\Cache::forget(self::settingsCacheKey($tenant));
        if ($tenantId) {
            \Illuminate\Support\Facades\Cache::forget('academyhub_settings_raw_tenant_'.$tenantId);
        }
    }

    public static function uploadsSubdir(string $baseDir): string
    {
        $tenantId = self::tenantId();
        if (! $tenantId) {
            return $baseDir;
        }

        return rtrim($baseDir, '/').'/tenant_'.$tenantId;
    }

    public static function loadToConfig(): void
    {
        $settings = \Illuminate\Support\Facades\Cache::rememberForever(self::settingsCacheKey(), function () {
            $path = self::settingsPath();

            if (! \Illuminate\Support\Facades\File::exists($path)) {
                return [];
            }

            $data = json_decode(\Illuminate\Support\Facades\File::get($path), true);
            if (! is_array($data)) {
                return [];
            }

            $allowed = [
                'school_name',
                'school_address',
                'school_phone',
                'school_email',
                'school_logo',
                'school_motto',
                'currency_symbol',
                'current_week',
                'tagline',
                'results_ca1_max',
                'results_ca2_max',
                'results_exam_max',
                'certificate_orientation',
                'certificate_border_color',
                'certificate_accent_color',
                'certificate_show_logo',
                'certificate_show_watermark',
                'certificate_watermark_image',
                'certificate_signature_label',
                'certificate_signature_name',
                'certificate_signature_image',
                'certificate_signature2_label',
                'certificate_signature2_name',
                'certificate_signature2_image',
                'certificate_default_type',
                'certificate_default_title',
                'certificate_default_body',
                'certificate_template',
                'report_card_template',
                'rc_show_position',
                'rc_show_attendance',
                'rc_show_grading_key',
                'rc_show_class_average',
                'rc_show_watermark',
                'rc_show_next_term_date',
                'rc_show_teacher_remarks',
                'rc_show_principal_remarks',
                'rc_show_psychomotor',
                'rc_psychomotor_style',
                'rc_psychomotor_scale',
                'rc_psychomotor_profiles',
                'rc_show_school_fees',
                'rc_school_fees_account_number',
                'rc_school_fees_bank_name',
                'rc_school_fees_account_name',
                'rc_school_fees_by_class',
                'rc_show_signatures',
                'rc_principal_signature_image',
                'rc_teacher_signature_image',
                'rc_show_class_highest_lowest',
                'rc_show_subject_teacher_remarks',
                'rc_show_qr_code',
                'rc_show_cumulative_summary',
                'rc_show_color_badges',
                'rc_promotion_pass_mark',
                'rc_next_term_date',
                'rc_block_debtors',
                'rc_principal_name',
                'rc_principal_title',
                'subscription_due_date',
                'attendance_start_time',
                'attendance_end_time',
                'late_threshold_time',
                'western_start_time',
                'western_late_threshold',
                'western_end_time',
                'islamic_start_time',
                'islamic_late_threshold',
                'islamic_end_time',
                'allow_weekend_attendance',
                'k40_ingestion_enabled',
                'k40_popup_mode',
                'k40_device_sn',
                'attendance_paused',
                'school_holidays',
                'receipt_template',
                'receipt_bursar_title',
                'receipt_bursar_sig_mode',
                'receipt_bursar_sig_name',
                'receipt_bursar_sig_style',
                'receipt_bursar_sig_color',
                'receipt_bursar_sig_image',
                'receipt_show_principal_sig',
                'receipt_principal_title',
                'receipt_principal_sig_mode',
                'receipt_principal_sig_name',
                'receipt_principal_sig_style',
                'receipt_principal_sig_color',
                'receipt_principal_sig_image',
                'receipt_show_balance',
                'receipt_show_watermark',
                'receipt_footer_note',
            ];

            return \Illuminate\Support\Arr::only($data, $allowed);
        });

        foreach ($settings as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            if (in_array($key, [
                'certificate_show_logo', 'certificate_show_watermark',
                'rc_show_position', 'rc_show_attendance', 'rc_show_grading_key',
                'rc_show_class_average', 'rc_show_watermark', 'rc_show_next_term_date',
                'rc_show_teacher_remarks', 'rc_show_principal_remarks',
                'rc_show_psychomotor', 'rc_show_school_fees', 'rc_show_signatures',
                'rc_show_class_highest_lowest', 'rc_show_subject_teacher_remarks',
                'rc_show_qr_code', 'rc_show_cumulative_summary', 'rc_show_color_badges',
                'rc_block_debtors', 'allow_weekend_attendance', 'k40_ingestion_enabled',
                'attendance_paused', 'receipt_show_principal_sig', 'receipt_show_balance',
                'receipt_show_watermark',
            ], true)) {
                $value = (bool) $value;
            }

            config(["myacademy.{$key}" => $value]);
            config(["academyhub.{$key}" => $value]);
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return config("academyhub.{$key}", config("myacademy.{$key}", $default));
    }

    public static function getForTenant(string $key, ?int $tenantId = null, mixed $default = null): mixed
    {
        $tenantId = $tenantId ?? self::tenantId();
        if (! $tenantId) {
            return self::get($key, $default);
        }

        $cacheKey = 'academyhub_settings_raw_tenant_' . $tenantId;
        $settings = \Illuminate\Support\Facades\Cache::get($cacheKey);
        if ($settings === null) {
            $path = storage_path('app/academyhub/tenants/' . $tenantId . '/settings.json');
            if (\Illuminate\Support\Facades\File::exists($path)) {
                $data = json_decode(\Illuminate\Support\Facades\File::get($path), true);
                if (is_array($data)) {
                    $settings = $data;
                    \Illuminate\Support\Facades\Cache::put($cacheKey, $settings, 3600);
                }
            }
        }

        if (is_array($settings) && array_key_exists($key, $settings) && $settings[$key] !== null && $settings[$key] !== '') {
            return $settings[$key];
        }

        return self::get($key, $default);
    }

    /**
     * Execute a read-modify-write callback against a settings JSON file under an exclusive flock.
     */
    public static function mutateFile(string $path, callable $mutator): array
    {
        $dir = dirname($path);
        File::ensureDirectoryExists($dir);
        if (function_exists('chmod')) {
            @chmod($dir, 0775);
        }

        $lockPath = $dir . '/.settings.lock';
        $lockHandle = @fopen($lockPath, 'c+');
        if ($lockHandle) {
            @flock($lockHandle, LOCK_EX);
        }

        try {
            $existing = [];
            if (File::exists($path)) {
                $decoded = json_decode(File::get($path), true);
                if (is_array($decoded)) {
                    $existing = $decoded;
                }
            }

            $updated = $mutator($existing);
            if (! is_array($updated)) {
                $updated = $existing;
            }

            self::persist($path, $updated);

            return $updated;
        } finally {
            if ($lockHandle) {
                @flock($lockHandle, LOCK_UN);
                @fclose($lockHandle);
            }
        }
    }

    public static function updateForTenant(array $updates, ?int $tenantId = null): void
    {
        $tenantId = $tenantId ?? self::tenantId();
        $path = $tenantId
            ? storage_path('app/academyhub/tenants/' . $tenantId . '/settings.json')
            : storage_path('app/academyhub/settings.json');

        self::mutateFile($path, fn (array $existing) => array_merge($existing, $updates));

        $tenant = $tenantId ? \App\Models\Tenant::find($tenantId) : null;
        self::clearCache($tenant);
        if ($tenantId === self::tenantId()) {
            self::loadToConfig();
        }
    }

    /**
     * Check whether automatic absent marking should be skipped for a tenant on $dateStr
     * due to manual pause or a configured holiday/break range.
     */
    public static function isHolidayOrPaused(string $dateStr, ?int $tenantId = null): ?string
    {
        $paused = (bool) self::getForTenant('attendance_paused', $tenantId, false);
        if ($paused) {
            return 'Attendance Paused (School Closed / Vacation Mode)';
        }

        $holidays = self::getForTenant('school_holidays', $tenantId, []);
        if (is_string($holidays)) {
            $holidays = json_decode($holidays, true) ?: [];
        }
        if (! is_array($holidays)) {
            return null;
        }

        foreach ($holidays as $h) {
            if (! is_array($h)) {
                continue;
            }
            $start = $h['start_date'] ?? null;
            $end   = $h['end_date'] ?? $start;
            if ($start && $end && $dateStr >= $start && $dateStr <= $end) {
                $title = trim((string) ($h['title'] ?? 'School Holiday'));
                return "Holiday / Break: {$title} ({$start} to {$end})";
            }
        }

        return null;
    }
}

