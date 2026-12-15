@extends('admin.layouts.admin')

@section('title', 'Settings')

@section('content')
<div class="mx-auto max-w-2xl space-y-4">
    <div>
        <h1 class="text-lg font-extrabold text-[var(--ss-ink)]">Platform Settings</h1>
        <p class="text-xs text-[var(--ss-body)]">Changes apply instantly across the site (10-min cache at most).</p>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-4">
        @csrf

        <!-- WhatsApp support lines -->
        <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[var(--ss-whatsapp)] text-[var(--ss-on-whatsapp)] text-lg">💬</span>
                <div>
                    <p class="text-sm font-extrabold text-[var(--ss-ink)]">WhatsApp support numbers</p>
                    <p class="text-[11px] text-[var(--ss-body)]">One number per line — every line appears in the floating WhatsApp button and dashboard banner.</p>
                </div>
            </div>
            <textarea name="whatsapp_numbers" rows="4" required
                      class="ss-num mt-3 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">{{ implode("\n", $whatsappNumbers) }}</textarea>
            @if ($errors->has('whatsapp_numbers')) <p class="mt-1 text-xs font-semibold text-[var(--ss-danger-ink)]">{{ $errors->first('whatsapp_numbers') }}</p> @endif
            <p class="mt-2 text-[11px] text-[var(--ss-body)]">Preview: @foreach ($whatsappNumbers as $n)<a href="#" class="ss-num mr-2 font-bold text-[var(--ss-primary-ink)]">{{ $n }}</a>@endforeach</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
                <p class="text-sm font-extrabold text-[var(--ss-ink)]">Primary agent name</p>
                <p class="text-[11px] text-[var(--ss-body)]">Shown on the dashboard banner.</p>
                <input name="whatsapp_agent" value="{{ $whatsappAgent }}" required
                       class="mt-3 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
            </div>

            <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
                <p class="text-sm font-extrabold text-[var(--ss-ink)]">Dashboard WhatsApp banner</p>
                <p class="text-[11px] text-[var(--ss-body)]">Show the “Buy directly on WhatsApp” banner.</p>
                <label class="mt-4 flex min-h-11 cursor-pointer items-center gap-3">
                    <input type="hidden" name="whatsapp_banner" value="0">
                    <input type="checkbox" name="whatsapp_banner" value="1" {{ $whatsappBanner ? 'checked' : '' }} class="h-5 w-5 accent-[var(--ss-primary)]">
                    <span class="text-sm font-bold text-[var(--ss-body)]">{{ $whatsappBanner ? 'Visible' : 'Hidden' }}</span>
                </label>
            </div>
        </div>

        <!-- Global Floating WhatsApp Icon — controls both dashboard + landing -->
        <div class="rounded-3xl border border-[var(--ss-primary)] bg-gradient-to-br from-[var(--ss-primary-soft)] to-[var(--ss-surface)] p-5 shadow-card">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[var(--ss-whatsapp)] text-[var(--ss-on-whatsapp)] shadow">💬</span>
                <div>
                    <p class="text-sm font-extrabold text-[var(--ss-ink)]">Global WhatsApp Floating Icon</p>
                    <p class="text-[11px] text-[var(--ss-muted)]">One toggle controls the green floating button on BOTH landing page and user dashboard. Same numbers, same message.</p>
                </div>
            </div>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-3">
                    <input type="hidden" name="whatsapp_floating" value="0">
                    <input type="checkbox" name="whatsapp_floating" value="1" {{ ($whatsappFloating ?? true) ? 'checked' : '' }} class="h-5 w-5 accent-[var(--ss-whatsapp)]">
                    <span class="text-sm font-bold text-[var(--ss-ink)]">{{ ($whatsappFloating ?? true) ? 'Enabled — shows everywhere' : 'Disabled — hidden everywhere' }}</span>
                </label>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ss-body)]">Default message</p>
                    <input name="whatsapp_floating_message" value="{{ $whatsappFloatingMessage ?? 'Hi! I need help with SwiftSub' }}" placeholder="Hi! I need help"
                           class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface)] px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-[var(--ss-whatsapp)]">
                </div>
            </div>
        </div>

        <!-- WhatsApp channel link (dashboard banner) -->
        <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[var(--ss-whatsapp)] text-[var(--ss-on-whatsapp)] text-lg">📣</span>
                <div>
                    <p class="text-sm font-extrabold text-[var(--ss-ink)]">WhatsApp channel link</p>
                    <p class="text-[11px] text-[var(--ss-body)]">Where the dashboard banner button takes users (channel or chat link).</p>
                </div>
            </div>
            <input name="whatsapp_channel" type="url" value="{{ $whatsappChannel }}"
                   class="mt-3 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
            @if ($errors->has('whatsapp_channel')) <p class="mt-1 text-xs font-semibold text-[var(--ss-danger-ink)]">{{ $errors->first('whatsapp_channel') }}</p> @endif
        </div>

        <!-- Authorized personnel -->
        <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[var(--ss-brand)] text-lg text-[var(--ss-on-brand)]">🛡️</span>
                <div>
                    <p class="text-sm font-extrabold text-[var(--ss-ink)]">Authorized personnel</p>
                    <p class="text-[11px] text-[var(--ss-body)]">Only these emails (with the admin flag) can open <span class="ss-num font-bold">{{ url('/admin') }}</span>. Everyone else sees a 404.</p>
                </div>
            </div>
            <textarea name="admin_emails" rows="3"
                      class="mt-3 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">{{ implode("\n", $adminEmails) }}</textarea>
            <p class="mt-2 text-[11px] text-[var(--ss-warning-ink)]">⚠️ One email per line. You can't remove your own email — attempts are ignored (lockout protection). An empty list lets any admin-flagged user in.</p>
        </div>

        <!-- Manual funding account (shown on Fund Wallet only when fully set) -->
        <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[var(--ss-warning-soft)] text-lg">🏦</span>
                <div>
                    <p class="text-sm font-extrabold text-[var(--ss-ink)]">Manual funding account</p>
                    <p class="text-[11px] text-[var(--ss-body)]">Shown on Fund Wallet for manual transfers. Leave all three empty to hide the section.</p>
                </div>
            </div>
            <div class="mt-3 grid gap-3 sm:grid-cols-3">
                <input name="manual_funding_bank" value="{{ $manualFunding['bank'] ?? '' }}" placeholder="Bank name"
                       class="w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
                <input name="manual_funding_account_number" value="{{ $manualFunding['account_number'] ?? '' }}" placeholder="Account number" inputmode="numeric"
                       class="ss-num w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
                <input name="manual_funding_account_name" value="{{ $manualFunding['account_name'] ?? '' }}" placeholder="Account name"
                       class="w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
            </div>
        </div>

        <button class="w-full rounded-xl bg-[var(--ss-primary)] py-3.5 text-sm font-bold text-[var(--ss-on-primary)] hover:bg-[var(--ss-primary-hover)] text-[var(--ss-on-primary)] min-h-11">Save settings</button>
    </form>
</div>
@endsection
