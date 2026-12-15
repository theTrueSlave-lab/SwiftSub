{{-- PWA: manifest, icons, theme colour, iOS meta + service-worker registration.
     Included from every layout (user, admin, public/legal pages). --}}
<meta name="theme-color" content="{{ config('design.brand') }}">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="SwiftSub">
<script>
    (function () {
        if ('serviceWorker' in navigator && window.isSecureContext) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js', { scope: '/' })
                    .catch(function (err) { console.warn('Service worker registration failed:', err); });
            });
        }
    })();
</script>
