<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\GantiPasswordRequest;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GantiPasswordController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function edit(): View
    {
        return view('auth.ganti-password');
    }

    public function update(GantiPasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->forceFill([
            'password' => $request->validated('password'),
            'must_change_password' => false,
        ])->save();

        $this->audit->catat('ganti_password', $user, null, [
            'name' => $user->name,
            'username' => $user->username,
            'role' => $user->role->label(),
        ]);

        return redirect()->route($user->role->dashboardRoute())
            ->with('sukses', 'Kata sandi berhasil diperbarui.');
    }
}
