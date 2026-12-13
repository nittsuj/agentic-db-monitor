<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Projects\ThresholdManager;
use App\Models\Project;
use App\Models\Threshold;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ThresholdAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staf_cannot_save_edit_delete_or_toggle_thresholds(): void
    {
        $this->actingAs(User::factory()->staf()->create());

        $project = Project::factory()->create();
        $threshold = Threshold::factory()->for($project)->create([
            'key' => 'connection_pool_used',
            'value' => 80.0,
            'enabled' => true,
        ]);
        session(['active_project_id' => $project->id]);

        Livewire::test(ThresholdManager::class)
            ->set('key', 'slow_queries_per_min')
            ->set('operator', 'gt')
            ->set('value', 5)
            ->call('save')
            ->assertForbidden();

        Livewire::test(ThresholdManager::class)
            ->call('edit', $threshold->id)
            ->assertForbidden();

        Livewire::test(ThresholdManager::class)
            ->call('delete', $threshold->id)
            ->assertForbidden();

        Livewire::test(ThresholdManager::class)
            ->call('toggle', $threshold->id)
            ->assertForbidden();

        $this->assertDatabaseCount('thresholds', 1);
        $this->assertTrue((bool) $threshold->fresh()->enabled);
        $this->assertSame(80.0, (float) $threshold->fresh()->value);
    }

    public function test_staf_can_view_thresholds_page_read_only(): void
    {
        $user = User::factory()->staf()->create();
        $project = Project::factory()->create();
        Threshold::factory()->for($project)->create(['key' => 'connection_pool_used', 'value' => 80.0]);

        $this->actingAs($user)
            ->withSession(['active_project_id' => $project->id])
            ->get(route('thresholds'))
            ->assertOk()
            ->assertSee('Aturan')
            ->assertSee('80.0')
            ->assertDontSee('Tambah threshold')
            ->assertDontSee('wire:click="toggle(', false)
            ->assertDontSee('wire:click="edit(', false)
            ->assertDontSee('wire:click="delete(', false);
    }

    public function test_admin_sees_threshold_controls_and_form(): void
    {
        $user = User::factory()->admin()->create();
        $project = Project::factory()->create();
        $threshold = Threshold::factory()->for($project)->create(['key' => 'connection_pool_used', 'value' => 80.0]);

        $this->actingAs($user)
            ->withSession(['active_project_id' => $project->id])
            ->get(route('thresholds'))
            ->assertOk()
            ->assertSee('Tambah threshold')
            ->assertSee('wire:click="toggle(\''.$threshold->id.'\')"', false)
            ->assertSee('wire:click="edit(\''.$threshold->id.'\')"', false)
            ->assertSee('wire:click="delete(\''.$threshold->id.'\')"', false);
    }
}
