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
            font-size: 10pt;
            color: #1e293b;
            background: #ffffff;
            padding: 22pt 28pt;
        }
        .sans { font-family: "DejaVu Sans", Arial, sans-serif; }
        .gold-outer {
            border: 3pt solid #1e3a8a;
            padding: 3.5pt;
            background: #fffdf7;
        }
        .gold-inner {
            border: 1.4pt solid #b45309;
            padding: 18pt 24pt 16pt 24pt;
            position: relative;
        }
        .watermark-crest {
            position: fixed; top: 250pt; left: 195pt; width: 205pt; height: 205pt; opacity: 0.06; z-index: 0;
        }
        .void-watermark {
            position: fixed; top: 335pt; left: 115pt; transform: rotate(-35deg);
            font-family: "DejaVu Sans", sans-serif; font-size: 92pt; font-weight: bold;
            color: #dc2626; opacity: 0.14; letter-spacing: 8pt; z-index: 5;
        }
        .crest-center { text-align: center; margin-bottom: 6pt; }
        .school-logo { width: 64pt; height: 64pt; object-fit: contain; }
        .school-name {
            text-align: center; font-size: 21pt; font-weight: bold;
            color: #1e3a8a; text-transform: uppercase; letter-spacing: 1.4pt;
        }
        .school-motto {
            text-align: center; font-size: 9.5pt; font-style: italic; color: #b45309; margin-top: 2pt;
        }
        .school-contact {
            text-align: center; font-family: "DejaVu Sans", sans-serif; font-size: 8.3pt; color: #475569; margin-top: 3pt;
        }
        .ornament-rule {
            border-top: 1.5pt solid #b45309;
            border-bottom: 0.6pt solid #1e3a8a;
            height: 3pt;
            margin: 10pt 0;
        }
        .plaque-row { width: 100%; border-collapse: collapse; margin-bottom: 12pt; }
        .plaque-badge {
            display: inline-block; background: #1e3a8a; color: #fef3c7;
            border: 1.2pt solid #b45309; padding: 5pt 18pt;
            font-size: 11.5pt; font-weight: bold; letter-spacing: 1.5pt; text-transform: uppercase;
        }
        .void-alert {
            background: #fef2f2; border: 1.2pt solid #dc2626; padding: 5pt 10pt;
            margin-bottom: 10pt; font-family: "DejaVu Sans", sans-serif; font-size: 8.5pt; color: #991b1b;
        }
        .heritage-meta { width: 100%; border-collapse: collapse; margin-bottom: 12pt; }
        .heritage-meta td { padding: 4.5pt 6pt; font-size: 9.8pt; border-bottom: 0.6pt dotted #cbd5e1; }
        .hm-k { font-weight: bold; color: #475569; width: 20%; }
        .hm-v { font-weight: bold; color: #0f172a; width: 30%; }
        .heritage-table { width: 100%; border-collapse: collapse; margin-bottom: 12pt; }
        .heritage-table th {
            background: #1e3a8a; color: #ffffff; padding: 6pt 10pt;
            font-size: 9.2pt; text-transform: uppercase; letter-spacing: 0.8pt; text-align: left;
            border: 0.8pt solid #1e3a8a;
        }
        .heritage-table td {
            padding: 6.5pt 10pt; border: 0.8pt solid #cbd5e1; background: #ffffff; font-size: 9.6pt;
        }
        .gold-amount-plaque {
            border: 1.6pt solid #b45309; background: #fefce8; padding: 9pt 14pt; margin-bottom: 5pt;
        }
        .words-italic {
            text-align: center; font-style: italic; font-size: 9.5pt; color: #1e293b; margin-bottom: 10pt;
        }
        .notes-heritage {
            border-left: 3pt solid #b45309; padding-left: 9pt;
            font-size: 8.6pt; color: #334155; line-height: 1.42;
        }
        .sig-table { width: 100%; border-collapse: collapse; margin-top: 18pt; }
        .sig-col { width: 44%; text-align: center; vertical-align: bottom; }
        .sig-spacer { width: 12%; }
        .sig-img-box { height: 38pt; text-align: center; }
        .sig-img { height: 36pt; width: 130pt; object-fit: contain; }
        .sig-line {
            border-top: 1.2pt solid #1e3a8a; width: 82%; margin: 0 auto; padding-top: 4pt;
            font-size: 10pt; font-weight: bold; color: #1e3a8a;
        }
        .heritage-footer {
            margin-top: 12pt; text-align: center; font-size: 8.2pt; font-style: italic; color: #92400e;
        }
    </style>
</head>
<body>
    @php
        $noteLines = $footerNote !== ''
            ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $footerNote))))
            : [
                "Issued under the official seal and authority of {$schoolName}.",
                "Please preserve this bursary receipt for academic and financial records.",
                "Valid when duly signed by authorized school officers.",
            ];
    @endphp

    @if ($showWatermark && $receiptLogoDataUri)
        <img src="{{ $receiptLogoDataUri }}" class="watermark-crest" alt="" />
    @endif
    @if ($transaction->is_void)
        <div class="void-watermark">VOID</div>
    @endif

    <div class="gold-outer">
        <div class="gold-inner">
            @if ($receiptLogoDataUri)
                <div class="crest-center">
                    <img src="{{ $receiptLogoDataUri }}" class="school-logo" alt="Crest" />
                </div>
            @endif
            <div class="school-name">{{ $schoolName }}</div>
            @if ($schoolMotto)
                <div class="school-motto">"{{ $schoolMotto }}"</div>
            @endif
            @if ($schoolAddress || $schoolPhone || $schoolEmail)
                <div class="school-contact">
                    {{ implode('  •  ', array_filter([$schoolAddress, $schoolPhone, $schoolEmail])) }}
                </div>
            @endif

            <div class="ornament-rule"></div>

            <table class="plaque-row">
                <tr>
                    <td style="width: 28%; font-size: 9pt;" class="sans">
                        <strong>Date:</strong> {{ $transaction->date?->format('d M, Y') ?: '—' }}
                    </td>
                    <td style="width: 44%; text-align: center;">
                        <span class="plaque-badge">Official Receipt</span>
                    </td>
                    <td style="width: 28%; text-align: right; font-size: 9.5pt;" class="sans">
                        <strong>No:</strong> <span style="color: #1e3a8a; font-weight: bold;">{{ $transaction->receipt_number }}</span>
                    </td>
                </tr>
            </table>

            @if ($transaction->is_void)
                <div class="void-alert">
                    <strong>VOIDED RECEIPT:</strong> Voided on {{ $transaction->voided_at?->format('M j, Y g:i A') ?: '—' }}
                    @if ($transaction->void_reason) &mdash; {{ $transaction->void_reason }} @endif
                </div>
            @endif

            <table class="heritage-meta">
                <tr>
                    <td class="hm-k">Student Name:</td>
                    <td class="hm-v">{{ $transaction->student?->full_name ?: 'N/A' }}</td>
                    <td class="hm-k">Admission No:</td>
                    <td class="hm-v sans" style="font-size: 9.2pt;">{{ $transaction->student?->admission_number ?: 'N/A' }}</td>
                </tr>
                <tr>
                    <td class="hm-k">Class / Section:</td>
                    <td class="hm-v">
                        {{ $transaction->student?->schoolClass?->name ?: 'N/A' }}
                        {{ $transaction->student?->section?->name ? ' (' . $transaction->student->section->name . ')' : '' }}
                    </td>
                    <td class="hm-k">Session / Term:</td>
                    <td class="hm-v">{{ $sessionTermDisplay }}</td>
                </tr>
                <tr>
                    <td class="hm-k">Received From:</td>
                    <td class="hm-v">{{ $payerDisplay }}</td>
                    <td class="hm-k">Payment Mode:</td>
                    <td class="hm-v">{{ $methodDisplay }}</td>
                </tr>
            </table>

            <table class="heritage-table">
                <thead>
                    <tr>
                        <th>Particulars of Payment</th>
                        <th>Academic Session / Term</th>
                        <th style="text-align: right;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>{{ $transaction->category ?: 'Tuition' }}</strong></td>
                        <td>{{ $sessionTermDisplay }}</td>
                        <td class="sans" style="text-align: right; font-weight: bold;">{!! $currencyHtml !!}{{ number_format($amountPaid, 2) }}</td>
                    </tr>
                    @if ($showBalance && $receiptLedger && ($receiptLedger['total_due'] ?? 0) > 0 && ! $transaction->is_void)
                        <tr>
                            <td colspan="2" class="sans" style="font-size: 8.8pt; color: #475569; background: #f8fafc;">
                                Cumulative Paid: {!! $currencyHtml !!}{{ number_format((float) $receiptLedger['total_paid'], 2) }}
                                of {!! $currencyHtml !!}{{ number_format((float) $receiptLedger['total_due'], 2) }} Billed
                            </td>
                            <td class="sans" style="text-align: right; font-size: 9pt; font-weight: bold; background: #f8fafc; color: {{ ($receiptLedger['total_balance'] ?? 0) > 0 ? '#b91c1c' : '#047857' }};">
                                @if (($receiptLedger['total_balance'] ?? 0) > 0)
                                    Bal: {!! $currencyHtml !!}{{ number_format((float) $receiptLedger['total_balance'], 2) }}
                                @else
                                    PAID IN FULL
                                @endif
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>

            <div class="gold-amount-plaque">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="font-size: 11.5pt; font-weight: bold; color: #92400e; text-transform: uppercase; letter-spacing: 0.8pt;">
                            Sum Received:
                        </td>
                        <td class="sans" style="text-align: right; font-size: 21pt; font-weight: bold; color: #1e3a8a;">
                            {!! $currencyHtml !!}{{ number_format($amountPaid, 2) }}
                        </td>
                    </tr>
                </table>
            </div>
            <div class="words-italic">({{ $amountWords }})</div>

            <div class="notes-heritage">
                @foreach (array_slice($noteLines, 0, 4) as $line)
                    <div>&bull; {{ $line }}</div>
                @endforeach
            </div>

            <table class="sig-table">
                <tr>
                    <td class="sig-col">
                        <div class="sig-img-box">
                            @if ($bursarSigFinal)
                                <img src="{{ $bursarSigFinal }}" class="sig-img" alt="{{ $bursarTitle }}" />
                            @endif
                        </div>
                        <div class="sig-line">{{ $bursarTitle }}</div>
                    </td>
                    <td class="sig-spacer"></td>
                    <td class="sig-col">
                        @if ($showPrincipalSig)
                            <div class="sig-img-box">
                                @if ($principalSigFinal)
                                    <img src="{{ $principalSigFinal }}" class="sig-img" alt="{{ $principalTitle }}" />
                                @endif
                            </div>
                            <div class="sig-line">{{ $principalTitle }}</div>
                        @endif
                    </td>
                </tr>
            </table>

            <div class="heritage-footer">
                {{ $schoolName }} &mdash; Bursary &amp; Treasury Department
            </div>
        </div>
    </div>
</body>
</html>
