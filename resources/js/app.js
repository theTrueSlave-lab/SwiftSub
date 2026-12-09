/**
 * ⚠️ This Vite entry point is INTENTIONALLY UNUSED by SwiftSub.
 * ─────────────────────────────────────────────────────────────
 * SwiftSub serves self-hosted, zero-build assets — no Vite bundle,
 * no public/build, no @vite directives in any Blade layout:
 *
 *   Served JS      → public/js/app.js        (all Alpine components:
 *                                             theme store, ui store,
 *                                             pinPad, copier — registered
 *                                             inside a document
 *                                             'alpine:init' listener)
 *   Alpine runtime → public/js/alpine.min.js (self-hosted 3.14.9 CDN build;
 *                                             it calls Alpine.start() itself)
 *   Styles         → public/css/tailwind.css (compiled via Tailwind CLI:
 *                                             npx tailwindcss -i resources/css/tailwind-source.css
 *                                                              -o public/css/tailwind.css --minify)
 *
 * To edit front-end behavior, edit public/js/app.js DIRECTLY (it is plain,
 * unminified, syntax-checkable with `node --check public/js/app.js`).
 *
 * Why no Vite build? (1) Zero-build keeps local setups trivial — no node
 * toolchain required to run the app. (2) The hosting sandbox excludes
 * directories named `build/` from persistence, so a public/build would be
 * silently dropped between sessions anyway.
 */
