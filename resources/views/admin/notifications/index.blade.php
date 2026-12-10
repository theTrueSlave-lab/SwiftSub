@extends('admin.layouts.admin')

@section('title', 'Notifications')

@section('content')
<div x-data="{ open: false }">
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-slate-800 dark:text-white">In-App Notifications</h1>
            <p class="text-xs text-body">Broadcast alerts to all users, a tier, or one user. Shown in the bell dropdown &amp; notifications page.</p>
        </div>
        <button @click="open = !open" class="rounded-xl bg-accent-500 px-4 py-2.5 text-xs font-bold text-white hover:bg-accent-600">
            <span x-text="open ? 'X Close' : '+ New notification'">+ New notification</span>
        </button>
    </div>

    @if (session('admin.success'))
        <div class="rounded-2xl bg-accent-50 px-4 py-3 text-xs font-semibold text-accent-700 dark:bg-accent-500/10 dark:text-accent-300">{{ session('admin.success') }}</div>
    @endif
    @if (session('admin.error'))
        <div class="rounded-2xl bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">{{ session('admin.error') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-2xl bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-500 dark:bg-rose-500/10 dark:text-rose-300">{{ $errors->first() }}</div>
    @endif

    {{-- ── Create form ── --}}
    <div x-show="open" x-transition class="rounded-3xl border-2 border-brand-200 bg-white p-5 shadow-card dark:border-slate-700 dark:bg-slate-900">
        <p class="text-sm font-extrabold text-slate-800 dark:text-white">Broadcast a notification</p>
        <form method="POST" action="{{ route('admin.notifications.store') }}" class="mt-4 grid gap-3 md:grid-cols-2" x-data="{ audience: '{{ old('audience', 'all') }}' }">
            @csrf
            <div class="md:col-span-2">
                <label class="text-xs font-bold uppercase text-body">Title *</label>
                <input name="title" required maxlength="120" value="{{ old('title') }}" placeholder="e.g. Maintenance tonight 12am - 1am"
                       class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
            </div>
            <div class="md:col-span-2">
                <label class="text-xs font-bold uppercase text-body">Body *</label>
                <textarea name="body" required maxlength="1000" rows="3" placeholder="What should users know?"
                          class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">{{ old('body') }}</textarea>
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-body">Type *</label>
                <select name="type" class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                    @foreach ($types as $t)
                        <option value="{{ $t }}" @selected(old('type', 'info') === $t)>{{ strtoupper($t) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-body">Audience *</label>
                <select name="audience" x-model="audience" class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                    @foreach ($audiences as $a)
                        <option value="{{ $a }}" @selected(old('audience', 'all') === $a)>{{ strtoupper(str_replace('_', ' ', $a)) }}</option>
                    @endforeach
                </select>
            </div>
            <div x-show="audience === 'specific_user'">
                <label class="text-xs font-bold uppercase text-body">Target user ID *</label>
                <input name="target_user_id" type="number" min="1" value="{{ old('target_user_id') }}" placeholder="e.g. 12"
                       class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-body">Starts at (blank = now)</label>
                <input name="starts_at" type="datetime-local" value="{{ old('starts_at') }}"
                       class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-body">Expires at (blank = never)</label>
                <input name="expires_at" type="datetime-local" value="{{ old('expires_at') }}"
                       class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
            </div>
            <div class="md:col-span-2 rounded-xl bg-amber-50 border border-amber-200 p-3 dark:bg-amber-500/10 dark:border-amber-500/20">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="send_email" value="1" class="rounded border-slate-300 text-brand-800 focus:ring-brand-800">
                    <span class="text-xs font-bold text-amber-800 dark:text-amber-200">📧 Also send as email to users</span>
                </label>
                <p class="mt-1 text-xs text-amber-700 dark:text-amber-300/80">If checked, this notification will be emailed to all users in the selected audience (ALL, Tier, or specific user). Emails are queued and sent in background.</p>
            </div>
            <div class="flex items-end">
                <button class="w-full rounded-xl bg-brand-800 px-4 py-2.5 text-xs font-extrabold text-white hover:bg-brand-900">Publish notification</button>
            </div>
        </form>
    </div>

    {{-- ── List ── --}}
    <div class="space-y-3">
        @forelse ($notifications as $n)
            <div class="rounded-3xl border border-slate-200/70 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900" x-data="{ edit: false }">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-2 py-0.5 text-xs font-extrabold
                                {{ $n->type === 'urgent' ? 'bg-rose-100 text-rose-600' : ($n->type === 'warning' ? 'bg-amber-100 text-amber-700' : ($n->type === 'success' ? 'bg-accent-50 text-accent-700' : 'bg-sky-100 text-sky-700')) }} dark:bg-rose-500/15 dark:text-rose-300 dark:text-amber-300 dark:text-accent-300 dark:text-sky-300">{{ strtoupper($n->type) }}</span>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-extrabold text-slate-600 dark:bg-slate-800">{{ strtoupper(str_replace('_', ' ', $n->audience)) }}@if($n->audience === 'specific_user') #{{ $n->target_user_id }}@endif</span>
                            <span class="rounded-full px-2 py-0.5 text-xs font-extrabold {{ $n->is_active ? 'bg-accent-50 text-accent-700' : 'bg-slate-100 text-slate-500 dark:bg-slate-800' }} dark:text-accent-300">{{ $n->is_active ? 'ACTIVE' : 'PAUSED' }}</span>
                            @if ($n->expires_at && $n->expires_at->isPast())
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-extrabold text-body dark:bg-slate-800">EXPIRED</span>
                            @endif
                            <span class="text-xs text-body">{{ $n->reads_count }} read(s)</span>
                        </div>
                        <p class="mt-2 text-sm font-extrabold text-slate-800 dark:text-white">#{{ $n->id }} {{ $n->title }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $n->body }}</p>
                        <p class="mt-2 text-xs text-body">
                            {{ $n->starts_at->format('d M Y h:i a') }} → {{ $n->expires_at ? $n->expires_at->format('d M Y h:i a') : 'no expiry' }}
                            · by {{ $n->creator?->name ?? 'system' }} · {{ $n->created_at->diffForHumans() }}
                        </p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('admin.notifications.toggle', $n) }}">
                            @csrf
                            <button class="rounded-xl px-3 py-2 text-[11px] font-extrabold {{ $n->is_active ? 'bg-amber-100 text-amber-700 hover:bg-amber-200' : 'bg-accent-50 text-accent-700 hover:bg-accent-100' }} dark:bg-amber-500/15 dark:text-amber-300 dark:text-accent-300">{{ $n->is_active ? 'Deactivate' : 'Activate' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.notifications.email', $n) }}" onsubmit="return confirm('Email this notification to {{ $n->audience === 'all' ? 'ALL users' : strtoupper($n->audience) }}? This will queue emails.')">
                            @csrf
                            <button class="rounded-xl bg-sky-100 px-3 py-2 text-[11px] font-extrabold text-sky-700 hover:bg-sky-200 dark:bg-sky-500/10 dark:text-sky-300">📧 Email</button>
                        </form>
                        <button @click="edit = !edit" class="rounded-xl bg-slate-100 px-3 py-2 text-[11px] font-extrabold text-slate-600 hover:bg-slate-200 dark:bg-slate-800">Edit</button>
                        <form method="POST" action="{{ route('admin.notifications.delete', $n) }}" onsubmit="return confirm('Delete notification #{{ $n->id }}?')">
                            @csrf
                            <button class="rounded-xl bg-rose-50 px-3 py-2 text-[11px] font-extrabold text-rose-600 hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">Delete</button>
                        </form>
                    </div>
                </div>

                {{-- Inline edit --}}
                <div x-show="edit" x-transition class="mt-4 border-t border-slate-100 pt-4 dark:border-slate-800">
                    <form method="POST" action="{{ route('admin.notifications.update', $n) }}" class="grid gap-3 md:grid-cols-2" x-data="{ audience: '{{ $n->audience }}' }">
                        @csrf
                        <div class="md:col-span-2">
                            <label class="text-xs font-bold uppercase text-body">Title *</label>
                            <input name="title" required maxlength="120" value="{{ $n->title }}"
                                   class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                        </div>
                        <div class="md:col-span-2">
                            <label class="text-xs font-bold uppercase text-body">Body *</label>
                            <textarea name="body" required maxlength="1000" rows="3"
                                      class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">{{ $n->body }}</textarea>
                        </div>
                        <div>
                            <label class="text-xs font-bold uppercase text-body">Type *</label>
                            <select name="type" class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                                @foreach ($types as $t)
                                    <option value="{{ $t }}" @selected($n->type === $t)>{{ strtoupper($t) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-bold uppercase text-body">Audience *</label>
                            <select name="audience" x-model="audience" class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                                @foreach ($audiences as $a)
                                    <option value="{{ $a }}" @selected($n->audience === $a)>{{ strtoupper(str_replace('_', ' ', $a)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div x-show="audience === 'specific_user'">
                            <label class="text-xs font-bold uppercase text-body">Target user ID *</label>
                            <input name="target_user_id" type="number" min="1" value="{{ $n->target_user_id }}"
                                   class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="text-xs font-bold uppercase text-body">Starts at</label>
                            <input name="starts_at" type="datetime-local" value="{{ $n->starts_at->format('Y-m-d\TH:i') }}"
                                   class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="text-xs font-bold uppercase text-body">Expires at (blank = never)</label>
                            <input name="expires_at" type="datetime-local" value="{{ $n->expires_at?->format('Y-m-d\TH:i') }}"
                                   class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                        </div>
                        <div class="flex items-end">
                            <button class="w-full rounded-xl bg-brand-800 px-4 py-2.5 text-xs font-extrabold text-white hover:bg-brand-900">Save changes</button>
                        </div>
                    </form>
                </div>
            </div>
        @empty
            <div class="rounded-3xl border border-slate-200/70 bg-white p-10 text-center text-sm text-body shadow-card dark:border-slate-800 dark:bg-slate-900">
                No notifications yet — publish the first one with “+ New notification”.
            </div>
        @endforelse
    </div>

    {{ $notifications->links() }}
</div>
</div>
@endsection
