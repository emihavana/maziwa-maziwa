<div style="font-family:Arial,sans-serif;font-size:14px;color:#222">
    <h2 style="color:#1F6F4A">SMS report: {{ $date }}</h2>

    <p>
        Collections texted: <b>{{ $total }}</b><br>
        Sent: <b style="color:#1F6F4A">{{ $sent }}</b> &nbsp;
        Failed: <b style="color:#B91C1C">{{ $failed }}</b> &nbsp;
        Skipped: <b style="color:#B45309">{{ $skipped }}</b><br>
        SMS parts billed: {{ $parts }} (about KES {{ number_format($cost, 2) }})<br>
        Still waiting in queue: {{ $waiting }} &nbsp; Jobs that gave up today: {{ $deadJobs }}
    </p>

    <h3>By route</h3>
    <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse">
        <tr style="background:#1F6F4A;color:#fff">
            <th align="left">Route</th>
            <th>Total</th>
            <th>Sent</th>
            <th>Failed</th>
            <th>Skipped</th>
        </tr>
        @forelse($byRoute as $route => $r)
        <tr>
            <td>{{ $route }}</td>
            <td align="center">{{ $r['total'] }}</td>
            <td align="center">{{ $r['sent'] }}</td>
            <td align="center">{{ $r['failed'] }}</td>
            <td align="center">{{ $r['skipped'] }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="5">No SMS activity today.</td>
        </tr>
        @endforelse
    </table>

    @if($failedRows->count())
    <h3 style="color:#B91C1C">Failed ({{ $failedRows->count() }})</h3>
    <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse">
        <tr>
            <th align="left">Farmer</th>
            <th align="left">Route</th>
            <th align="left">Phone</th>
            <th>Tries</th>
            <th align="left">Reason</th>
        </tr>
        @foreach($failedRows as $f)
        <tr>
            <td>{{ $f['farmer'] }} ({{ $f['farmer_id'] }})</td>
            <td>{{ $f['route'] }}</td>
            <td>{{ $f['phone'] }}</td>
            <td align="center">{{ $f['tries'] }}</td>
            <td>{{ $f['reason'] }}</td>
        </tr>
        @endforeach
    </table>
    @endif

    @if($skippedRows->count())
    <h3 style="color:#B45309">Skipped, fix the farmer record ({{ $skippedRows->count() }})</h3>
    <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse">
        <tr>
            <th align="left">Farmer</th>
            <th align="left">Route</th>
            <th align="left">Reason</th>
        </tr>
        @foreach($skippedRows as $s)
        <tr>
            <td>{{ $s['farmer'] }} ({{ $s['farmer_id'] }})</td>
            <td>{{ $s['route'] }}</td>
            <td>{{ $s['reason'] }}</td>
        </tr>
        @endforeach
    </table>
    @endif

    @if(! $failedRows->count() && ! $skippedRows->count() && $total > 0)
    <p style="color:#1F6F4A"><b>Every collection today was texted.</b></p>
    @endif
</div>