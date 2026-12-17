<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $aksiFilter = trim((string) $request->input('aksi', ''));

        $daftarAksi = AuditLog::select('aksi')
            ->distinct()
            ->orderBy('aksi')
            ->pluck('aksi');

        $logs = AuditLog::with('user')
            ->when($aksiFilter !== '', fn ($q) => $q->where('aksi', $aksiFilter))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.audit-log.index', compact('logs', 'daftarAksi', 'aksiFilter'));
    }
}
