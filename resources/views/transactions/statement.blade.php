<?php $c = config('design'); ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>SwiftSub Statement</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; color: {{ $c['ink'] }}; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: {{ $c['ink'] }}; color: {{ $c['surface'] }}; padding: 6px; text-align: left; font-size: 11px; text-transform: uppercase; }
        td { padding: 6px; border-bottom: 1px solid {{ $c['border'] }}; }
        .header { text-align: center; margin-bottom: 20px; }
        .summary { margin-top: 15px; padding: 10px; background: {{ $c['canvas'] }}; border-radius: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>SwiftSub — Transaction Statement</h2>
        <p>{{ $user->name }} ({{ $user->email }})</p>
        <p>Period: {{ $from ?? 'Beginning' }} to {{ $to ?? now()->format('Y-m-d') }} — Generated {{ now()->format('Y-m-d H:i:s') }}</p>
    </div>

    <div class="summary">
        <p>Total Transactions: {{ $transactions->count() }} | Successful: {{ $transactions->where('status','successful')->count() }} | Funding: ₦{{ number_format($transactions->where('service_type','deposit')->where('status','successful')->sum('amount'),2) }} | Spent: ₦{{ number_format($transactions->where('service_type','!=','deposit')->where('status','successful')->sum('total_debited'),2) }}</p>
    </div>

    <table>
        <thead>
            <tr><th>Ref</th><th>Date</th><th>Service</th><th>Amount</th><th>Status</th></tr>
        </thead>
        <tbody>
            @php
                $statusLabels = ['pending' => 'Pending', 'processing' => 'Processing', 'successful' => 'Successful', 'failed' => 'Failed', 'refunded' => 'Refunded'];
            @endphp
            @foreach($transactions as $tx)
                <tr>
                    <td>{{ $tx->reference }}</td>
                    <td>{{ $tx->created_at->format('Y-m-d H:i') }}</td>
                    <td>{{ $tx->service_type }}</td>
                    <td><x-ui.money :amount="$tx->service_type==='deposit' ? $tx->amount : $tx->total_debited" /></td>
                    <td>{{ $statusLabels[$tx->status] ?? ucfirst((string) $tx->status) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p style="margin-top:20px; text-align:center; font-size:11px; color:{{ $c['muted'] }};">SwiftSub — This is a computer generated statement</p>
</body>
</html>
