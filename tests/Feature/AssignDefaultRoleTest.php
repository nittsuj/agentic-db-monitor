<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Support\Rbac;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AssignDefaultRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_registered_user_becomes_admin(): void
    {
        $this->post('/register', [
            'name' => 'First User',
            'email' => 'first@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'first@example.com')->firstOrFail();

        $this->assertTrue($user->hasRole(Rbac::ADMIN));
        $this->assertFalse($user->hasRole(Rbac::STAF));
    }

    public function test_second_registered_user_becomes_staf(): void
    {
        $this->post('/register', [
            'name' => 'First User',
            'email' => 'first@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        Auth::logout();

        $this->post('/register', [
            'name' => 'Second User',
            'email' => 'second@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $first = User::where('email', 'first@example.com')->firstOrFail();
        $second = User::where('email', 'second@example.com')->firstOrFail();

        $this->assertTrue($first->hasRole(Rbac::ADMIN));
        $this->assertTrue($second->hasRole(Rbac::STAF));
        $this->assertFalse($second->hasRole(Rbac::ADMIN));
    }

    public function test_registering_never_changes_existing_users_role(): void
    {
        $existingAdmin = User::factory()->admin()->create();
        $existingStaf = User::factory()->staf()->create();

        $this->post('/register', [
            'name' => 'Third User',
            'email' => 'third@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertSame([Rbac::ADMIN], $existingAdmin->fresh()->getRoleNames()->all());
        $this->assertSame([Rbac::STAF], $existingStaf->fresh()->getRoleNames()->all());
    }
}
