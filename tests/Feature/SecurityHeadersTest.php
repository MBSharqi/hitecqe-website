<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_and_public_errors_carry_the_security_headers(): void
    {
        $this->get('/admin/login')->assertOk()
            ->assertSee('name="robots" content="noindex, nofollow"', false)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('Content-Security-Policy')
            ->assertHeaderMissing('Strict-Transport-Security');

        $this->get('/missing-page')->assertNotFound()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_csp_is_report_only_and_hsts_requires_verified_production_https(): void
    {
        config(['security.csp_report_only' => true, 'security.hsts' => true]);

        $this->get('https://localhost/admin/login')->assertOk()
            ->assertHeader('Content-Security-Policy-Report-Only')
            ->assertHeaderMissing('Content-Security-Policy')
            ->assertHeaderMissing('Strict-Transport-Security');

        $this->app->instance('env', 'production');

        $this->get('http://localhost/admin/login')->assertOk()->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/admin/login')->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }
}
