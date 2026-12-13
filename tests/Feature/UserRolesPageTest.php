<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Admin\UserRoles;
use App\Models\User;
use App\Support\Rbac;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class UserRolesPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_route_access_by_role(): void
    {
        $this->get(route('admin.users'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->staf()->create())
            ->get(route('admin.users'))
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Daftar pengguna');
    }

    public function test_admin_can_promote_staf_and_demote_another_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->staf()->create();

        $this->actingAs($admin);

        Livewire::test(UserRoles::class)
            ->call('setRole', $other->id, Rbac::ADMIN)
            ->assertOk();

        $this->assertTrue($other->fresh()->hasRole(Rbac::ADMIN));
        $this->assertFalse($other->fresh()->hasRole(Rbac::STAF));

        Livewire::test(UserRoles::class)
            ->call('setRole', $other->id, Rbac::STAF)
            ->assertOk();

        $this->assertTrue($other->fresh()->hasRole(Rbac::STAF));
        $this->assertFalse($other->fresh()->hasRole(Rbac::ADMIN));
    }

    public function test_cannot_change_own_role(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();

        $this->actingAs($admin);

        Livewire::test(UserRoles::class)
            ->call('setRole', $admin->id, Rbac::STAF)
            ->assertStatus(422);

        $this->assertTrue($admin->fresh()->hasRole(Rbac::ADMIN));
    }

    public function test_cannot_demote_the_last_admin(): void
    {
        $soleAdmin = User::factory()->admin()->create();
        $actingUser = User::factory()->create();
        $actingUser->givePermissionTo(Rbac::MANAGE_USERS);

        $this->actingAs($actingUser);

        Livewire::test(UserRoles::class)
            ->call('setRole', $soleAdmin->id, Rbac::STAF)
            ->assertStatus(422);

        $this->assertTrue($soleAdmin->fresh()->hasRole(Rbac::ADMIN));
    }

    public function test_unknown_role_returns_422(): void
    {
        $admin = User::factory()->admin()->create();
        $staf = User::factory()->staf()->create();

        $this->actingAs($admin);

        Livewire::test(UserRoles::class)
            ->call('setRole', $staf->id, 'superuser')
            ->assertStatus(422);

        $this->assertTrue($staf->fresh()->hasRole(Rbac::STAF));
    }

    public function test_query_count_does_not_grow_with_user_count(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->staf()->count(2)->create();

        $this->actingAs($admin);
        $admin->can(Rbac::MANAGE_USERS);

        $countQueries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            Livewire::test(UserRoles::class)->assertOk();
            $n = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $n;
        };

        $small = $countQueries();

        User::factory()->staf()->count(27)->create();

        $large = $countQueries();

        $this->assertSame($small, $large);
    }
}
