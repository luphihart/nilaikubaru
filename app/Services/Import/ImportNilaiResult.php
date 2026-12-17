<?php

namespace App\Services\Import;

use App\Models\ImportBatch;

class ImportNilaiResult
{
    public function __construct(
        public readonly string $status, // 'berhasil' | 'gagal' | 'butuh_konfirmasi'
        public readonly array $errors = [],
        public readonly ?ImportBatch $batch = null,
        public readonly int $jumlahSiswa = 0,
        public readonly int $jumlahMapel = 0,
        public readonly int $jumlahTimpa = 0,
    ) {}

    public function berhasil(): bool
    {
        return $this->status === 'berhasil';
    }

    public function butuhKonfirmasi(): bool
    {
        return $this->status === 'butuh_konfirmasi';
    }
}
