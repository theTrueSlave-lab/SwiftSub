@extends('admin.layouts.admin')

@section('title', 'Settings')

@section('content')
<div class="mx-auto max-w-2xl space-y-4">
    <div>
        <h1 class="text-lg font-extrabold text-slate-800 dark:text-white">Platform Settings</h1>
        <p class="text-xs text-slate-400">Changes apply instantly across the site (10-min cache at most).</p>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-4">
        @csrf

        <!-- WhatsApp support lines -->
        <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[#25D366]/15 text-lg">💬</span>
                <div>
                    <p class="text-sm font-extrabold text-slate-800 dark:text-white">WhatsApp support numbers</p>
                    <p class="text-[11px] text-slate-400">One number per line — every line appears in the floating WhatsApp button and dashboard banner.</p>
                </div>
            </div>
            <textarea name="whatsapp_numbers" rows="4" required
                      class="ss-num mt-3 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">{{ implode("\n", $whatsappNumbers) }}</textarea>
            @if ($errors->has('whatsapp_numbers')) <p class="mt-1 text-xs font-semibold text-rose-500">{{ $errors->first('whatsapp_numbers') }}</p> @endif
            <p class="mt-2 text-[11px] text-slate-400">Preview: @foreach ($whatsappNumbers as $n)<a href="#" class="ss-num mr-2 font-bold text-[#128c7b]">{{ $n }}</a>@endforeach</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">Primary agent name</p>
                <p class="text-[11px] text-slate-400">Shown on the dashboard banner.</p>
                <input name="whatsapp_agent" value="{{ $whatsappAgent }}" required
                       class="mt-3 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
            </div>

            <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">Dashboard WhatsApp banner</p>
                <p class="text-[11px] text-slate-400">Show the “Buy directly on WhatsApp” banner.</p>
                <label class="mt-4 flex cursor-pointer items-center gap-3">
                    <input type="hidden" name="whatsapp_banner" value="0">
                    <input type="checkbox" name="whatsapp_banner" value="1" {{ $whatsappBanner ? 'checked' : '' }} class="h-5 w-5 accent-[#1fa55a]">
                    <span class="text-sm font-bold text-slate-600 dark:text-slate-300">{{ $whatsappBanner ? 'Visible' : 'Hidden' }}</span>
                </label>
            </div>
        </div>

        <!-- Global Floating WhatsApp Icon — controls both dashboard + landing -->
        <div class="rounded-3xl border border-emerald-200/70 bg-gradient-to-br from-emerald-50 to-white p-5 shadow-card dark:border-emerald-800/30 dark:from-emerald-950/20 dark:to-slate-900">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[#25D366] text-white shadow">💬</span>
                <div>
                    <p class="text-sm font-extrabold text-slate-800 dark:text-white">Global WhatsApp Floating Icon</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">One toggle controls the green floating button on BOTH landing page and user dashboard. Same numbers, same message.</p>
                </div>
            </div>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <label class="flex cursor-pointer items-center gap-3 rounded-xl bg-white p-3 border border-slate-100 dark:bg-slate-800 dark:border-slate-700">
                    <input type="hidden" name="whatsapp_floating" value="0">
                    <input type="checkbox" name="whatsapp_floating" value="1" {{ ($whatsappFloating ?? true) ? 'checked' : '' }} class="h-5 w-5 accent-[#25D366]">
                    <span class="text-sm font-bold text-slate-700 dark:text-slate-200">{{ ($whatsappFloating ?? true) ? 'Enabled — shows everywhere' : 'Disabled — hidden everywhere' }}</span>
                </label>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Default message</p>
                    <input name="whatsapp_floating_message" value="{{ $whatsappFloatingMessage ?? 'Hi! I need help with SwiftSub' }}" placeholder="Hi! I need help"
                           class="mt-1 w-full rounded-xl border-0 bg-white px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-[#25D366] dark:bg-slate-800">
                </div>
            </div>
        </div>

        <!-- WhatsApp channel link (dashboard banner) -->
        <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[#25D366]/15 text-lg">📣</span>
                <div>
                    <p class="text-sm font-extrabold text-slate-800 dark:text-white">WhatsApp channel link</p>
                    <p class="text-[11px] text-slate-400">Where the dashboard banner button takes users (channel or chat link).</p>
                </div>
            </div>
            <input name="whatsapp_channel" type="url" value="{{ $whatsappChannel }}"
                   class="mt-3 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
            @if ($errors->has('whatsapp_channel')) <p class="mt-1 text-xs font-semibold text-rose-500">{{ $errors->first('whatsapp_channel') }}</p> @endif
        </div>

        <!-- Authorized personnel -->
        <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-brand-800 text-lg">🛡️</span>
                <div>
                    <p class="text-sm font-extrabold text-slate-800 dark:text-white">Authorized personnel</p>
                    <p class="text-[11px] text-slate-400">Only these emails (with the admin flag) can open <span class="ss-num font-bold">{{ url('/admin') }}</span>. Everyone else sees a 404.</p>
                </div>
            </div>
            <textarea name="admin_emails" rows="3"
                      class="mt-3 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">{{ implode("\n", $adminEmails) }}</textarea>
            <p class="mt-2 text-[11px] text-amber-500">⚠️ One email per line. You can't remove your own email — attempts are ignored (lockout protection). An empty list lets any admin-flagged user in.</p>
        </div>

        <!-- Manual funding account (shown on Fund Wallet only when fully set) -->
        <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-amber-100 text-lg dark:bg-amber-500/15">🏦</span>
                <div>
                    <p class="text-sm font-extrabold text-slate-800 dark:text-white">Manual funding account</p>
                    <p class="text-[11px] text-slate-400">Shown on Fund Wallet for manual transfers. Leave all three empty to hide the section.</p>
                </div>
            </div>
            <div class="mt-3 grid gap-3 sm:grid-cols-3">
                <input name="manual_funding_bank" value="{{ $manualFunding['bank'] ?? '' }}" placeholder="Bank name"
                       class="w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
                <input name="manual_funding_account_number" value="{{ $manualFunding['account_number'] ?? '' }}" placeholder="Account number" inputmode="numeric"
                       class="ss-num w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
                <input name="manual_funding_account_name" value="{{ $manualFunding['account_name'] ?? '' }}" placeholder="Account name"
                       class="w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
            </div>
        </div>

        <button class="w-full rounded-xl bg-accent-500 py-3.5 text-sm font-bold text-white hover:bg-accent-600">Save settings</button>
    </form>
</div>
@endsection
