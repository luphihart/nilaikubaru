<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jurusan extends Model
{
    protected $fillable = [
        'kode',
        'nama',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true);
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class);
    }

    public function siswas(): HasMany
    {
        return $this->hasMany(Siswa::class);
    }

    public function mapelKurikulums(): HasMany
    {
        return $this->hasMany(MapelKurikulum::class);
    }

    public function importBatches(): HasMany
    {
        return $this->hasMany(ImportBatch::class);
    }

    public function rankingSemesters(): HasMany
    {
        return $this->hasMany(RankingSemester::class);
    }

    public function rankingSnbps(): HasMany
    {
        return $this->hasMany(RankingSnbp::class);
    }

    public function snbpKuotas(): HasMany
    {
        return $this->hasMany(SnbpKuota::class);
    }

    public function snbpMapelPrioritas(): HasMany
    {
        return $this->hasMany(SnbpMapelPrioritas::class);
    }

    public function snbpPendaftarans(): HasMany
    {
        return $this->hasMany(SnbpPendaftaran::class);
    }
}
