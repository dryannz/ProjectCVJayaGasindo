<?php

namespace App\Services\Dashboard;

use App\Models\BarangJasa;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Po;
use App\Models\Quotation;
use App\Models\SuratJalan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Definisi angka yang dipakai bersama oleh Dashboard Pimpinan dan Admin/Sales.
 * Setiap angka dihitung dengan agregasi di database, tanpa query per baris.
 */
class DashboardMetrics
{
    /**
     * Lead masuk: semua lead kecuali yang ditandai batal.
     *
     * @return Builder<Lead>
     */
    public function leadMasuk(): Builder
    {
        return Lead::query()->where('leads.status', '!=', Lead::STATUS_BATAL);
    }

    /**
     * Quotation terbit: sudah keluar dari draf (terkirim, disetujui, ditolak, atau kadaluarsa).
     * Quotation tidak memiliki status batal.
     *
     * @return Builder<Quotation>
     */
    public function quotationTerbit(): Builder
    {
        return Quotation::query()->where('quotation.status', '!=', Quotation::STATUS_DRAFT);
    }

    /**
     * @return Builder<Po>
     */
    public function poTidakBatal(): Builder
    {
        return Po::query()->where('po.status', '!=', Po::STATUS_BATAL);
    }

    /**
     * Surat Jalan terbit: diterbitkan atau sudah diterima. Draf dan yang dibatalkan tidak dihitung.
     *
     * @return Builder<SuratJalan>
     */
    public function suratJalanTerbit(): Builder
    {
        return SuratJalan::query()->whereIn('surat_jalan.status', [
            SuratJalan::STATUS_DITERBITKAN,
            SuratJalan::STATUS_DITERIMA,
        ]);
    }

    /**
     * @return Builder<Invoice>
     */
    public function invoiceTidakBatal(): Builder
    {
        return Invoice::query()->whereNull('invoice.dibatalkan_at');
    }

    /**
     * @return array{lead: int, quotation: int, po: int, surat_jalan: int, invoice: int, nilai_tagihan: int, nilai_penerimaan: int}
     */
    public function ringkasanPeriode(DashboardPeriod $periode): array
    {
        $leads = $this->leadMasuk();
        $periode->filterWaktu($leads, 'leads.created_at');

        $quotations = $this->quotationTerbit();
        $periode->filterTanggal($quotations, 'quotation.tanggal');

        $pos = $this->poTidakBatal();
        $periode->filterTanggal($pos, 'po.tgl_order');

        $suratJalans = $this->suratJalanTerbit();
        $periode->filterTanggal($suratJalans, 'surat_jalan.tgl');

        $tagihan = $this->invoiceTidakBatal();
        $periode->filterTanggal($tagihan, 'invoice.date');
        $tagihan = $tagihan->toBase()
            ->selectRaw('count(*) as jumlah, coalesce(sum(invoice.total), 0) as nilai')
            ->first();

        $penerimaan = $this->invoiceTidakBatal()->where('invoice.status_bayar', Invoice::STATUS_LUNAS);
        $periode->filterTanggal($penerimaan, 'invoice.tgl_lunas');

        return [
            'lead' => $leads->count(),
            'quotation' => $quotations->count(),
            'po' => $pos->count(),
            'surat_jalan' => $suratJalans->count(),
            'invoice' => (int) ($tagihan->jumlah ?? 0),
            'nilai_tagihan' => self::rupiah($tagihan->nilai ?? 0),
            'nilai_penerimaan' => self::rupiah($penerimaan->sum('invoice.total')),
        ];
    }

    /**
     * Posisi stok per hari ini untuk produk fisik aktif. Stok kosong (NULL) dianggap habis.
     *
     * @return array{total_fisik_aktif: int, menipis: int, habis: int, batas_menipis: int}
     */
    public function ringkasanStok(): array
    {
        $batas = $this->batasStokMenipis();

        $hasil = $this->produkFisikAktif()
            ->toBase()
            ->selectRaw(
                'count(*) as total, '
                .'coalesce(sum(case when coalesce(stok, 0) = 0 then 1 else 0 end), 0) as habis, '
                .'coalesce(sum(case when coalesce(stok, 0) > 0 and coalesce(stok, 0) <= ? then 1 else 0 end), 0) as menipis',
                [$batas],
            )
            ->first();

        return [
            'total_fisik_aktif' => (int) ($hasil->total ?? 0),
            'menipis' => (int) ($hasil->menipis ?? 0),
            'habis' => (int) ($hasil->habis ?? 0),
            'batas_menipis' => $batas,
        ];
    }

    /**
     * Produk fisik aktif yang stoknya habis atau menipis, dari stok terendah.
     *
     * @return Collection<int, array{idbarangjasa: string, nama_barang: string, kategori: string|null, unit: string|null, stok: int, status: string}>
     */
    public function daftarStokMenipis(int $batasBaris): Collection
    {
        $batas = $this->batasStokMenipis();

        return $this->produkFisikAktif()
            ->with('kategori:id,nama')
            ->whereRaw('coalesce(stok, 0) <= ?', [$batas])
            ->orderByRaw('coalesce(stok, 0)')
            ->orderBy('nama_barang')
            ->limit($batasBaris)
            ->get(['idbarangjasa', 'nama_barang', 'kategori_id', 'unit', 'stok'])
            ->map(fn (BarangJasa $produk): array => [
                'idbarangjasa' => $produk->idbarangjasa,
                'nama_barang' => $produk->nama_barang,
                'kategori' => $produk->kategori?->nama,
                'unit' => $produk->unit,
                'stok' => (int) ($produk->stok ?? 0),
                'status' => (int) ($produk->stok ?? 0) === 0 ? 'Habis' : 'Menipis',
            ]);
    }

    public function batasStokMenipis(): int
    {
        return (int) config('inventory.low_stock_threshold', 5);
    }

    /**
     * Ubah hasil SUM atau kolom DECIMAL(15,0) menjadi rupiah bulat tanpa melewati float.
     */
    public static function rupiah(mixed $nilai): int
    {
        if (is_int($nilai)) {
            return $nilai;
        }

        if (is_float($nilai)) {
            return (int) round($nilai);
        }

        $teks = trim((string) $nilai);

        if ($teks === '' || ! is_numeric($teks)) {
            return 0;
        }

        // DECIMAL(15,0) dapat dikembalikan sebagai "1500000" atau "1500000.00".
        return (int) explode('.', $teks, 2)[0];
    }

    /**
     * @return Builder<BarangJasa>
     */
    private function produkFisikAktif(): Builder
    {
        return BarangJasa::query()->aktif()->where('tipe', 'fisik');
    }
}
