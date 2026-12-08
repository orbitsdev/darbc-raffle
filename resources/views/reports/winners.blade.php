<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Winners Report - {{ $event->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #111; margin: 0; padding: 24px 32px; font-size: 13px; }
        .toolbar { position: sticky; top: 0; background: #fff; padding: 8px 0 14px; display: flex; gap: 8px; }
        .toolbar button, .toolbar a { background: #29007B; color: #fff; border: 0; border-radius: 6px; padding: 8px 16px; font-size: 14px; cursor: pointer; text-decoration: none; }
        .toolbar a { background: #555; }
        h1 { margin: 0; font-size: 22px; text-transform: uppercase; letter-spacing: 1px; }
        .sub { color: #444; margin-top: 2px; }
        h2 { font-size: 16px; margin: 26px 0 6px; padding: 6px 10px; background: #29007B; color: #fff; border-radius: 4px; }
        h2 small { font-weight: normal; opacity: 0.85; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 6px 8px; text-align: left; vertical-align: middle; }
        th { background: #eee; font-size: 12px; text-transform: uppercase; }
        td.num, th.num { text-align: center; width: 70px; }
        td.sign { width: 200px; }
        .summary td.num { font-weight: bold; }
        .muted { color: #777; font-style: italic; }
        .footer { margin-top: 30px; display: flex; justify-content: space-between; gap: 40px; }
        .footer div { flex: 1; text-align: center; padding-top: 40px; border-top: 1px solid #000; }
        @media print {
            .toolbar { display: none; }
            body { padding: 0; }
            h2 { break-after: avoid; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            tr { break-inside: avoid; }
            .prize-section { break-inside: auto; }
            @page { size: A4; margin: 12mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button onclick="window.print()">Print / Save as PDF</button>
        <a href="{{ route('reports.winners.excel', $event) }}" style="background:#1d6f42">Download Excel</a>
        <a href="{{ url('/admin') }}">Back to Dashboard</a>
    </div>

    <h1>{{ $event->name }} - Raffle Winners</h1>
    <div class="sub">Generated {{ $generatedAt->format('F j, Y g:i A') }} · {{ $valid->flatten()->count() }} winners · one prize per member</div>

    <h2>Summary</h2>
    <table class="summary">
        <thead><tr><th>Prize</th><th class="num">Total</th><th class="num">Drawn</th><th class="num">Left</th></tr></thead>
        <tbody>
            @foreach ($summary as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td class="num">{{ $row['drawn'] + $row['left'] }}</td>
                    <td class="num">{{ $row['drawn'] }}</td>
                    <td class="num">{{ $row['left'] }}</td>
                </tr>
            @endforeach
            <tr>
                <td><strong>Total</strong></td>
                <td class="num">{{ $summary->sum('drawn') + $summary->sum('left') }}</td>
                <td class="num">{{ $summary->sum('drawn') }}</td>
                <td class="num">{{ $summary->sum('left') }}</td>
            </tr>
        </tbody>
    </table>

    @foreach ($prizes as $prize)
        @php $list = $valid->get($prize->id, collect()); @endphp
        <div class="prize-section">
            <h2>{{ $prize->name }} <small>({{ $list->count() }} of {{ $list->count() + $prize->quantity }} drawn)</small></h2>
            @if ($list->isEmpty())
                <div class="muted">No winners drawn yet.</div>
            @else
                <table>
                    <thead><tr><th class="num">No.</th><th>DARBC ID</th><th>Name</th><th>Drawn at</th><th>Signature</th></tr></thead>
                    <tbody>
                        @foreach ($list as $i => $w)
                            <tr>
                                <td class="num">{{ $loop->iteration }}</td>
                                <td>{{ $w->member?->darbc_id }}</td>
                                <td>{{ $w->member?->full_name }}</td>
                                <td>{{ $w->created_at?->timezone('Asia/Manila')->format('M j, g:i A') }}</td>
                                <td class="sign"></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endforeach

    @if ($absent->isNotEmpty())
        <h2>Absent winners (prize returned to the draw)</h2>
        <table>
            <thead><tr><th class="num">No.</th><th>DARBC ID</th><th>Name</th><th>Prize</th><th>Drawn at</th><th>Marked absent</th></tr></thead>
            <tbody>
                @foreach ($absent as $w)
                    <tr>
                        <td class="num">{{ $loop->iteration }}</td>
                        <td>{{ $w->member?->darbc_id }}</td>
                        <td>{{ $w->member?->full_name }}</td>
                        <td>{{ $w->prize?->name }}</td>
                        <td>{{ $w->created_at?->timezone('Asia/Manila')->format('M j, g:i A') }}</td>
                        <td>{{ $w->forfeited_at?->timezone('Asia/Manila')->format('M j, g:i A') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        <div>Prepared by</div>
        <div>Checked by</div>
        <div>Approved by</div>
    </div>
    @if (request()->boolean('print'))
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
    @endif
</body>
</html>
