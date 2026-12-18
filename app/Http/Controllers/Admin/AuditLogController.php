<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $aksiFilter = trim((string) $request->input('aksi', ''));
        $roleFilter = trim((string) $request->input('role', ''));
        $cari = trim((string) $request->input('q', ''));

        $daftarAksi = AuditLog::select('aksi')
            ->distinct()
            ->orderBy('aksi')
            ->pluck('aksi');

        $roleList = Role::cases();

        $logs = AuditLog::with('user')
            ->when($aksiFilter !== '', fn ($q) => $q->where('aksi', $aksiFilter))
            ->when($roleFilter !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('role', $roleFilter)))
            ->when($cari !== '', fn ($q) => $q->whereHas('user', function ($u) use ($cari) {
                $u->where('name', 'like', "%{$cari}%")
                    ->orWhere('username', 'like', "%{$cari}%");
            }))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.audit-log.index', compact(
            'logs',
            'daftarAksi',
            'aksiFilter',
            'roleList',
            'roleFilter',
            'cari',
        ));
    }
}
