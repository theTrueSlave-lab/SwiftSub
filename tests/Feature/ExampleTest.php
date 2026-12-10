<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_shows_the_public_landing_page_to_guests(): void
    {
        // '/' is the public landing page now (dashboard lives at /dashboard).
        $this->get('/')->assertOk()->assertSee('SwiftSub');
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('SwiftSub');
    }
}
