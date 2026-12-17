<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Siswa;
use App\Models\User;

class SiswaPolicy
{
    public function view(User $user, Siswa $siswa): bool
    {
        if (in_array($user->role, [Role::Admin, Role::Bk], true)) {
            return true;
        }

        return $user->role === Role::Siswa && $siswa->user_id === $user->id;
    }
}
