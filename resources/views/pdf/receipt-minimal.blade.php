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
            font-size: 9.6pt;
            color: #1e293b;
            background: #ffffff;
            padding: 34pt 40pt 28pt 40pt;
        }
        .accent-strip {
            position: fixed; top: 0; left: 0; right: 0; height: 6pt; background: #4f46e5;
        }
        .watermark-crest {
            position: fixed; top: 255pt; right: 60pt; width: 190pt; height: 190pt; opacity: 0.05; z-index: -1;
        }
        .void-watermark {
            position: fixed; top: 335pt; left: 115pt; transform: rotate(-35deg);
            font-size: 92pt; font-weight: bold; color: #dc2626; opacity: 0.14; letter-spacing: 8pt;
        }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 18pt; }
        .school-logo { width: 56pt; height: 56pt; object-fit: contain; border-radius: 10pt; }
        .school-name { font-size: 17.5pt; font-weight: bold; color: #0f172a; letter-spacing: -0.3pt; }
        .school-sub { font-size: 8.5pt; color: #64748b; margin-top: 2pt; }
        .status-pill {
            display: inline-block; padding: 4pt 10pt; border-radius: 99pt;
            font-size: 7.8pt; font-weight: bold; letter-spacing: 0.8pt; text-transform: uppercase;
            background: #eef2ff; color: #4338ca; border: 0.8pt solid #c7d2fe;
        }
        .status-void { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
        .hero-card {
            background: #f8fafc; border: 1pt solid #e2e8f0; border-radius: 12pt;
            padding: 16pt 20pt; margin-bottom: 16pt;
        }
        .hero-lbl { font-size: 8pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: #64748b; }
        .hero-amount { font-size: 26pt; font-weight: bold; color: #0f172a; margin-top: 3pt; }
        .hero-words { font-size: 8.8pt; color: #475569; margin-top: 3pt; font-style: italic; }
        .void-alert {
            background: #fef2f2; border: 1pt solid #fca5a5; border-radius: 8pt;
            padding: 6pt 12pt; margin-bottom: 12pt; font-size: 8.5pt; color: #991b1b;
        }
        .section-lbl {
            font-size: 7.8pt; font-weight: bold; text-transform: uppercase;
            letter-spacing: 1pt; color: #94a3b8; margin-bottom: 6pt;
        }
        .clean-grid { width: 100%; border-collapse: collapse; margin-bottom: 16pt; }
        .clean-grid td {
            padding: 7.5pt 4pt; border-bottom: 0.8pt solid #f1f5f9; font-size: 9.4pt;
        }
        .cg-k { color: #64748b; width: 34%; }
        .cg-v { color: #0f172a; font-weight: bold; text-align: right; }
        .notes-wrap {
            background: #f8fafc; border-radius: 8pt; padding: 10pt 14pt;
            font-size: 8.4pt; color: #64748b; line-height: 1.48;
        }
        .sig-table { width: 100%; border-collapse: collapse; margin-top: 24pt; }
        .sig-col { width: 42%; text-align: center; vertical-align: bottom; }
        .sig-spacer { width: 16%; }
        .sig-img-box { height: 38pt; text-align: center; }
        .sig-img { height: 36pt; width: 130pt; object-fit: contain; }
        .sig-line {
            border-top: 1pt solid #cbd5e1; width: 85%; margin: 0 auto; padding-top: 5pt;
            font-size: 9pt; font-weight: bold; color: #334155; text-transform: uppercase; letter-spacing: 0.6pt;
        }
        .footer-minimal {
            position: fixed; bottom: 20pt; left: 40pt; right: 40pt;
            border-top: 0.8pt solid #f1f5f9; padding-top: 8pt;
            font-size: 8pt; color: #94a3b8; text-align: center;
        }
    </style>
</head>
<body>
    @php
        $noteLines = $footerNote !== ''
            ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $footerNote))))
            : [
                "Official electronic & print payment receipt issued by {$schoolName}.",
                "Keep this receipt reference ({$transaction->receipt_number}) for future inquiries.",
            ];
    @endphp

    <div class="accent-strip"></div>
    @if ($showWatermark && $receiptLogoDataUri)
        <img src="{{ $receiptLogoDataUri }}" class="watermark-crest" alt="" />
    @endif
    @if ($transaction->is_void)
        <div class="void-watermark">VOID</div>
    @endif

    <table class="header-table">
        <tr>
            @if ($receiptLogoDataUri)
                <td style="width: 68pt; vertical-align: middle;">
                    <img src="{{ $receiptLogoDataUri }}" class="school-logo" alt="Logo" />
                </td>
            @endif
            <td style="vertical-align: middle;">
                <div class="school-name">{{ $schoolName }}</div>
                @if ($schoolAddress)
                    <div class="school-sub">{{ $schoolAddress }}</div>
                @endif
                @if ($schoolPhone || $schoolEmail)
                    <div class="school-sub">{{ implode('  ·  ', array_filter([$schoolPhone, $schoolEmail])) }}</div>
                @endif
            </td>
            <td style="text-align: right; vertical-align: top;">
                <span class="status-pill {{ $transaction->is_void ? 'status-void' : '' }}">
                    {{ $transaction->is_void ? 'Voided Receipt' : 'Verified Payment' }}
                </span>
                <div style="font-size: 11pt; font-weight: bold; color: #0f172a; margin-top: 6pt;">
                    #{{ $transaction->receipt_number }}
                </div>
                <div style="font-size: 8.5pt; color: #64748b; margin-top: 1pt;">
                    {{ $transaction->date?->format('F j, Y') ?: '—' }}
                </div>
            </td>
        </tr>
    </table>

    @if ($transaction->is_void)
        <div class="void-alert">
            <strong>VOIDED:</strong> Voided on {{ $transaction->voided_at?->format('M j, Y g:i A') ?: '—' }}
            @if ($transaction->void_reason) &mdash; {{ $transaction->void_reason }} @endif
        </div>
    @endif

    <div class="hero-card">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td>
                    <div class="hero-lbl">Amount Received</div>
                    <div class="hero-amount">{!! $currencyHtml !!}{{ number_format($amountPaid, 2) }}</div>
                    <div class="hero-words">{{ $amountWords }}</div>
                </td>
                <td style="text-align: right; vertical-align: middle;">
                    <div style="font-size: 8pt; color: #64748b; text-transform: uppercase; font-weight: bold;">Category</div>
                    <div style="font-size: 12pt; font-weight: bold; color: #4f46e5; margin-top: 2pt;">{{ $transaction->category ?: 'Tuition' }}</div>
                    <div style="font-size: 8.5pt; color: #475569; margin-top: 2pt;">{{ $sessionTermDisplay }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-lbl">Student &amp; Payment Details</div>
    <table class="clean-grid">
        <tr>
            <td class="cg-k">Student Name</td>
            <td class="cg-v">{{ $transaction->student?->full_name ?: 'N/A' }}</td>
        </tr>
        <tr>
            <td class="cg-k">Admission Number</td>
            <td class="cg-v">{{ $transaction->student?->admission_number ?: 'N/A' }}</td>
        </tr>
        <tr>
            <td class="cg-k">Class &amp; Section</td>
            <td class="cg-v">
                {{ $transaction->student?->schoolClass?->name ?: 'N/A' }}
                {{ $transaction->student?->section?->name ? ' — ' . $transaction->student->section->name : '' }}
            </td>
        </tr>
        <tr>
            <td class="cg-k">Payment Method</td>
            <td class="cg-v">{{ $methodDisplay }}</td>
        </tr>
        <tr>
            <td class="cg-k">Paid By (Payer)</td>
            <td class="cg-v">{{ $payerDisplay }}</td>
        </tr>
        @if ($showBalance && $receiptLedger && ($receiptLedger['total_due'] ?? 0) > 0 && ! $transaction->is_void)
            <tr>
                <td class="cg-k">Term Balance Status</td>
                <td class="cg-v" style="color: {{ ($receiptLedger['total_balance'] ?? 0) > 0 ? '#dc2626' : '#059669' }};">
                    @if (($receiptLedger['total_balance'] ?? 0) > 0)
                        {!! $currencyHtml !!}{{ number_format((float) $receiptLedger['total_balance'], 2) }} Remaining
                        <span style="font-weight: normal; color: #64748b; font-size: 8.5pt;">
                            (Paid {!! $currencyHtml !!}{{ number_format((float) $receiptLedger['total_paid'], 2) }} / {!! $currencyHtml !!}{{ number_format((float) $receiptLedger['total_due'], 2) }})
                        </span>
                    @else
                        Paid in Full ({!! $currencyHtml !!}0.00 Balance)
                    @endif
                </td>
            </tr>
        @endif
    </table>

    <div class="notes-wrap">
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

    <div class="footer-minimal">
        {{ $schoolName }} &nbsp;&bull;&nbsp; {{ $schoolMotto ?: 'Official Payment Receipt' }}
    </div>
</body>
</html>
