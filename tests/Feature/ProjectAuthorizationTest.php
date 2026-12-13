<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DbDriver;
use App\Livewire\Projects\CreateProjectModal;
use App\Livewire\Projects\ProjectManager;
use App\Livewire\Shell\Sidebar;
use App\Models\Project;
use App\Models\User;
use App\Services\Database\PermissionChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class ProjectAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staf_cannot_create_a_project(): void
    {
        $this->actingAs(User::factory()->staf()->create());

        $mockChecker = Mockery::mock(PermissionChecker::class);
        $mockChecker->shouldNotReceive('check');
        $this->app->instance(PermissionChecker::class, $mockChecker);

        Livewire::test(CreateProjectModal::class)
            ->set('name', 'Unauthorized DB')
            ->set('driver', 'mysql')
            ->set('host', '127.0.0.1')
            ->set('port', 3306)
            ->set('database', 'secret')
            ->set('username', 'root')
            ->call('save')
            ->assertForbidden();

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_staf_cannot_edit_save_test_connection_or_delete_a_project(): void
    {
        $this->actingAs(User::factory()->staf()->create());

        $project = Project::factory()->create([
            'name' => 'Original DB',
            'driver' => DbDriver::MySql,
            'host' => '127.0.0.1',
            'port' => 3306,
            'database' => 'app',
            'username' => 'root',
        ]);

        Livewire::test(ProjectManager::class)
            ->call('edit', $project->id)
            ->assertForbidden();

        Livewire::test(ProjectManager::class)
            ->set('projectId', $project->id)
            ->set('name', 'Hacked DB')
            ->set('driver', 'mysql')
            ->set('host', '127.0.0.1')
            ->set('port', 3306)
            ->set('database', 'app')
            ->set('username', 'root')
            ->call('save')
            ->assertForbidden();

        $mockChecker = Mockery::mock(PermissionChecker::class);
        $mockChecker->shouldNotReceive('check');
        $this->app->instance(PermissionChecker::class, $mockChecker);

        Livewire::test(ProjectManager::class)
            ->set('projectId', $project->id)
            ->set('name', 'Original DB')
            ->set('driver', 'mysql')
            ->set('host', '127.0.0.1')
            ->set('port', 3306)
            ->set('database', 'app')
            ->set('username', 'root')
            ->call('testConnection')
            ->assertForbidden();

        Livewire::test(ProjectManager::class)
            ->set('projectId', $project->id)
            ->call('delete')
            ->assertForbidden();

        $this->assertDatabaseCount('projects', 1);
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Original DB',
        ]);
    }

    public function test_staf_can_still_switch_active_project(): void
    {
        $this->actingAs(User::factory()->staf()->create());
        $project = Project::factory()->create();

        $this->get(route('switch-project', $project))
            ->assertRedirect(route('dashboard'));

        $this->assertSame($project->id, session('active_project_id'));
    }

    public function test_staf_does_not_see_create_edit_or_delete_controls(): void
    {
        $this->actingAs(User::factory()->staf()->create());
        $project = Project::factory()->create(['name' => 'Produksi']);

        Livewire::test(Sidebar::class)
            ->assertDontSee('create-project-modal', false)
            ->assertDontSee('Tambah');

        Livewire::test(ProjectManager::class)
            ->assertSee('Produksi')
            ->assertDontSeeHtml('wire:click="edit(')
            ->assertDontSee('Hapus project');
    }

    public function test_admin_sees_create_edit_and_delete_controls(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $project = Project::factory()->create(['name' => 'Produksi']);

        Livewire::test(Sidebar::class)
            ->assertSee('create-project-modal', false)
            ->assertSee('Tambah');

        Livewire::test(ProjectManager::class)
            ->assertSeeHtml('wire:click="edit(\''.$project->id.'\')"')
            ->call('edit', $project->id)
            ->assertSee('Hapus project');
    }
}
