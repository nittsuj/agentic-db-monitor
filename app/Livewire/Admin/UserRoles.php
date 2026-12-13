<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Livewire\Concerns\ShowsToasts;
use App\Models\User;
use App\Support\Rbac;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Pengguna')]
class UserRoles extends Component
{
    use ShowsToasts;

    public function setRole(int $userId, string $role): void
    {
        $this->authorize(Rbac::MANAGE_USERS);

        abort_unless(in_array($role, Rbac::roles(), true), 422);
        abort_if($userId === auth()->id(), 422, 'Kamu tidak bisa mengubah peranmu sendiri.');

        $user = User::findOrFail($userId);

        $isLastAdmin = $user->hasRole(Rbac::ADMIN)
            && User::role(Rbac::ADMIN)->count() === 1;
        abort_if($isLastAdmin && $role !== Rbac::ADMIN, 422, 'Harus ada minimal satu admin.');

        $user->syncRoles([$role]);
        $this->toast('Peran pengguna diperbarui.');
    }

    public function render(): View
    {
        return view('livewire.admin.user-roles', [
            'users' => User::with('roles')->orderBy('name')->get(),
            'roles' => Rbac::roles(),
        ]);
    }
}
