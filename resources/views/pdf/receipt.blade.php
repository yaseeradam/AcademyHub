<!doctype html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $transaction->receipt_number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: "DejaVu Serif", Georgia, "Times New Roman", serif;
            font-size: 10.5pt;
            color: #0f172a;
            background: #ffffff;
            width: 100%;
        }
        .sans {
            font-family: "DejaVu Sans", Arial, sans-serif;
        }
        .top-wave {
            position: fixed;
            top: 0;
            right: 0;
            width: 235pt;
            height: 108pt;
            z-index: 1;
        }
        .bottom-wave-wrap {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            width: 100%;
            height: 62pt;
            z-index: 1;
        }
        .bottom-wave-img {
            width: 100%;
            height: 62pt;
            display: block;
        }
        .bottom-wave-text {
            position: fixed;
            bottom: 11pt;
            left: 0;
            right: 0;
            text-align: center;
            color: #ffffff;
            font-size: 10.5pt;
            font-style: italic;
            letter-spacing: 0.3pt;
            z-index: 2;
        }
        .watermark-crest {
            position: fixed;
            top: 215pt;
            right: 52pt;
            width: 210pt;
            height: 210pt;
            opacity: 0.08;
            z-index: -1;
        }
        .void-watermark {
            position: fixed;
            top: 340pt;
            left: 110pt;
            transform: rotate(-35deg);
            font-family: "DejaVu Sans", sans-serif;
            font-size: 96pt;
            font-weight: bold;
            color: #dc2626;
            opacity: 0.14;
            letter-spacing: 8pt;
            z-index: 5;
        }
        .page-content {
            position: relative;
            padding: 24pt 38pt 0 38pt;
            z-index: 2;
        }

        /* Header */
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-logo-cell {
            width: 92pt;
            vertical-align: middle;
            text-align: center;
            padding-right: 10pt;
        }
        .header-divider-cell {
            width: 12pt;
            vertical-align: middle;
        }
        .header-divider-bar {
            width: 2pt;
            height: 72pt;
            background: #0b2a5b;
            margin: 0 auto;
        }
        .header-info-cell {
            vertical-align: middle;
            padding-left: 4pt;
            padding-right: 90pt;
        }
        .school-logo {
            width: 80pt;
            height: 80pt;
            object-fit: contain;
        }
        .school-name {
            font-size: 24pt;
            font-weight: bold;
            color: #0b2a5b;
            text-transform: uppercase;
            letter-spacing: 1pt;
            line-height: 1.1;
        }
        .school-address {
            font-size: 11.5pt;
            font-style: italic;
            color: #0b2a5b;
            margin-top: 3pt;
            line-height: 1.25;
        }
        .school-contact {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 8.8pt;
            color: #0f172a;
            margin-top: 5pt;
        }
        .contact-icon {
            width: 9.5pt;
            height: 9.5pt;
            vertical-align: -1.5pt;
            margin-right: 3pt;
        }
        .contact-sep {
            color: #0b2a5b;
            font-weight: bold;
            padding: 0 6pt;
        }
        .header-rule {
            border-bottom: 2pt solid #0b2a5b;
            margin-top: 8pt;
        }

        /* Motto & Receipt Number Row */
        .motto-row {
            width: 100%;
            border-collapse: collapse;
            margin-top: 7pt;
        }
        .motto-text {
            font-size: 10.5pt;
            font-style: italic;
            color: #0f172a;
            vertical-align: middle;
        }
        .receipt-pill {
            display: inline-block;
            background: #0b2a5b;
            color: #ffffff;
            padding: 4.5pt 13pt;
            border-radius: 5pt;
            font-size: 10pt;
        }
        .receipt-pill-label {
            font-style: italic;
            font-weight: normal;
        }
        .receipt-pill-num {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-weight: bold;
            letter-spacing: 0.4pt;
        }
        .void-pill {
            display: inline-block;
            background: #dc2626;
            color: #ffffff;
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-weight: bold;
            font-size: 8.5pt;
            padding: 4.5pt 9pt;
            border-radius: 5pt;
            margin-left: 4pt;
        }

        /* Centered PAYMENT RECEIPT Title Banner */
        .title-banner-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 9pt;
            margin-bottom: 10pt;
        }
        .title-line-cell {
            vertical-align: middle;
        }
        .title-line {
            border-bottom: 1.5pt solid #0b2a5b;
            height: 1pt;
        }
        .title-pill-cell {
            width: 250pt;
            text-align: center;
            vertical-align: middle;
        }
        .title-pill {
            background: #0b2a5b;
            color: #ffffff;
            font-size: 13.5pt;
            font-weight: bold;
            letter-spacing: 1pt;
            text-transform: uppercase;
            padding: 5pt 20pt;
            border-radius: 6pt;
        }

        /* Void Alert Box (only if voided) */
        .void-alert {
            background: #fef2f2;
            border: 1.2pt solid #dc2626;
            border-radius: 5pt;
            padding: 5pt 10pt;
            margin-bottom: 8pt;
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 8.5pt;
            color: #991b1b;
        }

        /* Student Info Grid */
        .student-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10pt;
            margin-left: 4pt;
        }
        .student-table td {
            padding: 2.5pt 0;
            font-size: 10.8pt;
            vertical-align: top;
        }
        .st-label {
            width: 105pt;
            font-weight: bold;
            color: #0f172a;
        }
        .st-colon {
            width: 18pt;
            font-weight: bold;
            color: #0f172a;
            text-align: center;
        }
        .st-val {
            font-weight: bold;
            color: #0b2a5b;
        }

        /* Description / Details Table */
        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12pt;
        }
        .details-table th {
            background: #0b2a5b;
            color: #ffffff;
            font-size: 10.5pt;
            font-weight: bold;
            text-align: left;
            padding: 5.5pt 10pt;
            border: 1pt solid #0b2a5b;
        }
        .details-table td {
            padding: 5pt 10pt;
            font-size: 10pt;
            border: 0.8pt solid #334155;
            color: #0f172a;
        }
        .details-col-left {
            width: 34%;
            font-weight: normal;
        }
        .details-col-right {
            width: 66%;
        }

        /* AMOUNT PAID Chevron Banner */
        .amount-banner-wrap {
            border: 1.2pt solid #0b2a5b;
            border-radius: 6pt;
            background: #eef4fb;
            overflow: hidden;
            width: 100%;
        }
        .amount-banner-table {
            width: 100%;
            border-collapse: collapse;
        }
        .amount-label-cell {
            width: 160pt;
            background: #0b2a5b;
            color: #ffffff;
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 13pt;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            padding: 9pt 6pt 9pt 12pt;
            letter-spacing: 0.5pt;
        }
        .amount-chevron-cell {
            width: 18pt;
            background: #eef4fb;
            vertical-align: middle;
            padding: 0;
            line-height: 0;
        }
        .amount-chevron-img {
            width: 18pt;
            height: 38pt;
            display: block;
        }
        .amount-value-cell {
            background: #eef4fb;
            text-align: center;
            vertical-align: middle;
            padding: 6pt 14pt;
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 22pt;
            font-weight: bold;
            color: #0b2a5b;
            letter-spacing: 0.5pt;
        }
        .amount-words {
            text-align: center;
            font-size: 10pt;
            font-style: italic;
            color: #0f172a;
            margin-top: 5pt;
            margin-bottom: 10pt;
        }

        /* Important Notes */
        .notes-pill {
            display: inline-block;
            background: #0b2a5b;
            color: #ffffff;
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 8.5pt;
            font-weight: bold;
            letter-spacing: 0.5pt;
            padding: 3.5pt 11pt;
            border-radius: 4.5pt;
            text-transform: uppercase;
            margin-bottom: 5pt;
        }
        .notes-list {
            margin-left: 6pt;
            font-size: 9pt;
            line-height: 1.42;
            color: #1e293b;
        }
        .notes-bullet {
            color: #0b2a5b;
            font-weight: bold;
            padding-right: 4pt;
        }

        /* Signatures & Official Stamp Row */
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8pt;
        }
        .sig-col {
            width: 36%;
            vertical-align: bottom;
            text-align: center;
            padding-bottom: 6pt;
        }
        .stamp-col {
            width: 28%;
            vertical-align: middle;
            text-align: center;
        }
        .sig-img-box {
            height: 32pt;
            text-align: center;
        }
        .sig-img {
            max-height: 30pt;
            max-width: 110pt;
            object-fit: contain;
        }
        .sig-line {
            border-top: 1.2pt solid #0f172a;
            width: 88%;
            margin: 0 auto;
            padding-top: 4pt;
            font-size: 11pt;
            font-weight: bold;
            color: #0f172a;
        }
        .stamp-img {
            width: 84pt;
            height: 84pt;
        }
    </style>
