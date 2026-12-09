<x-mail::message>
# SwiftSub Finance Daily Summary — {{ $summary['from']->format('Y-m-d') }}

**Period:** {{ $summary['from']->format('Y-m-d H:i') }} to {{ $summary['to']->format('Y-m-d H:i') }}

| Metric | Amount |
|--------|--------|
| **Revenue** | ₦{{ number_format($summary['revenue'],2) }} |
| **Vendor Cost** | ₦{{ number_format($summary['vendor_cost'],2) }} |
| **Gross Profit** | ₦{{ number_format($summary['gross_profit'],2) }} |
| **Expenses** | ₦{{ number_format($summary['expenses'],2) }} |
| **Net Profit** | ₦{{ number_format($summary['net_profit'],2) }} |
| **Funding** | ₦{{ number_format($summary['funding'],2) }} |
| **Gateway Fees** | ₦{{ number_format($summary['gateway_fees'],2) }} |

@if(!empty($alerts))
## ⚠️ Alerts
@foreach($alerts as $alert)
- **{{ $alert['type'] }}:** {{ $alert['message'] }} — ₦{{ number_format($alert['amount'] ?? 0,2) }}
@endforeach
@endif

### What to check today:
- Wallet liabilities vs gateway balance
- Vendor low balances
- Open reconciliation issues

Thanks,<br>
{{ config('app.name') }} Finance System
</x-mail::message>
