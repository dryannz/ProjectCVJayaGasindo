<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGaleriRequest;
use App\Http\Requests\UpdateGaleriRequest;
use App\Models\Galeri;
use App\Support\FotoProduk;
use App\Support\WaktuBisnis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class GaleriController extends Controller
{
    public function index(): View
    {
        return view('admin.galeri.index', [
            'galeris' => Galeri::query()->urutanTampil()->paginate(self::PER_PAGE),
        ]);
    }

    public function create(): View
    {
        return view('admin.galeri.create', ['hariIni' => WaktuBisnis::hariIni()]);
    }

    public function store(StoreGaleriRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['urutan'] ??= 0;
        // Dikonversi sebelum transaksi; nama berkasnya butuh ID yang baru ada di dalamnya.
        $foto = FotoProduk::keWebp($data['foto'], 'foto');
        $path = null;

        try {
            DB::transaction(function () use ($data, $foto, &$path): void {
                $galeri = Galeri::create([...$data, 'foto' => '']);
                $path = FotoProduk::simpan($foto, $galeri->judul, (string) $galeri->getKey(), folder: Galeri::FOLDER_FOTO);
                $galeri->update(['foto' => $path]);
            });
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        return to_route('admin.galeri.index')->with('success', 'Foto galeri berhasil ditambahkan.');
    }

    public function edit(Galeri $galeri): View
    {
        return view('admin.galeri.edit', compact('galeri'));
    }

    public function update(UpdateGaleriRequest $request, Galeri $galeri): RedirectResponse
    {
        $data = $request->validated();
        $data['urutan'] ??= 0;
        $fotoLama = $galeri->foto;
        $fotoBaru = null;

        if (($data['foto'] ?? null) instanceof UploadedFile) {
            $fotoBaru = FotoProduk::simpan(
                FotoProduk::keWebp($data['foto'], 'foto'),
                $data['judul'],
                (string) $galeri->getKey(),
                $fotoLama,
                Galeri::FOLDER_FOTO,
            );
            $data['foto'] = $fotoBaru;
        } else {
            unset($data['foto']);
        }

        try {
            $galeri->update($data);
        } catch (Throwable $exception) {
            if ($fotoBaru !== null) {
                Storage::disk('public')->delete($fotoBaru);
            }

            throw $exception;
        }

        if ($fotoBaru !== null) {
            Storage::disk('public')->delete($fotoLama);
        }

        return to_route('admin.galeri.index')->with('success', 'Foto galeri berhasil diperbarui.');
    }

    public function toggleStatus(Galeri $galeri): RedirectResponse
    {
        $galeri->update(['is_active' => ! $galeri->is_active]);

        return back()->with('success', 'Status galeri berhasil diperbarui.');
    }

    public function destroy(Galeri $galeri): RedirectResponse
    {
        $foto = $galeri->foto;
        $galeri->delete();
        Storage::disk('public')->delete($foto);

        return to_route('admin.galeri.index')->with('success', 'Foto galeri berhasil dihapus.');
    }
}
