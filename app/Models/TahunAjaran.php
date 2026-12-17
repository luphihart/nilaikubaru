<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TahunAjaran extends Model
{
    protected $fillable = [
        'nama',
        'tahun_mulai',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'tahun_mulai' => 'integer',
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

    public function riwayatKelas(): HasMany
    {
        return $this->hasMany(RiwayatKelas::class);
    }

    public function kunciSemesters(): HasMany
    {
        return $this->hasMany(KunciSemester::class);
    }

    public function snbpSetting(): HasOne
    {
        return $this->hasOne(SnbpSetting::class);
    }
}
