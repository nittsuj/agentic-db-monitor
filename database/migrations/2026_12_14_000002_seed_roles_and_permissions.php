<?php

use App\Models\User;
use App\Support\Rbac;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Rbac::permissions() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (Rbac::roles() as $name) {
            Role::findOrCreate($name, 'web')->syncPermissions(Rbac::permissionsFor($name));
        }

        // Existing users: the oldest becomes admin, the rest staf.
        $users = User::query()->with('roles')->orderBy('id')->get();
        $users->first()?->assignRole(Rbac::ADMIN);
        $users->skip(1)->each(fn (User $user) => $user->assignRole(Rbac::STAF));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Role::whereIn('name', Rbac::roles())->delete();
        Permission::whereIn('name', Rbac::permissions())->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
