@extends('layouts.app')

@section('title', 'Saved Beneficiaries')

@section('content')
<div class="mx-auto max-w-2xl space-y-4">
    <a href="{{ route('profile') }}" class="inline-flex min-h-[44px] items-center text-xs font-bold text-[var(--ss-body)] hover:text-[var(--ss-ink)]">← Profile</a>

    <div>
        <h1 class="text-xl font-extrabold text-[var(--ss-ink)]">Saved Beneficiaries</h1>
        <p class="text-xs text-[var(--ss-body)]">Your quick-select numbers (max {{ \App\Models\Beneficiary::MAX_PER_CATEGORY }} per category). Remove any you no longer use.</p>
    </div>

    @if (session('purchase.success'))
        <div class="rounded-[var(--ss-radius-md)] bg-[var(--ss-primary-soft)] px-4 py-3 text-xs font-bold text-[var(--ss-primary-ink)]">{{ session('purchase.success') }}</div>
    @endif

    @forelse (['data' => '📶 Data', 'airtime' => '📱 Airtime', 'electricity' => '⚡ Electricity', 'cable' => '📺 Cable TV'] as $cat => $label)
        @php($rows = $grouped->get($cat, collect()))
        <x-ui.card padding="p-0">
            <x-slot:header>
                <p class="text-sm font-extrabold text-[var(--ss-ink)]">{{ $label }}</p>
                <span class="text-[11px] font-bold text-[var(--ss-muted)]">{{ $rows->count() }}/{{ \App\Models\Beneficiary::MAX_PER_CATEGORY }}</span>
            </x-slot:header>

            @if ($rows->isEmpty())
                <p class="px-5 py-4 text-xs text-[var(--ss-body)]">Nothing saved yet — tick "Save this number" during a purchase.</p>
            @else
                <div class="divide-y divide-[var(--ss-border)]">
                    @foreach ($rows as $b)
                        <div class="flex flex-wrap items-center gap-3 px-5 py-2">
                            <div class="min-w-0 flex-1">
                                <p class="break-words text-xs font-bold text-[var(--ss-ink)]">{{ $b->label }}</p>
                                <p class="ss-num break-all text-[11px] text-[var(--ss-body)]">{{ $b->value }}{{ $b->network_or_provider ? ' · '.\Illuminate\Support\Str::title(str_replace('_', ' ', $b->network_or_provider)) : '' }}</p>
                            </div>
                            <form method="POST" action="{{ route('beneficiaries.delete', $b) }}">
                                @csrf
                                <button class="min-h-[44px] rounded-[var(--ss-radius-sm)] bg-[var(--ss-danger-soft)] px-3 text-[11px] font-bold text-[var(--ss-danger-ink)] hover:bg-[var(--ss-danger)] hover:text-[var(--ss-on-danger)]">Remove</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    @empty
    @endforelse

    <x-ui.card>
        <p class="text-sm font-extrabold text-[var(--ss-ink)]">Add one manually</p>
        <form method="POST" action="{{ route('beneficiaries.store') }}" class="mt-3 grid gap-2 sm:grid-cols-4">
            @csrf
            <x-ui.select name="category" aria-label="Beneficiary category">
                @foreach (\App\Models\Beneficiary::CATEGORIES as $c)
                    <option value="{{ $c }}">{{ ucfirst($c) }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input name="label" label="" placeholder="Label (e.g. Mum)" required maxlength="60" />
            <x-ui.input name="value" label="" placeholder="Number" required inputmode="numeric" class="ss-num" />
            <x-ui.button type="submit" class="w-full self-end">Save</x-ui.button>
            @error('value') <p class="text-[11px] font-semibold text-[var(--ss-danger-ink)] sm:col-span-4">{{ $message }}</p> @enderror
        </form>
    </x-ui.card>
</div>
@endsection
