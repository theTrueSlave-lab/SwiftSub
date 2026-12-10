<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * P2-4: WebAuthn UX cleanup.
 * Ceremony JS lives in the shared resources/js/webauthn.js module; the views
 * must use semantic aria-live status regions instead of alert()/console.
 */
class WebAuthnUiTest extends TestCase
{
    public function test_webauthn_views_have_no_alert_or_console_calls(): void
    {
        foreach (['auth/login.blade.php', 'profile/webauthn.blade.php'] as $view) {
            $source = file_get_contents(resource_path('views/'.$view));

            $this->assertStringNotContainsString('alert(', $source, "{$view} must not use alert()");
            $this->assertStringNotContainsString('console.', $source, "{$view} must not use console logging");
        }
    }

    public function test_login_status_region_is_announced_to_screen_readers(): void
    {
        $source = file_get_contents(resource_path('views/auth/login.blade.php'));

        $this->assertStringContainsString('role="status"', $source);
        $this->assertStringContainsString('aria-live="polite"', $source);
        $this->assertStringContainsString('SwiftSubWebAuthn.loginWithPasskey', $source);
    }

    public function test_shared_webauthn_module_is_imported_by_the_app_bundle(): void
    {
        $this->assertFileExists(resource_path('js/webauthn.js'));

        $appJs = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("from './webauthn'", $appJs);
        $this->assertStringContainsString('window.SwiftSubWebAuthn = WebAuthn', $appJs);
    }
}
