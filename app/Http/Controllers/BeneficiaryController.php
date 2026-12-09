<?php

namespace App\Http\Controllers;

use App\Models\Beneficiary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Saved beneficiaries ("quick-select" numbers). Saved automatically when
 * the user ticks "Save this number" on a purchase, or manually from the
 * manage view. Capped at Beneficiary::MAX_PER_CATEGORY per category.
 */
class BeneficiaryController extends Controller
{
    public function index(Request $request): View
    {
        return view('beneficiaries.index', [
            'grouped' => Beneficiary::where('user_id', $request->user()->id)
                ->orderBy('category')->orderBy('label')
                ->get()
                ->groupBy('category'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category'             => ['required', 'in:'.implode(',', Beneficiary::CATEGORIES)],
            'label'                => ['required', 'string', 'max:60'],
            'value'                => ['required', 'digits_between:8,13'],
            'network_or_provider'  => ['nullable', 'string', 'max:40'],
        ]);

        $this->upsert($request, $validated['category'], $validated['value'],
            $validated['label'], $validated['network_or_provider'] ?? null);

        return back()->with('purchase.success', 'Beneficiary saved.');
    }

    public function destroy(Request $request, Beneficiary $beneficiary): RedirectResponse
    {
        abort_unless($beneficiary->user_id === $request->user()->id, 404);
        $beneficiary->delete();

        return back()->with('purchase.success', 'Beneficiary removed.');
    }

    /**
     * Shared save path (also used by AbstractServiceController on purchase):
     * dedupes, enforces the per-category cap, never throws on conflicts.
     */
    public static function saveFromPurchase(
        \App\Models\User $user,
        string $category,
        string $value,
        string $label,
        ?string $provider = null,
    ): ?Beneficiary {
        if (! in_array($category, Beneficiary::CATEGORIES, true) || $value === '') {
            return null;
        }

        $existing = Beneficiary::where('user_id', $user->id)
            ->where('category', $category)->where('value', $value)->first();
        if ($existing) {
            return $existing; // already saved — idempotent
        }

        if (Beneficiary::categoryFull($user, $category)) {
            return null; // cap reached — silently skip (UI shows the cap)
        }

        return Beneficiary::create([
            'user_id'             => $user->id,
            'category'            => $category,
            'label'               => mb_substr(trim($label) !== '' ? $label : $value, 0, 60),
            'value'               => $value,
            'network_or_provider' => $provider,
        ]);
    }

    private function upsert(Request $request, string $category, string $value, string $label, ?string $provider): void
    {
        $existing = Beneficiary::where('user_id', $request->user()->id)
            ->where('category', $category)->where('value', $value)->first();

        if ($existing) {
            $existing->update(['label' => $label]);
            return;
        }

        abort_if(Beneficiary::categoryFull($request->user(), $category), 422,
            'You already have '.Beneficiary::MAX_PER_CATEGORY.' saved numbers for this category — remove one first.');
    }
}
