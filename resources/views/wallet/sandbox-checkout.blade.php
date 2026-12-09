@extends('layouts.app')

@section('title', 'Card Checkout')

@section('content')
<div class="mx-auto max-w-md">
    <div class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="bg-gradient-to-r from-brand-800 to-brand-950 px-6 py-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-200">PaymentPoint · Sandbox Checkout</p>
            <p class="ss-num mt-1 text-3xl font-extrabold text-white">₦{{ number_format((float) $deposit->expected_amount, 2) }}</p>
        </div>

        <div class="p-6">
            <p class="text-sm font-bold text-slate-800 dark:text-white">Simulated card charge</p>
            <p class="mt-1 text-xs leading-relaxed text-slate-400">
                In production this screen lives on PaymentPoint's hosted checkout. In sandbox mode, settle the deposit by
                replaying the gateway webhook with this reference:
            </p>

            <div class="ss-num mt-4 rounded-xl bg-slate-100 px-4 py-3 text-center text-sm font-extrabold tracking-wide text-brand-800 dark:bg-slate-800 dark:text-brand-300">
                {{ $deposit->reference }}
            </div>

            <div class="mt-5 rounded-2xl bg-slate-900 p-4 text-[11px] leading-relaxed text-slate-300">
                <span class="font-bold text-accent-400">php artisan paymentpoint:simulate-deposit {{ auth()->user()->email }} {{ (float) $deposit->expected_amount }} --reference={{ $deposit->reference }}</span>
            </div>

            <a href="{{ route('dashboard') }}"
               class="mt-5 block w-full rounded-xl border border-slate-200 py-3 text-center text-sm font-bold text-slate-500 hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">
                ← Back to dashboard
            </a>
        </div>
    </div>
</div>
@endsection
