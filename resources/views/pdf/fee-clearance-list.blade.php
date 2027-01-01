<!doctype html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $filterTitle }} — {{ $classLabel }}</title>
    <style>
        @page { size: A4 portrait; margin: 22pt 26pt; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 8.8pt; color: #0f172a; }
        .header { border-bottom: 2pt solid #0b2a5b; padding-bottom: 8pt; margin-bottom: 10pt; }
        .school-name { font-size: 15pt; font-weight: bold; color: #0b2a5b; text-transform: uppercase; }
        .sub { font-size: 8.5pt; color: #475569; margin-top: 2pt; }
        .summary-bar { width: 100%; border-collapse: collapse; margin-bottom: 10pt; background: #f8fafc; border: 0.8pt solid #cbd5e1; }
        .summary-bar td { padding: 6pt 8pt; font-size: 8.3pt; border-right: 0.6pt solid #e2e8f0; }
        table.roster { width: 100%; border-collapse: collapse; }
        table.roster th {
            background: #0b2a5b; color: #ffffff; font-size: 7.8pt; text-transform: uppercase;
            padding: 5.5pt 6pt; text-align: left; border: 0.6pt solid #0b2a5b;
        }
        table.roster td { padding: 5pt 6pt; border: 0.6pt solid #cbd5e1; font-size: 8.2pt; }
        .right { text-align: right; }
        .center { text-align: center; }
        .badge-paid { color: #047857; font-weight: bold; }
        .badge-part { color: #b45309; font-weight: bold; }
        .badge-owe  { color: #b91c1c; font-weight: bold; }
    </style>
</head>
<body>
    @php
        $schoolName = config('academyhub.school_name', config('app.name', 'AcademyHub'));
        $totExpected = array_sum(array_column($rows, 'expected'));
        $totPaid = array_sum(array_column($rows, 'paid'));
        $totBal = array_sum(array_column($rows, 'balance'));
    @endphp

    <div class="header">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td>
                    <div class="school-name">{{ $schoolName }}</div>
                    <div class="sub"><strong>{{ $filterTitle }}</strong> &bull; {{ $classLabel }} &bull; {{ $category }} ({{ $session }} / Term {{ $term }})</div>
                </td>
                <td class="right" style="vertical-align: bottom; font-size: 8pt; color: #64748b;">
                    Generated: {{ now()->format('M j, Y g:i A') }}
                </td>
            </tr>
        </table>
    </div>

    <table class="summary-bar">
        <tr>
            <td><strong>Students Listed:</strong> {{ count($rows) }}</td>
            <td><strong>Total Expected:</strong> &#8358;{{ number_format($totExpected, 2) }}</td>
            <td><strong>Total Paid:</strong> &#8358;{{ number_format($totPaid, 2) }}</td>
            <td><strong>Remaining Balance:</strong> &#8358;{{ number_format($totBal, 2) }}</td>
        </tr>
    </table>

    <table class="roster">
        <thead>
            <tr>
                <th style="width: 4%;" class="center">#</th>
                <th style="width: 26%;">Student Name</th>
                <th style="width: 14%;">Adm. No</th>
                <th style="width: 13%;">Class</th>
                <th style="width: 11%;" class="right">Expected</th>
                <th style="width: 11%;" class="right">Paid</th>
                <th style="width: 11%;" class="right">Balance</th>
                <th style="width: 10%;" class="center">% / Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $i => $r)
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td><strong>{{ $r['student']->full_name }}</strong></td>
                    <td>{{ $r['student']->admission_number ?: '—' }}</td>
                    <td>{{ $r['student']->schoolClass?->name ?: '—' }}{{ $r['student']->section?->name ? ' (' . $r['student']->section->name . ')' : '' }}</td>
                    <td class="right">&#8358;{{ number_format($r['expected'], 2) }}</td>
                    <td class="right">&#8358;{{ number_format($r['paid'], 2) }}</td>
                    <td class="right">&#8358;{{ number_format($r['balance'], 2) }}</td>
                    <td class="center {{ $r['status'] === 'paid' ? 'badge-paid' : ($r['status'] === 'partial' ? 'badge-part' : 'badge-owe') }}">
                        @if ($r['status'] === 'paid')
                            100% Paid
                        @elseif ($r['status'] === 'partial')
                            {{ rtrim(rtrim(number_format($r['percent'], 1), '0'), '.') }}% Paid
                        @elseif ($r['status'] === 'owing')
                            0% Unpaid
                        @else
                            No Fee
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="center" style="padding: 16pt; color: #64748b;">No students matched the selected fee status filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
