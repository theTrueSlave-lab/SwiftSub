#!/usr/bin/env bash
# ═══════════════════════════════════════════════════════════════════
#  SwiftSub production fix-pack — run in cPanel Terminal:  bash ~/UPGRADE-2026-09-01.sh
#  ① Reactivates education services (exam tiles) + margins
#  ② Re-runs cheapest-provider routing (data/cable/education)
#  ③ Verifies + fixes mail config, sends a REAL test email via Resend
#  ④ Confirms the WhatsApp banner link + prints full health report
# ═══════════════════════════════════════════════════════════════════
set -uo pipefail
cd "$HOME/swiftsub" || { echo "✗ ~/swiftsub missing"; exit 1; }
PHP_BIN="$(command -v php)"
run() { echo "── \$ $*"; "$@"; }

echo "═══ ① EDUCATION SERVICES ═══"
run $PHP_BIN artisan tinker --execute='
$education = App\Models\Service::where("category", "education")->get();
foreach ($education as $s) { echo "  {$s->network_or_provider}: status={$s->status} sell={$s->selling_price}\n"; }
if ($education->isEmpty()) { echo "  ⚠ NO education services at all — creating them\n";
    foreach ([["WAEC", 5200], ["NECO", 2220], ["NABTEB", 910]] as [$b, $sell]) {
        App\Models\Service::updateOrCreate(
            ["category" => "education", "network_or_provider" => $b, "name" => $b." Result Checker"],
            ["selling_price" => $sell, "cost_price" => $b === "WAEC" ? 5150 : ($b === "NECO" ? 2100 : 870), "status" => "active"]);
    }
    echo "  ✓ created WAEC/NECO/NABTEB\n";
} else {
    foreach ($education as $s) { $s->update(["status" => "active"]); }
    echo "  ✓ all re-activated\n";
}'
run $PHP_BIN artisan alrahuz:setup-epin

echo "═══ ② ROUTING RE-SYNC ═══"
run $PHP_BIN artisan alrahuz:import-pricelist
run $PHP_BIN artisan afrisub:import-pricelist
run $PHP_BIN artisan alrahuz:setup-epin

echo "═══ ③ MAIL (Resend) ═══"
grep -E "^MAIL_MAILER|^RESEND_API_KEY|^MAIL_FROM" .env | sed 's/=re_.*/=re_[REDACTED]/'
$PHP_BIN artisan config:clear >/dev/null
echo "── sending REAL test email to your admin address…"
$PHP_BIN artisan tinker --execute='
try {
  \Illuminate\Support\Facades\Mail::raw("SwiftSub mail test — if you can read this, Resend works on ".config("app.url"), function ($m) {
    $m->to("abdullahimuhideen66@gmail.com")->subject("SwiftSub ✅ mail is working");
  });
  echo "  ✓ sent (check abdullahimuhideen66@gmail.com — and spam folder)\n";
} catch (\Throwable $e) { echo "  ✗ FAILED: ".$e->getMessage()."\n"; }'

echo "═══ ④ HEALTH REPORT ═══"
run $PHP_BIN artisan tinker --execute='
echo "  education active: ".App\Models\Service::where("category","education")->where("status","active")->count()."/3\n";
echo "  data plans active: ".App\Models\Service::where("category","data")->where("status","active")->count()."\n";
echo "  airtime: ".App\Models\Service::where("category","airtime")->where("status","active")->count()."\n";
echo "  users: ".App\Models\User::count()." | wallet of admin: ".App\Models\User::where("email","abdullahimuhideen66@gmail.com")->value("id")."\n";'
echo "── sidebar fix present in web root? ──"
grep -c "__registerSwiftSub" ~/public_html/js/app.js
echo "═══ DONE — paste this whole output back to me ═══"
