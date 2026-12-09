<?php
namespace App\Http\Controllers;

use App\Services\ReferralService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReferralController extends Controller
{
    public function __construct(private readonly ReferralService $referrals) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $stats = $this->referrals->getStats($user);

        return view('pages.referral', [
            'stats' => $stats,
            'user' => $user,
        ]);
    }
}
