<?php

namespace App\Support;

use App\Models\Transaction;

class ReceiptContext
{
    public const TEMPLATES = [
        'royal' => [
            'key'     => 'royal',
            'title'   => 'Royal Wave',
            'badge'   => 'Default',
            'desc'    => 'Signature navy & gold decorative corner waves, crest watermark, chevron amount banner, and formal dual signatures.',
            'primary' => '#0b2a5b',
            'accent'  => '#d4a024',
        ],
        'classic' => [
            'key'     => 'classic',
            'title'   => 'Classic Monochrome',
            'badge'   => 'Ink-Saver',
            'desc'    => 'Crisp black-and-white double-bordered bursary voucher ideal for laser printers, photocopies, and audit binders.',
            'primary' => '#0f172a',
            'accent'  => '#475569',
        ],
        'emerald' => [
            'key'     => 'emerald',
            'title'   => 'Greenwood Emerald',
            'badge'   => 'Executive',
            'desc'    => 'Deep forest emerald & warm gold ribbon header, side-by-side student/payment cards, and highlighted fee summary.',
            'primary' => '#064e3b',
            'accent'  => '#d97706',
        ],
        'minimal' => [
            'key'     => 'minimal',
            'title'   => 'Nordic Minimal',
            'badge'   => 'Modern',
            'desc'    => 'Clean modern fintech layout with slate & indigo accents, verified status pill, hairline grid, and spacious typography.',
            'primary' => '#1e293b',
            'accent'  => '#4f46e5',
        ],
        'heritage' => [
            'key'     => 'heritage',
            'title'   => 'Royal Heritage',
            'badge'   => 'Prestigious',
            'desc'    => 'Ceremonial double-framed royal blue & antique gold border, centered crest header, and formal bursary plaque.',
            'primary' => '#1e3a8a',
            'accent'  => '#b45309',
        ],
        'compact' => [
            'key'     => 'compact',
            'title'   => 'Compact Voucher',
            'badge'   => 'Fast Print',
            'desc'    => 'Space-efficient half-sheet voucher on A4 with bold header bar, 2-column student & fee grid, and crisp amount block.',
            'primary' => '#0f172a',
            'accent'  => '#0284c7',
        ],
    ];

    public static function templateKeys(): array
    {
        return array_keys(self::TEMPLATES);
    }

    public static function viewForTemplate(?string $template): string
    {
        $key = strtolower(trim((string) $template));
        if (! array_key_exists($key, self::TEMPLATES)) {
            $key = 'royal';
        }

        return 'pdf.receipt-' . $key;
    }

