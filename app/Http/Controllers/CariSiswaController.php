<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Nilai;
use App\Models\NilaiPkl;
use App\Models\PengaturanSekolah;
use App\Models\RankingSemester;
use App\Models\RankingSnbp;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\SnbpPendaftaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CariSiswaController extends Controller
{
    public function suggest(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! in_array($user->role, [Role::Admin, Role::Bk], true)) {
            abort(403);
        }

        $q = trim((string) $request->input('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['items' => []]);
        }

        $prefix = $user->role === Role::Admin ? 'admin' : 'bk';

        $siswas = Siswa::with('jurusan')
            ->where(function ($query) use ($q) {
                $query->where('nama', 'like', "%{$q}%")
                    ->orWhere('nis', 'like', "%{$q}%")
                    ->orWhere('nisn', 'like', "%{$q}%");
            })
            ->orderBy('nama')
            ->limit(12)
            ->get();

        $siswaIds = $siswas->pluck('id')->all();
        $kelasTerakhirMap = [];
        if ($siswaIds !== []) {
            $riwayats = RiwayatKelas::with('kelas')
                ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'riwayat_kelas.tahun_ajaran_id')
                ->whereIn('riwayat_kelas.siswa_id', $siswaIds)
                ->orderByDesc('tahun_ajarans.tahun_mulai')
                ->orderByDesc('riwayat_kelas.id')
                ->select('riwayat_kelas.*')
                ->get()
                ->unique('siswa_id');

            foreach ($riwayats as $r) {
                $kelasTerakhirMap[$r->siswa_id] = $r->kelas?->nama;
            }
        }

        $items = $siswas->map(fn (Siswa $s) => [
            'id' => $s->id,
            'nis' => $s->nis,
            'nisn' => $s->nisn,
            'nama' => $s->nama,
            'jurusan' => $s->jurusan?->kode ?? '—',
            'kelas' => $kelasTerakhirMap[$s->id] ?? 'Belum ada kelas',
            'status' => $s->status->label(),
            'url' => route("{$prefix}.cari-siswa.show", $s),
            'transkrip_url' => route("{$prefix}.siswa.transkrip", $s),
        ])->values();

        return response()->json(['items' => $items]);
    }

    public function show(Request $request, Siswa $siswa): View
    {
        $user = $request->user();
        if (! in_array($user->role, [Role::Admin, Role::Bk], true)) {
            abort(403);
        }

        $isAdmin = $user->role === Role::Admin;
        $siswa->load('jurusan');

        $riwayatKelas = RiwayatKelas::with(['kelas', 'tahunAjaran'])
            ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'riwayat_kelas.tahun_ajaran_id')
            ->where('riwayat_kelas.siswa_id', $siswa->id)
            ->orderByDesc('tahun_ajarans.tahun_mulai')
            ->orderByDesc('riwayat_kelas.id')
            ->select('riwayat_kelas.*')
            ->get();

        $rankingSemesters = RankingSemester::with(['kelas', 'tahunAjaran'])
            ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'ranking_semesters.tahun_ajaran_id')
            ->where('ranking_semesters.siswa_id', $siswa->id)
            ->orderByDesc('tahun_ajarans.tahun_mulai')
            ->orderByDesc('ranking_semesters.tahun_ajaran_id')
            ->select('ranking_semesters.*')
            ->get()
            ->unique('semester')
            ->sortBy('semester')
            ->values();

        $rankingSnbp = RankingSnbp::with('tahunAjaran')
            ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'ranking_snbp.tahun_ajaran_id')
            ->where('ranking_snbp.siswa_id', $siswa->id)
            ->orderByDesc('tahun_ajarans.tahun_mulai')
            ->select('ranking_snbp.*')
            ->first();

        $nilaiPerSemester = [];
        for ($s = 1; $s <= 5; $s++) {
            $taId = Nilai::where('siswa_id', $siswa->id)
                ->where('semester', $s)
                ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'nilais.tahun_ajaran_id')
                ->orderByDesc('tahun_ajarans.tahun_mulai')
                ->orderByDesc('nilais.tahun_ajaran_id')
                ->value('nilais.tahun_ajaran_id');

            $nilaiPerSemester[$s] = $taId
                ? Nilai::with('mapel')
                    ->where('siswa_id', $siswa->id)
                    ->where('semester', $s)
                    ->where('tahun_ajaran_id', $taId)
                    ->get()
                    ->sortBy(fn ($n) => $n->mapel?->nama ?? '')
                    ->values()
                : collect();
        }

        $nilaiPkl = NilaiPkl::with('tahunAjaran')
            ->where('siswa_id', $siswa->id)
            ->latest('tahun_ajaran_id')
            ->first();

        $pendaftaranSnbp = SnbpPendaftaran::with('snbpSetting.tahunAjaran')
            ->where('siswa_id', $siswa->id)
            ->whereNull('dibatalkan_at')
            ->latest('id')
            ->first();

        if (! $isAdmin && $pendaftaranSnbp && ! $pendaftaranSnbp->snbpSetting?->isTerbukaUntukSiswa()) {
            $pendaftaranSnbp = null;
        }

        $pengaturanSekolah = PengaturanSekolah::ambil();

        return view('shared.profil-siswa', compact(
            'isAdmin',
            'siswa',
            'riwayatKelas',
            'rankingSemesters',
            'rankingSnbp',
            'nilaiPerSemester',
            'nilaiPkl',
            'pendaftaranSnbp',
            'pengaturanSekolah',
        ));
    }
}
