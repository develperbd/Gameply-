<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Authorization\RoleAssignmentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_grant_permissions_and_can_be_revoked(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->create([
            'username' => 'test-player',
            'name' => 'Test Player',
            'email' => 'player@example.test',
            'password' => 'a-long-test-password',
        ]);

        $service = app(RoleAssignmentService::class);
        $service->assign($user, 'super-admin');

        $this->assertTrue($user->hasRole('super-admin'));
        $this->assertTrue($user->hasPermissionTo('games.manage'));
        $this->assertTrue($user->hasPermissionTo('addons.manage'));
        $this->assertTrue(Gate::forUser($user)->allows('games.manage'));

        $service->revoke($user, 'super-admin');

        $this->assertFalse($user->hasRole('super-admin'));
        $this->assertFalse($user->hasPermissionTo('games.manage'));
    }

    public function test_player_role_does_not_receive_admin_permissions(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->create([
            'username' => 'ordinary-player',
            'name' => 'Ordinary Player',
            'email' => 'ordinary@example.test',
            'password' => 'a-long-test-password',
        ]);

        app(RoleAssignmentService::class)->assign($user, 'player');

        $this->assertTrue($user->hasRole('player'));
        $this->assertFalse($user->hasPermissionTo('users.manage'));
        $this->assertFalse(Gate::forUser($user)->allows('users.manage'));
    }
}
