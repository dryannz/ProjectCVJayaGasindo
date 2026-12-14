<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRfqRequest;
use App\Models\BarangJasa;
use App\Models\Kategori;
use App\Models\Lead;
use App\Support\FotoProduk;
use App\Support\FotoTangki;
use App\Support\RfqCart;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class RfqController extends Controller
{
    public function index(RfqCart $cart): View
    {
        $items = $cart->items();

        return view('pages.rfq.index', [
            'items' => $items,
            'adaJasa' => $items->contains(fn (array $item): bool => $item['produk']->tipe === 'jasa'),
            'butuhLokasi' => $this->butuhLokasi($items),
        ]);
    }

    public function add(Request $request, RfqCart $cart, BarangJasa $barangJasa): RedirectResponse
    {
        abort_if(! $barangJasa->is_active, 404);

        $data = $request->validate([
            'qty' => ['nullable', 'integer', 'min:1', 'max:'.RfqCart::MAX_QTY],
            'lanjut' => ['nullable', 'in:rfq'],
        ]);

        $cart->add($barangJasa->idbarangjasa, (int) ($data['qty'] ?? 1));

        if (($data['lanjut'] ?? null) === 'rfq') {
            return to_route('rfq.index');
        }

        return back()->with('rfq_added', "{$barangJasa->nama_barang} masuk ke keranjang RFQ.");
    }

    public function update(Request $request, RfqCart $cart, BarangJasa $barangJasa): RedirectResponse
    {
        $data = $request->validate(StoreRfqRequest::aturanJumlah($cart), StoreRfqRequest::pesanJumlah());

        $this->terapkanJumlah($cart, $data['qty'] ?? []);

        // Tombol Ubah mengirim seluruh form pemohon; isiannya dikembalikan agar tidak hilang.
        return to_route('rfq.index')->withInput($request->except(['_token', '_method', 'qty', 'website']));
    }

    public function remove(RfqCart $cart, BarangJasa $barangJasa): RedirectResponse
    {
        $cart->remove($barangJasa->idbarangjasa);

        return to_route('rfq.index')->with('success', 'Item dihapus dari keranjang RFQ.');
    }

    public function store(StoreRfqRequest $request, RfqCart $cart): RedirectResponse
    {
        // Kotak Jumlah ikut terkirim; keranjang disamakan dulu sebelum dibaca.
        $this->terapkanJumlah($cart, $request->validated('qty', []));

        $items = $cart->items();

        if ($items->isEmpty()) {
            return to_route('rfq.index')->withErrors(['keranjang' => 'Keranjang RFQ masih kosong. Pilih produk atau jasa dari katalog terlebih dahulu.']);
        }

        if ($this->butuhLokasi($items) && blank($request->input('alamat'))) {
            return back()->withInput()->withErrors(['alamat' => 'Alamat atau lokasi pekerjaan wajib diisi untuk permintaan jasa.']);
        }

        $data = $request->safe()->except(['website', 'qty', 'items']);
        $isian = $request->validated('items', []);
        // Semua foto dikonversi dulu: berkas rusak ditolak sebelum ada yang tersimpan.
        $foto = $this->konversiFoto($isian);
        $fotoTersimpan = [];

        $simpan = function () use ($data, $items, $request, $isian, $foto, &$fotoTersimpan): Lead {
            $lead = Lead::create([
                ...$data,
                'kode' => Lead::buatKode(),
                'jenis' => $this->tentukanJenis($items),
                'status' => Lead::STATUS_BARU,
                'pesan_whatsapp' => '',
                'ip_address' => $request->ip(),
            ]);

            foreach ($items as $item) {
                $produk = $item['produk'];

                $lead->items()->create([
                    'idbarangjasa' => $produk->idbarangjasa,
                    'nama_barang' => $produk->nama_barang,
                    'tipe' => $produk->tipe,
                    'ukuran' => $produk->ukuran,
                    'unit' => $produk->unit,
                    'label_harga' => $produk->label_harga,
                    'qty' => $item['qty'],
                    // Hanya kunci yang lolos aturan jenis barang ini yang ada di $isian.
                    ...Arr::except($isian[$produk->idbarangjasa] ?? [], 'foto_tangki'),
                    'foto_tangki' => isset($foto[$produk->idbarangjasa])
                        ? $fotoTersimpan[] = FotoTangki::simpan($foto[$produk->idbarangjasa])
                        : null,
                ]);
            }

            $lead->update(['pesan_whatsapp' => $this->susunPesan($lead->load('items'))]);

            return $lead;
        };

        try {
            $lead = DB::transaction($simpan);
        } catch (Throwable $galat) {
            FotoTangki::hapus($fotoTersimpan);

            throw $galat;
        }

        $cart->clear();

        $tautan = WhatsApp::urlPerusahaan($lead->pesan_whatsapp);

        if ($tautan !== null) {
            return redirect()->away($tautan);
        }

        // Nomor WhatsApp perusahaan belum diisi: permintaan tetap tercatat.
        return to_route('rfq.terkirim')->with('rfq_lead', $lead->kode);
    }

    public function terkirim(Request $request): View|RedirectResponse
    {
        $kode = $request->session()->get('rfq_lead');

        if (! $kode) {
            return to_route('katalog.index');
        }

        $request->session()->keep('rfq_lead');

        return view('pages.rfq.terkirim', ['kode' => $kode]);
    }

    /**
     * Instalasi dan reparasi punya kolom alamat sendiri; jasa lain masih butuh lokasi pekerjaan.
     *
     * @param  Collection<int, array{produk: BarangJasa, qty: int}>  $items
     */
    private function butuhLokasi(Collection $items): bool
    {
        return $items->contains(fn (array $item): bool => $item['produk']->tipe === 'jasa'
            && ! in_array($item['produk']->jenisRfq(), [Kategori::JENIS_INSTALASI, Kategori::JENIS_REPARASI], true));
    }

    /**
     * @param  array<string, array<string, mixed>>  $isian
     * @return array<string, string> Isi WebP per kode barang.
     *
     * @throws ValidationException
     */
    private function konversiFoto(array $isian): array
    {
        $foto = [];

        foreach ($isian as $id => $satu) {
            if (($satu['foto_tangki'] ?? null) instanceof UploadedFile) {
                $foto[$id] = FotoProduk::keWebp($satu['foto_tangki'], "items.{$id}.foto_tangki");
            }
        }

        return $foto;
    }

    /** @param array<string, int|string> $jumlah */
    private function terapkanJumlah(RfqCart $cart, array $jumlah): void
    {
        foreach ($jumlah as $id => $qty) {
            $cart->set((string) $id, (int) $qty);
        }
    }

    /** @param Collection<int, array{produk: BarangJasa, qty: int}> $items */
    private function tentukanJenis(Collection $items): string
    {
        $tipe = $items->pluck('produk.tipe')->unique();

        return match (true) {
            $tipe->count() > 1 => 'campuran',
            $tipe->first() === 'jasa' => 'jasa',
            default => 'produk',
        };
    }

    private function susunPesan(Lead $lead): string
    {
        $baris = [
            sprintf('Halo %s, saya ingin meminta penawaran (RFQ).', config('perusahaan.nama')),
            '',
            "No. permintaan: {$lead->kode}",
            "Nama: {$lead->nama}",
        ];

        if ($lead->perusahaan) {
            $baris[] = "Perusahaan: {$lead->perusahaan}";
        }

        $baris[] = "No. HP/WA: {$lead->telepon}";

        if ($lead->email) {
            $baris[] = "Email: {$lead->email}";
        }

        if ($lead->alamat) {
            $baris[] = "Alamat/lokasi: {$lead->alamat}";
        }

        $baris[] = '';
        $baris[] = 'Daftar permintaan:';

        foreach ($lead->items as $nomor => $item) {
            $baris[] = $item->barisPesanRfq($nomor + 1);
        }

        if ($lead->catatan) {
            $baris[] = '';
            $baris[] = "Catatan: {$lead->catatan}";
        }

        $baris[] = '';
        $baris[] = 'Mohon informasi penawaran harga dan ketersediaannya. Terima kasih.';

        return implode("\n", $baris);
    }
}
