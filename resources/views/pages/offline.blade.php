<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Offline · SwiftSub</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
    {{-- PWA meta + SW registration (the partial is URL-building only, so this
         standalone page stays fully functional even when the app is down) --}}
    @include('../partials.pwa')
    <style>
        * { box-sizing: border-box; margin: 0; }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
            color: #1e293b;
            padding: 24px;
        }
        .card {
            width: 100%;
            max-width: 420px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            box-shadow: 0 12px 32px -8px rgb(9 15 51 / .15);
            padding: 40px 32px;
            text-align: center;
        }
        img.logo { width: 72px; height: 72px; border-radius: 18px; margin: 0 auto 20px; display: block; }
        h1 { font-size: 20px; font-weight: 800; letter-spacing: -0.01em; }
        .tag { display: inline-block; margin-bottom: 12px; background: #fff7ed; color: #c2410c; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: .12em; padding: 4px 10px; border-radius: 999px; }
        p { margin-top: 10px; font-size: 14px; line-height: 1.6; color: #64748b; }
        ul { margin: 16px auto 0; max-width: 300px; text-align: left; font-size: 13px; color: #64748b; list-style: none; }
        li { padding: 6px 0; border-bottom: 1px dashed #e2e8f0; }
        li:last-child { border-bottom: 0; }
        li b { color: #334155; }
        button {
            margin-top: 24px;
            width: 100%;
            border: 0;
            border-radius: 14px;
            background: #142464;
            color: #fff;
            font: inherit;
            font-size: 14px;
            font-weight: 700;
            padding: 14px 20px;
            cursor: pointer;
        }
        button:hover { background: #0e1a4e; }
        .hint { margin-top: 12px; font-size: 11px; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="card">
        <img class="logo" src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub" width="72" height="72">
        <span class="tag">No connection</span>
        <h1>You're offline</h1>
        <p>SwiftSub can't reach the network right now, so pages can't be loaded and purchases can't be made.</p>
        <ul>
            <li><b>Check</b> your data / Wi-Fi connection</li>
            <li><b>Reconnect</b>, then retry below</li>
            <li>Your <b>wallet &amp; balance are safe</b> — nothing is lost while offline</li>
        </ul>
        <button onclick="location.reload()">↻ &nbsp;Try again</button>
        <p class="hint">SwiftSub · swiftsubvtu.com.ng</p>
    </div>
    <script>
        // If connectivity returns while this page is open, auto-retry once.
        if ('online' in navigator && navigator.onLine) {
            setTimeout(function () { location.reload(); }, 1500);
        }
        window.addEventListener('online', function () { location.reload(); });
    </script>
</body>
</html>
