<?php

/*
|--------------------------------------------------------------------------
| Design palette (server-rendered surfaces)
|--------------------------------------------------------------------------
|
| Blade views must not contain raw hex colours (enforced by
| scripts/ui-lint.sh). Surfaces that cannot read CSS custom properties
| (PWA theme-color, e-mail templates, DomPDF receipts/statements) pull
| their colours from here instead. Keep in sync with resources/css/app.css.
|
*/

return [
    'brand' => '#142464',
    'ink' => '#0f172a',
    'body' => '#475569',
    'muted' => '#52617a',
    'surface' => '#ffffff',
    'canvas' => '#f1f5f9',
    'border' => '#e2e8f0',
    'border_strong' => '#cbd5e1',
    'primary' => '#126e3c',
    'primary_fill' => '#1fa55a',
    'primary_soft' => '#e9faf0',
    'danger' => '#be123c',
    'danger_soft' => '#fff1f2',
    'warning' => '#b45309',
    'warning_fill' => '#f59e0b',
    'warning_soft' => '#fef3c6',
    'trust' => '#1d4ed8',
    'trust_soft' => '#eff6ff',
    'cat_3' => '#6d28d9',
    'cat_3_soft' => '#f5f3ff',
    'whatsapp' => '#25D366',
    'whatsapp_ink' => '#0f172a',
];
