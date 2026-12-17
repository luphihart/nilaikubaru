<?php

namespace App\Services\Master;

use App\Enums\Role;
use App\Models\User;
use App\Services\AuditLogService;
use DomainException;

class PenggunaService
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function buat(array $data): User
    {
        $role = Role::from($data['role']);

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => ($data['email'] ?? null) ?: null,
            'password' => $role->defaultPassword(),
            'role' => $role,
            'is_active' => true,
            'must_change_password' => true,
        ]);

        $this->audit->catat('create', $user, null, [
            'username' => $user->username,
            'role' => $user->role->value,
        ]);

        return $user;
    }

    public function resetPassword(User $user): void
    {
        $user->forceFill([
            'password' => $user->role->defaultPassword(),
            'must_change_password' => true,
        ])->save();

        $this->audit->catat('reset_password', $user, null, [
            'username' => $user->username,
            'role' => $user->role->value,
        ]);
    }

    public function ubahStatusAktif(User $target, int $aktorId): User
    {
        if ($target->id === $aktorId) {
            throw new DomainException('Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $lama = ['is_active' => $target->is_active];
        $target->update(['is_active' => ! $target->is_active]);

        $this->audit->catat('update', $target, $lama, ['is_active' => $target->is_active]);

        return $target;
    }
}
