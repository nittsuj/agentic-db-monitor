<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use App\Support\Rbac;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RbacRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_and_permissions_exist(): void
    {
        $adminRole = Role::findByName(Rbac::ADMIN, 'web');
        $stafRole = Role::findByName(Rbac::STAF, 'web');

        $this->assertEqualsCanonicalizing(
            Rbac::permissions(),
            $adminRole->permissions->pluck('name')->all(),
        );
        $this->assertSame([], $stafRole->permissions->pluck('name')->all());
    }

    public function test_factory_states_assign_roles_and_permissions(): void
    {
        $admin = User::factory()->admin()->create();
        $staf = User::factory()->staf()->create();

        $this->assertTrue($admin->hasRole(Rbac::ADMIN));
        $this->assertTrue($admin->can(Rbac::APPROVE_ACTIONS));

        $this->assertTrue($staf->hasRole(Rbac::STAF));
        $this->assertFalse($staf->can(Rbac::APPROVE_ACTIONS));
    }

    public function test_migration_assigns_roles_to_existing_users(): void
    {
        $this->artisan('migrate:rollback', ['--step' => 1])->assertSuccessful();

        $users = User::factory()->count(3)->create()->sortBy('id')->values();

        $this->artisan('migrate')->assertSuccessful();

        $this->assertTrue($users[0]->fresh()->hasRole(Rbac::ADMIN));
        $this->assertTrue($users[1]->fresh()->hasRole(Rbac::STAF));
        $this->assertTrue($users[2]->fresh()->hasRole(Rbac::STAF));
    }
}
