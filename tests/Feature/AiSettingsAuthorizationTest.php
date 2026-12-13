<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Settings\AiSettingsForm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AiSettingsAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staf_gets_forbidden_on_ai_settings_route(): void
    {
        $this->actingAs(User::factory()->staf()->create())
            ->get(route('settings.ai'))
            ->assertForbidden();
    }

    public function test_admin_can_access_ai_settings_route(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('settings.ai'))
            ->assertOk();
    }

    public function test_staf_cannot_save_or_test_ai_settings_via_livewire(): void
    {
        $this->actingAs(User::factory()->staf()->create());
        Http::fake();

        Livewire::test(AiSettingsForm::class)
            ->set('provider', 'openai')
            ->set('model', 'gpt-4.1-mini')
            ->set('base_url', 'https://api.openai.com/v1')
            ->set('api_key_input', 'staf-attempt-key')
            ->call('save')
            ->assertForbidden();

        Livewire::test(AiSettingsForm::class)
            ->set('api_key_input', 'staf-attempt-key')
            ->call('testConnection')
            ->assertForbidden();

        $this->assertDatabaseCount('ai_settings', 0);
        Http::assertNothingSent();
    }

    public function test_staf_sidebar_hides_ai_settings_links_but_shows_provider(): void
    {
        $this->actingAs(User::factory()->staf()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Pengaturan AI')
            ->assertDontSee(route('settings.ai'), false)
            ->assertSee('<span class="provider"', false);
    }

    public function test_admin_sidebar_shows_ai_settings_links(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pengaturan AI')
            ->assertSee(route('settings.ai'), false);
    }
}
