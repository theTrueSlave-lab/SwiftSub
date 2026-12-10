@extends('layouts.app')

@section('title', 'Saved Beneficiaries')

@section('content')
<div class="mx-auto max-w-2xl space-y-4">
    <a href="{{ route('profile') }}" class="text-xs font-bold text-[var(--color-body)] hover:text-brand-700 dark:hover:text-white">← Profile</a>

    <div>
        <h1 class="text-xl font-extrabold text-slate-800 dark:text-white">Saved Beneficiaries</h1>
        <p class="text-xs text-[var(--color-body)]">Your quick-select numbers (max {{ \App\Models\Beneficiary::MAX_PER_CATEGORY }} per category). Remove any you no longer use.</p>
    </div>

    @if (session('purchase.success'))
        <div class="rounded-2xl bg-accent-50 px-4 py-3 text-xs font-bold text-accent-600 dark:bg-accent-500/10 dark:text-accent-300">{{ session('purchase.success') }}</div>
    @endif

    @forelse (['data' => '📶 Data', 'airtime' => '📱 Airtime', 'electricity' => '⚡ Electricity', 'cable' => '📺 Cable TV'] as $cat => $label)
        @php($rows = $grouped->get($cat, collect()))
        <div class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">{{ $label }}</p>
                <span class="text-[11px] font-bold text-[var(--color-body)]">{{ $rows->count() }}/{{ \App\Models\Beneficiary::MAX_PER_CATEGORY }}</span>
            </div>
            @if ($rows->isEmpty())
                <p class="px-5 py-4 text-xs text-[var(--color-body)]">Nothing saved yet — tick "Save this number" during a purchase.</p>
            @else
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($rows as $b)
                        <div class="flex items-center gap-3 px-5 py-3">
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-bold text-slate-700 dark:text-slate-200">{{ $b->label }}</p>
                                <p class="ss-num text-[11px] text-[var(--color-body)]">{{ $b->value }}{{ $b->network_or_provider ? ' · '.\Illuminate\Support\Str::title(str_replace('_', ' ', $b->network_or_provider)) : '' }}</p>
                            </div>
                            <form method="POST" action="{{ route('beneficiaries.delete', $b) }}">
                                @csrf
                                <button class="rounded-lg bg-rose-50 px-3 py-1.5 text-[11px] font-bold text-rose-500 hover:bg-rose-100 dark:bg-rose-500/15 dark:text-rose-300">Remove</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @empty
    @endforelse

    <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <p class="text-sm font-extrabold text-slate-800 dark:text-white">Add one manually</p>
        <form method="POST" action="{{ route('beneficiaries.store') }}" class="mt-3 grid gap-2 sm:grid-cols-4">
            @csrf
            <select name="category" class="rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold outline-none dark:bg-slate-800">
                @foreach (\App\Models\Beneficiary::CATEGORIES as $c)
                    <option value="{{ $c }}">{{ ucfirst($c) }}</option>
                @endforeach
            </select>
            <input name="label" required maxlength="60" placeholder="Label (e.g. Mum)"
                   class="rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none dark:bg-slate-800">
            <input name="value" required inputmode="numeric" placeholder="Number"
                   class="ss-num rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none dark:bg-slate-800">
            <button class="rounded-xl bg-accent-500 text-xs font-bold text-white hover:bg-accent-600">Save</button>
            @error('value') <p class="text-[11px] font-semibold text-rose-500 sm:col-span-4 dark:text-rose-300">{{ $message }}</p> @enderror
        </form>
    </div>
</div>
@endsection
