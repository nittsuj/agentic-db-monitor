<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_login_is_disabled_by_default(): void
    {
        $this->seed(DemoSeeder::class);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Masuk sebagai Admin')
            ->assertDontSee('Masuk sebagai Staf');

        $this->post(route('demo-login', 'admin'))
            ->assertNotFound();

        $this->assertGuest();
    }

    public function test_demo_login_buttons_appear_and_sign_in_admin_and_staf_when_enabled(): void
    {
        config(['app.demo_login' => true]);
        $this->seed(DemoSeeder::class);

        $admin = User::where('email', 'admin@example.com')->sole();
        $staf = User::where('email', 'staf@example.com')->sole();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk sebagai Admin')
            ->assertSee('Masuk sebagai Staf');

        $this->post(route('demo-login', 'admin'))
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($admin);

        $this->post(route('logout'));

        $this->post(route('demo-login', 'staf'))
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($staf);
    }

    public function test_unknown_demo_account_returns_not_found(): void
    {
        config(['app.demo_login' => true]);
        $this->seed(DemoSeeder::class);

        $this->post('/demo-login/root')
            ->assertNotFound();

        $this->assertGuest();
    }

    public function test_missing_demo_user_returns_not_found(): void
    {
        config(['app.demo_login' => true]);

        $this->post(route('demo-login', 'admin'))
            ->assertNotFound();

        $this->assertGuest();
    }

    public function test_authenticated_user_cannot_use_demo_login_to_switch_accounts(): void
    {
        config(['app.demo_login' => true]);
        $this->seed(DemoSeeder::class);

        $staf = User::where('email', 'staf@example.com')->sole();

        $this->actingAs($staf)
            ->post(route('demo-login', 'admin'))
            ->assertRedirect();

        $this->assertAuthenticatedAs($staf);
    }
}
