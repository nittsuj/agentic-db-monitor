<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Shell\Sidebar;
use App\Models\Threshold;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ResetDemoDataAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staf_cannot_reset_demo_data(): void
    {
        $this->seed(DemoSeeder::class);

        $threshold = Threshold::firstOrFail();
        $thresholdId = $threshold->id;
        $threshold->delete();

        $this->assertDatabaseMissing('thresholds', ['id' => $thresholdId]);

        $this->actingAs(User::factory()->staf()->create());

        Livewire::test(Sidebar::class)
            ->call('resetDemoData')
            ->assertForbidden();

        $this->assertDatabaseMissing('thresholds', ['id' => $thresholdId]);
    }

    public function test_staf_does_not_see_reset_demo_data_button(): void
    {
        $this->actingAs(User::factory()->staf()->create());

        Livewire::test(Sidebar::class)
            ->assertDontSee('Data demo')
            ->assertDontSeeHtml('wire:click="resetDemoData"');
    }

    public function test_admin_sees_reset_demo_data_button(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(Sidebar::class)
            ->assertSee('Data demo')
            ->assertSeeHtml('wire:click="resetDemoData"');
    }
}
