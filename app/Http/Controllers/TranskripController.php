<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Services\TranskripNilaiService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TranskripController extends Controller
{
    public function __construct(private readonly TranskripNilaiService $service) {}

    /**
     * Siswa mengunduh transkrip miliknya sendiri.
     */
    public function unduhSiswa(Request $request): Response
    {
        $siswa = $request->user()->siswa()->with('jurusan')->firstOrFail();

        return $this->service->unduhPdf($siswa, $request->boolean('pratinjau'));
    }

    /**
     * Admin, BK, atau Wali Kelas mengunduh transkrip siswa.
     */
    public function unduhUntukSiswa(Request $request, Siswa $siswa): Response
    {
        $user = $request->user();

        if ($user->role === Role::WaliKelas) {
            $diampu = RiwayatKelas::where('siswa_id', $siswa->id)
                ->whereHas('kelas', fn ($q) => $q->where('wali_kelas_user_id', $user->id))
                ->exists();

            if (! $diampu) {
                abort(403, 'Anda hanya dapat mengunduh transkrip siswa dari kelas yang Anda ampu.');
            }
        } elseif (! in_array($user->role, [Role::Admin, Role::Bk], true)) {
            abort(403);
        }

        return $this->service->unduhPdf($siswa, $request->boolean('pratinjau'));
    }
}
