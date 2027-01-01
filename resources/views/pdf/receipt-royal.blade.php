<!doctype html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $transaction->receipt_number }}</title>
    <style>
        @page { size: A4 portrait; margin: 0; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: "DejaVu Serif", Georgia, "Times New Roman", serif;
            font-size: 10.5pt;
            color: #0f172a;
            background: #ffffff;
            width: 100%;
        }
        .sans { font-family: "DejaVu Sans", Arial, sans-serif; }
        .top-wave { position: fixed; top: 0; right: 0; width: 235pt; height: 108pt; z-index: 1; }
        .bottom-wave-wrap { position: fixed; bottom: 0; left: 0; right: 0; width: 100%; height: 62pt; z-index: 1; }
        .bottom-wave-img { width: 100%; height: 62pt; display: block; }
        .bottom-wave-text {
            position: fixed; bottom: 11pt; left: 0; right: 0; text-align: center;
            color: #ffffff; font-size: 10.5pt; font-style: italic; letter-spacing: 0.3pt; z-index: 2;
        }
        .watermark-crest { position: fixed; top: 215pt; right: 52pt; width: 210pt; height: 210pt; opacity: 0.08; z-index: -1; }
        .void-watermark {
            position: fixed; top: 340pt; left: 110pt; transform: rotate(-35deg);
            font-family: "DejaVu Sans", sans-serif; font-size: 96pt; font-weight: bold;
            color: #dc2626; opacity: 0.14; letter-spacing: 8pt; z-index: 5;
        }
        .page-content { position: relative; padding: 24pt 38pt 0 38pt; z-index: 2; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-logo-cell { width: 92pt; vertical-align: middle; text-align: center; padding-right: 10pt; }
        .header-divider-cell { width: 12pt; vertical-align: middle; }
        .header-divider-bar { width: 2pt; height: 72pt; background: #0b2a5b; margin: 0 auto; }
        .header-info-cell { vertical-align: middle; padding-left: 4pt; padding-right: 90pt; }
        .school-logo { width: 80pt; height: 80pt; object-fit: contain; }
        .school-name { font-size: 24pt; font-weight: bold; color: #0b2a5b; text-transform: uppercase; letter-spacing: 1pt; line-height: 1.1; }
        .school-address { font-size: 11.5pt; font-style: italic; color: #0b2a5b; margin-top: 3pt; line-height: 1.25; }
        .school-contact { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 8.8pt; color: #0f172a; margin-top: 5pt; }
        .contact-icon { width: 9.5pt; height: 9.5pt; vertical-align: -1.5pt; margin-right: 3pt; }
        .contact-sep { color: #0b2a5b; font-weight: bold; padding: 0 6pt; }
        .header-rule { border-bottom: 2pt solid #0b2a5b; margin-top: 8pt; }
        .motto-row { width: 100%; border-collapse: collapse; margin-top: 7pt; }
        .motto-text { font-size: 10.5pt; font-style: italic; color: #0f172a; vertical-align: middle; }
        .receipt-pill { display: inline-block; background: #0b2a5b; color: #ffffff; padding: 4.5pt 13pt; border-radius: 5pt; font-size: 10pt; }
        .receipt-pill-label { font-style: italic; font-weight: normal; }
        .receipt-pill-num { font-family: "DejaVu Sans", Arial, sans-serif; font-weight: bold; letter-spacing: 0.4pt; }
        .void-pill { display: inline-block; background: #dc2626; color: #ffffff; font-family: "DejaVu Sans", Arial, sans-serif; font-weight: bold; font-size: 8.5pt; padding: 4.5pt 9pt; border-radius: 5pt; margin-left: 4pt; }
        .title-banner-table { width: 100%; border-collapse: collapse; margin-top: 9pt; margin-bottom: 10pt; }
        .title-line-cell { vertical-align: middle; }
        .title-line { border-bottom: 1.5pt solid #0b2a5b; height: 1pt; }
        .title-pill-cell { width: 250pt; text-align: center; vertical-align: middle; }
        .title-pill { background: #0b2a5b; color: #ffffff; font-size: 13.5pt; font-weight: bold; letter-spacing: 1pt; text-transform: uppercase; padding: 5pt 20pt; border-radius: 6pt; }
        .void-alert { background: #fef2f2; border: 1.2pt solid #dc2626; border-radius: 5pt; padding: 5pt 10pt; margin-bottom: 8pt; font-family: "DejaVu Sans", Arial, sans-serif; font-size: 8.5pt; color: #991b1b; }
        .student-table { width: 100%; border-collapse: collapse; margin-bottom: 10pt; margin-left: 4pt; }
        .student-table td { padding: 2.5pt 0; font-size: 10.8pt; vertical-align: top; }
        .st-label { width: 105pt; font-weight: bold; color: #0f172a; }
        .st-colon { width: 18pt; font-weight: bold; color: #0f172a; text-align: center; }
        .st-val { font-weight: bold; color: #0b2a5b; }
        .details-table { width: 100%; border-collapse: collapse; margin-bottom: 12pt; }
        .details-table th { background: #0b2a5b; color: #ffffff; font-size: 10.5pt; font-weight: bold; text-align: left; padding: 5.5pt 10pt; border: 1pt solid #0b2a5b; }
        .details-table td { padding: 5pt 10pt; font-size: 10pt; border: 0.8pt solid #334155; color: #0f172a; }
        .details-col-left { width: 34%; font-weight: normal; }
        .details-col-right { width: 66%; }
        .amount-banner-wrap { border: 1.2pt solid #0b2a5b; border-radius: 6pt; background: #eef4fb; overflow: hidden; width: 100%; }
        .amount-banner-table { width: 100%; border-collapse: collapse; }
        .amount-label-cell { width: 160pt; background: #0b2a5b; color: #ffffff; font-family: "DejaVu Sans", Arial, sans-serif; font-size: 13pt; font-weight: bold; text-align: center; vertical-align: middle; padding: 9pt 6pt 9pt 12pt; letter-spacing: 0.5pt; }
        .amount-chevron-cell { width: 18pt; background: #eef4fb; vertical-align: middle; padding: 0; line-height: 0; }
        .amount-chevron-img { width: 18pt; height: 38pt; display: block; }
        .amount-value-cell { background: #eef4fb; text-align: center; vertical-align: middle; padding: 6pt 14pt; font-family: "DejaVu Sans", Arial, sans-serif; font-size: 22pt; font-weight: bold; color: #0b2a5b; letter-spacing: 0.5pt; }
        .amount-words { text-align: center; font-size: 10pt; font-style: italic; color: #0f172a; margin-top: 5pt; margin-bottom: 10pt; }
        .notes-pill { display: inline-block; background: #0b2a5b; color: #ffffff; font-family: "DejaVu Sans", Arial, sans-serif; font-size: 8.5pt; font-weight: bold; letter-spacing: 0.5pt; padding: 3.5pt 11pt; border-radius: 4.5pt; text-transform: uppercase; margin-bottom: 5pt; }
        .notes-list { margin-left: 6pt; font-size: 9pt; line-height: 1.42; color: #1e293b; }
        .notes-bullet { color: #0b2a5b; font-weight: bold; padding-right: 4pt; }
        .sig-table { width: 100%; border-collapse: collapse; margin-top: 16pt; }
        .sig-col { width: 44%; vertical-align: bottom; text-align: center; padding-bottom: 6pt; }
        .sig-spacer-col { width: 12%; }
        .sig-img-box { height: 38pt; text-align: center; }
        .sig-img { height: 36pt; width: 130pt; object-fit: contain; }
        .sig-line { border-top: 1.2pt solid #0f172a; width: 82%; margin: 0 auto; padding-top: 4pt; font-size: 11pt; font-weight: bold; color: #0f172a; }
    </style>
</head>
<body>
    @php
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

        $phoneSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path fill="#0b2a5b" d="M6.62 10.79a15.05 15.05 0 006.59 6.59l2.2-2.2a1 1 0 011.01-.24c1.12.37 2.33.57 3.58.57a1 1 0 011 1V20a1 1 0 01-1 1C10.61 21 3 13.39 3 4a1 1 0 011-1h3.5a1 1 0 011 1c0 1.25.2 2.46.57 3.58a1 1 0 01-.25 1.01l-2.2 2.2z"/></svg>';
        $phoneIconUri = 'data:image/svg+xml;base64,' . base64_encode($phoneSvg);

        $mailSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path fill="#0b2a5b" d="M20 4H4a2 2 0 00-2 2v12a2 2 0 002 2h16a2 2 0 002-2V6a2 2 0 00-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>';
        $mailIconUri = 'data:image/svg+xml;base64,' . base64_encode($mailSvg);

        $noteLines = $footerNote !== ''
            ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $footerNote))))
            : [
                "This is an official receipt issued by {$schoolName}.",
                "Please keep this receipt for your records.",
                "This receipt is valid only when stamped and signed.",
                "For any queries, contact the school bursar.",
            ];
    @endphp

    <img src="{{ $topWaveUri }}" class="top-wave" alt="" />

    @if ($showWatermark && $receiptLogoDataUri)
        <img src="{{ $receiptLogoDataUri }}" class="watermark-crest" alt="" />
    @endif

    @if ($transaction->is_void)
        <div class="void-watermark">VOID</div>
    @endif

    <div class="bottom-wave-wrap">
        <img src="{{ $bottomWaveUri }}" class="bottom-wave-img" alt="" />
    </div>
    <div class="bottom-wave-text">
        {{ $schoolName }} &nbsp;&bull;&nbsp; {{ $schoolMotto ?: 'Building a Brighter Future' }}
    </div>

    <div class="page-content">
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

        <table class="motto-row">
            <tr>
                <td class="motto-text">{{ $schoolMotto ?: 'Learning Today... Leading Tomorrow' }}</td>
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
                @if ($showBalance && $receiptLedger && ($receiptLedger['total_due'] ?? 0) > 0 && ! $transaction->is_void)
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

        <div class="amount-banner-wrap">
            <table class="amount-banner-table">
                <tr>
                    <td class="amount-label-cell">AMOUNT PAID:</td>
                    <td class="amount-chevron-cell">
                        <img src="{{ $chevronUri }}" class="amount-chevron-img" alt="" />
                    </td>
                    <td class="amount-value-cell">
                        {!! $currencyHtml !!}{{ number_format($amountPaid, 2) }}
                    </td>
                </tr>
            </table>
        </div>
        <div class="amount-words">({{ $amountWords }})</div>

        <div>
            <div class="notes-pill">IMPORTANT NOTES:</div>
            <div class="notes-list">
                @foreach (array_slice($noteLines, 0, 4) as $line)
                    <div><span class="notes-bullet">&bull;</span> {{ $line }}</div>
                @endforeach
            </div>
        </div>

        <table class="sig-table">
            <tr>
                <td class="sig-col">
                    <div class="sig-img-box">
                        @if ($bursarSigFinal)
                            <img src="{{ $bursarSigFinal }}" class="sig-img" alt="{{ $bursarTitle }} Signature" />
                        @endif
                    </div>
                    <div class="sig-line">{{ $bursarTitle }}</div>
                </td>
                <td class="sig-spacer-col"></td>
                <td class="sig-col">
                    @if ($showPrincipalSig)
                        <div class="sig-img-box">
                            @if ($principalSigFinal)
                                <img src="{{ $principalSigFinal }}" class="sig-img" alt="{{ $principalTitle }} Signature" />
                            @endif
                        </div>
                        <div class="sig-line">{{ $principalTitle }}</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
