<?php

namespace Tests\Feature\Models;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_created_without_a_role_is_a_customer(): void
    {
        $user = User::query()->create([
            'name' => 'Nadia',
            'email' => 'nadia@example.test',
            'password' => 'password',
        ]);

        $this->assertSame('customer', $user->fresh()->role);
    }

    public function test_is_admin_is_false_for_a_customer(): void
    {
        $user = User::factory()->create();

        $this->assertFalse($user->isAdmin());
    }

    public function test_is_admin_is_true_for_an_admin(): void
    {
        $user = User::factory()->admin()->create();

        $this->assertSame('admin', $user->role);
        $this->assertTrue($user->isAdmin());
    }

    public function test_role_is_not_mass_assignable(): void
    {
        $user = User::query()->create([
            'name' => 'Mallory',
            'email' => 'mallory@example.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->assertSame('customer', $user->fresh()->role);
    }
}
