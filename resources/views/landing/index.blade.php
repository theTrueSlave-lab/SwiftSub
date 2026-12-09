<!DOCTYPE html>
<html lang="en">
<head>
<meta name="csrf-token" content="{{ csrf_token() }}">
@include('partials.pwa')
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>SwiftSub — Cheap Data, Airtime, Electricity & Cable TV</title>
<meta name="description" content="SwiftSub is a trusted platform for cheap and affordable data subscriptions, airtime recharge, electricity payment, cable TV subscriptions, exam PINs and bulk SMS.">
<link rel="icon" href="{{ asset('images/favicon-64.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,400;0,500;0,700;0,900;1,400&family=Montserrat:wght@700;800&display=swap" rel="stylesheet">
<style>
:root{
  box-sizing:border-box;
  padding-top:env(safe-area-inset-top,0px);
  padding-bottom:env(safe-area-inset-bottom,0px);
  --navy:#1E2A6B; --green:#34A96A;
  --heading:#1E2A6B; --text:#6B7280; --bg:#FCFDFC; --surface:#FFFFFF; --border:#E3E8EE;
  --hero:linear-gradient(180deg,#F4FBF7 0%,#D7F1E3 45%,#A9E3C6 100%);
  --band:#BDEBD3; --panel:#F3F1FC; --panel2:#EAF6F0; --soft:#EEF6FF; --chip:#EAF0FF;
  --dark:#0A1020; --nav-bg:rgba(252,253,252,.88);
  --radius:20px;
}
:root[data-theme="light"]{color-scheme:light}
@media (prefers-color-scheme:dark){
  :root:not([data-theme="light"]){
    --heading:#B4C0FF; --text:#A3ADC2; --bg:#0A1020; --surface:#131B33; --border:#25304F;
    --hero:linear-gradient(180deg,#0E1730 0%,#12294A 50%,#14503A 100%);
    --band:#13432F; --panel:#182042; --panel2:#132A3A; --soft:#0E1730; --chip:#1D2A55;
    --nav-bg:rgba(10,16,32,.88);
  }
}
:root[data-theme="dark"]{
  --heading:#B4C0FF; --text:#A3ADC2; --bg:#0A1020; --surface:#131B33; --border:#25304F;
  --hero:linear-gradient(180deg,#0E1730 0%,#12294A 50%,#14503A 100%);
  --band:#13432F; --panel:#182042; --panel2:#132A3A; --soft:#0E1730; --chip:#1D2A55;
  --nav-bg:rgba(10,16,32,.88);
}
*,*::before,*::after{box-sizing:border-box}
html{scroll-behavior:smooth;scroll-padding-top:calc(90px + env(safe-area-inset-top,0px));-webkit-text-size-adjust:100%}
body{margin:0;background:var(--bg);color:var(--text);font-family:'Roboto',system-ui,-apple-system,'Segoe UI',Arial,sans-serif;line-height:1.6;font-size:16px}
img,svg{max-width:100%}
a{color:inherit}
h1,h2,h3,p{margin:0}
:focus-visible{outline:3px solid var(--green);outline-offset:3px}
.wrap{width:100%;max-width:1120px;margin:0 auto;padding:0 20px}
/* Buttons */
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;cursor:pointer;font:700 17px/1 'Roboto',sans-serif;text-decoration:none;border-radius:var(--radius);padding:18px 26px;transition:transform.15s,box-shadow .15s,filter .15s}
.btn:hover{transform:translateY(-2px)}
.btn-primary{background:var(--navy);color:#fff;box-shadow:0 8px 20px rgba(30,42,107,.25)}
.btn-primary:hover{filter:brightness(1.12);box-shadow:0 12px 26px rgba(30,42,107,.32)}
.btn-outline{background:transparent;color:var(--heading);border:2px solid var(--heading);box-shadow:none}
.btn-outline:hover{background:var(--heading);color:var(--bg)}
.btn-white{background:#fff;color:var(--navy);box-shadow:0 6px 18px rgba(10,16,32,.1)}
.btn-white:hover{box-shadow:0 10px 24px rgba(10,16,32,.16)}
/* Navbar */
header.nav{position:sticky;top:env(safe-area-inset-top,0px);z-index:50;background:var(--nav-bg);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border-bottom:1px solid var(--border)}
.nav .wrap{display:flex;align-items:center;justify-content:space-between;height:76px;gap:12px}
.logo{display:flex;align-items:center;gap:10px;text-decoration:none;flex-shrink:0}
.logo img{width:40px;height:40px;display:block;border-radius:10px;object-fit:cover}
.logo .word{display:flex;flex-direction:column;line-height:1}
.logo .name{font:800 22px/1 'Montserrat',sans-serif;color:var(--heading);letter-spacing:-.3px}
.logo .name b{color:var(--green);font-weight:800}
.logo .tag{font:500 7.5px/1 'Montserrat',sans-serif;letter-spacing:1.6px;color:var(--text);margin-top:5px;white-space:nowrap}
.burger{background:none;border:0;padding:10px;cursor:pointer;color:var(--heading);border-radius:12px}
.burger svg{display:block}
.nav .btn{padding:15px 22px;font-size:16px;border-radius:16px}
.nav-actions{display:flex;align-items:center;gap:10px;flex-shrink:0}
.nav .btn-outline{padding:13px 20px}
@media(max-width:600px){.nav .btn{padding:12px 16px;font-size:14px;border-radius:14px}.nav .btn-outline{padding:10px 14px}.nav-actions{gap:8px}header.nav .logo .tag{display:none}}
@media(max-width:520px){header.nav .logo .word{display:none}.nav .btn{padding:11px 14px;font-size:13px}.nav .btn-outline{padding:9px 12px}.burger{padding:6px}}
.menu{display:none;border-top:1px solid var(--border);background:var(--surface)}
.menu.open{display:block}
.menu a{display:block;padding:16px 20px;font-weight:500;color:var(--heading);text-decoration:none;border-bottom:1px solid var(--border)}
.menu a:hover{background:var(--chip)}
/* Hero */
.hero{background:var(--hero);padding:44px 0 72px;overflow:hidden}
.hero .wrap{display:grid;gap:36px;align-items:center}
.phone{width:min(100%,318px);margin:0 auto;background:var(--dark);border-radius:46px;padding:14px;box-shadow:0 30px 60px rgba(10,16,32,.28)}
.screen{background:#fff;border-radius:34px;padding:22px 18px 26px;position:relative;overflow:hidden;min-height:520px}
.notch{position:absolute;top:0;left:50%;transform:translateX(-50%);width:44%;height:24px;background:var(--dark);border-radius:0 0 16px 16px}
.s-top{display:flex;align-items:center;justify-content:space-between;margin-top:22px}
.s-hi{display:flex;align-items:center;gap:10px;font-weight:700;color:#1E2A6B;font-size:17px}
.avatar{width:36px;height:36px;border-radius:50%;background:linear-gradient(160deg,#1E2A6B,#34A96A);display:inline-grid;place-items:center;overflow:hidden;flex-shrink:0}
.avatar img{width:100%;height:100%;border-radius:50%;object-fit:cover;display:block}
.wallet{margin-top:22px;background:linear-gradient(135deg,#1E2A6B,#2A3F8F 60%,#2B6E7A);color:#fff;border-radius:22px;padding:20px 18px 18px;position:relative}
.wallet small{opacity:.8;font-size:13px}
.wallet .amt{font:700 30px/1.2 'Roboto',sans-serif;margin:8px 0 18px}
.fund{display:inline-block;background:rgba(255,255,255,.14);border-radius:14px;padding:12px 22px;font-weight:700;font-size:14px;min-width:92px}
.toast{position:absolute;right:-6px;bottom:-18px;background:#fff;border-radius:16px;padding:12px 16px;display:flex;gap:12px;align-items:center;box-shadow:0 12px 30px rgba(10,16,32,.22);width:74%}
.toast .ok{width:34px;height:34px;border-radius:50%;background:#16A34A;display:grid;place-items:center;flex-shrink:0}
.toast b{display:block;color:#1E2A6B;font-size:14px;line-height:1.25}
.toast span{display:block;color:#6B7280;font-size:11px;line-height:1.3;margin-top:3px}
.s-h{color:#1E2A6B;font-weight:700;font-size:15px;margin:38px 0 12px}
.qa{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}
.qa div{border:1px solid #E3E8EE;border-radius:16px;padding:12px 0 10px;text-align:center;color:#1E2A6B;font-weight:700;font-size:11px}
.qa svg{display:block;margin:0 auto 6px}
.tx{display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid #E3E8EE;color:#1E2A6B;font-size:13.5px}
.tx b{font-weight:700}
.hero-copy h1{font-weight:900;font-size:clamp(34px,8.4vw,56px);line-height:1.08;color:var(--heading);letter-spacing:-.5px}
.hero-copy p{margin-top:22px;font-size:clamp(18px,4.4vw,21px);line-height:1.6;color:var(--text);max-width:34em}
.stores{display:flex;flex-wrap:wrap;gap:14px;margin-top:28px}
.store{display:flex;align-items:center;gap:12px;background:var(--dark);color:#fff;text-decoration:none;border-radius:16px;padding:12px 20px;min-width:0;transition:transform .15s,box-shadow .15s;border:1px solid rgba(255,255,255,.08)}
.store:hover{transform:translateY(-2px);box-shadow:0 10px 22px rgba(10,16,32,.25)}
.store small{display:block;font-size:10.5px;line-height:1.1;opacity:.85}
.store strong{display:block;font-size:19px;line-height:1.15;font-weight:500}
.new{display:flex;align-items:center;gap:10px;margin-top:26px;font-weight:700;color:var(--heading);font-size:16px}
.new i{width:12px;height:12px;border-radius:50%;background:var(--navy);display:inline-block}
.new a{text-decoration:underline;text-underline-offset:3px}
@media(min-width:900px){
  .hero{padding:72px 0 96px}
  .hero .wrap{grid-template-columns:1.1fr .9fr;gap:60px}
  .hero-visual{order:2}
  .hero-copy{order:1}
  .phone{width:340px}
}
/* Services */
.band{background:var(--band);padding:76px 0 84px}
.title{text-align:center;font-weight:700;font-size:clamp(26px,6vw,36px);line-height:1.2;color:var(--heading)}
.title::after{content:"";display:block;width:84px;height:4px;border-radius:4px;background:var(--navy);margin:20px auto 0}
:root[data-theme="dark"] .title::after{background:var(--green)}
@media(prefers-color-scheme:dark){:root:not([data-theme="light"]) .title::after{background:var(--green)}}
.cards{display:grid;gap:18px;margin-top:48px}
.card{background:var(--surface);border-radius:26px;padding:26px 24px;display:flex;gap:20px;align-items:flex-start;box-shadow:0 14px 34px rgba(30,42,107,.08);transition:transform .18s,box-shadow .18s}
.card:hover{transform:translateY(-3px);box-shadow:0 18px 40px rgba(30,42,107,.14)}
.ico{width:76px;height:76px;border-radius:20px;display:grid;place-items:center;flex-shrink:0}
.card h3{font-size:22px;font-weight:700;color:var(--heading);line-height:1.25}
.card p{margin-top:8px;font-size:18px;line-height:1.55}
.more{text-align:center;margin-top:40px}
@media(min-width:760px){.cards{grid-template-columns:repeat(2,1fr)}}
@media(min-width:1020px){.cards{grid-template-columns:repeat(3,1fr)}}
/* Why */
.why{padding:80px 0 60px;background:var(--bg)}
.why .grid{display:grid;gap:22px;margin-top:48px}
.why .item{background:var(--surface);border:1px solid var(--border);border-radius:28px;padding:34px 26px 38px;text-align:center;transition:transform .18s,box-shadow .18s}
.why .item:hover{transform:translateY(-3px);box-shadow:0 16px 36px rgba(30,42,107,.1)}
.circ{width:76px;height:76px;border-radius:50%;background:var(--chip);display:grid;place-items:center;margin:0 auto 22px;color:var(--heading)}
.why h3{font-size:20px;font-weight:700;color:var(--heading)}
.why p{margin-top:12px;font-size:17px;max-width:24em;margin-left:auto;margin-right:auto}
@media(min-width:760px){.why .grid{grid-template-columns:repeat(2,1fr)}}
@media(min-width:1020px){.why .grid{grid-template-columns:repeat(4,1fr)}}
/* API */
.api-sec{padding:40px 0 80px;background:var(--bg)}
.api{background:linear-gradient(135deg,#0A1020 0%,#111A3A 55%,#132B45 100%);border-radius:32px;padding:44px 28px;color:#fff;display:grid;gap:30px}
.api h2{font-size:clamp(28px,6vw,36px);font-weight:700;line-height:1.2}
.api p{margin-top:18px;font-size:19px;line-height:1.55;color:#D3D9E8}
.api .btn{margin-top:26px}
pre.code{margin:0;background:#080D1B;border:1px solid rgba(255,255,255,.07);border-radius:20px;padding:24px 22px;font:400 16px/1.7 ui-monospace,'SFMono-Regular',Menlo,Consolas,monospace;color:#fff;overflow-x:auto}
.code .m{color:#F59E0B}.code .h{color:#7C9BFF}.code .k{color:#22D3EE}
@media(min-width:900px){.api{grid-template-columns:1fr 1fr;align-items:center;padding:56px 52px;gap:48px}}
/* Download + newsletter */
.dl-band{background:var(--band);padding:60px 0}
.dl-band .wrap{display:grid;gap:28px}
.dl,.news{border-radius:30px}
.dl{background:var(--panel);padding:40px 32px}
.dl h2{font-size:clamp(28px,6vw,34px);line-height:1.35;font-weight:700;color:var(--heading)}
.dl p{margin-top:12px;font-size:19px;max-width:22em}
.qr{margin-top:26px;width:194px;background:#fff;border:1px solid var(--border);border-radius:20px;padding:14px}
.qr svg{display:block;width:100%;height:auto}
.dl small{display:block;margin-top:10px;font-size:15px}
.dl .stores{flex-direction:column;align-items:flex-start;gap:14px}
.dl .store{width:262px}
.news{background:var(--panel2);padding:30px 26px 34px;align-self:start}
.news .top{display:flex;gap:18px;align-items:flex-start}
.news .env{width:76px;height:76px;border-radius:20px;background:#fff;display:grid;place-items:center;flex-shrink:0;color:#1E2A6B}
.news h3{font-size:20px;font-weight:700;color:var(--heading);line-height:1.3}
.news p{font-size:19px;line-height:1.5;margin-top:4px}
.news form{margin-top:26px;display:flex;flex-direction:column;align-items:flex-start;gap:14px}
.news input{width:100%;max-width:360px;border:1px solid var(--border);background:#fff;color:#1a2233;border-radius:18px;padding:18px 20px;font:400 18px 'Roboto',sans-serif}
.news input::placeholder{color:#7b8496}
.news .btn{padding:18px 30px;font-size:18px;border-radius:18px}
.news .msg{font-weight:500;color:var(--heading);min-height:1.5em}
@media(min-width:900px){.dl-band .wrap{grid-template-columns:1fr 1fr;gap:32px}}
/* Footer */
footer{background:var(--dark);color:#B7C0D3;padding:64px 0 0}
footer .cols{display:grid;grid-template-columns:1fr 1fr;gap:44px 28px}
footer .brand .name{color:#fff}
footer .brand .tag{color:#9AA5BD}
footer .brand em{display:block;margin-top:18px;font-size:17px;line-height:1.5;color:#9AA5BD}
footer h4{margin:0 0 20px;color:#fff;font-size:17px;font-weight:700}
footer ul{list-style:none;margin:0;padding:0;display:grid;gap:15px}
footer a{text-decoration:none;font-size:17.5px;color:#B7C0D3}
footer a:hover{color:#fff;text-decoration:underline}
footer .contact{grid-column:1/-1}
footer .contact ul{gap:18px}
footer .legal{margin-top:48px;border-top:1px solid rgba(255,255,255,.1);padding:26px 0 30px;display:flex;flex-wrap:wrap;justify-content:space-between;gap:10px 24px;font-size:16.5px}
footer .legal strong{color:#fff}
@media(min-width:900px){
  footer .cols{grid-template-columns:1.4fr 1fr 1fr 1fr 1.3fr}
  footer .contact{grid-column:auto}
}
@media(prefers-reduced-motion:reduce){*{transition:none!important;scroll-behavior:auto!important}}
@media(max-width:380px){.nav .btn{padding:13px 14px;font-size:14px}.logo .name{font-size:19px}.logo img{width:34px;height:34px}}
</style>
</head>
<body>
<header class="nav">
  <div class="wrap">
    <a class="logo" href="/" aria-label="SwiftSub home">
      <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub logo icon" width="40" height="40">
      <span class="word"><span class="name">Swift<b>Sub</b></span><span class="tag">FAST · SIMPLE · TRUSTED</span></span>
    </a>
    <div class="nav-actions">
      <button class="burger" id="burger" aria-label="Open menu" aria-expanded="false" aria-controls="menu">
        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
      </button>
      <a class="btn btn-outline" href="/login">Log In</a>
      <a class="btn btn-primary" href="/register">Create Account</a>
    </div>
  </div>
  <nav class="menu" id="menu" aria-label="Main">
    <a href="#services">Services</a>
    <a href="#why">Why SwiftSub</a>
    <a href="/api-docs">Developers</a>
    <a href="/download/SwiftSub.apk">Download App</a>
    <a href="#contact">Contact</a>
  </nav>
</header>
<main id="top">
<section class="hero">
  <div class="wrap">
    <div class="hero-visual">
      <div class="phone" role="img" aria-label="SwiftSub app showing a wallet balance of ₦200,400 and recent transactions">
        <div class="screen">
          <div class="notch"></div>
          <div class="s-top">
            <div class="s-hi"><span class="avatar"><img src="{{ asset('images/logo.jpeg') }}" alt="" width="36" height="36"></span>Hi, there</div>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#6B7280" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
          </div>
          <div class="wallet">
            <small>Wallet Balance</small>
            <div class="amt">₦200,400</div>
            <span class="fund">Fund</span>
            <div class="toast">
              <span class="ok"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
              <div><b>Transaction Successful</b><span>Wallet funded with ₦200,400</span></div>
            </div>
          </div>
          <div class="s-h">Quick Actions</div>
          <div class="qa">
            <div><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#1E2A6B" stroke-width="2" stroke-linecap="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>Airtime</div>
            <div><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#1E2A6B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M12 18h.01"/></svg>Data</div>
            <div><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#1E2A6B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="5" width="16" height="11" rx="1.5"/><path d="M2 20h20"/></svg>Bills</div>
            <div><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#1E2A6B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>More</div>
          </div>
          <div class="s-h" style="margin-top:26px">Transactions</div>
          <div class="tx"><span>Airtime purchase</span><b>₦5,000</b></div>
          <div class="tx"><span>Data purchase</span><b>₦2,480</b></div>
          <div class="tx"><span>Electricity</span><b>₦10,000</b></div>
        </div>
      </div>
    </div>
    <div class="hero-copy">
      <h1>Cheap Data Bundle, Affordable Airtime, Electricity Payments, Cable TV subscriptions</h1>
      <p>A trusted platform for cheap and affordable data subscriptions, Airtime recharge, Electricity payment, Cable TV subscriptions, Exam PINs, Bulk SMS, recharge card and other services</p>
      <div class="stores">
        <a class="store" href="/download/SwiftSub.apk" aria-label="Download on the App Store">
          <svg width="30" height="30" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M16.4 12.6c0-2.4 2-3.5 2.1-3.6-1.2-1.7-3-1.9-3.6-1.9-1.5-.2-3 .9-3.8.9s-2-.9-3.2-.9c-1.7 0-3.2 1-4.1 2.5-1.7 3-.4 7.5 1.2 9.9.8 1.2 1.8 2.5 3.1 2.5 1.2-.1 1.7-.8 3.2-.8s1.9.8 3.2.8c1.3 0 2.2-1.2 3-2.4.9-1.4 1.3-2.7 1.3-2.8-.1 0-2.4-.9-2.4-3.7zM14 5.4c.7-.8 1.1-1.9 1-3-1 0-2.1.7-2.8 1.5-.6.7-1.2 1.8-1 2.9 1.1.1 2.1-.6 2.8-1.4z"/></svg>
          <span><small>Download on the</small><strong>App Store</strong></span>
        </a>
        <a class="store" href="/download/SwiftSub.apk" aria-label="Get it on Google Play">
          <svg width="30" height="30" viewBox="0 0 24 24" aria-hidden="true"><path d="M3.6 2.3 13.4 12 3.6 21.7c-.3-.2-.5-.6-.5-1.1V3.4c0-.5.2-.9.5-1.1z" fill="#00D0FF"/><path d="m16.7 8.7-3.3 3.3L3.6 2.3c.4-.3 1-.3 1.6 0l11.5 6.4z" fill="#00E676"/><path d="m16.7 15.3-11.5 6.4c-.6.3-1.2.3-1.6 0l9.8-9.7 3.3 3.3z" fill="#FF3D57"/><path d="m20.3 10.4-3.6-1.7-3.3 3.3 3.3 3.3 3.6-1.7c1-.6 1-2.6 0-3.2z" fill="#FFC107"/></svg>
          <span><small>GET IT ON</small><strong>Google Play</strong></span>
        </a>
      </div>
      <div class="new"><i></i>New to SwiftSub? <a href="#services">How it works</a></div>
    </div>
  </div>
</section>
<section class="band" id="services">
  <div class="wrap">
    <h2 class="title">What you can do with SwiftSub</h2>
    <div class="cards">
      <article class="card"><span class="ico" style="background:#EAF2FF"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#2F6BFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M12 18h.01"/></svg></span><div><h3>Airtime Topup</h3><p>Top up all major networks instantly at the best rates.</p></div></article>
      <article class="card"><span class="ico" style="background:#E8F7EE"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#16A34A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0M12 20h.01M2 9a15 15 0 0 1 20 0"/></svg></span><div><h3>Data Purchase</h3><p>Buy affordable data bundles for all networks.</p></div></article>
      <article class="card"><span class="ico" style="background:#F3EBFF"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#9333EA" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg></span><div><h3>Cable TV</h3><p>Pay for DSTv, GOtv, StarTimes and more in seconds.</p></div></article>
      <article class="card"><span class="ico" style="background:#FFF3E0"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#EA8A0C" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 4 14h7l-1 8 9-12h-7z"/></svg></span><div><h3>Electricity</h3><p>Buy prepaid tokens and pay postpaid bills easily.</p></div></article>
      <article class="card"><span class="ico" style="background:#FFE9F0"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#E11D48" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5zM6 12v5c3 2.5 9 2.5 12 0v-5"/></svg></span><div><h3>Exam PINs</h3><p>Get WAEC, NECO, JAMB and NABTEB PINs instantly.</p></div></article>
      <article class="card"><span class="ico" style="background:#E3F4FD"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#0E8FBF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span><div><h3>Bulk SMS</h3><p>Send bulk SMS to your customers at low rates.</p></div></article>
    </div>
    <div class="more"><a class="btn btn-white" href="/register">View all services <span aria-hidden="true">→</span></a></div>
  </div>
</section>
<section class="why" id="why">
  <div class="wrap">
    <h2 class="title">Why Choose SwiftSub?</h2>
    <div class="grid">
      <article class="item"><div class="circ"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg></div><h3>Secure &amp; Trusted</h3><p>Your transactions are protected with top security standards.</p></article>
      <article class="item"><div class="circ"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 14v-2a9 9 0 0 1 18 0v2"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 00-2-2H3z"/></svg></div><h3>24/7 Support</h3><p>Our support team is always available to assist you anytime.</p></article>
      <article class="item"><div class="circ"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 2h4M12 14l3-3"/><circle cx="12" cy="14" r="8"/></svg></div><h3>Super Fast</h3><p>Enjoy lightning fast transactions in just a few seconds.</p></article>
      <article class="item"><div class="circ"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.6 2.6A2 2 0 0 0 11.2 2H4a2 2 0 0 0-2 2v7.2a2 2 0 0 0 .6 1.4l8.7 8.7a2.4 2.4 0 0 0 3.4 0l6.6-6.6a2.4 2.4 0 0 0 0-3.4z"/><circle cx="7.5"cy="7.5" r=".5" fill="currentColor"/></svg></div><h3>Best Rates</h3><p>We offer the most competitive prices every day.</p></article>
    </div>
  </div>
</section>
<section class="api-sec" id="api">
  <div class="wrap">
    <div class="api">
      <div>
        <h2>Want to use our API?</h2>
        <p>Integrate airtime, data, bills and more into your own product with simple REST endpoints, API keys and webhooks.</p>
        <a class="btn btn-white" href="/api-docs">Get API access</a>
      </div>
<pre class="code" tabindex="0" aria-label="Example API request"><span class="m">POST</span> /v1/transactions/data
<span class="h">Authorization</span>: Bearer <span class="h">pk_live_…</span>
{
  <span class="k">"network"</span>: <span>"mtn"</span>,
  <span class="k">"serviceItemId"</span>: <span>1</span>,
  <span class="k">"phone"</span>: <span>"0803…"</span>
}</pre>
    </div>
  </div>
</section>
<section class="dl-band" id="download">
  <div class="wrap">
    <div class="dl">
      <h2>Download the SwiftSub App</h2>
      <p>Join thousands of users enjoying seamless transactions on the go.</p>
      <div class="qr"><svg id="qr" viewBox="0 0 29 29" shape-rendering="crispEdges" role="img" aria-label="QR code placeholder"></svg></div>
      <small>Scan QR code to download</small>
      <div class="stores" style="margin-top:26px">
        <a class="store" href="/download/SwiftSub.apk" aria-label="Download on the App Store">
          <svg width="30" height="30" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M16.4 12.6c0-2.4 2-3.5 2.1-3.6-1.2-1.7-3-1.9-3.6-1.9-1.5-.2-3 .9-3.8.9s-2-.9-3.2-.9c-1.7 0-3.2 1-4.1 2.5-1.7 3-.4 7.5 1.2 9.9.8 1.2 1.8 2.5 3.1 2.5 1.2-.1 1.7-.8 3.2-.8s1.9.8 3.2.8c1.3 0 2.2-1.2 3-2.4.9-1.4 1.3-2.7 1.3-2.8-.1 0-2.4-.9-2.4-3.7zM14 5.4c.7-.8 1.1-1.9 1-3-1 0-2.1.7-2.8 1.5-.6.7-1.2 1.8-1 2.9 1.1.1 2.1-.6 2.8-1.4z"/></svg>
          <span><small>Download on the</small><strong>App Store</strong></span>
        </a>
        <a class="store" href="/download/SwiftSub.apk" aria-label="Get it on Google Play">
          <svg width="30" height="30" viewBox="0 0 24 24" aria-hidden="true"><path d="M3.6 2.3 13.4 12 3.6 21.7c-.3-.2-.5-.6-.5-1.1V3.4c0-.5.2-.9.5-1.1z" fill="#00D0FF"/><path d="m16.7 8.7-3.3 3.3L3.6 2.3c.4-.3 1-.3 1.6 0l11.5 6.4z" fill="#00E676"/><path d="m16.7 15.3-11.5 6.4c-.6.3-1.2.3-1.6 0l9.8-9.7 3.3 3.3z" fill="#FF3D57"/><path d="m20.3 10.4-3.6-1.7-3.3 3.3 3.3 3.3 3.6-1.7c1-.6 1-2.6 0-3.2z" fill="#FFC107"/></svg>
          <span><small>GET IT ON</small><strong>Google Play</strong></span>
        </a>
      </div>
    </div>
    <div class="news">
      <div class="top">
        <span class="env"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
        <div><h3>Stay updated with SwiftSub</h3><p>Subscribe to get updates on new features and offers.</p></div>
      </div>
      <form id="news" novalidate>
        <label for="email" style="position:absolute;left:-9999px">Email address</label>
        <input id="email" type="email" placeholder="Enter your email" autocomplete="email" required>
        <button class="btn btn-primary" type="submit">Subscribe</button>
        <div class="msg" id="msg" role="status" aria-live="polite"></div>
      </form>
    </div>
  </div>
</section>
</main>
<footer id="contact">
  <div class="wrap">
    <div class="cols">
      <div class="brand">
        <a class="logo" href="/" aria-label="SwiftSub home">
          <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub logo icon" width="40" height="40">
          <span class="word"><span class="name">Swift<b>Sub</b></span><span class="tag">FAST · SIMPLE · TRUSTED</span></span>
        </a>
        <em>SwiftSub — payments made easy.</em>
      </div>
      <div><h4>Products</h4><ul><li><a href="#services">Airtime &amp; Data</a></li><li><a href="#services">Cable &amp; Electricity</a></li><li><a href="#services">Exam PINs</a></li><li><a href="#services">Bulk SMS</a></li></ul></div>
      <div><h4>Company</h4><ul><li><a href="#top">About</a></li><li><a href="#contact">Contact</a></li><li><a href="#">Privacy Policy</a></li><li><a href="#">Terms of Service</a></li></ul></div>
      <div><h4>Developers</h4><ul><li><a href="/api-docs">API Reference</a></li><li><a href="/api-docs">Documentation</a></li><li><a href="/api-docs">Libraries</a></li></ul></div>
      <div class="contact"><h4>Contact</h4><ul>
        <li><a href="mailto:swiftsubvtu@gmail.com">swiftsubvtu@gmail.com</a></li>
        <li><a href="tel:+2347048773865">07048773865</a></li>
        <li style="font-size:17.5px;line-height:1.55">No. 5 Ifesowapo Dada's Quarter, Paara, New Airport Road, Ibadan</li>
      </ul></div>
    </div>
    <div class="legal"><span>© 2026 SwiftSub Technologies</span><span>Built by <strong>SwiftSub Technologies</strong></span></div>
  </div>
</footer>
<script>
// menu
var b=document.getElementById('burger'),m=document.getElementById('menu');
b.addEventListener('click',function(){var o=m.classList.toggle('open');b.setAttribute('aria-expanded',o)});
m.addEventListener('click',function(e){if(e.target.tagName==='A'){m.classList.remove('open');b.setAttribute('aria-expanded','false')}});
// placeholder QR
(function(){
  var N=29,s=document.getElementById('qr'),seed=7,g=[];
  function r(){seed=(seed*1103515245+12345)&0x7fffffff;return seed/0x7fffffff}
  for(var y=0;y<N;y++){g[y]=[];for(var x=0;x<N;x++)g[y][x]=r()>.52?1:0}
  function finder(ox,oy){for(var y=-1;y<8;y++)for(var x=-1;x<8;x++){var X=ox+x,Y=oy+y;if(X<0||Y<0||X>=N||Y>=N)continue;
    var on=(x>=0&&x<7&&y>=0&&y<7)&&(x==0||x==6||y==0||y==6||(x>=2&&x<=4&&y>=2&&y<=4));g[Y][X]=on?1:0}}
  finder(0,0);finder(N-7,0);finder(0,N-7);
  var d='';for(var y=0;y<N;y++)for(var x=0;x<N;x++)if(g[y][x])d+='M'+x+' '+y+'h1v1h-1z';
  s.innerHTML='<path fill="#0A1020" d="'+d+'"/>';
})();
// newsletter
document.getElementById('news').addEventListener('submit',function(e){
  e.preventDefault();var v=document.getElementById('email').value.trim(),msg=document.getElementById('msg');
  if(/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(v)){msg.textContent='Subscribed. Thanks for joining SwiftSub.';document.getElementById('email').value=''}
  else{msg.textContent='Enter a valid email address.'}
});
</script>

@php
$waSettings = app(\App\Services\SettingsService::class);
$waNumbers = $waSettings->whatsappNumbers();
$waFloatingEnabled = $waSettings->whatsappFloatingEnabled();
$waFloatingMessage = $waSettings->whatsappFloatingMessage();
@endphp
@if($waFloatingEnabled && count($waNumbers) > 0)
<div x-data="{ open: false }" class="fixed bottom-5 right-5 z-50 flex flex-col items-end gap-3" style="font-family:Roboto,sans-serif">
    <div x-show="open" x-transition.opacity.scale.origin.bottom.right class="w-72 max-w-[calc(100vw-2.5rem)] overflow-hidden rounded-[20px] border border-slate-200 bg-white shadow-[0_24px_64px_rgba(0,0,0,0.18)]" x-cloak>
        <div class="flex items-center gap-3 px-5 py-4" style="background:#1E2A6B"><span class="flex h-10 w-10 items-center justify-center rounded-full bg-white/15 text-white">💬</span><div><p class="text-sm font-bold text-white">Chat with us</p><p class="text-[11px] text-white/80">Fast replies</p></div></div>
        <div class="divide-y divide-slate-100">
            @foreach($waNumbers as $number)
            <a href="{{ $waSettings->waLink($number, $waFloatingMessage) }}" target="_blank" rel="noopener" class="flex items-center gap-3 px-5 py-3.5 hover:bg-slate-50">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#25D366]/15 text-xs font-bold" style="color:#128c7b">WA</span>
                <div class="min-w-0 flex-1"><p class="truncate text-sm font-bold" style="color:#1E2A6B">{{ $number }}</p><p class="text-[11px] text-slate-400">Support</p></div>
                <svg class="h-4 w-4 shrink-0 text-[#25D366]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </a>
            @endforeach
        </div>
    </div>
    <button @click="open = !open" class="flex h-14 w-14 items-center justify-center rounded-full text-white shadow-[0_12px_32px_rgba(0,0,0,0.18)] transition hover:scale-105" style="background:#25D366" aria-label="Chat on WhatsApp">
        <svg x-show="!open" class="h-7 w-7" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.52.15-.174.199-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
        <svg x-show="open" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" x-cloak><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>
</div>
@endif
<script defer src="{{ asset('js/app.js') }}"></script>
<script defer src="{{ asset('js/alpine.min.js') }}"></script>

</body>
</html>