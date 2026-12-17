<?php

namespace App\Models;

use App\Enums\JenisKelamin;
use App\Enums\StatusSiswa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Siswa extends Model
{
    protected $fillable = [
        'user_id',
        'nis',
        'nisn',
        'nama',
        'jenis_kelamin',
        'jurusan_id',
        'angkatan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'jenis_kelamin' => JenisKelamin::class,
            'angkatan' => 'integer',
            'status' => StatusSiswa::class,
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', StatusSiswa::Aktif);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class);
    }

    public function riwayatKelas(): HasMany
    {
        return $this->hasMany(RiwayatKelas::class);
    }

    public function nilais(): HasMany
    {
        return $this->hasMany(Nilai::class);
    }

    public function nilaiPkls(): HasMany
    {
        return $this->hasMany(NilaiPkl::class);
    }

    public function rankingSemesters(): HasMany
    {
        return $this->hasMany(RankingSemester::class);
    }

    public function rankingSnbps(): HasMany
    {
        return $this->hasMany(RankingSnbp::class);
    }

    public function snbpPendaftarans(): HasMany
    {
        return $this->hasMany(SnbpPendaftaran::class);
    }
}
