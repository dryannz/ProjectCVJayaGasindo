<?php

namespace App\Http\Controllers;

use App\Models\Petugas;
use App\Services\Dashboard\AdminDashboard;
use App\Services\Dashboard\DashboardPeriod;
use App\Services\Dashboard\PimpinanDashboard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\MessageBag;
use Illuminate\View\View;

class StaffDashboardController extends Controller
{
    public function admin(Request $request, AdminDashboard $dashboard): View
    {
        [$periode, $periodeErrors] = $this->resolvePeriode($request);
        $hariIni = DashboardPeriod::hariIni();

        return view('admin.dashboard', [
            'petugas' => $this->petugas(),
            'periode' => $periode,
            'periodeErrors' => $periodeErrors,
            'hariIni' => $hariIni,
            'dashboard' => $dashboard->build($periode, $hariIni),
        ]);
    }

    public function pimpinan(Request $request, PimpinanDashboard $dashboard): View
    {
        [$periode, $periodeErrors] = $this->resolvePeriode($request);
        $hariIni = DashboardPeriod::hariIni();

        return view('pimpinan.dashboard', [
            'petugas' => $this->petugas(),
            'periode' => $periode,
            'periodeErrors' => $periodeErrors,
            'hariIni' => $hariIni,
            'dashboard' => $dashboard->build($periode, $hariIni),
        ]);
    }

    /**
     * Periode yang tidak valid tidak dialihkan ke halaman lain: dashboard tetap tampil
     * dengan periode bawaan (bulan ini) dan pesan kesalahan di samping filter.
     *
     * @return array{0: DashboardPeriod, 1: MessageBag}
     */
    private function resolvePeriode(Request $request): array
    {
        $validator = DashboardPeriod::validator($request->query());

        if ($validator->fails()) {
            return [DashboardPeriod::preset(DashboardPeriod::BULAN_INI), $validator->errors()];
        }

        return [DashboardPeriod::fromValidated($validator->validated()), new MessageBag];
    }

    private function petugas(): Petugas
    {
        /** @var Petugas $petugas */
        $petugas = Auth::user();

        return $petugas;
    }
}
