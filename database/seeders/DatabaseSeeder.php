<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['name' => 'Manage platform', 'slug' => 'platform.manage', 'group_name' => 'platform'],
            ['name' => 'Manage users', 'slug' => 'users.manage', 'group_name' => 'users'],
            ['name' => 'Manage roles', 'slug' => 'roles.manage', 'group_name' => 'users'],
            ['name' => 'Manage game modules', 'slug' => 'games.manage', 'group_name' => 'games'],
            ['name' => 'Manage add-ons', 'slug' => 'addons.manage', 'group_name' => 'addons'],
            ['name' => 'Manage modules', 'slug' => 'modules.manage', 'group_name' => 'modules'],
            ['name' => 'Manage tournaments', 'slug' => 'tournaments.manage', 'group_name' => 'tournaments'],
            ['name' => 'Manage Royal Roulette', 'slug' => 'royal-roulette.manage', 'group_name' => 'games'],
            ['name' => 'Manage Lucky Wheel', 'slug' => 'lucky-wheel.manage', 'group_name' => 'games'],
            ['name' => 'View audit log', 'slug' => 'audit.view', 'group_name' => 'security'],
        ];

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(
                ['slug' => $permission['slug'], 'guard_name' => 'web'],
                $permission,
            );
        }

        $superAdmin = Role::query()->updateOrCreate(
            ['slug' => 'super-admin', 'guard_name' => 'web'],
            ['name' => 'Super Administrator', 'is_system' => true],
        );

        $player = Role::query()->updateOrCreate(
            ['slug' => 'player', 'guard_name' => 'web'],
            ['name' => 'Player', 'is_system' => true],
        );

        $superAdmin->permissions()->sync(Permission::query()->where('guard_name', 'web')->pluck('id'));
        $player->permissions()->sync([]);
    }
}
