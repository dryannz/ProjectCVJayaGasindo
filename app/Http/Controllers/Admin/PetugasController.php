<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePetugasRequest;
use App\Http\Requests\UpdatePetugasRequest;
use App\Models\Petugas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Variabel view memakai nama "akun" karena layout admin memakai $petugas untuk
 * petugas yang sedang masuk.
 */
class PetugasController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $role = (string) $request->input('role', '');
        $status = (string) $request->input('status', '');

        $akunList = Petugas::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('idpetugas', 'like', "%{$search}%")
                        ->orWhere('namapetugas', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(array_key_exists($role, Petugas::ROLES), fn ($query) => $query->where('role', $role))
            ->when(in_array($status, ['aktif', 'nonaktif'], true), fn ($query) => $query->where('is_active', $status === 'aktif'))
            ->withExists(Petugas::RELASI_RIWAYAT)
            ->orderBy('idpetugas')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->fragment('daftar');

        return view('admin.petugas.index', [
            'akunList' => $akunList,
            'jumlahAkunContoh' => Petugas::query()->where('is_active', true)->where('email', 'like', '%.test')->count(),
            'difilter' => $search !== '' || $role !== '' || $status !== '',
        ]);
    }

    public function create(): View
    {
        return view('admin.petugas.create', ['akun' => new Petugas]);
    }

    public function store(StorePetugasRequest $request): RedirectResponse
    {
        $akun = DB::transaction(fn (): Petugas => Petugas::create([
            ...$request->validated(),
            'idpetugas' => $this->nomorPetugasBaru(),
            'is_active' => true,
        ]), attempts: 3);

        return to_route('admin.petugas.index')->with('success', "Akun {$akun->namapetugas} berhasil dibuat.");
    }

    public function edit(Petugas $petugas): View
    {
        abort_if($petugas->terlindungi(), 403);

        return view('admin.petugas.edit', ['akun' => $petugas]);
    }

    public function update(UpdatePetugasRequest $request, Petugas $petugas): RedirectResponse
    {
        // Untuk akun sendiri, pakai instance dari sesi agar admin tidak ikut keluar setelah ganti password.
        $akun = $petugas->is($request->user()) ? $request->user() : $petugas;

        $data = $request->validated();

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        } else {
            $akun->setRememberToken(Str::random(60));
        }

        $akun->fill($data)->save();

        return to_route('admin.petugas.index')->with('success', "Akun {$akun->namapetugas} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, Petugas $petugas): RedirectResponse
    {
        abort_if($petugas->terlindungi(), 403);

        if ($petugas->is($request->user())) {
            return back()->withErrors(['akun' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }

        $petugas->is_active = ! $petugas->is_active;

        if (! $petugas->is_active) {
            $petugas->setRememberToken(Str::random(60));
        }

        $petugas->save();

        $pesan = $petugas->is_active
            ? "Akun {$petugas->namapetugas} aktif kembali."
            : "Akun {$petugas->namapetugas} dinonaktifkan.";

        $jumlah = $petugas->is_active ? 0 : $petugas->jumlahWorkOrderBelumSelesai();

        if ($jumlah > 0) {
            $pesan .= " Masih ada {$jumlah} Work Order belum selesai atas nama akun ini, alihkan ke teknisi lain.";
        }

        return back()->with('success', $pesan);
    }

    public function destroy(Request $request, Petugas $petugas): RedirectResponse
    {
        abort_if($petugas->terlindungi(), 403);

        if ($petugas->is($request->user())) {
            return back()->withErrors(['akun' => 'Anda tidak dapat menghapus akun sendiri.']);
        }

        if ($petugas->punyaRiwayat()) {
            return back()->withErrors(['akun' => 'Akun ini sudah tercatat pada data transaksi sehingga tidak dapat dihapus. Nonaktifkan saja.']);
        }

        $petugas->delete();

        return to_route('admin.petugas.index')->with('success', "Akun {$petugas->namapetugas} berhasil dihapus.");
    }

    /** Nomor PTG berikutnya, dihitung dari angka terbesar (bukan urutan teks). */
    private function nomorPetugasBaru(): string
    {
        $terakhir = Petugas::query()
            ->where('idpetugas', 'like', 'PTG%')
            ->lockForUpdate()
            ->pluck('idpetugas')
            ->map(fn (string $id): int => (int) substr($id, 3))
            ->max();

        return sprintf('PTG%03d', ($terakhir ?? 0) + 1);
    }
}
