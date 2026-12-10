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
    <p class="mb-1.5 text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)]">Saved numbers</p>
    <div class="ss-scroll mb-3 flex gap-2 overflow-x-auto pb-1">
        @foreach ($savedNumbers as $b)
            <button type="button"
                    @click="SwiftSub.fillBeneficiary($data, '{{ $field }}', '{{ $b->value }}', '{{ $providerField ?? '' }}', '{{ $b->network_or_provider ?? '' }}')"
                    class="ss-tile tap-target shrink-0 rounded-xl bg-slate-100 px-3 py-2.5 text-left transition hover:bg-accent-50 dark:bg-slate-800 dark:hover:bg-accent-500/10">
                <span class="block text-xs font-bold text-slate-700 dark:text-slate-200">{{ $b->label }}</span>
                <span class="ss-num block text-[11px] text-[var(--color-body)]">{{ $b->value }}</span>
            </button>
        @endforeach
    </div>
@endif

<div class="mt-3 flex flex-wrap items-center gap-2">
    <label class="flex min-h-[44px] cursor-pointer items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-300">
        <input type="checkbox" x-model="saveBeneficiary" value="1" class="h-4 w-4 accent-[#1fa55a]">
        Save this number for next time
    </label>
    <input type="text" x-model="saveLabel" maxlength="60" placeholder="Label (e.g. Mum)" x-cloak x-show="saveBeneficiary"
           class="w-40 rounded-lg border-0 bg-slate-100 px-2 py-1.5 text-base outline-none ring-1 ring-transparent focus:ring-accent-500 sm:text-sm dark:bg-slate-800">
</div>
