<?php

namespace App\Support;

class AkademikHelper
{
    /**
     * Pemetaan semester ke tingkat sesuai R-AKD-01:
     * Semester 1–2 = X (10), 3–4 = XI (11), 5–6 = XII (12).
     */
    public static function tingkatDariSemester(int $semester): int
    {
        return match ($semester) {
            1, 2 => 10,
            3, 4 => 11,
            5, 6 => 12,
            default => throw new \InvalidArgumentException("Semester tidak valid: {$semester}"),
        };
    }

    /**
     * Validasi nilai angka 0–100 dengan maksimal 2 angka di belakang koma (R-AKD-04, R-IMP-09).
     * Mengembalikan array [bool valid, ?float nilai, ?string alasan].
     */
    public static function parseNilai(mixed $raw): array
    {
        if ($raw === null) {
            return [false, null, 'nilai kosong'];
        }

        $str = trim((string) $raw);
        if ($str === '') {
            return [false, null, 'nilai kosong'];
        }

        // Izinkan koma sebagai pemisah desimal lokal jika hanya satu koma tanpa titik
        if (str_contains($str, ',') && ! str_contains($str, '.')) {
            $str = str_replace(',', '.', $str);
        }

        if (! is_numeric($str)) {
            return [false, null, "nilai \"{$raw}\" bukan angka"];
        }

        if (preg_match('/^-?\d+(\.\d{1,2})?$/', $str) !== 1) {
            // Cek kasus desimal lebih dari 2 digit (mis. 85.125)
            $normalized = rtrim(rtrim($str, '0'), '.');
            if (preg_match('/^-?\d+(\.\d{1,2})?$/', $normalized) !== 1) {
                return [false, null, "nilai \"{$raw}\" memiliki lebih dari 2 angka desimal"];
            }
            $str = $normalized;
        }

        $angka = (float) $str;

        if ($angka < 0) {
            return [false, null, "nilai {$raw} kurang dari 0"];
        }

        if ($angka > 100) {
            return [false, null, "nilai {$raw} melebihi batas 100"];
        }

        return [true, round($angka, 2), null];
    }
}