    /**
     * Build the full data payload consumed by every receipt PDF/HTML template.
     *
     * @param  Transaction|object  $transaction
     * @param  array|null          $ledger
     * @param  array               $overrides   Optional live-preview overrides
     */
    public static function build(object $transaction, ?array $ledger = null, array $overrides = []): array
    {
        $tenantId = $overrides['tenant_id']
            ?? ($transaction->tenant_id ?? null)
            ?? ($transaction->student?->tenant_id ?? null)
            ?? TenantSettings::tenantId();

        $rawSettings = self::loadRawSettings($tenantId);
        if (! empty($overrides)) {
            $rawSettings = array_merge($rawSettings, $overrides);
        }

        $template = strtolower(trim((string) ($rawSettings['receipt_template'] ?? 'royal')));
        if (! array_key_exists($template, self::TEMPLATES)) {
            $template = 'royal';
        }

        $schoolName    = $rawSettings['school_name'] ?? config('academyhub.school_name', config('app.name', 'AcademyHub'));
        $schoolAddress = $rawSettings['school_address'] ?? config('academyhub.school_address', '');
        $schoolPhone   = $rawSettings['school_phone'] ?? config('academyhub.school_phone', '');
        $schoolEmail   = $rawSettings['school_email'] ?? config('academyhub.school_email', '');
        $schoolMotto   = $rawSettings['school_motto'] ?? config('academyhub.school_motto', '');
        $logoSetting   = $rawSettings['school_logo'] ?? config('academyhub.school_logo');

        $receiptLogoDataUri = self::resolveLogoDataUri($logoSetting);

        $currencySymbol = $rawSettings['currency_symbol'] ?? config('academyhub.currency_symbol', '₦');
        if ($currencySymbol === '₦' || html_entity_decode((string) $currencySymbol) === '₦') {
            $currencyHtml = '&#8358;';
        } else {
            $currencyHtml = e((string) $currencySymbol);
        }

        $receiptLedger = $ledger;
        if ($receiptLedger === null) {
            if (
                isset($transaction->balance_after, $transaction->total_due_snapshot)
                && $transaction->balance_after !== null
                && $transaction->total_due_snapshot !== null
            ) {
                $dueSnap = (float) $transaction->total_due_snapshot;
                $balSnap = max(0.0, (float) $transaction->balance_after);
                $paidSnap = $transaction->total_paid_snapshot !== null
                    ? (float) $transaction->total_paid_snapshot
                    : max(0.0, round($dueSnap - $balSnap, 2));

                $receiptLedger = [
                    'total_due'     => $dueSnap,
                    'total_paid'    => $paidSnap,
                    'total_balance' => $balSnap,
                    'is_snapshot'   => true,
                ];
            } elseif (isset($transaction->student) && $transaction->student instanceof \App\Models\Student) {
                $receiptLedger = BillingService::getStudentTermLedger(
                    $transaction->student,
                    $transaction->session ?: null,
                    $transaction->term ?: null,
                    $transaction->category ?: 'Tuition'
                );
            }
        }

        // Boolean options
        $showBalance      = self::boolSetting($rawSettings, 'receipt_show_balance', true);
        $showWatermark    = self::boolSetting($rawSettings, 'receipt_show_watermark', true);
        $showPrincipalSig = self::boolSetting($rawSettings, 'receipt_show_principal_sig', true);
        $footerNote       = trim((string) ($rawSettings['receipt_footer_note'] ?? ''));

        // Titles
        $bursarTitle    = trim((string) ($rawSettings['receipt_bursar_title'] ?? '')) ?: 'Bursar';
        $principalTitle = trim((string) ($rawSettings['receipt_principal_title'] ?? '')) ?: 'Principal';

        // Resolve Bursar & Principal signatures (generated SVG from name, uploaded image, or blank line)
        $bursarSigFinal = self::resolveSignatoryUri(
            $rawSettings,
            'receipt_bursar',
            $rawSettings['rc_bursar_signature_image'] ?? null
        );
        $principalSigFinal = self::resolveSignatoryUri(
            $rawSettings,
            'receipt_principal',
            $rawSettings['rc_principal_signature_image'] ?? null
        );

        $payerDisplay = ($transaction->payer_name ?? null)
            ?: ($transaction->student?->guardian_name ?? null)
            ?: '—';

        $methodDisplay = ($transaction->payment_method ?? null) ?: 'Cash';
        if (! empty($transaction->reference)) {
            $methodDisplay .= ' (Ref: ' . $transaction->reference . ')';
        }

        $sessionTermDisplay = (($transaction->session ?? null) ?: '—')
            . (! empty($transaction->term) ? ' / Term ' . $transaction->term : '');

        $amountPaid = (float) ($transaction->amount_paid ?? 0);
        $amountWords = MoneyWords::forReceipt(
            $amountPaid,
            config('academyhub.currency_name', 'Naira'),
            config('academyhub.currency_subunit', 'Kobo')
        );

        return [
            'template'           => $template,
            'view'               => self::viewForTemplate($template),
            'transaction'        => $transaction,
            'receiptLedger'      => $receiptLedger,
            'schoolName'         => $schoolName,
            'schoolAddress'      => $schoolAddress,
            'schoolPhone'        => $schoolPhone,
            'schoolEmail'        => $schoolEmail,
            'schoolMotto'        => $schoolMotto,
            'receiptLogoDataUri' => $receiptLogoDataUri,
            'currencyHtml'       => $currencyHtml,
            'showBalance'        => $showBalance,
            'showWatermark'      => $showWatermark,
            'showPrincipalSig'   => $showPrincipalSig,
            'footerNote'         => $footerNote,
            'bursarTitle'        => $bursarTitle,
            'principalTitle'     => $principalTitle,
            'bursarSigFinal'     => $bursarSigFinal,
            'principalSigFinal'  => $principalSigFinal,
            'payerDisplay'       => $payerDisplay,
            'methodDisplay'      => $methodDisplay,
            'sessionTermDisplay' => $sessionTermDisplay,
            'amountPaid'         => $amountPaid,
            'amountWords'        => $amountWords,
        ];
    }

