<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportPenggunaRequest;
use App\Http\Requests\Admin\PenggunaRequest;
use App\Models\User;
use App\Services\Import\ImportPenggunaService;
use App\Services\Master\PenggunaService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenggunaController extends Controller
{
    public function __construct(
        private readonly PenggunaService $service,
        private readonly ImportPenggunaService $importService,
    ) {}

    public function index(Request $request): View
    {
        $roleFilter = $request->input('role', '');

        $users = User::query()
            ->when($roleFilter !== '', fn ($q) => $q->where('role', $roleFilter))
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.pengguna.index', [
            'users' => $users,
            'roles' => Role::cases(),
            'roleFilter' => $roleFilter,
        ]);
    }

    public function store(PenggunaRequest $request): RedirectResponse
    {
        $user = $this->service->buat($request->validated());

        return redirect()->route('admin.pengguna.index')
            ->with('sukses', "Akun {$user->name} ({$user->role->label()}) dibuat dengan kata sandi awal {$user->role->defaultPassword()}.");
    }

    public function resetPassword(User $user): RedirectResponse
    {
        $this->service->resetPassword($user);

        return redirect()->route('admin.pengguna.index')
            ->with('sukses', "Kata sandi {$user->name} direset ke {$user->role->defaultPassword()}.");
    }

    public function toggleAktif(Request $request, User $user): RedirectResponse
    {
        try {
            $this->service->ubahStatusAktif($user, $request->user()->id);
        } catch (DomainException $e) {
            return redirect()->route('admin.pengguna.index')->with('error', $e->getMessage());
        }

        $statusTeks = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.pengguna.index')
            ->with('sukses', "Akun {$user->name} berhasil {$statusTeks}.");
    }

    public function unduhTemplate(): StreamedResponse
    {
        $hasil = $this->importService->buatTemplate();

        return response()->streamDownload(function () use ($hasil) {
            (new Xls($hasil['spreadsheet']))->save('php://output');
        }, $hasil['filename'], [
            'Content-Type' => 'application/vnd.ms-excel',
        ]);
    }

    public function impor(ImportPenggunaRequest $request): RedirectResponse
    {
        $storedPath = $request->file('file')->store('imports');
        $fullPath = Storage::path($storedPath);

        try {
            $hasil = $this->importService->impor($fullPath);
        } catch (DomainException $e) {
            return redirect()->route('admin.pengguna.index')->with('error', $e->getMessage());
        } finally {
            Storage::delete($storedPath);
        }

        if (! $hasil['berhasil']) {
            return redirect()->route('admin.pengguna.index')
                ->with('import_pengguna_errors', $hasil['errors']);
        }

        return redirect()->route('admin.pengguna.index')
            ->with('sukses', "{$hasil['jumlah']} akun pengguna berhasil diimpor.");
    }
}
