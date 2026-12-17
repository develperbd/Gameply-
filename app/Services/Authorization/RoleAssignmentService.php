<?php

namespace App\Services\Authorization;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RoleAssignmentService
{
    public function assign(User $user, string $roleSlug): void
    {
        $role = Role::query()->where('slug', $roleSlug)->first();

        if ($role === null) {
            throw new InvalidArgumentException('The requested role does not exist.');
        }

        DB::transaction(function () use ($user, $role): void {
            $user->roles()->syncWithoutDetaching([$role->id]);
        });
    }

    public function revoke(User $user, string $roleSlug): void
    {
        $role = Role::query()->where('slug', $roleSlug)->first();

        if ($role === null) {
            return;
        }

        DB::transaction(function () use ($user, $role): void {
            $user->roles()->detach($role->id);
        });
    }
}