</head>
<body>
    @php
        $tenantId = $transaction->tenant_id
            ?? $transaction->student?->tenant_id
            ?? \App\Support\TenantSettings::tenantId();

        $rawSettings = [];
        if ($tenantId) {
            $tPath = storage_path("app/academyhub/tenants/{$tenantId}/settings.json");
            if (file_exists($tPath)) {
                $rawSettings = json_decode(@file_get_contents($tPath), true) ?: [];
            }
        }
        if (empty($rawSettings)) {
            $gPath = storage_path('app/academyhub/settings.json');
            if (file_exists($gPath)) {
                $rawSettings = json_decode(@file_get_contents($gPath), true) ?: [];
            }
        }

        $schoolName    = $rawSettings['school_name'] ?? config('academyhub.school_name', config('app.name', 'AcademyHub'));
        $schoolAddress = $rawSettings['school_address'] ?? config('academyhub.school_address', '');
        $schoolPhone   = $rawSettings['school_phone'] ?? config('academyhub.school_phone', '');
        $schoolEmail   = $rawSettings['school_email'] ?? config('academyhub.school_email', '');
        $schoolMotto   = $rawSettings['school_motto'] ?? config('academyhub.school_motto', '');
        $logoSetting   = $rawSettings['school_logo'] ?? config('academyhub.school_logo');

        $logoCandidates = array_filter([
            $logoSetting ? public_path('uploads/' . str_replace('\\', '/', $logoSetting)) : null,
            $logoSetting ? public_path(str_replace('\\', '/', $logoSetting)) : null,
            $logoSetting ? storage_path('app/public/' . str_replace('\\', '/', $logoSetting)) : null,
            public_path('academy.png'),
            public_path('logo.png'),
        ]);
        $receiptLogoDataUri = null;
        foreach ($logoCandidates as $cand) {
            if ($cand && file_exists($cand)) {
                $ext = strtolower(pathinfo($cand, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'webp' => 'image/webp',
                    'svg' => 'image/svg+xml',
                    default => 'image/png',
                };
                $raw = @file_get_contents($cand);
                if ($raw) {
                    // Downsample oversized raster logos (>120 KB) to 320px max while preserving alpha transparency
                    // so receipts download and send on WhatsApp in <100 KB instead of multi-megabyte files.
                    if ($mime !== 'image/svg+xml' && strlen($raw) > 120000 && function_exists('imagecreatefromstring')) {
                        $srcImg = @imagecreatefromstring($raw);
                        if ($srcImg !== false) {
                            $w = imagesx($srcImg);
                            $h = imagesy($srcImg);
                            $maxDim = 320;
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
                    $receiptLogoDataUri = 'data:' . $mime . ';base64,' . base64_encode($raw);
                    break;
                }
            }
        }

        $toDataUri = static function (?string $relPath): ?string {
            if (! $relPath) {
                return null;
            }
            $clean = str_replace('\\', '/', $relPath);
            foreach ([public_path('uploads/' . $clean), public_path($clean), storage_path('app/public/' . $clean)] as $p) {
                if (file_exists($p)) {
                    $raw = @file_get_contents($p);
                    if ($raw) {
                        $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
                        $mime = in_array($ext, ['jpg', 'jpeg'], true) ? 'image/jpeg' : 'image/png';
                        return 'data:' . $mime . ';base64,' . base64_encode($raw);
                    }
                }
            }
            return null;
        };

        $principalSigUri = $toDataUri($rawSettings['rc_principal_signature_image'] ?? null);
        $bursarSigUri    = $toDataUri($rawSettings['rc_bursar_signature_image'] ?? null);

        $currencySymbol = $rawSettings['currency_symbol'] ?? config('academyhub.currency_symbol', '₦');
        if ($currencySymbol === '₦' || html_entity_decode((string) $currencySymbol) === '₦') {
            $currencyHtml = '&#8358;';
        } else {
            $currencyHtml = e($currencySymbol);
        }

        $receiptLedger = $ledger ?? null;
        if (! $receiptLedger && $transaction->student) {
            $receiptLedger = \App\Support\BillingService::getStudentTermLedger(
                $transaction->student,
                $transaction->session ?: null,
                $transaction->term ?: null,
                $transaction->category ?: 'Tuition'
            );
        }

        // Vector Decorative Assets (Base64 SVGs for crisp DomPDF vector rendering)
        $topWaveSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 150" preserveAspectRatio="none">'
            . '<path d="M40,0 L320,0 L320,145 C245,132 185,55 40,0 Z" fill="#0b2a5b"/>'
            . '<path d="M15,0 L65,0 C190,52 248,118 320,130 L320,146 C238,136 175,64 15,0 Z" fill="#d4a024"/>'
            . '<path d="M48,0 L78,0 C198,52 252,110 320,120 L320,128 C248,118 190,52 48,0 Z" fill="#ffffff"/>'
            . '</svg>';
        $topWaveUri = 'data:image/svg+xml;base64,' . base64_encode($topWaveSvg);

        $bottomWaveSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 90" preserveAspectRatio="none">'
            . '<path d="M0,45 C190,8 370,68 580,38 C675,24 745,12 800,4 L800,90 L0,90 Z" fill="#d4a024"/>'
            . '<path d="M0,58 C195,22 375,76 585,48 C680,35 748,22 800,14 L800,90 L0,90 Z" fill="#ffffff"/>'
            . '<path d="M0,63 C200,28 380,80 590,52 C682,39 750,27 800,19 L800,90 L0,90 Z" fill="#0b2a5b"/>'
            . '</svg>';
        $bottomWaveUri = 'data:image/svg+xml;base64,' . base64_encode($bottomWaveSvg);

        $chevronSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 50" preserveAspectRatio="none">'
            . '<rect width="24" height="50" fill="#eef4fb"/>'
            . '<polygon points="0,0 22,25 0,50" fill="#0b2a5b"/>'
            . '</svg>';
        $chevronUri = 'data:image/svg+xml;base64,' . base64_encode($chevronSvg);

        $phoneSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">'
            . '<path fill="#0b2a5b" d="M6.62 10.79a15.05 15.05 0 006.59 6.59l2.2-2.2a1 1 0 011.01-.24c1.12.37 2.33.57 3.58.57a1 1 0 011 1V20a1 1 0 01-1 1C10.61 21 3 13.39 3 4a1 1 0 011-1h3.5a1 1 0 011 1c0 1.25.2 2.46.57 3.58a1 1 0 01-.25 1.01l-2.2 2.2z"/>'
            . '</svg>';
        $phoneIconUri = 'data:image/svg+xml;base64,' . base64_encode($phoneSvg);

        $mailSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">'
            . '<path fill="#0b2a5b" d="M20 4H4a2 2 0 00-2 2v12a2 2 0 002 2h16a2 2 0 002-2V6a2 2 0 00-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>'
            . '</svg>';
        $mailIconUri = 'data:image/svg+xml;base64,' . base64_encode($mailSvg);

        // Official Circular School Stamp SVG (per-character arc placement for DomPDF php-svg-lib compatibility)
        $stampTop = mb_strtoupper(trim(preg_replace('/\s+/', ' ', (string) $schoolName)));
        if (mb_strlen($stampTop) > 22) {
            $stampTop = mb_substr($stampTop, 0, 22);
        }
        $addrParts = array_values(array_filter(array_map('trim', explode(',', (string) $schoolAddress))));
        $stampBottom = ! empty($addrParts) ? mb_strtoupper(end($addrParts)) : 'OFFICIAL RECEIPT';
        if (mb_strlen($stampBottom) > 18) {
            $words = preg_split('/\s+/', $stampBottom);
            $stampBottom = implode(' ', array_slice($words, -2));
            if (mb_strlen($stampBottom) > 18) {
                $stampBottom = mb_substr($stampBottom, 0, 18);
            }
        }

        $arcChars = static function (string $text, float $cx, float $cy, float $r, bool $isTop): string {
            $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
            $n = count($chars);
            if ($n === 0) {
                return '';
            }
            $weights = [];
            foreach ($chars as $ch) {
                $weights[] = match (true) {
                    $ch === ' ' => 0.65,
                    in_array($ch, ['I', 'J', 'L', '1', '.', '\'', '-'], true) => 0.72,
                    in_array($ch, ['M', 'W'], true) => 1.28,
                    default => 1.0,
                };
            }
            $totalWeight = array_sum($weights);
            $baseStep = min(8.6, 132.0 / max(1.0, $totalWeight));
            $totalSpan = $baseStep * $totalWeight;
            $cursor = -($totalSpan / 2.0);
            $out = '';
            foreach ($chars as $i => $ch) {
                $w = $weights[$i];
                $centerOffset = $cursor + ($w * $baseStep * 0.5);
                $cursor += $w * $baseStep;
                if ($ch === ' ') {
                    continue;
                }
                $escaped = htmlspecialchars($ch, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                if ($isTop) {
                    $deg = -90.0 + $centerOffset;
                    $rot = $deg + 90.0;
                    $rad = deg2rad($deg - ($w * 2.4));
                    $yRadius = $r - 1.5;
                } else {
                    $deg = 90.0 - $centerOffset;
                    $rot = $deg - 90.0;
                    $rad = deg2rad($deg + ($w * 2.4));
                    $yRadius = $r + 2.5;
                }
                $x = round($cx + $yRadius * cos($rad), 2);
                $y = round($cy + $yRadius * sin($rad), 2);
                $rotR = round($rot, 2);
                $out .= '<text x="' . $x . '" y="' . $y . '" fill="#1e3a8a" font-family="DejaVu Sans, sans-serif" font-size="7.8" font-weight="bold" transform="rotate(' . $rotR . ' ' . $x . ' ' . $y . ')">' . $escaped . '</text>';
            }
            return $out;
        };

        $stampSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120">'
            . '<circle cx="60" cy="60" r="56" fill="none" stroke="#1e3a8a" stroke-width="2.6"/>'
            . '<circle cx="60" cy="60" r="51.5" fill="none" stroke="#1e3a8a" stroke-width="1"/>'
            . '<circle cx="60" cy="60" r="33" fill="none" stroke="#1e3a8a" stroke-width="1.3"/>'
            . $arcChars($stampTop, 60, 60, 42.5, true)
            . $arcChars($stampBottom, 60, 60, 42.5, false)
            // Left, Right & Top Stars
            . '<polygon points="17,56 18.5,59.5 22.2,59.8 19.3,62.2 20.2,65.8 17,63.8 13.8,65.8 14.7,62.2 11.8,59.8 15.5,59.5" fill="#1e3a8a"/>'
            . '<polygon points="103,56 104.5,59.5 108.2,59.8 105.3,62.2 106.2,65.8 103,63.8 99.8,65.8 100.7,62.2 97.8,59.8 101.5,59.5" fill="#1e3a8a"/>'
            . '<polygon points="60,36 61.6,39.8 65.7,40.1 62.5,42.7 63.5,46.7 60,44.5 56.5,46.7 57.5,42.7 54.3,40.1 58.4,39.8" fill="#1e3a8a"/>'
            // Center Open Book Icon
            . '<path d="M43,52 C49,50 55,51 60,54 C65,51 71,50 77,52 L77,73 C71,71 65,72 60,75 C55,72 49,71 43,73 Z" fill="none" stroke="#1e3a8a" stroke-width="1.8"/>'
            . '<line x1="60" y1="54" x2="60" y2="75" stroke="#1e3a8a" stroke-width="1.5"/>'
            . '<line x1="47" y1="57" x2="56" y2="58" stroke="#1e3a8a" stroke-width="1"/>'
            . '<line x1="47" y1="61" x2="56" y2="62" stroke="#1e3a8a" stroke-width="1"/>'
            . '<line x1="47" y1="65" x2="56" y2="66" stroke="#1e3a8a" stroke-width="1"/>'
            . '<line x1="64" y1="58" x2="73" y2="57" stroke="#1e3a8a" stroke-width="1"/>'
            . '<line x1="64" y1="62" x2="73" y2="61" stroke="#1e3a8a" stroke-width="1"/>'
            . '<line x1="64" y1="66" x2="73" y2="65" stroke="#1e3a8a" stroke-width="1"/>'
            . '</svg>';
        $stampSvgUri = 'data:image/svg+xml;base64,' . base64_encode($stampSvg);

        $payerDisplay = $transaction->payer_name
            ?: ($transaction->student?->guardian_name ?: '—');

        $methodDisplay = $transaction->payment_method ?: 'Cash';
        if ($transaction->reference) {
            $methodDisplay .= ' (Ref: ' . $transaction->reference . ')';
        }

        $sessionTermDisplay = ($transaction->session ?: '—')
            . ($transaction->term ? ' / Term ' . $transaction->term : '');
    @endphp

    {{-- Top-Right Decorative Navy & Gold Wave --}}
    <img src="{{ $topWaveUri }}" class="top-wave" alt="" />

    {{-- Subtle Right-Center Watermark Crest --}}
    @if ($receiptLogoDataUri)
        <img src="{{ $receiptLogoDataUri }}" class="watermark-crest" alt="" />
    @endif

    {{-- VOID Watermark if voided --}}
    @if ($transaction->is_void)
        <div class="void-watermark">VOID</div>
    @endif

    {{-- Bottom Decorative Gold & Navy Wave Footer --}}
    <div class="bottom-wave-wrap">
        <img src="{{ $bottomWaveUri }}" class="bottom-wave-img" alt="" />
    </div>
    <div class="bottom-wave-text">
        {{ $schoolName }} &nbsp;&bull;&nbsp; Building a Brighter Future
    </div>

    {{-- Main Single-Page Receipt Content --}}
    <div class="page-content">
        {{-- School Header --}}
        <table class="header-table">
            <tr>
                @if ($receiptLogoDataUri)
                    <td class="header-logo-cell">
                        <img src="{{ $receiptLogoDataUri }}" alt="Logo" class="school-logo" />
                    </td>
                    <td class="header-divider-cell">
                        <div class="header-divider-bar"></div>
                    </td>
                @endif
                <td class="header-info-cell">
                    <div class="school-name">{{ $schoolName }}</div>
                    @if ($schoolAddress)
                        <div class="school-address">{{ $schoolAddress }}</div>
                    @endif
                    @if ($schoolPhone || $schoolEmail)
                        <div class="school-contact">
                            @if ($schoolPhone)
                                <img src="{{ $phoneIconUri }}" class="contact-icon" alt="" /><span>{{ $schoolPhone }}</span>
                            @endif
                            @if ($schoolPhone && $schoolEmail)
                                <span class="contact-sep">|</span>
                            @endif
                            @if ($schoolEmail)
                                <img src="{{ $mailIconUri }}" class="contact-icon" alt="" /><span>{{ $schoolEmail }}</span>
                            @endif
                        </div>
                    @endif
                </td>
            </tr>
        </table>
        <div class="header-rule"></div>

        {{-- Motto + Receipt Number Pill --}}
        <table class="motto-row">
            <tr>
                <td class="motto-text">
                    {{ $schoolMotto ?: 'Learning Today... Leading Tomorrow' }}
                </td>
                <td style="text-align: right; vertical-align: middle;">
                    <span class="receipt-pill">
                        <span class="receipt-pill-label">Receipt No:</span>
                        <span class="receipt-pill-num">{{ $transaction->receipt_number }}</span>
                    </span>
                    @if ($transaction->is_void)
                        <span class="void-pill">VOIDED</span>
                    @endif
                </td>
            </tr>
        </table>

        {{-- Centered PAYMENT RECEIPT Title Banner --}}
        <table class="title-banner-table">
            <tr>
                <td class="title-line-cell"><div class="title-line"></div></td>
                <td class="title-pill-cell"><div class="title-pill">PAYMENT RECEIPT</div></td>
                <td class="title-line-cell"><div class="title-line"></div></td>
            </tr>
        </table>

        @if ($transaction->is_void)
            <div class="void-alert">
                <strong>VOIDED RECEIPT:</strong>
                Voided on {{ $transaction->voided_at?->format('M j, Y g:i A') ?: '—' }}
                @if ($transaction->void_reason) &mdash; Reason: {{ $transaction->void_reason }} @endif
            </div>
        @endif

        {{-- Student Details --}}
        <table class="student-table">
            <tr>
                <td class="st-label">Student Name</td>
                <td class="st-colon">:</td>
                <td class="st-val">{{ $transaction->student?->full_name ?: 'N/A' }}</td>
            </tr>
            <tr>
                <td class="st-label">Admission No.</td>
                <td class="st-colon">:</td>
                <td class="st-val sans" style="font-size: 10pt;">{{ $transaction->student?->admission_number ?: 'N/A' }}</td>
            </tr>
            <tr>
                <td class="st-label">Class</td>
                <td class="st-colon">:</td>
                <td class="st-val">{{ $transaction->student?->schoolClass?->name ?: 'N/A' }}</td>
            </tr>
            <tr>
                <td class="st-label">Section</td>
                <td class="st-colon">:</td>
                <td class="st-val">{{ $transaction->student?->section?->name ?: 'N/A' }}</td>
            </tr>
        </table>

        {{-- Payment Description / Details Table --}}
        <table class="details-table">
            <thead>
                <tr>
                    <th class="details-col-left">Description</th>
                    <th class="details-col-right">Details</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="details-col-left">Payment Date</td>
                    <td class="details-col-right">{{ $transaction->date?->format('F j, Y') ?: '—' }}</td>
                </tr>
                <tr>
                    <td class="details-col-left">Payment Method</td>
                    <td class="details-col-right">{{ $methodDisplay }}</td>
                </tr>
                <tr>
                    <td class="details-col-left">Category</td>
                    <td class="details-col-right">{{ $transaction->category ?: 'Tuition' }}</td>
                </tr>
                <tr>
                    <td class="details-col-left">Session / Term</td>
                    <td class="details-col-right">{{ $sessionTermDisplay }}</td>
                </tr>
                <tr>
                    <td class="details-col-left">Paid By (Payer)</td>
                    <td class="details-col-right">{{ $payerDisplay }}</td>
                </tr>
                @if ($receiptLedger && ($receiptLedger['total_due'] ?? 0) > 0 && ! $transaction->is_void)
                    <tr>
                        <td class="details-col-left">Balance Status</td>
                        <td class="details-col-right sans" style="font-size: 9.2pt; font-weight: bold; color: {{ ($receiptLedger['total_balance'] ?? 0) > 0 ? '#b91c1c' : '#047857' }};">
                            @if (($receiptLedger['total_balance'] ?? 0) > 0)
                                {!! $currencyHtml !!}{{ number_format((float) $receiptLedger['total_balance'], 2) }} Remaining
                                <span style="font-weight: normal; color: #475569;">(Paid {!! $currencyHtml !!}{{ number_format((float) $receiptLedger['total_paid'], 2) }} of {!! $currencyHtml !!}{{ number_format((float) $receiptLedger['total_due'], 2) }})</span>
                            @else
                                PAID IN FULL ({!! $currencyHtml !!}0.00 Balance)
                            @endif
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>

        {{-- AMOUNT PAID Chevron Banner --}}
        <div class="amount-banner-wrap">
            <table class="amount-banner-table">
                <tr>
                    <td class="amount-label-cell">AMOUNT PAID:</td>
                    <td class="amount-chevron-cell">
                        <img src="{{ $chevronUri }}" class="amount-chevron-img" alt="" />
                    </td>
                    <td class="amount-value-cell">
                        {!! $currencyHtml !!}{{ number_format((float) $transaction->amount_paid, 2) }}
                    </td>
                </tr>
            </table>
        </div>
        <div class="amount-words">
            ({{ \App\Support\MoneyWords::forReceipt($transaction->amount_paid, config('academyhub.currency_name', 'Naira'), config('academyhub.currency_subunit', 'Kobo')) }})
        </div>

        {{-- Important Notes --}}
        <div>
            <div class="notes-pill">IMPORTANT NOTES:</div>
            <div class="notes-list">
                <div><span class="notes-bullet">&bull;</span> This is an official receipt issued by {{ $schoolName }}.</div>
                <div><span class="notes-bullet">&bull;</span> Please keep this receipt for your records.</div>
                <div><span class="notes-bullet">&bull;</span> This receipt is valid only when stamped and signed.</div>
                <div><span class="notes-bullet">&bull;</span> For any queries, contact the school bursar.</div>
            </div>
        </div>

        {{-- Signatures & Official Circular Stamp --}}
        <table class="sig-table">
            <tr>
                <td class="sig-col">
                    <div class="sig-img-box">
                        @if ($bursarSigUri)
                            <img src="{{ $bursarSigUri }}" class="sig-img" alt="Bursar Signature" />
                        @endif
                    </div>
                    <div class="sig-line">Bursar</div>
                </td>
                <td class="stamp-col">
                    <img src="{{ $stampSvgUri }}" class="stamp-img" alt="Official Stamp" />
                </td>
                <td class="sig-col">
                    <div class="sig-img-box">
                        @if ($principalSigUri)
                            <img src="{{ $principalSigUri }}" class="sig-img" alt="Principal Signature" />
                        @endif
                    </div>
                    <div class="sig-line">Principal</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