    public static function loadRawSettings(?int $tenantId = null): array
    {
        $tenantId = $tenantId ?? TenantSettings::tenantId();
        if ($tenantId) {
            $tPath = storage_path("app/academyhub/tenants/{$tenantId}/settings.json");
            if (file_exists($tPath)) {
                $decoded = json_decode(@file_get_contents($tPath), true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        $gPath = storage_path('app/academyhub/settings.json');
        if (file_exists($gPath)) {
            $decoded = json_decode(@file_get_contents($gPath), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    private static function boolSetting(array $settings, string $key, bool $default): bool
    {
        if (! array_key_exists($key, $settings) || $settings[$key] === null || $settings[$key] === '') {
            return $default;
        }
        $val = $settings[$key];
        return is_bool($val) ? $val : filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    private static function resolveSignatoryUri(array $settings, string $prefix, ?string $legacyImagePath = null): ?string
    {
        $mode  = strtolower(trim((string) ($settings[$prefix . '_sig_mode'] ?? '')));
        $name  = trim((string) ($settings[$prefix . '_sig_name'] ?? ''));
        $style = trim((string) ($settings[$prefix . '_sig_style'] ?? 'classic')) ?: 'classic';
        $color = trim((string) ($settings[$prefix . '_sig_color'] ?? '#0b2a5b')) ?: '#0b2a5b';
        $img   = $settings[$prefix . '_sig_image'] ?? null;

        // Backward-compatible default when school hasn't explicitly configured mode yet
        if ($mode === '') {
            $uploadedUri = self::imageToDataUri($img ?: $legacyImagePath);
            if ($uploadedUri) {
                return $uploadedUri;
            }
            return SignatureGenerator::toDataUri($name !== '' ? $name : 'yk', $style, $color);
        }

        if ($mode === 'blank') {
            return null;
        }

        if ($mode === 'upload') {
            $uploadedUri = self::imageToDataUri($img ?: $legacyImagePath);
            if ($uploadedUri) {
                return $uploadedUri;
            }
            // Graceful fallback if upload mode was selected before uploading a file
            return SignatureGenerator::toDataUri($name !== '' ? $name : 'yk', $style, $color);
        }

        // Default: 'generated' from name
        return SignatureGenerator::toDataUri($name !== '' ? $name : 'yk', $style, $color);
    }

    public static function imageToDataUri(?string $relPath, int $maxDim = 320): ?string
    {
        if (! $relPath) {
            return null;
        }
        $clean = str_replace('\\', '/', $relPath);
        $candidates = [
            public_path('uploads/' . $clean),
            public_path($clean),
            storage_path('app/public/' . $clean),
        ];

        foreach ($candidates as $p) {
            if ($p && file_exists($p)) {
                $raw = @file_get_contents($p);
                if (! $raw) {
                    continue;
                }
                $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'webp' => 'image/webp',
                    'svg' => 'image/svg+xml',
                    default => 'image/png',
                };

                if ($mime !== 'image/svg+xml' && strlen($raw) > 90000 && function_exists('imagecreatefromstring')) {
                    $srcImg = @imagecreatefromstring($raw);
                    if ($srcImg !== false) {
                        $w = imagesx($srcImg);
                        $h = imagesy($srcImg);
                        if ($w > $maxDim || $h > $maxDim) {
                            $ratio = min($maxDim / max(1, $w), $maxDim / max(1, $h));
                            $nw = max(1, (int) round($w * $ratio));
                            $nh = max(1, (int) round($h * $ratio));
                            $dst = imagecreatetruecolor($nw, $nh);
                            imagealphablending($dst, false);
                            imagesavealpha($dst, true);
                            $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
                            imagefilledrectangle($dst, 0, 0, $nw, $nh, $transparent);
                            imagecopyresampled($dst, $srcImg, 0, 0, 0, 0, $nw, $nh, $w, $h);
                            ob_start();
                            imagepng($dst, null, 7);
                            $resizedRaw = ob_get_clean();
                            imagedestroy($dst);
                            if ($resizedRaw) {
                                $raw = $resizedRaw;
                                $mime = 'image/png';
                            }
                        }
                        imagedestroy($srcImg);
                    }
                }

                return 'data:' . $mime . ';base64,' . base64_encode($raw);
            }
        }

        return null;
    }

    private static function resolveLogoDataUri(?string $logoSetting): ?string
    {
        $candidates = array_filter([
            $logoSetting ? str_replace('\\', '/', $logoSetting) : null,
            'academy.png',
            'logo.png',
        ]);

        foreach ($candidates as $cand) {
            $uri = self::imageToDataUri($cand, 320);
            if ($uri) {
                return $uri;
            }
        }

        return null;
    }
}
