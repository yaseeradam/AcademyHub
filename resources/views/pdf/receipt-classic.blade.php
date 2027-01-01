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
            color: #0f172a;
            background: #ffffff;
            padding: 28pt 34pt;
        }
        .sans { font-family: "DejaVu Sans", Arial, sans-serif; }
        .outer-frame {
            border: 2.2pt solid #0f172a;
            padding: 3pt;
        }
        .inner-frame {
            border: 0.8pt solid #0f172a;
            padding: 20pt 24pt 18pt 24pt;
            position: relative;
        }
        .watermark-crest {
            position: fixed; top: 245pt; left: 195pt; width: 200pt; height: 200pt; opacity: 0.05; z-index: -1;
        }
        .void-watermark {
            position: fixed; top: 330pt; left: 115pt; transform: rotate(-32deg);
            font-family: "DejaVu Sans", sans-serif; font-size: 92pt; font-weight: bold;
            color: #dc2626; opacity: 0.14; letter-spacing: 8pt;
        }
        .header-table { width: 100%; border-collapse: collapse; padding-bottom: 10pt; border-bottom: 1.8pt solid #0f172a; }
        .school-logo { width: 66pt; height: 66pt; object-fit: contain; }
        .school-name { font-size: 20pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8pt; color: #000000; }
        .school-sub { font-size: 9.5pt; color: #334155; margin-top: 2pt; }
        .voucher-box {
            border: 1.4pt solid #0f172a;
            padding: 6pt 10pt;
            text-align: center;
            background: #f8fafc;
        }
        .voucher-label { font-family: "DejaVu Sans", sans-serif; font-size: 7.5pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8pt; color: #475569; }
        .voucher-num { font-family: "DejaVu Sans", sans-serif; font-size: 12pt; font-weight: bold; color: #000000; margin-top: 2pt; }
        .doc-title {
            text-align: center;
            margin: 12pt 0;
            padding: 5pt 0;
            border-top: 0.8pt solid #0f172a;
            border-bottom: 0.8pt solid #0f172a;
            background: #f1f5f9;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 11.5pt;
            font-weight: bold;
            letter-spacing: 1.8pt;
            text-transform: uppercase;
        }
        .void-alert {
            border: 1.2pt solid #dc2626; background: #fef2f2; color: #991b1b;
            padding: 5pt 10pt; margin-bottom: 10pt; font-family: "DejaVu Sans", sans-serif; font-size: 8.5pt;
        }
        .meta-grid { width: 100%; border-collapse: collapse; margin-bottom: 14pt; }
        .meta-grid td { padding: 5.5pt 8pt; border: 0.8pt solid #0f172a; font-size: 9.5pt; }
        .meta-lbl { background: #f8fafc; font-weight: bold; width: 20%; color: #1e293b; font-family: "DejaVu Sans", sans-serif; font-size: 8.5pt; text-transform: uppercase; }
        .meta-val { width: 30%; font-weight: bold; color: #000000; }
        .ledger-table { width: 100%; border-collapse: collapse; margin-bottom: 14pt; }
        .ledger-table th {
            background: #0f172a; color: #ffffff; font-family: "DejaVu Sans", sans-serif;
            font-size: 8.5pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.6pt;
            padding: 6.5pt 10pt; text-align: left; border: 0.8pt solid #0f172a;
        }
        .ledger-table td { padding: 7pt 10pt; border: 0.8pt solid #0f172a; font-size: 9.8pt; }
        .amount-box {
            width: 100%; border-collapse: collapse; border: 1.6pt solid #0f172a; margin-bottom: 6pt;
        }
        .amount-box-lbl {
            width: 34%; background: #0f172a; color: #ffffff; font-family: "DejaVu Sans", sans-serif;
            font-size: 11pt; font-weight: bold; padding: 9pt 12pt; text-transform: uppercase; letter-spacing: 0.8pt;
        }
        .amount-box-val {
            background: #f8fafc; text-align: right; padding: 8pt 14pt;
            font-family: "DejaVu Sans", sans-serif; font-size: 20pt; font-weight: bold; color: #000000;
        }
        .words-line {
            font-size: 9.5pt; font-style: italic; color: #1e293b; padding: 4pt 2pt 12pt 2pt;
            border-bottom: 0.8pt dashed #64748b; margin-bottom: 10pt;
        }
        .notes-title { font-family: "DejaVu Sans", sans-serif; font-size: 8pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.6pt; margin-bottom: 4pt; }
        .notes-item { font-size: 8.8pt; color: #334155; line-height: 1.42; }
        .sig-table { width: 100%; border-collapse: collapse; margin-top: 22pt; }
        .sig-col { width: 44%; text-align: center; vertical-align: bottom; }
        .sig-spacer { width: 12%; }
        .sig-img-box { height: 38pt; text-align: center; }
        .sig-img { height: 36pt; width: 130pt; object-fit: contain; }
        .sig-line { border-top: 1.2pt solid #0f172a; width: 84%; margin: 0 auto; padding-top: 4pt; font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5pt; }
        .footer-stamp { margin-top: 14pt; text-align: center; font-family: "DejaVu Sans", sans-serif; font-size: 8pt; color: #64748b; }
    </style>
</head>
<body>
    @php
        $noteLines = $footerNote !== ''
            ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $footerNote))))
            : [
                "Official bursary payment voucher issued by {$schoolName}.",
                "Retain this receipt safely for academic clearance and audit verification.",
                "No alteration or erasure renders this receipt valid without bursary endorsement.",
            ];
    @endphp

    @if ($showWatermark && $receiptLogoDataUri)
        <img src="{{ $receiptLogoDataUri }}" class="watermark-crest" alt="" />
    @endif
    @if ($transaction->is_void)
        <div class="void-watermark">VOID</div>
    @endif

    <div class="outer-frame">
        <div class="inner-frame">
            <table class="header-table">
                <tr>
                    @if ($receiptLogoDataUri)
                        <td style="width: 76pt; vertical-align: middle;">
                            <img src="{{ $receiptLogoDataUri }}" class="school-logo" alt="Logo" />
                        </td>
                    @endif
                    <td style="vertical-align: middle; padding-right: 10pt;">
                        <div class="school-name">{{ $schoolName }}</div>
                        @if ($schoolAddress)
                            <div class="school-sub">{{ $schoolAddress }}</div>
                        @endif
                        @if ($schoolPhone || $schoolEmail)
                            <div class="school-sub sans" style="font-size: 8.5pt;">
                                {{ implode('  |  ', array_filter([$schoolPhone ? 'Tel: ' . $schoolPhone : null, $schoolEmail ? 'Email: ' . $schoolEmail : null])) }}
                            </div>
                        @endif
                        @if ($schoolMotto)
                            <div class="school-sub" style="font-style: italic;">"{{ $schoolMotto }}"</div>
                        @endif
                    </td>
                    <td style="width: 132pt; vertical-align: middle;">
                        <div class="voucher-box">
                            <div class="voucher-label">Receipt Voucher No.</div>
                            <div class="voucher-num">{{ $transaction->receipt_number }}</div>
                            <div class="sans" style="font-size: 8pt; color: #475569; margin-top: 2pt;">
                                {{ $transaction->date?->format('d M Y') ?: '—' }}
                            </div>
                        </div>
                    </td>
                </tr>
            </table>

            <div class="doc-title">
                Official Fee Payment Receipt {{ $transaction->is_void ? '— [VOIDED]' : '' }}
            </div>

            @if ($transaction->is_void)
                <div class="void-alert">
                    <strong>VOIDED RECEIPT:</strong> Voided on {{ $transaction->voided_at?->format('M j, Y g:i A') ?: '—' }}
                    @if ($transaction->void_reason) &mdash; {{ $transaction->void_reason }} @endif
                </div>
            @endif

            <table class="meta-grid">
                <tr>
                    <td class="meta-lbl">Student Name</td>
                    <td class="meta-val">{{ $transaction->student?->full_name ?: 'N/A' }}</td>
                    <td class="meta-lbl">Admission No.</td>
                    <td class="meta-val sans">{{ $transaction->student?->admission_number ?: 'N/A' }}</td>
                </tr>
                <tr>
                    <td class="meta-lbl">Class / Level</td>
                    <td class="meta-val">{{ $transaction->student?->schoolClass?->name ?: 'N/A' }}</td>
                    <td class="meta-lbl">Section / Arm</td>
                    <td class="meta-val">{{ $transaction->student?->section?->name ?: 'N/A' }}</td>
                </tr>
                <tr>
                    <td class="meta-lbl">Session / Term</td>
                    <td class="meta-val">{{ $sessionTermDisplay }}</td>
                    <td class="meta-lbl">Received From</td>
                    <td class="meta-val">{{ $payerDisplay }}</td>
                </tr>
            </table>

            <table class="ledger-table">
                <thead>
                    <tr>
                        <th style="width: 44%;">Fee Category / Particulars</th>
                        <th style="width: 32%;">Payment Channel &amp; Ref</th>
                        <th style="width: 24%; text-align: right;">Amount Paid</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <strong>{{ $transaction->category ?: 'Tuition' }} Fee Payment</strong>
                            <div class="sans" style="font-size: 8.2pt; color: #475569; margin-top: 2pt;">Academic Period: {{ $sessionTermDisplay }}</div>
                        </td>
                        <td class="sans" style="font-size: 9pt;">{{ $methodDisplay }}</td>
                        <td class="sans" style="text-align: right; font-weight: bold; font-size: 11pt;">
                            {!! $currencyHtml !!}{{ number_format($amountPaid, 2) }}
                        </td>
                    </tr>
                    @if ($showBalance && $receiptLedger && ($receiptLedger['total_due'] ?? 0) > 0 && ! $transaction->is_void)
                        <tr>
                            <td colspan="2" class="sans" style="font-size: 8.8pt; background: #f8fafc;">
                                <strong>Term Account Summary:</strong>
                                Total Billed: {!! $currencyHtml !!}{{ number_format((float) $receiptLedger['total_due'], 2) }}
                                &nbsp;|&nbsp; Cumulative Paid: {!! $currencyHtml !!}{{ number_format((float) $receiptLedger['total_paid'], 2) }}
                            </td>
                            <td class="sans" style="text-align: right; font-size: 9pt; font-weight: bold; background: #f8fafc;">
                                @if (($receiptLedger['total_balance'] ?? 0) > 0)
                                    Bal: {!! $currencyHtml !!}{{ number_format((float) $receiptLedger['total_balance'], 2) }}
                                @else
                                    CLEARED IN FULL
                                @endif
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>

            <table class="amount-box">
                <tr>
                    <td class="amount-box-lbl">Total Received</td>
                    <td class="amount-box-val">{!! $currencyHtml !!}{{ number_format($amountPaid, 2) }}</td>
                </tr>
            </table>
            <div class="words-line">
                <strong>Amount in Words:</strong> {{ $amountWords }}
            </div>

            <div>
                <div class="notes-title">Terms &amp; Official Notice:</div>
                @foreach (array_slice($noteLines, 0, 4) as $line)
                    <div class="notes-item">&bull; {{ $line }}</div>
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

            <div class="footer-stamp">
                {{ $schoolName }} &bull; Official Bursary Archive Copy
            </div>
        </div>
    </div>
</body>
</html>
