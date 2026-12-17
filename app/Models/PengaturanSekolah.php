<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PengaturanSekolah extends Model
{
    public const CACHE_KEY = 'pengaturan_sekolah_utama';

    protected $table = 'pengaturan_sekolah';

    protected $fillable = [
        'nama_sekolah',
        'npsn',
        'alamat',
        'logo_path',
        'kop_logo_path',
        'kop_baris1',
        'kop_baris2',
        'kop_baris3',
        'kop_baris4',
        'kop_alamat',
        'kop_telp',
        'kop_email',
        'kop_web',
        'kop_sosmed',
        'kota_ttd',
        'kepsek_nama',
        'kepsek_nip',
        'kepsek_ttd_path',
        'kktp',
    ];

    protected function casts(): array
    {
        return [
            'kktp' => 'decimal:2',
        ];
    }

    public static function ambil(): self
    {
        return Cache::remember(self::CACHE_KEY, 3600, function () {
            return self::query()->first() ?? self::query()->create([
                'nama_sekolah' => 'SMK Negeri 1',
                'kktp' => 75.00,
            ]);
        });
    }

    public static function bersihkanCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return asset($this->logo_path);
    }

    public function kopLogoUrl(): ?string
    {
        $path = $this->kop_logo_path ?: $this->logo_path;

        return $path ? asset($path) : null;
    }

    public function kepsekTtdUrl(): ?string
    {
        if (! $this->kepsek_ttd_path) {
            return null;
        }

        return asset($this->kepsek_ttd_path);
    }

    public function nilaiDiBawahKktp(float|int|string|null $nilai): bool
    {
        if ($nilai === null || $nilai === '') {
            return false;
        }

        return (float) $nilai < (float) $this->kktp;
    }
}
