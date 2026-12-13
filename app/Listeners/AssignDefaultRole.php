<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\User;
use App\Support\Rbac;
use Illuminate\Auth\Events\Registered;

class AssignDefaultRole
{
    public function handle(Registered $event): void
    {
        /** @var User $user */
        $user = $event->user;

        $hasAdmin = User::role(Rbac::ADMIN)->whereKeyNot($user->getKey())->exists();

        $user->assignRole($hasAdmin ? Rbac::STAF : Rbac::ADMIN);
    }
}
