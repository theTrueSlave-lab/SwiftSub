<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Referral;
use App\Models\ReferralEarning;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReferralController extends Controller
{
    public function index(Request $request): View
    {
        $referrals = Referral::with(['referrer','referred'])
            ->latest()
            ->paginate(30);

        $stats = [
            'total_referrals' => Referral::count(),
            'total_earnings' => ReferralEarning::sum('amount'),
            'pending_signup' => Referral::where('signup_bonus_credited', false)->count(),
            'pending_monthly' => Referral::where('monthly_bonus_credited', false)->where('signup_bonus_credited', true)->count(),
        ];

        return view('admin.referrals.index', compact('referrals','stats'));
    }

    public function earnings(Request $request): View
    {
        $earnings = ReferralEarning::with(['user','referred'])
            ->latest()
            ->paginate(30);

        return view('admin.referrals.earnings', compact('earnings'));
    }
}
