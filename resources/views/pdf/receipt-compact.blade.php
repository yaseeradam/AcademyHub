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
            font-size: 9pt;
            color: #0f172a;
            background: #ffffff;
            padding: 24pt 30pt;
        }
        .slip-card {
            border: 1.5pt solid #0f172a;
            border-radius: 8pt;
            overflow: hidden;
            position: relative;
        }
        .slip-header {
            background: #0f172a;
            color: #ffffff;
            padding: 12pt 16pt;
            border-bottom: 3pt solid #0284c7;
        }
        .school-logo {
            width: 44pt; height: 44pt; object-fit: contain;
            background: #ffffff; border-radius: 6pt; padding: 3pt;
        }
        .school-name { font-size: 14.5pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5pt; }
        .school-sub { font-size: 7.8pt; color: #cbd5e1; margin-top: 1.5pt; }
        .slip-body { padding: 12pt 16pt 14pt 16pt; }
        .void-watermark {
            position: fixed; top: 150pt; left: 140pt; transform: rotate(-28deg);
            font-size: 72pt; font-weight: bold; color: #dc2626; opacity: 0.14; letter-spacing: 6pt;
        }
        .grid-table { width: 100%; border-collapse: collapse; margin-bottom: 10pt; }
        .grid-table td { padding: 4.5pt 7pt; border: 0.7pt solid #cbd5e1; font-size: 8.8pt; }
        .gk { background: #f8fafc; color: #475569; font-weight: bold; width: 18%; font-size: 8pt; text-transform: uppercase; }
        .gv { color: #0f172a; font-weight: bold; width: 32%; }
        .amount-strip {
            width: 100%; border-collapse: collapse;
            background: #f0f9ff; border: 1.2pt solid #0284c7; border-radius: 6pt;
            margin-bottom: 5pt;
        }
        .as-lbl {
            background: #0284c7; color: #ffffff; font-weight: bold;
            font-size: 10pt; padding: 7pt 12pt; width: 30%; text-transform: uppercase;
        }
        .as-val {
            text-align: right; font-size: 17.5pt; font-weight: bold; color: #0f172a; padding: 6pt 14pt;
        }
        .words-compact { font-size: 8.2pt; font-style: italic; color: #475569; margin-bottom: 8pt; }
        .sig-table { width: 100%; border-collapse: collapse; margin-top: 10pt; }
        .sig-col { width: 42%; text-align: center; vertical-align: bottom; }
        .sig-img-box { height: 32pt; text-align: center; }
        .sig-img { height: 30pt; width: 115pt; object-fit: contain; }
        .sig-line {
            border-top: 1pt solid #0f172a; width: 82%; margin: 0 auto; padding-top: 3pt;
            font-size: 8.5pt; font-weight: bold; color: #0f172a;
        }
        .cut-guide {
            margin-top: 14pt; border-top: 0.8pt dashed #cbd5e1; padding-top: 4pt;
            text-align: center; font-size: 7.5pt; color: #94a3b8;
        }
    </style>
</head>
<body>
    @if ($transaction->is_void)
        <div class="void-watermark">VOID</div>
    @endif

    <div class="slip-card">
        <div class="slip-header">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    @if ($receiptLogoDataUri)
                        <td style="width: 54pt; vertical-align: middle;">
                            <img src="{{ $receiptLogoDataUri }}" class="school-logo" alt="Logo" />
                        </td>
                    @endif
                    <td style="vertical-align: middle;">
                        <div class="school-name">{{ $schoolName }}</div>
                        @if ($schoolAddress || $schoolPhone)
                            <div class="school-sub">{{ implode('  |  ', array_filter([$schoolAddress, $schoolPhone, $schoolEmail])) }}</div>
                        @endif
                    </td>
                    <td style="text-align: right; vertical-align: middle; width: 135pt;">
                        <div style="font-size: 7.5pt; text-transform: uppercase; letter-spacing: 0.8pt; color: #38bdf8; font-weight: bold;">
                            Payment Voucher {{ $transaction->is_void ? '(VOID)' : '' }}
                        </div>
                        <div style="font-size: 12pt; font-weight: bold; color: #ffffff; margin-top: 1pt;">
                            {{ $transaction->receipt_number }}
                        </div>
                        <div style="font-size: 8pt; color: #cbd5e1;">
                            {{ $transaction->date?->format('M j, Y') ?: '—' }}
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="slip-body">
            <table class="grid-table">
                <tr>
                    <td class="gk">Student</td>
                    <td class="gv">{{ $transaction->student?->full_name ?: 'N/A' }}</td>
                    <td class="gk">Adm. No</td>
                    <td class="gv">{{ $transaction->student?->admission_number ?: 'N/A' }}</td>
                </tr>
                <tr>
                    <td class="gk">Class</td>
                    <td class="gv">
                        {{ $transaction->student?->schoolClass?->name ?: 'N/A' }}
                        {{ $transaction->student?->section?->name ? ' (' . $transaction->student->section->name . ')' : '' }}
                    </td>
                    <td class="gk">Session/Term</td>
                    <td class="gv">{{ $sessionTermDisplay }}</td>
                </tr>
                <tr>
                    <td class="gk">Category</td>
                    <td class="gv">{{ $transaction->category ?: 'Tuition' }}</td>
                    <td class="gk">Method</td>
                    <td class="gv">{{ $methodDisplay }}</td>
                </tr>
                <tr>
                    <td class="gk">Paid By</td>
                    <td class="gv">{{ $payerDisplay }}</td>
                    <td class="gk">Balance</td>
                    <td class="gv">
                        @if ($showBalance && $receiptLedger && ($receiptLedger['total_due'] ?? 0) > 0 && ! $transaction->is_void)
                            @if (($receiptLedger['total_balance'] ?? 0) > 0)
                                <span style="color: #dc2626;">{!! $currencyHtml !!}{{ number_format((float) $receiptLedger['total_balance'], 2) }} Due</span>
                            @else
                                <span style="color: #059669;">PAID IN FULL</span>
                            @endif
                        @else
                            —
                        @endif
                    </td>
                </tr>
            </table>

            <table class="amount-strip">
                <tr>
                    <td class="as-lbl">Amount Paid</td>
                    <td class="as-val">{!! $currencyHtml !!}{{ number_format($amountPaid, 2) }}</td>
                </tr>
            </table>
            <div class="words-compact">
                <strong>In Words:</strong> {{ $amountWords }}
                @if ($footerNote !== '')
                    &nbsp;&bull;&nbsp; {{ strtok($footerNote, "\r\n") }}
                @endif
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
                    <td style="width: 16%; text-align: center; vertical-align: bottom; font-size: 7.5pt; color: #64748b;">
                        Official Receipt
                    </td>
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
    </div>

    <div class="cut-guide">
        &#9986; Official Compact Payment Voucher &bull; {{ $schoolName }}
    </div>
</body>
</html>
