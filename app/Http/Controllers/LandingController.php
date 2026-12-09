<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

/**
 * Public landing — SAFE version: never throws 500, even if DB down.
 * All DB queries wrapped in try/catch, returns empty defaults on failure.
 */
class LandingController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        $stats = ['services_count' => 437, 'networks' => ['MTN','GLO','AIRTEL','9MOBILE','DSTV','GOTV','STARTIMES']];
        $featuredPlans = collect([]);
        $seo = [
            'title' => 'SwiftSub — Instant Data, Airtime, Cable & Bills | Cheapest VTU in Nigeria',
            'description' => 'Buy MTN, GLO, Airtel, 9mobile data & airtime, DSTV, GOTV, Startimes, electricity bills and WAEC/NECO/NABTEB pins instantly.',
            'canonical' => config('app.url').'/',
            'keywords' => 'buy data, cheap data, MTN data, airtime VTU, DSTV subscription, electricity bill, SwiftSub',
        ];

        // Try to get real stats, but never let it break the landing
        try {
            if (class_exists(\App\Models\Service::class)) {
                $stats['services_count'] = \App\Models\Service::active()->count();
                $featuredPlans = \App\Models\Service::active()
                    ->where('category','data')
                    ->orderBy('selling_price')
                    ->limit(6)
                    ->get(['id','network_or_provider','name','selling_price','face_value','face_value_unit']);
            }
        } catch (\Throwable $e) {
            Log::warning('LandingController stats failed, using defaults: '.$e->getMessage());
        }

        return view('landing.index', compact('stats','featuredPlans','seo'));
    }

    public function sitemap()
    {
        $urls = [
            ['loc' => url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => url('/terms'), 'priority' => '0.3', 'changefreq' => 'monthly'],
            ['loc' => url('/privacy'), 'priority' => '0.3', 'changefreq' => 'monthly'],
            ['loc' => url('/login'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => url('/register'), 'priority' => '0.8', 'changefreq' => 'weekly'],
        ];
        return response()->view('landing.sitemap', compact('urls'))->header('Content-Type','text/xml');
    }
}
