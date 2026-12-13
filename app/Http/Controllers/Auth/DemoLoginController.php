<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoLoginController extends Controller
{
    private const ACCOUNTS = [
        'admin' => 'admin@example.com',
        'staf' => 'staf@example.com',
    ];

    public function store(Request $request, string $account): RedirectResponse
    {
        abort_unless(config('app.demo_login'), 404);
        abort_unless(isset(self::ACCOUNTS[$account]), 404);

        $user = User::where('email', self::ACCOUNTS[$account])->first();
        abort_if($user === null, 404);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
