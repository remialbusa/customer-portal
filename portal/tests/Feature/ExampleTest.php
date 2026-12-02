<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;
    /**
     * Guests hitting / see the public landing page.
     */
    public function test_guests_see_the_landing_page(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('Laboratory service,')
            ->assertSee('Need access?')
            ->assertDontSee('/access-help');
    }

    /**
     * Signed-in users hitting / land on their home dashboard.
     */
    public function test_authenticated_users_are_redirected_home(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $this->actingAs($user);

        $response = $this->get('/');

        $response->assertRedirect(route('dashboard', absolute: false));
    }
}
