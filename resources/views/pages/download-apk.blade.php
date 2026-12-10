<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Download SwiftSub App</title>
<meta name="theme-color" content="#1E2A6B">
<link rel="icon" href="{{ asset('images/favicon-64.png') }}">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<style>
body{margin:0;font-family:Roboto,system-ui,sans-serif;background:#FCFDFC;color:#1E2A6B;display:grid;place-items:center;min-height:100vh;padding:20px}
.card{background:#fff;border:1px solid #E3E8EE;border-radius:28px;padding:32px 28px;max-width:420px;width:100%;text-align:center;box-shadow:0 14px 34px rgba(30,42,107,.08)}
.logo{width:64px;height:64px;border-radius:16px;object-fit:cover;margin:0 auto 16px;display:block}
h1{font-size:28px;margin:0 0 10px}
p{color:#6B7280;line-height:1.6;margin:0 0 18px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;background:#1E2A6B;color:#fff;border:0;border-radius:20px;padding:16px 24px;font-weight:700;text-decoration:none;width:100%;margin-top:8px}
.btn-green{background:#34A96A}
.small{font-size:13px;color:#9AA5BD;margin-top:14px}
</style>
</head>
<body>
<div class="card">
<img class="logo" src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub" width="64" height="64">
<h1>Download SwiftSub</h1>
<p>SwiftSub is a PWA — you can install it instantly without Play Store. On Android Chrome, tap <b>⋮ Menu → Add to Home screen → Install</b>. iOS Safari: Share → Add to Home Screen.</p>
<a class="btn" href="/" >← Back to Home</a>
<a class="btn btn-green" href="{{ asset('manifest.webmanifest') }}" download>Download Manifest</a>
<p class="small">APK via Trusted Web Activity coming soon. For now, PWA gives you full app experience: offline support, push notifications, and fast transactions.<br><br>© 2026 SwiftSub Technologies</p>
</div>
<script>
if('serviceWorker' in navigator){navigator.serviceWorker.register('/sw.js').catch(()=>{})}
</script>
</body>
</html>
