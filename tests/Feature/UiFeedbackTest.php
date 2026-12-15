<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ActionCategory;
use App\Enums\ActionStatus;
use App\Livewire\Approvals\ApprovalQueue;
use App\Livewire\Dashboard\HealthDashboard;
use App\Livewire\Projects\ThresholdManager;
use App\Models\MetricSample;
use App\Models\PendingAction;
use App\Models\Project;
use App\Models\Threshold;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Every action confirms what it did, and the dashboard states its overall
 * health before any chart.
 */
class UiFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_denying_an_action_confirms_it_with_a_toast(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $project = Project::factory()->create();
        session(['active_project_id' => $project->id]);

        $action = PendingAction::factory()->create([
            'project_id' => $project->id,
            'engine' => $project->driver->value,
            'category' => ActionCategory::Ddl,
            'command' => 'DROP TABLE events',
            'status' => ActionStatus::Pending,
        ]);

        Livewire::test(ApprovalQueue::class)
            ->call('deny', $action->id)
            ->assertDispatched('toast', message: 'Usulan ditolak. Perintah tidak dijalankan.', tone: 'info');
    }

    public function test_saving_and_deleting_a_threshold_confirm_it_with_a_toast(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $project = Project::factory()->create();
        session(['active_project_id' => $project->id]);

        $component = Livewire::test(ThresholdManager::class)
            ->set('key', 'slow_queries_per_min')
            ->set('value', 5)
            ->call('save')
            ->assertDispatched('toast', message: 'Threshold ditambahkan.', tone: 'ok');

        $component->call('delete', Threshold::firstOrFail()->id)
            ->assertDispatched('toast', message: 'Threshold dihapus.', tone: 'ok');
    }

    public function test_dashboard_says_all_is_normal_and_lists_metrics_without_data(): void
    {
        $project = Project::factory()->create();
        session(['active_project_id' => $project->id]);

        Threshold::factory()->for($project)->create();
        MetricSample::factory()->for($project)->create([
            'key' => 'connection_pool_used',
            'value' => 20.0,
            'captured_at' => now()->subMinute(),
        ]);

        Livewire::withoutLazyLoading()
            ->test(HealthDashboard::class)
            ->assertSee('Semua metrik normal')
            ->assertSee('1 metrik dalam batas threshold')
            ->assertSee('Sampel terakhir')
            ->assertSee('Belum ada data untuk')
            ->assertDontSee('melewati threshold');
    }

    public function test_dashboard_without_thresholds_does_not_claim_metrics_are_within_them(): void
    {
        $project = Project::factory()->create();
        session(['active_project_id' => $project->id]);

        MetricSample::factory()->for($project)->create([
            'key' => 'connection_pool_used',
            'value' => 20.0,
            'captured_at' => now()->subMinute(),
        ]);

        Livewire::withoutLazyLoading()
            ->test(HealthDashboard::class)
            ->assertDontSee('Semua metrik normal')
            ->assertDontSee('dalam batas threshold')
            ->assertSee('Belum ada threshold aktif untuk 1 metrik.')
            ->assertSee('belum ada threshold');
    }

    public function test_dashboard_without_samples_does_not_claim_all_is_normal(): void
    {
        $project = Project::factory()->create();
        session(['active_project_id' => $project->id]);

        Livewire::withoutLazyLoading()
            ->test(HealthDashboard::class)
            ->assertDontSee('Semua metrik normal')
            ->assertSee('Belum ada metrik');
    }
}
