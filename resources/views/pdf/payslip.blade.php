<!doctype html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $payment->payslip_number ?: 'Salary Payslip' }}</title>
    <style>
        @page { size: A4 portrait; margin: 18pt 28pt; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 9.5pt;
            color: #0f172a;
            background: #ffffff;
        }
        .header-bar {
            border-bottom: 3pt solid #0f2744;
            padding-bottom: 10pt;
            margin-bottom: 14pt;
        }
        .header-table { width: 100%; border-collapse: collapse; }
        .school-name {
            font-size: 16pt;
            font-weight: bold;
            color: #0f2744;
            letter-spacing: 0.4pt;
            text-transform: uppercase;
        }
        .school-meta {
            font-size: 8.5pt;
            color: #475569;
            margin-top: 2pt;
        }
        .slip-badge {
            display: inline-block;
            background: #0f2744;
            color: #f8fafc;
            padding: 5pt 12pt;
            border-radius: 5pt;
            font-size: 9pt;
            font-weight: bold;
            letter-spacing: 0.6pt;
        }
        .slip-title-wrap {
            text-align: center;
            margin: 10pt 0 14pt 0;
        }
        .slip-title {
            display: inline-block;
            background: #0f2744;
            color: #ffffff;
            padding: 5pt 22pt;
            border-radius: 16pt;
            font-size: 11pt;
            font-weight: bold;
            letter-spacing: 1pt;
            border: 1.5pt solid #d4a017;
        }
        .info-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14pt;
            background: #f8fafc;
            border: 1pt solid #e2e8f0;
        }
        .info-grid td {
            padding: 6pt 10pt;
            font-size: 9pt;
            border-bottom: 0.5pt solid #e2e8f0;
        }
        .info-label {
            color: #64748b;
            font-weight: bold;
            width: 22%;
        }
        .info-val {
            color: #0f172a;
            font-weight: bold;
            width: 28%;
        }
        .ledger-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14pt;
        }
        .ledger-table th {
            background: #0f2744;
            color: #ffffff;
            text-align: left;
            padding: 7pt 10pt;
            font-size: 8.5pt;
            text-transform: uppercase;
            letter-spacing: 0.5pt;
        }
        .ledger-table th.right, .ledger-table td.right {
            text-align: right;
        }
        .ledger-table td {
            padding: 7pt 10pt;
            border-bottom: 0.6pt solid #cbd5e1;
            font-size: 9.2pt;
        }
        .row-deduction td { color: #b91c1c; }
        .summary-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16pt;
            border: 1.5pt solid #0f2744;
        }
        .summary-box td {
            padding: 8pt 12pt;
            font-size: 10pt;
        }
        .summary-label {
            background: #0f2744;
            color: #ffffff;
            font-weight: bold;
            width: 34%;
            letter-spacing: 0.5pt;
        }
        .summary-val {
            background: #f0f9ff;
            color: #0f2744;
            font-weight: bold;
            font-size: 13pt;
            text-align: right;
        }
        .sub-summary {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16pt;
        }
        .sub-summary td {
            padding: 6pt 10pt;
            border: 0.6pt solid #cbd5e1;
            font-size: 9pt;
        }
        .status-pill {
            display: inline-block;
            padding: 2pt 8pt;
            border-radius: 10pt;
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-paid { background: #dcfce7; color: #166534; }
        .status-part { background: #fef3c7; color: #92400e; }
        .status-draft { background: #e2e8f0; color: #334155; }
        .status-void { background: #fee2e2; color: #991b1b; }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 28pt;
        }
        .sig-table td {
            width: 50%;
            text-align: center;
            vertical-align: bottom;
            padding: 0 24pt;
        }
        .sig-img-box {
            height: 36pt;
            text-align: center;
        }
        .sig-img {
            height: 34pt;
            width: 125pt;
            object-fit: contain;
        }
        .sig-line {
            border-top: 1pt solid #0f2744;
            padding-top: 4pt;
            font-size: 9pt;
            font-weight: bold;
            color: #0f2744;
        }
        .footer-note {
            margin-top: 20pt;
            padding-top: 8pt;
            border-top: 1pt solid #e2e8f0;
            text-align: center;
            font-size: 8pt;
            color: #64748b;
        }
        .void-stamp {
            position: fixed;
            top: 260pt;
            left: 130pt;
            transform: rotate(-30deg);
            font-size: 72pt;
            font-weight: bold;
            color: #dc2626;
            opacity: 0.14;
            letter-spacing: 6pt;
        }
    </style>
</head>
<body>
@php
    $currency = config('academyhub.currency_symbol', '₦');
    $schoolName = config('academyhub.school_name', config('app.name', 'AcademyHub'));
    $schoolAddress = config('academyhub.school_address', '');
    $schoolPhone = config('academyhub.school_phone', '');
    $schoolEmail = config('academyhub.school_email', '');
    $gross = (float) $payment->base_salary + (float) $payment->allowances + (float) $payment->bonus;
    $totalDed = (float) $payment->deductions + (float) $payment->attendance_deduction;
    $statusClass = match ($payment->status) {
        'paid' => 'status-paid',
        'part_paid' => 'status-part',
        'void' => 'status-void',
        default => 'status-draft',
    };
    $sigCtx = \App\Support\ReceiptContext::build((object) [
        'tenant_id' => $payment->tenant_id ?? \App\Support\TenantSettings::tenantId(),
        'amount_paid' => 0,
    ]);
@endphp

@if ($payment->is_void)
    <div class="void-stamp">VOID</div>
@endif

<div class="header-bar">
    <table class="header-table">
        <tr>
            <td>
                <div class="school-name">{{ $schoolName }}</div>
                @if ($schoolAddress)
                    <div class="school-meta">{{ $schoolAddress }}</div>
                @endif
                <div class="school-meta">
                    {{ implode('  |  ', array_filter([$schoolPhone, $schoolEmail])) }}
                </div>
            </td>
            <td style="text-align: right; vertical-align: top;">
                <div class="slip-badge">{{ $payment->payslip_number ?: ('PAY-' . $payment->id) }}</div>
                <div class="school-meta" style="margin-top: 4pt;">Pay Period: <strong>{{ $payment->pay_month_label }}</strong></div>
            </td>
        </tr>
    </table>
</div>

<div class="slip-title-wrap">
    <span class="slip-title">STAFF SALARY PAYSLIP</span>
</div>

<table class="info-grid">
    <tr>
        <td class="info-label">Staff Name:</td>
        <td class="info-val">{{ $payment->staff?->name ?? 'Staff Member' }}</td>
        <td class="info-label">Pay Month:</td>
        <td class="info-val">{{ $payment->pay_month_label }}</td>
    </tr>
    <tr>
        <td class="info-label">Role:</td>
        <td class="info-val">{{ ucfirst((string) ($payment->staff?->role ?? 'Teacher')) }}</td>
        <td class="info-label">Payment Date:</td>
        <td class="info-val">{{ $payment->payment_date?->format('F j, Y') ?? 'Pending' }}</td>
    </tr>
    <tr>
        <td class="info-label">Email:</td>
        <td class="info-val">{{ $payment->staff?->email ?? '-' }}</td>
        <td class="info-label">Method / Ref:</td>
        <td class="info-val">{{ $payment->payment_method ?: '-' }}{{ $payment->reference ? ' (' . $payment->reference . ')' : '' }}</td>
    </tr>
    @if ($profile && ($profile->bank_name || $profile->account_number))
        <tr>
            <td class="info-label">Bank Name:</td>
            <td class="info-val">{{ $profile->bank_name ?: '-' }}</td>
            <td class="info-label">Account Details:</td>
            <td class="info-val">{{ $profile->account_number ?: '-' }}{{ $profile->account_name ? ' — ' . $profile->account_name : '' }}</td>
        </tr>
    @endif
</table>

<table class="ledger-table">
    <thead>
        <tr>
            <th>Description</th>
            <th>Type</th>
            <th class="right">Amount ({{ $currency }})</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>Basic Monthly Salary</strong></td>
            <td>Earning</td>
            <td class="right">{{ $currency }}{{ number_format((float) $payment->base_salary, 2) }}</td>
        </tr>
        @if ((float) $payment->allowances > 0)
            <tr>
                <td>Allowances{{ $profile?->allowance_note ? ' (' . $profile->allowance_note . ')' : '' }}</td>
                <td>Earning</td>
                <td class="right">+{{ $currency }}{{ number_format((float) $payment->allowances, 2) }}</td>
            </tr>
        @endif
        @if ((float) $payment->bonus > 0)
            <tr>
                <td>Bonus / Overtime / Extra Duties</td>
                <td>Earning</td>
                <td class="right">+{{ $currency }}{{ number_format((float) $payment->bonus, 2) }}</td>
            </tr>
        @endif
        <tr>
            <td><strong>Gross Earnings</strong></td>
            <td>Subtotal</td>
            <td class="right"><strong>{{ $currency }}{{ number_format($gross, 2) }}</strong></td>
        </tr>
        @if ((float) $payment->deductions > 0)
            <tr class="row-deduction">
                <td>Standard Deductions{{ $profile?->deduction_note ? ' (' . $profile->deduction_note . ')' : '' }}</td>
                <td>Deduction</td>
                <td class="right">-{{ $currency }}{{ number_format((float) $payment->deductions, 2) }}</td>
            </tr>
        @endif
        @if ((float) $payment->attendance_deduction > 0)
            <tr class="row-deduction">
                <td>Attendance / Lateness / Absence Deduction</td>
                <td>Deduction</td>
                <td class="right">-{{ $currency }}{{ number_format((float) $payment->attendance_deduction, 2) }}</td>
            </tr>
        @endif
    </tbody>
</table>

<table class="summary-box">
    <tr>
        <td class="summary-label">NET PAYABLE SALARY</td>
        <td class="summary-val">{{ $currency }}{{ number_format((float) $payment->net_pay, 2) }}</td>
    </tr>
</table>

<table class="sub-summary">
    <tr>
        <td><strong>Total Deductions:</strong> {{ $currency }}{{ number_format($totalDed, 2) }}</td>
        <td><strong>Amount Paid:</strong> {{ $currency }}{{ number_format((float) $payment->amount_paid, 2) }}</td>
        <td><strong>Balance:</strong> {{ $currency }}{{ number_format((float) $payment->balance, 2) }}</td>
        <td style="text-align: right;">
            <span class="status-pill {{ $statusClass }}">{{ str_replace('_', ' ', $payment->status) }}</span>
        </td>
    </tr>
</table>

@if ($payment->notes)
    <div style="font-size: 8.5pt; color: #475569; margin-bottom: 12pt;">
        <strong>Notes:</strong> {{ $payment->notes }}
    </div>
@endif

<table class="sig-table">
    <tr>
        <td>
            <div class="sig-img-box">
                @if (!empty($sigCtx['bursarSigFinal']))
                    <img src="{{ $sigCtx['bursarSigFinal'] }}" class="sig-img" alt="{{ $sigCtx['bursarTitle'] ?? 'Bursar' }}" />
                @endif
            </div>
            <div class="sig-line">{{ $sigCtx['bursarTitle'] ?? 'Bursar' }}</div>
        </td>
        <td>
            @if ($sigCtx['showPrincipalSig'] ?? true)
                <div class="sig-img-box">
                    @if (!empty($sigCtx['principalSigFinal']))
                        <img src="{{ $sigCtx['principalSigFinal'] }}" class="sig-img" alt="{{ $sigCtx['principalTitle'] ?? 'Principal' }}" />
                    @endif
                </div>
                <div class="sig-line">{{ $sigCtx['principalTitle'] ?? 'Principal' }}</div>
            @endif
        </td>
    </tr>
</table>

<div class="footer-note">
    Official payroll statement issued by {{ $schoolName }} &bull; Generated {{ now()->format('M j, Y g:i A') }}
</div>
</body>
</html>
