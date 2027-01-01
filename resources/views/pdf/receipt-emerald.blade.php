<!doctype html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $transaction->receipt_number }}</title>
    <style>
        @page { size: A4 portrait; margin: 0; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 9.8pt;
            color: #0f172a;
            background: #ffffff;
        }
        .serif { font-family: "DejaVu Serif", Georgia, serif; }
        .top-band {
            background: #064e3b;
            color: #ffffff;
            padding: 22pt 36pt 18pt 36pt;
            border-bottom: 4pt solid #d97706;
        }
        .school-logo {
            width: 68pt; height: 68pt; object-fit: contain;
            background: #ffffff; border-radius: 10pt; padding: 4pt;
        }
        .school-name {
            font-family: "DejaVu Serif", Georgia, serif;
            font-size: 21pt; font-weight: bold; color: #ffffff;
            text-transform: uppercase; letter-spacing: 0.8pt;
        }
        .school-meta { font-size: 8.8pt; color: #d1fae5; margin-top: 3pt; line-height: 1.35; }
        .receipt-badge {
            background: #022c22;
            border: 1pt solid #d97706;
            border-radius: 8pt;
            padding: 8pt 12pt;
            text-align: right;
        }
        .badge-lbl { font-size: 7.5pt; text-transform: uppercase; letter-spacing: 1pt; color: #fcd34d; font-weight: bold; }
        .badge-num { font-size: 13pt; font-weight: bold; color: #ffffff; margin-top: 2pt; }
        .badge-date { font-size: 8pt; color: #a7f3d0; margin-top: 2pt; }
        .watermark-crest {
            position: fixed; top: 250pt; right: 55pt; width: 200pt; height: 200pt; opacity: 0.06; z-index: -1;
        }
        .void-watermark {
            position: fixed; top: 335pt; left: 115pt; transform: rotate(-35deg);
            font-size: 92pt; font-weight: bold; color: #dc2626; opacity: 0.14; letter-spacing: 8pt;
        }
        .content { padding: 20pt 36pt 0 36pt; }
        .section-heading {
            font-size: 11pt; font-weight: bold; color: #064e3b;
            letter-spacing: 1.2pt; text-transform: uppercase;
            margin-bottom: 12pt; padding-bottom: 5pt; border-bottom: 1.5pt solid #a7f3d0;
        }
        .void-alert {
            background: #fef2f2; border: 1.2pt solid #dc2626; border-radius: 6pt;
            padding: 6pt 10pt; margin-bottom: 10pt; font-size: 8.5pt; color: #991b1b;
        }
        .cards-table { width: 100%; border-collapse: collapse; margin-bottom: 14pt; }
        .info-card {
            background: #f0fdf4;
            border: 1pt solid #bbf7d0;
            border-radius: 8pt;
            padding: 10pt 12pt;
            vertical-align: top;
        }
        .card-title {
            font-size: 8pt; font-weight: bold; text-transform: uppercase;
            letter-spacing: 0.8pt; color: #047857; margin-bottom: 6pt;
        }
        .kv-table { width: 100%; border-collapse: collapse; }
        .kv-table td { padding: 2.5pt 0; font-size: 9.2pt; }
        .kv-k { color: #475569; width: 42%; }
        .kv-v { color: #0f172a; font-weight: bold; }
        .breakdown-table { width: 100%; border-collapse: collapse; margin-bottom: 14pt; }
        .breakdown-table th {
            background: #065f46; color: #ffffff; font-size: 8.8pt; font-weight: bold;
            text-transform: uppercase; letter-spacing: 0.6pt; padding: 7pt 11pt; text-align: left;
        }
        .breakdown-table td {
            padding: 8pt 11pt; border-bottom: 0.8pt solid #d1fae5; font-size: 9.5pt;
        }
        .total-banner {
            width: 100%; border-collapse: collapse;
            background: #ecfdf5; border: 1.5pt solid #059669; border-radius: 8pt;
            margin-bottom: 6pt;
        }
        .total-lbl {
            background: #064e3b; color: #fcd34d; font-size: 11.5pt; font-weight: bold;
            padding: 10pt 16pt; width: 36%; letter-spacing: 0.6pt; text-transform: uppercase;
        }
        .total-val {
            text-align: right; padding: 8pt 18pt; font-size: 22pt; font-weight: bold; color: #064e3b;
        }
        .words-box {
            text-align: right; font-style: italic; font-family: "DejaVu Serif", Georgia, serif;
            font-size: 9.5pt; color: #334155; margin-bottom: 14pt;
        }
        .notes-box {
            background: #fffbeb; border: 1pt solid #fde68a; border-radius: 7pt;
            padding: 8pt 12pt; font-size: 8.6pt; color: #78350f; line-height: 1.45;
        }
        .sig-table { width: 100%; border-collapse: collapse; margin-top: 20pt; }
        .sig-col { width: 44%; text-align: center; vertical-align: bottom; }
        .sig-spacer { width: 12%; }
        .sig-img-box { height: 38pt; text-align: center; }
        .sig-img { height: 36pt; width: 130pt; object-fit: contain; }
        .sig-line {
            border-top: 1.3pt solid #064e3b; width: 82%; margin: 0 auto; padding-top: 4pt;
            font-size: 10pt; font-weight: bold; color: #064e3b;
        }
        .bottom-bar {
            position: fixed; bottom: 0; left: 0; right: 0;
            background: #064e3b; border-top: 3pt solid #d97706;
            color: #ecfdf5; text-align: center; padding: 8pt 20pt; font-size: 8.8pt;
        }
    </style>
</head>
<body>
    @php
        $noteLines = $footerNote !== ''
            ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $footerNote))))
            : [
                "This is an official payment receipt issued by {$schoolName}.",
                "Please retain this copy for school clearance and financial records.",
                "Valid when authenticated by the Bursary office.",
            ];
    @endphp

    @if ($showWatermark && $receiptLogoDataUri)
        <img src="{{ $receiptLogoDataUri }}" class="watermark-crest" alt="" />
    @endif
    @if ($transaction->is_void)
        <div class="void-watermark">VOID</div>
    @endif

    <div class="top-band">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                @if ($receiptLogoDataUri)
                    <td style="width: 80pt; vertical-align: middle;">
                        <img src="{{ $receiptLogoDataUri }}" class="school-logo" alt="Logo" />
                    </td>
                @endif
                <td style="vertical-align: middle; padding-right: 12pt;">
                    <div class="school-name">{{ $schoolName }}</div>
                    @if ($schoolAddress)
                        <div class="school-meta">{{ $schoolAddress }}</div>
                    @endif
                    @if ($schoolPhone || $schoolEmail)
                        <div class="school-meta">{{ implode('  •  ', array_filter([$schoolPhone, $schoolEmail])) }}</div>
                    @endif
                </td>
                <td style="width: 145pt; vertical-align: middle;">
                    <div class="receipt-badge">
                        <div class="badge-lbl">Official Receipt</div>
                        <div class="badge-num">{{ $transaction->receipt_number }}</div>
                        <div class="badge-date">{{ $transaction->date?->format('M j, Y') ?: '—' }}</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="content">
        <div class="section-heading">
            Student Fee Payment Confirmation {{ $transaction->is_void ? '— VOIDED' : '' }}
        </div>

        @if ($transaction->is_void)
            <div class="void-alert">
                <strong>VOIDED RECEIPT:</strong> Voided on {{ $transaction->voided_at?->format('M j, Y g:i A') ?: '—' }}
                @if ($transaction->void_reason) &mdash; {{ $transaction->void_reason }} @endif
            </div>
        @endif

        <table class="cards-table">
            <tr>
                <td class="info-card" style="width: 49%;">
                    <div class="card-title">Student Profile</div>
                    <table class="kv-table">
                        <tr><td class="kv-k">Full Name:</td><td class="kv-v">{{ $transaction->student?->full_name ?: 'N/A' }}</td></tr>
                        <tr><td class="kv-k">Admission No:</td><td class="kv-v">{{ $transaction->student?->admission_number ?: 'N/A' }}</td></tr>
                        <tr><td class="kv-k">Class:</td><td class="kv-v">{{ $transaction->student?->schoolClass?->name ?: 'N/A' }}</td></tr>
                        <tr><td class="kv-k">Section:</td><td class="kv-v">{{ $transaction->student?->section?->name ?: 'N/A' }}</td></tr>
                    </table>
                </td>
                <td style="width: 2%;"></td>
                <td class="info-card" style="width: 49%;">
                    <div class="card-title">Transaction Metadata</div>
                    <table class="kv-table">
                        <tr><td class="kv-k">Payment Date:</td><td class="kv-v">{{ $transaction->date?->format('F j, Y') ?: '—' }}</td></tr>
                        <tr><td class="kv-k">Session / Term:</td><td class="kv-v">{{ $sessionTermDisplay }}</td></tr>
                        <tr><td class="kv-k">Method:</td><td class="kv-v">{{ $methodDisplay }}</td></tr>
                        <tr><td class="kv-k">Paid By:</td><td class="kv-v">{{ $payerDisplay }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>

        <table class="breakdown-table">
            <thead>
                <tr>
                    <th>Fee Description</th>
                    <th>Academic Period</th>
                    <th style="text-align: right;">Amount Paid</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>{{ $transaction->category ?: 'Tuition' }}</strong></td>
                    <td>{{ $sessionTermDisplay }}</td>
                    <td style="text-align: right; font-weight: bold;">{!! $currencyHtml !!}{{ number_format($amountPaid, 2) }}</td>
                </tr>
                @if ($showBalance && $receiptLedger && ($receiptLedger['total_due'] ?? 0) > 0 && ! $transaction->is_void)
                    <tr style="background: #f8fafc;">
                        <td colspan="2" style="font-size: 8.8pt; color: #334155;">
                            <strong>Term Fee Status:</strong>
                            Paid {!! $currencyHtml !!}{{ number_format((float) $receiptLedger['total_paid'], 2) }}
                            of {!! $currencyHtml !!}{{ number_format((float) $receiptLedger['total_due'], 2) }}
                        </td>
                        <td style="text-align: right; font-weight: bold; color: {{ ($receiptLedger['total_balance'] ?? 0) > 0 ? '#b91c1c' : '#047857' }};">
                            @if (($receiptLedger['total_balance'] ?? 0) > 0)
                                Balance: {!! $currencyHtml !!}{{ number_format((float) $receiptLedger['total_balance'], 2) }}
                            @else
                                PAID IN FULL
                            @endif
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>

        <table class="total-banner">
            <tr>
                <td class="total-lbl">Amount Paid</td>
                <td class="total-val">{!! $currencyHtml !!}{{ number_format($amountPaid, 2) }}</td>
            </tr>
        </table>
        <div class="words-box">({{ $amountWords }})</div>

        <div class="notes-box">
            <div style="font-weight: bold; text-transform: uppercase; font-size: 8pt; margin-bottom: 3pt; color: #b45309;">Important Notes</div>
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
    </div>

    <div class="bottom-bar">
        {{ $schoolName }} &nbsp;&bull;&nbsp; {{ $schoolMotto ?: 'Excellence & Integrity' }}
    </div>
</body>
</html>
