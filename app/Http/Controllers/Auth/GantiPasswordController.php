<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\GantiPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GantiPasswordController extends Controller
{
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

        return redirect()->route($user->role->dashboardRoute())
            ->with('sukses', 'Kata sandi berhasil diperbarui.');
    }
}
