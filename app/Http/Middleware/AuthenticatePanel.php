<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Filament\Http\Middleware\Authenticate;

/**
 * Filament's panel guard, sending guests to the app's own /login instead of a
 * second login page. It still asks User::canAccessPanel() for signed-in users.
 */
class AuthenticatePanel extends Authenticate
{
    protected function redirectTo($request): ?string
    {
        return route('login');
    }
}
