<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_see_the_public_landing_page_with_seo_tags(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('CargoTrace', false)
            ->assertSee('<meta name="description"', false)
            ->assertSee('rel="canonical"', false);
    }

    public function test_logged_in_users_are_sent_to_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertRedirect('/dashboard');
    }

    public function test_sitemap_and_robots_are_served(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee('/login', false);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Sitemap:', false);
    }

    public function test_seed_demo_command_is_idempotent(): void
    {
        $this->artisan('cargotrace:seed-demo')
            ->assertSuccessful();

        $count = \App\Models\Shipment::count();

        // CargoTrace uses 8 sea shipments.
        $this->assertSame(8, $count);

        // Running the seeder again must not duplicate shipments.
        $this->artisan('cargotrace:seed-demo')
            ->assertSuccessful();

        $this->assertSame($count, \App\Models\Shipment::count());
    }
}
