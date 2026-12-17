<?php

namespace App\Services\Master;

use App\Enums\Role;
use App\Enums\StatusSiswa;
use App\Models\Siswa;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;

class SiswaService
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function buat(array $data): Siswa
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['nama'],
                'username' => $data['nis'],
                'password' => Role::Siswa->defaultPassword(),
                'role' => Role::Siswa,
                'is_active' => ($data['status'] ?? StatusSiswa::Aktif->value) === StatusSiswa::Aktif->value,
                'must_change_password' => true,
            ]);

            $siswa = Siswa::create([
                'user_id' => $user->id,
                'nis' => $data['nis'],
                'nisn' => $data['nisn'] ?: null,
                'nama' => $data['nama'],
                'jenis_kelamin' => $data['jenis_kelamin'] ?: null,
                'jurusan_id' => $data['jurusan_id'],
                'angkatan' => $data['angkatan'],
                'status' => $data['status'] ?? StatusSiswa::Aktif->value,
            ]);

            $this->audit->catat('create', $siswa, null, $siswa->toArray());

            return $siswa;
        });
    }

    public function perbarui(Siswa $siswa, array $data): Siswa
    {
        return DB::transaction(function () use ($siswa, $data) {
            $lama = $siswa->toArray();

            $siswa->update([
                'nis' => $data['nis'],
                'nisn' => $data['nisn'] ?: null,
                'nama' => $data['nama'],
                'jenis_kelamin' => $data['jenis_kelamin'] ?: null,
                'jurusan_id' => $data['jurusan_id'],
                'angkatan' => $data['angkatan'],
                'status' => $data['status'],
            ]);

            if ($siswa->user) {
                $siswa->user->update([
                    'name' => $data['nama'],
                    'username' => $data['nis'],
                    'is_active' => $data['status'] === StatusSiswa::Aktif->value,
                ]);
            }

            $this->audit->catat('update', $siswa, $lama, $siswa->fresh()->toArray());

            return $siswa;
        });
    }

    public function resetPassword(Siswa $siswa): void
    {
        if (! $siswa->user) {
            return;
        }

        $siswa->user->forceFill([
            'password' => Role::Siswa->defaultPassword(),
            'must_change_password' => true,
        ])->save();

        $this->audit->catat('reset_password', $siswa->user, null, [
            'username' => $siswa->user->username,
            'role' => Role::Siswa->value,
        ]);
    }
}
