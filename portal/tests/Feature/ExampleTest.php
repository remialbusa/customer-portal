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
            ->assertViewIs('landing')
            ->assertSee('aria-roledescription="carousel"', false)
            ->assertSeeTextInOrder(['06:30', 'Hematology', '10:15', 'Patient care', '14:00', 'Clinical chemistry', '19:45', 'Sample transport'])
            ->assertSeeInOrder(['href="#xn-1000"', 'href="#te-lm835"', 'href="#fdc-nx700"', 'href="#hortig-ptts"'], false)
            ->assertSee('Need access?')
            ->assertDontSee('/access-help');

        $html = $response->getContent();
        foreach (['login', 'help'] as $route) {
            $this->assertSame(1, substr_count($html, 'href="'.route($route).'"'), $route);
        }
        foreach (['Previous chapter', 'Next chapter', 'Zoom in', 'Zoom out', 'Reset view'] as $label) {
            $this->assertSame(1, substr_count($html, 'aria-label="'.$label.'"'), $label);
        }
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
