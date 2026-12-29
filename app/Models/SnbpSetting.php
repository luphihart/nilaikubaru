<?php

namespace App\Models;

use App\Enums\StatusSnbp;
use App\Enums\TingkatPrestasi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SnbpSetting extends Model
{
    protected $fillable = [
        'tahun_ajaran_id',
        'is_aktif',
        'tampilkan_pendaftar_siswa',
        'status',
        'tanggal_buka',
        'tanggal_tutup',
        'catatan',
        'poin_prestasi_kota',
        'poin_prestasi_provinsi',
        'poin_prestasi_nasional',
        'poin_prestasi_internasional',
        'finalized_at',
        'finalized_by',
    ];

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
            'tampilkan_pendaftar_siswa' => 'boolean',
            'status' => StatusSnbp::class,
            'tanggal_buka' => 'datetime',
            'tanggal_tutup' => 'datetime',
            'poin_prestasi_kota' => 'decimal:2',
            'poin_prestasi_provinsi' => 'decimal:2',
            'poin_prestasi_nasional' => 'decimal:2',
            'poin_prestasi_internasional' => 'decimal:2',
            'finalized_at' => 'datetime',
        ];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function kuotas(): HasMany
    {
        return $this->hasMany(SnbpKuota::class);
    }

    public function mapelPrioritas(): HasMany
    {
        return $this->hasMany(SnbpMapelPrioritas::class);
    }

    public function pendaftarans(): HasMany
    {
        return $this->hasMany(SnbpPendaftaran::class);
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function isTerbukaUntukSiswa(): bool
    {
        return $this->is_aktif && $this->status !== StatusSnbp::Draft;
    }

    public function isMenungguWaktuBuka(): bool
    {
        return $this->is_aktif
            && $this->status === StatusSnbp::Buka
            && $this->tanggal_buka !== null
            && now()->lt($this->tanggal_buka);
    }

    public function isBisaDaftar(): bool
    {
        if (! $this->is_aktif || $this->status !== StatusSnbp::Buka) {
            return false;
        }

        $sekarang = now();

        if ($this->tanggal_buka && $sekarang->lt($this->tanggal_buka)) {
            return false;
        }

        if ($this->tanggal_tutup && $sekarang->gt($this->tanggal_tutup)) {
            return false;
        }

        return true;
    }

    public function poinUntukTingkat(?TingkatPrestasi $tingkat): float
    {
        if (! $tingkat) {
            return 0.0;
        }

        $kolom = match ($tingkat) {
            TingkatPrestasi::KotaKab => $this->poin_prestasi_kota,
            TingkatPrestasi::Provinsi => $this->poin_prestasi_provinsi,
            TingkatPrestasi::Nasional => $this->poin_prestasi_nasional,
            TingkatPrestasi::Internasional => $this->poin_prestasi_internasional,
        };

        return $kolom !== null ? (float) $kolom : $tingkat->defaultPoin();
    }

    /**
     * @return array<string, float>
     */
    public function daftarPoinPrestasi(): array
    {
        $hasil = [];
        foreach (TingkatPrestasi::cases() as $tingkat) {
            $hasil[$tingkat->value] = $this->poinUntukTingkat($tingkat);
        }

        return $hasil;
    }
}
