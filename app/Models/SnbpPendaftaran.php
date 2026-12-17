<?php

namespace App\Models;

use App\Enums\StatusEligible;
use App\Enums\StatusVerifikasiPrestasi;
use App\Enums\TingkatPrestasi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SnbpPendaftaran extends Model
{
    protected $table = 'snbp_pendaftaran';

    protected $fillable = [
        'snbp_setting_id',
        'siswa_id',
        'jurusan_id',
        'tanggal_daftar',
        'dibatalkan_at',
        'jumlah_daftar_ulang',
        'punya_prestasi',
        'prestasi_nama',
        'prestasi_tingkat',
        'prestasi_keterangan',
        'prestasi_bukti_path',
        'prestasi_status',
        'prestasi_catatan_admin',
        'prestasi_diverifikasi_by',
        'prestasi_diverifikasi_at',
        'status_terakhir',
        'status_berubah_at',
        'status_final',
        'rank_snapshot',
        'urutan_snapshot',
        'rata_snapshot',
        'poin_prestasi_snapshot',
        'skor_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_daftar' => 'datetime',
            'dibatalkan_at' => 'datetime',
            'punya_prestasi' => 'boolean',
            'prestasi_tingkat' => TingkatPrestasi::class,
            'prestasi_status' => StatusVerifikasiPrestasi::class,
            'prestasi_diverifikasi_at' => 'datetime',
            'status_terakhir' => StatusEligible::class,
            'status_berubah_at' => 'datetime',
            'status_final' => StatusEligible::class,
            'rata_snapshot' => 'decimal:4',
            'poin_prestasi_snapshot' => 'decimal:2',
            'skor_snapshot' => 'decimal:4',
        ];
    }

    public function snbpSetting(): BelongsTo
    {
        return $this->belongsTo(SnbpSetting::class);
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prestasi_diverifikasi_by');
    }

    public function prestasiBuktiUrl(): ?string
    {
        if (! $this->prestasi_bukti_path) {
            return null;
        }

        return asset($this->prestasi_bukti_path);
    }
}
