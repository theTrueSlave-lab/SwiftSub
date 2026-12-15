{{--
    Saved-beneficiary quick-select + "Save this number" block.
    Expects (parent wizard scope): savedNumbers (collection), field (input
    model name, e.g. 'phone'|'meterNumber'|'iuc'), providerField (optional
    context field for filtering chips, e.g. 'network'|'disco'|'provider'),
    and the parent wizard must expose: saveBeneficiary (bool) + saveLabel
    (string) — the purchase form mirrors them into hidden inputs
    (save_beneficiary / beneficiary_label) so AbstractServiceController
    persists the number after a successful purchase.

    Quick-fill logic lives in resources/js/app.js (SwiftSub.fillBeneficiary).
--}}
@if (count($savedNumbers ?? []) > 0)
    <p class="mb-1.5 text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ss-muted)]">Saved numbers</p>
    <div class="ss-scroll mb-3 flex gap-2 overflow-x-auto pb-1">
        @foreach ($savedNumbers as $b)
            <button type="button"
                    @click="SwiftSub.fillBeneficiary($data, '{{ $field }}', '{{ $b->value }}', '{{ $providerField ?? '' }}', '{{ $b->network_or_provider ?? '' }}')"
                    class="ss-tile tap-target shrink-0 rounded-[var(--ss-radius-md)] border border-[var(--ss-border-control)] bg-[var(--ss-surface)] px-3 py-2 text-left transition hover:bg-[var(--ss-primary-soft)]">
                <span class="block text-xs font-bold text-[var(--ss-ink)]">{{ $b->label }}</span>
                <span class="ss-num block text-[11px] text-[var(--ss-body)]">{{ $b->value }}</span>
            </button>
        @endforeach
    </div>
@endif

<div class="mt-3 flex flex-wrap items-center gap-2">
    <label class="flex min-h-[44px] cursor-pointer items-center gap-2 text-xs font-semibold text-[var(--ss-body)]">
        <input type="checkbox" x-model="saveBeneficiary" value="1" class="h-[18px] w-[18px] accent-[var(--ss-primary)]">
        Save this number for next time
    </label>
    <input type="text" x-model="saveLabel" maxlength="60" placeholder="Label (e.g. Mum)" x-cloak x-show="saveBeneficiary"
           class="ss-control w-full sm:w-44">
</div>
