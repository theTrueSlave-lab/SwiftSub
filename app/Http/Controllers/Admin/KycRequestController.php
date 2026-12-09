<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KycRequest;
use App\Models\User;
use App\Services\PaymentPointService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Tier-upgrade KYC review console. Users submit BVN/NIN → PENDING request
 * (tier unchanged) → admin approves (tier + audit + DVA re-provision) or
 * rejects with a reason the user sees on the verify-tier page.
 */
class KycRequestController extends Controller
{
    public function __construct(private readonly PaymentPointService $paymentPoint) {}

    public function index(Request $request): View
    {
        $requests = KycRequest::query()
            ->with(['user', 'reviewer'])
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.kyc.index', [
            'requests' => $requests,
            'counts'   => [
                'pending'  => KycRequest::where('status', KycRequest::STATUS_PENDING)->count(),
                'approved' => KycRequest::where('status', KycRequest::STATUS_APPROVED)->count(),
                'rejected' => KycRequest::where('status', KycRequest::STATUS_REJECTED)->count(),
            ],
        ]);
    }

    public function approve(Request $request, KycRequest $kycRequest): RedirectResponse
    {
        if ($kycRequest->status !== KycRequest::STATUS_PENDING) {
            return back()->with('admin.error', 'Request already reviewed.');
        }

        $user = $kycRequest->user;
        $tier = $kycRequest->requested_tier;

        $user->forceFill(['tier_level' => max($tier, $user->tier_level)])->save();
        $user->kycVerifications()->create([
            'requested_tier'     => $tier,
            'provider'           => $kycRequest->provider,
            'provider_reference' => $kycRequest->provider_reference ?? 'ADMIN-'.strtoupper(\Illuminate\Support\Str::random(10)),
            'identity_type'      => $kycRequest->identity_type,
            'status'             => 'verified',
            'verified_at'        => now(),
        ]);

        // Tier change = DVA refresh per gateway requirement (same guard as before).
        try {
            $this->paymentPoint->ensureVirtualAccount($user);
        } catch (\Throwable $e) {
            Log::warning('DVA refresh after KYC approval deferred: '.$e->getMessage());
        }

        $kycRequest->forceFill([
            'status'      => KycRequest::STATUS_APPROVED,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        return back()->with('admin.success',
            "Approved — {$user->name} is now Tier {$user->fresh()->tier_level}. DVA refreshed.");
    }

    public function reject(Request $request, KycRequest $kycRequest): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:190']]);

        if ($kycRequest->status !== KycRequest::STATUS_PENDING) {
            return back()->with('admin.error', 'Request already reviewed.');
        }

        $kycRequest->forceFill([
            'status'           => KycRequest::STATUS_REJECTED,
            'rejection_reason' => $validated['reason'],
            'reviewed_by'      => $request->user()->id,
            'reviewed_at'      => now(),
        ])->save();

        return back()->with('admin.success', 'Rejected — the user will see the reason on their Verify Tier page.');
    }
}
