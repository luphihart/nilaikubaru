<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Jurusan;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator',
                'email' => 'admin@sekolah.sch.id',
                'password' => Role::Admin->defaultPassword(),
                'role' => Role::Admin,
                'is_active' => true,
                'must_change_password' => true,
            ]
        );

        User::firstOrCreate(
            ['username' => 'bk'],
            [
                'name' => 'Guru BK',
                'email' => 'bk@sekolah.sch.id',
                'password' => Role::Bk->defaultPassword(),
                'role' => Role::Bk,
                'is_active' => true,
                'must_change_password' => true,
            ]
        );

        TahunAjaran::firstOrCreate(
            ['nama' => '2025/2026'],
            [
                'tahun_mulai' => 2025,
                'is_aktif' => true,
            ]
        );

        $jurusans = [
            ['kode' => 'TKJ', 'nama' => 'Teknik Komputer dan Jaringan'],
            ['kode' => 'RPL', 'nama' => 'Rekayasa Perangkat Lunak'],
            ['kode' => 'AKL', 'nama' => 'Akuntansi dan Keuangan Lembaga'],
        ];

        foreach ($jurusans as $jurusan) {
            Jurusan::firstOrCreate(
                ['kode' => $jurusan['kode']],
                ['nama' => $jurusan['nama'], 'is_aktif' => true]
            );
        }
    }
}
