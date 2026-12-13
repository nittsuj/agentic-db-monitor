<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ActionCategory;
use App\Enums\ActionStatus;
use App\Livewire\Approvals\ApprovalQueue;
use App\Models\PendingAction;
use App\Models\Project;
use App\Models\User;
use App\Services\Database\MutationExecutor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ApprovalAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staf_cannot_approve_and_executor_is_never_called(): void
    {
        $this->actingAs(User::factory()->staf()->create());
        $project = Project::factory()->create();
        session(['active_project_id' => $project->id]);

        $action = PendingAction::factory()->create([
            'project_id' => $project->id,
            'engine' => $project->driver->value,
            'category' => ActionCategory::Maintenance,
            'command' => 'ANALYZE TABLE events',
            'status' => ActionStatus::Pending,
        ]);

        $mock = \Mockery::mock(MutationExecutor::class);
        $mock->shouldNotReceive('execute');
        $this->app->instance(MutationExecutor::class, $mock);

        Livewire::test(ApprovalQueue::class)
            ->call('approve', $action->id)
            ->assertForbidden();

        $this->assertSame(ActionStatus::Pending, $action->fresh()->status);
    }

    public function test_staf_cannot_deny(): void
    {
        $this->actingAs(User::factory()->staf()->create());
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
            ->assertForbidden();

        $this->assertSame(ActionStatus::Pending, $action->fresh()->status);
    }

    public function test_staf_sees_waiting_label_instead_of_action_buttons(): void
    {
        $this->actingAs(User::factory()->staf()->create());
        $project = Project::factory()->create();
        session(['active_project_id' => $project->id]);

        PendingAction::factory()->create([
            'project_id' => $project->id,
            'status' => ActionStatus::Pending,
            'command' => 'DELETE FROM events WHERE id < 10',
        ]);

        Livewire::test(ApprovalQueue::class)
            ->assertSee('Menunggu persetujuan admin')
            ->assertDontSee('Setujui')
            ->assertDontSeeHtml("ask('deny'");
    }

    public function test_admin_sees_action_buttons(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $project = Project::factory()->create();
        session(['active_project_id' => $project->id]);

        PendingAction::factory()->create([
            'project_id' => $project->id,
            'status' => ActionStatus::Pending,
            'command' => 'DELETE FROM events WHERE id < 10',
        ]);

        Livewire::test(ApprovalQueue::class)
            ->assertSee('Setujui')
            ->assertSeeHtml("ask('deny'")
            ->assertDontSee('Menunggu persetujuan admin');
    }
}
