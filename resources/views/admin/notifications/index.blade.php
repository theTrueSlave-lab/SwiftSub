@extends('admin.layouts.admin')

@section('title', 'Notifications')

@section('content')
<div x-data="{ open: false }">
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-[var(--ss-ink)]">In-App Notifications</h1>
            <p class="text-xs text-[var(--ss-body)]">Broadcast alerts to all users, a tier, or one user. Shown in the bell dropdown &amp; notifications page.</p>
        </div>
        <button @click="open = !open" class="min-h-11 rounded-xl bg-[var(--ss-primary)] px-4 py-2.5 text-xs font-bold text-[var(--ss-on-primary)] hover:bg-[var(--ss-primary-hover)]">
            <span x-text="open ? 'X Close' : '+ New notification'">+ New notification</span>
        </button>
    </div>

    @if (session('admin.success'))
        <div class="rounded-2xl bg-[var(--ss-primary-soft)] px-4 py-3 text-xs font-semibold text-[var(--ss-primary-ink)]">{{ session('admin.success') }}</div>
    @endif
    @if (session('admin.error'))
        <div class="rounded-2xl bg-[var(--ss-danger-soft)] px-4 py-3 text-xs font-semibold text-[var(--ss-danger-ink)]">{{ session('admin.error') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-2xl bg-[var(--ss-danger-soft)] px-4 py-3 text-xs font-semibold text-[var(--ss-danger-ink)]">{{ $errors->first() }}</div>
    @endif

    {{-- ── Create form ── --}}
    <div x-show="open" x-transition class="rounded-3xl border-2 border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
        <p class="text-sm font-extrabold text-[var(--ss-ink)]">Broadcast a notification</p>
        <form method="POST" action="{{ route('admin.notifications.store') }}" class="mt-4 grid gap-3 md:grid-cols-2" x-data="{ audience: '{{ old('audience', 'all') }}' }">
            @csrf
            <div class="md:col-span-2">
                <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Title *</label>
                <input name="title" required maxlength="120" value="{{ old('title') }}" placeholder="e.g. Maintenance tonight 12am - 1am"
                       class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">
            </div>
            <div class="md:col-span-2">
                <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Body *</label>
                <textarea name="body" required maxlength="1000" rows="3" placeholder="What should users know?"
                          class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">{{ old('body') }}</textarea>
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Type *</label>
                <select name="type" class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">
                    @foreach ($types as $t)
                        <option value="{{ $t }}" @selected(old('type', 'info') === $t)>{{ strtoupper($t) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Audience *</label>
                <select name="audience" x-model="audience" class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">
                    @foreach ($audiences as $a)
                        <option value="{{ $a }}" @selected(old('audience', 'all') === $a)>{{ strtoupper(str_replace('_', ' ', $a)) }}</option>
                    @endforeach
                </select>
            </div>
            <div x-show="audience === 'specific_user'">
                <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Target user ID *</label>
                <input name="target_user_id" type="number" min="1" value="{{ old('target_user_id') }}" placeholder="e.g. 12"
                       class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Starts at (blank = now)</label>
                <input name="starts_at" type="datetime-local" value="{{ old('starts_at') }}"
                       class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Expires at (blank = never)</label>
                <input name="expires_at" type="datetime-local" value="{{ old('expires_at') }}"
                       class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">
            </div>
            <div class="md:col-span-2 rounded-xl bg-[var(--ss-warning-soft)] border border-[var(--ss-warning)] p-3">
                <label class="flex min-h-11 cursor-pointer items-center gap-2">
                    <input type="checkbox" name="send_email" value="1" class="rounded border-[var(--ss-border-strong)] text-[var(--ss-primary-ink)] focus:ring-[var(--ss-brand)]">
                    <span class="text-xs font-bold text-[var(--ss-warning-ink)]">📧 Also send as email to users</span>
                </label>
                <p class="mt-1 text-xs text-[var(--ss-warning-ink)]">If checked, this notification will be emailed to all users in the selected audience (ALL, Tier, or specific user). Emails are queued and sent in background.</p>
            </div>
            <div class="flex items-end">
                <button class="min-h-11 w-full rounded-xl bg-[var(--ss-brand)] px-4 py-2.5 text-xs font-extrabold text-[var(--ss-on-brand)] hover:bg-[var(--ss-brand-hover)]">Publish notification</button>
            </div>
        </form>
    </div>

    {{-- ── List ── --}}
    <div class="space-y-3">
        @forelse ($notifications as $n)
            <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-4 shadow-card" x-data="{ edit: false }">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-2 py-0.5 text-xs font-extrabold {{ $n->type === 'urgent' ? 'bg-[var(--ss-danger-soft)] text-[var(--ss-danger-ink)]' : ($n->type === 'warning' ? 'bg-[var(--ss-warning-soft)] text-[var(--ss-warning-ink)]' : ($n->type === 'success' ? 'bg-[var(--ss-primary-soft)] text-[var(--ss-primary-ink)]' : 'bg-[var(--ss-trust-soft)] text-[var(--ss-trust-ink)]')) }}">{{ strtoupper($n->type) }}</span>
                            <span class="rounded-full bg-[var(--ss-surface-2)] px-2 py-0.5 text-xs font-extrabold text-[var(--ss-body)]">{{ strtoupper(str_replace('_', ' ', $n->audience)) }}@if($n->audience === 'specific_user') #{{ $n->target_user_id }}@endif</span>
                            <span class="rounded-full px-2 py-0.5 text-xs font-extrabold {{ $n->is_active ? 'bg-[var(--ss-primary-soft)] text-[var(--ss-primary-ink)]' : 'bg-[var(--ss-surface-2)] text-[var(--ss-muted)]' }}">{{ $n->is_active ? 'ACTIVE' : 'PAUSED' }}</span>
                            @if ($n->expires_at && $n->expires_at->isPast())
                                <span class="rounded-full bg-[var(--ss-surface-2)] px-2 py-0.5 text-xs font-extrabold text-[var(--ss-body)]">EXPIRED</span>
                            @endif
                            <span class="text-xs text-[var(--ss-body)]">{{ $n->reads_count }} read(s)</span>
                        </div>
                        <p class="mt-2 text-sm font-extrabold text-[var(--ss-ink)]">#{{ $n->id }} {{ $n->title }}</p>
                        <p class="mt-1 text-xs text-[var(--ss-muted)]">{{ $n->body }}</p>
                        <p class="mt-2 text-xs text-[var(--ss-body)]">
                            {{ $n->starts_at->format('d M Y h:i a') }} → {{ $n->expires_at ? $n->expires_at->format('d M Y h:i a') : 'no expiry' }}
                            · by {{ $n->creator?->name ?? 'system' }} · {{ $n->created_at->diffForHumans() }}
                        </p>
                    </div>
                    <div class="flex min-w-0 flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('admin.notifications.toggle', $n) }}">
                            @csrf
                            <button class="rounded-xl inline-flex min-h-11 items-center px-3 py-2 text-[11px] font-extrabold {{ $n->is_active ? 'bg-[var(--ss-warning-soft)] text-[var(--ss-warning-ink)] hover:bg-[var(--ss-warning-soft)]' : 'bg-[var(--ss-primary-soft)] text-[var(--ss-primary-ink)] hover:bg-[var(--ss-primary-soft)]' }}">{{ $n->is_active ? 'Deactivate' : 'Activate' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.notifications.email', $n) }}" onsubmit="return confirm('Email this notification to {{ $n->audience === 'all' ? 'ALL users' : strtoupper($n->audience) }}? This will queue emails.')">
                            @csrf
                            <button class="rounded-xl bg-[var(--ss-trust-soft)] inline-flex min-h-11 items-center px-3 py-2 text-[11px] font-extrabold text-[var(--ss-trust-ink)] hover:bg-[var(--ss-trust-soft)]">📧 Email</button>
                        </form>
                        <button @click="edit = !edit" class="rounded-xl bg-[var(--ss-surface-2)] inline-flex min-h-11 items-center px-3 py-2 text-[11px] font-extrabold text-[var(--ss-body)] hover:bg-[var(--ss-surface-3)]">Edit</button>
                        <form method="POST" action="{{ route('admin.notifications.delete', $n) }}" onsubmit="return confirm('Delete notification #{{ $n->id }}?')">
                            @csrf
                            <button class="rounded-xl bg-[var(--ss-danger-soft)] inline-flex min-h-11 items-center px-3 py-2 text-[11px] font-extrabold text-[var(--ss-danger-ink)] hover:bg-[var(--ss-danger-soft)]">Delete</button>
                        </form>
                    </div>
                </div>

                {{-- Inline edit --}}
                <div x-show="edit" x-transition class="mt-4 border-t border-[var(--ss-border)] pt-4">
                    <form method="POST" action="{{ route('admin.notifications.update', $n) }}" class="grid gap-3 md:grid-cols-2" x-data="{ audience: '{{ $n->audience }}' }">
                        @csrf
                        <div class="md:col-span-2">
                            <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Title *</label>
                            <input name="title" required maxlength="120" value="{{ $n->title }}"
                                   class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">
                        </div>
                        <div class="md:col-span-2">
                            <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Body *</label>
                            <textarea name="body" required maxlength="1000" rows="3"
                                      class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">{{ $n->body }}</textarea>
                        </div>
                        <div>
                            <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Type *</label>
                            <select name="type" class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">
                                @foreach ($types as $t)
                                    <option value="{{ $t }}" @selected($n->type === $t)>{{ strtoupper($t) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Audience *</label>
                            <select name="audience" x-model="audience" class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">
                                @foreach ($audiences as $a)
                                    <option value="{{ $a }}" @selected($n->audience === $a)>{{ strtoupper(str_replace('_', ' ', $a)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div x-show="audience === 'specific_user'">
                            <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Target user ID *</label>
                            <input name="target_user_id" type="number" min="1" value="{{ $n->target_user_id }}"
                                   class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">
                        </div>
                        <div>
                            <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Starts at</label>
                            <input name="starts_at" type="datetime-local" value="{{ $n->starts_at->format('Y-m-d\TH:i') }}"
                                   class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">
                        </div>
                        <div>
                            <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Expires at (blank = never)</label>
                            <input name="expires_at" type="datetime-local" value="{{ $n->expires_at?->format('Y-m-d\TH:i') }}"
                                   class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">
                        </div>
                        <div class="flex items-end">
                            <button class="min-h-11 w-full rounded-xl bg-[var(--ss-brand)] px-4 py-2.5 text-xs font-extrabold text-[var(--ss-on-brand)] hover:bg-[var(--ss-brand-hover)]">Save changes</button>
                        </div>
                    </form>
                </div>
            </div>
        @empty
            <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-10 text-center text-sm text-[var(--ss-body)] shadow-card">
                No notifications yet — publish the first one with “+ New notification”.
            </div>
        @endforelse
    </div>

    <x-ui.pagination :paginator="$notifications" />
</div>
</div>
@endsection
