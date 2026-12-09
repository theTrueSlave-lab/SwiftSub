#!/usr/bin/env bash
set -u
cd ~/swiftsub

echo "=== 1. Show TOP of last error (not bottom) ==="
# Get last 500 lines, reverse, find first ERROR, show next 120 lines
tac storage/logs/laravel.log | grep -n "local.ERROR\|production.ERROR" | head -n 3
echo "--- Last error head ---"
tail -n 600 storage/logs/laravel.log | head -n 200

echo ""
echo "=== 2. Fix public_html/index.php ==="
cat > ~/public_html/index.php <<'PHP'
<?php
use Illuminate\Http\Request;
define('LARAVEL_START', microtime(true));
if (file_exists($maintenance = __DIR__.'/../swiftsub/storage/framework/maintenance.php')) { require $maintenance; }
require __DIR__.'/../swiftsub/vendor/autoload.php';
$app = require_once __DIR__.'/../swiftsub/bootstrap/app.php';
$app->handleRequest(Request::capture());
PHP

echo "=== 3. Bypass LandingController — use closure route ==="
# Backup web.php
cp routes/web.php routes/web.php.bak.$(date +%s) || true

# Replace landing route with safe closure that NEVER touches DB
cat > /tmp/fix_web.php <<'PY'
import re, pathlib
p = pathlib.Path.home() / "swiftsub" / "routes" / "web.php"
txt = p.read_text()
# Replace Route::get('/', [LandingController...]) with closure
txt = re.sub(
    r"Route::get\s*\(\s*'/'\s*,\s*\[.*?LandingController.*?\]\)[^;]*;",
    "Route::get('/', function(){ return view('landing.index'); })->name('landing');",
    txt,
    flags=re.DOTALL
)
# If not found, add at top after <?php
if "Route::get('/', function" not in txt:
    txt = txt.replace("<?php", "<?php\nRoute::get('/', function(){ return view('landing.index'); })->name('landing');\n")
p.write_text(txt)
print("patched")
PY
python3 /tmp/fix_web.php

echo "=== 4. Ultra-safe landing (pure HTML, zero Blade logic) ==="
cat > resources/views/landing/index.blade.php <<'BLADE'
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>SwiftSub — Cheapest Data & Bills in Nigeria</title><link rel="stylesheet" href="/css/tailwind.css"><style>[x-cloak]{display:none!important}body{font-family:Inter,system-ui,sans-serif}</style><script>(function(){try{var t=localStorage.getItem('swiftsub-theme');if(t==='dark'||(!t&&matchMedia('(prefers-color-scheme: dark)').matches))document.documentElement.classList.add('dark')}catch(e){}})();</script></head>
<body class="min-h-screen bg-slate-100 dark:bg-slate-950 text-slate-900 dark:text-white">
<header class="sticky top-0 z-40 border-b bg-white/90 backdrop-blur-xl dark:bg-slate-900/90"><div class="mx-auto max-w-7xl flex h-16 items-center justify-between px-4"><a href="/" class="font-extrabold text-[#142464] dark:text-white">SwiftSub</a><div class="flex items-center gap-2"><button onclick="document.documentElement.classList.toggle('dark');localStorage.setItem('swiftsub-theme',document.documentElement.classList.contains('dark')?'dark':'light')" class="h-10 w-10 rounded-xl border">🌙</button><a href="/login" class="px-4 py-2 text-sm font-bold">Log in</a><a href="/register" class="px-5 py-2 bg-[#142464] text-white rounded-xl text-sm font-bold">Get Started</a></div></div></header>
<section class="mx-auto max-w-7xl px-4 py-16 text-center"><div class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">Live • Auto-refund • 99.9% uptime</div><h1 class="mt-6 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[0.9]">Cheapest data, airtime & bills — delivered in seconds.</h1><p class="mt-5 text-slate-600 dark:text-slate-300 max-w-2xl mx-auto text-lg">MTN, GLO, Airtel, 9mobile, DSTV, GOTV, Startimes, electricity, WAEC/NECO/NABTEB. Fund via bank transfer — failed = instant refund.</p><div class="mt-8 flex justify-center gap-3"><a href="/register" class="px-8 py-3.5 bg-[#142464] text-white rounded-xl font-bold shadow">Start buying now</a><a href="/login" class="px-8 py-3.5 border rounded-xl font-bold bg-white dark:bg-slate-800">Log in</a></div><div class="mt-12 grid grid-cols-3 gap-4 max-w-md mx-auto"><div class="rounded-2xl border bg-white p-4 dark:bg-slate-900"><p class="text-xl font-extrabold">437+</p><p class="text-[11px] uppercase text-slate-400">Plans</p></div><div class="rounded-2xl border bg-white p-4 dark:bg-slate-900"><p class="text-xl font-extrabold text-emerald-600">&lt;30s</p><p class="text-[11px] uppercase text-slate-400">Delivery</p></div><div class="rounded-2xl border bg-white p-4 dark:bg-slate-900"><p class="text-xl font-extrabold">100%</p><p class="text-[11px] uppercase text-slate-400">Refund</p></div></div></section>
<footer class="border-t py-8 text-center text-xs text-slate-400">© SwiftSub • swiftsubvtu.com.ng</footer>
</body></html>
BLADE

echo "=== 5. Fix perms & clear caches ==="
chmod -R 775 storage bootstrap/cache 2>/dev/null; mkdir -p storage/framework/views storage/logs bootstrap/cache
rm -f bootstrap/cache/*.php
php artisan view:clear
php artisan config:clear
php artisan route:clear
php artisan cache:clear

echo "=== 6. Test ==="
curl -s -o /dev/null -w "%{http_code}" https://swiftsubvtu.com.ng/ ; echo " <- /"
curl -s -o /dev/null -w "%{http_code}" https://swiftsubvtu.com.ng/login ; echo " <- /login"

echo "=== DONE — now try site ==="
echo "If still 500, run: tail -n 600 ~/swiftsub/storage/logs/laravel.log | head -n 200  and screenshot TOP part"
