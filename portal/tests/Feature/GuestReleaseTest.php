<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestReleaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_help_uses_production_copy(): void
    {
        $this->get('/help')
            ->assertOk()
            ->assertSee('Getting access to the portal')
            ->assertSee('Accounts are provisioned by MC BioTechnical Solutions')
            ->assertSee('Forgot password')
            ->assertDontSee('Back to dashboard')
            ->assertDontSee('sandbox')
            ->assertDontSee('demo.test')
            ->assertDontSee('DemoPortal!2026')
            ->assertDontSee('/access-help');
    }

    public function test_guest_login_uses_the_guest_access_skin_and_volt_component(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSeeVolt('pages.auth.login')
            ->assertSee('Account access')
            ->assertSee('Your email address')
            ->assertSee('Show password', false)
            ->assertSee('Need access?')
            ->assertDontSee('/access-help');
    }

    public function test_forgot_and_reset_password_pages_use_the_guest_access_skin(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertSeeVolt('pages.auth.forgot-password')
            ->assertSee('Forgot your password?')
            ->assertSee('Email password reset link');

        $this->get('/reset-password/test-token')
            ->assertOk()
            ->assertSeeVolt('pages.auth.reset-password')
            ->assertSee('Reset your password')
            ->assertSee('Confirm password');
    }

    public function test_signed_in_customers_see_workspace_help(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $this->actingAs($user)
            ->get('/help')
            ->assertOk()
            ->assertViewIs('help-workspace')
            ->assertSeeText('How can we help?')
            ->assertSeeText('Search help articles')
            ->assertDontSee('Getting access to the portal');
    }
}
