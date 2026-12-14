<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StockAdjustmentRequest;
use App\Models\BarangJasa;
use App\Models\Petugas;
use App\Models\StokMutasi;
use App\Support\StockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StokController extends Controller
{
    private const FILTERS = ['semua', 'menipis', 'habis'];

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $filter = (string) $request->input('stok', 'semua');
        $filter = in_array($filter, self::FILTERS, true) ? $filter : 'semua';
        $threshold = $this->threshold();

        $products = $this->physicalProducts($filter, $threshold)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('idbarangjasa', 'like', "%{$search}%")
                        ->orWhere('nama_barang', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama_barang')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->fragment('daftar');

        return view('admin.stok.index', [
            'products' => $products,
            'search' => $search,
            'filter' => $filter,
            'threshold' => $threshold,
            'counts' => collect(self::FILTERS)
                ->mapWithKeys(fn (string $name): array => [$name => $this->physicalProducts($name, $threshold)->count()])
                ->all(),
            'mutations' => StokMutasi::query()
                ->with(['barangJasa', 'petugas', 'po', 'suratJalan'])
                ->latest('created_at')
                ->latest('id')
                ->paginate(self::PER_PAGE, ['*'], 'halaman_riwayat')
                ->withQueryString()
                ->fragment('riwayat'),
            'restoredProduct' => $this->restoredProduct($request),
        ]);
    }

    public function show(Request $request, BarangJasa $barangJasa): View
    {
        abort_unless($barangJasa->tipe === 'fisik', 404);

        return view('admin.stok.show', [
            'product' => $barangJasa->load('kategori'),
            'threshold' => $this->threshold(),
            'mutations' => $barangJasa->stokMutasi()
                ->with(['petugas', 'po', 'suratJalan'])
                ->latest('created_at')
                ->latest('id')
                ->paginate(self::PER_PAGE),
            'restoredProduct' => $this->restoredProduct($request),
        ]);
    }

    public function adjust(StockAdjustmentRequest $request, StockService $stockService): RedirectResponse
    {
        /** @var Petugas $petugas */
        $petugas = Auth::user();
        $data = $request->validated();

        if ($data['action'] === 'masuk') {
            $mutation = $stockService->masuk(
                $data['idbarangjasa'],
                (int) $data['qty'],
                'manual',
                null,
                $data['keterangan'],
                $petugas->idpetugas,
            );
        } else {
            $mutation = $stockService->koreksi(
                $data['idbarangjasa'],
                (int) $data['stok_baru'],
                $data['keterangan'],
                $petugas->idpetugas,
            );
        }

        $message = $mutation === null
            ? 'Stok tidak berubah, tidak ada yang dicatat.'
            : "Tercatat: stok {$mutation->barangJasa->nama_barang} sekarang {$mutation->stok_sesudah}.";

        return back(fallback: route('admin.stok.index'))->with('success', $message);
    }

    /**
     * Menipis dan habis hanya menghitung produk aktif, sama dengan Dashboard.
     *
     * @return Builder<BarangJasa>
     */
    private function physicalProducts(string $filter, int $threshold): Builder
    {
        $query = BarangJasa::query()->where('tipe', 'fisik');

        return match ($filter) {
            'menipis' => $query->aktif()->stokMenipis($threshold),
            'habis' => $query->aktif()->stokHabis(),
            default => $query,
        };
    }

    /**
     * Produk dari kiriman yang gagal validasi, supaya popupnya bisa dibuka lagi.
     */
    private function restoredProduct(Request $request): ?BarangJasa
    {
        $id = $request->old('idbarangjasa');

        return is_string($id) ? BarangJasa::query()->where('tipe', 'fisik')->find($id) : null;
    }

    private function threshold(): int
    {
        return (int) config('inventory.low_stock_threshold', 5);
    }
}
