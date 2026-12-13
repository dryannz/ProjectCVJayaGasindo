<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAkunPasswordRequest;
use App\Http\Requests\UpdateAkunRequest;
use App\Models\Petugas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Halaman "Profil Saya": setiap petugas mengurus akunnya sendiri. */
class AkunController extends Controller
{
    public function show(Request $request): View
    {
        /** @var Petugas $akun */
        $akun = $request->user();

        return view('akun.show', [
            'akun' => $akun,
            'layout' => match ($akun->role) {
                'admin_sales' => 'layouts.admin',
                'teknisi' => 'layouts.staff',
                default => 'layouts.pimpinan',
            },
        ]);
    }

    public function update(UpdateAkunRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return to_route('akun.show')->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(UpdateAkunPasswordRequest $request): RedirectResponse
    {
        // Instance dari sesi: authenticateSessions menyimpan hash barunya di sesi ini,
        // sedangkan sesi di perangkat lain masih memegang hash lama dan dikeluarkan.
        $akun = $request->user();
        $akun->password = $request->validated('password');
        $akun->setRememberToken(Str::random(60));
        $akun->save();

        $request->session()->regenerate();

        // Cookie "Ingat saya" di perangkat ini masih memuat token lama; terbitkan ulang.
        if ($request->hasCookie(Auth::guard('web')->getRecallerName())) {
            Auth::guard('web')->login($akun, true);
        }

        return to_route('akun.show')->with('success', 'Password berhasil diganti. Perangkat lain yang masih masuk akan diminta login ulang.');
    }
}
