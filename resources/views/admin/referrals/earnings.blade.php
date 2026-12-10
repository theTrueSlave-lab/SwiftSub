@extends('admin.layouts.admin')

@section('title', 'Referral Earnings')

@section('content')
<div class="space-y-4">
    <h1 class="text-lg font-extrabold">Referral Earnings</h1>
    
    <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="ss-scroll overflow-x-auto">
            <table class="w-full text-left text-xs">
            <thead>
                <tr class="border-b text-[10px] uppercase text-slate-400">
                    <th class="pb-2">Referrer</th>
                    <th class="pb-2">Referred</th>
                    <th class="pb-2">Type</th>
                    <th class="pb-2">Amount</th>
                    <th class="pb-2">Reference</th>
                    <th class="pb-2">Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach($earnings as $earn)
                <tr class="border-b border-slate-50 dark:border-slate-800">
                    <td class="py-3 font-bold">{{ $earn->user->name ?? 'N/A' }}</td>
                    <td class="py-3">{{ $earn->referred->name ?? 'User #'.$earn->referred_id }}</td>
                    <td class="py-3"><span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $earn->type === 'signup_bonus' ? 'bg-green-100 text-green-600' : 'bg-blue-100 text-blue-600' }}">{{ $earn->type }}</span></td>
                    <td class="py-3 font-bold text-green-600">₦{{ number_format($earn->amount, 2) }}</td>
                    <td class="py-3 font-mono text-[10px]">{{ $earn->reference }}</td>
                    <td class="py-3">{{ $earn->created_at->format('M d, Y H:i') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        <div class="mt-4">{{ $earnings->links() }}</div>
    </div>
</div>
@endsection
