<?php

namespace App\Services\Dashboard;

use App\Models\DetailInvoice;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Po;
use App\Models\Quotation;
use App\Models\WorkOrder;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Ringkasan kinerja usaha untuk role Pimpinan (hanya baca).
 */
class PimpinanDashboard
{
    public const JUMLAH_BULAN_TREN = 6;

    public const BATAS_BARIS = 5;

    public const BATAS_BARIS_STOK = 10;

    public const KATEGORI_LAINNYA = 'Lainnya';

    public function __construct(private readonly DashboardMetrics $metrics) {}

    /**
     * @return array{
     *     ringkasan: array{lead: int, quotation: int, po: int, surat_jalan: int, invoice: int, nilai_tagihan: int, nilai_penerimaan: int},
     *     piutang: array{nilai: int, jumlah: int, lewat_jatuh_tempo_nilai: int, lewat_jatuh_tempo_jumlah: int, terbesar_lewat_jatuh_tempo: Collection<int, array{invno: string, customer: string, nilai: int, jatuh_tempo: CarbonImmutable, hari_terlambat: int}>},
     *     corong: list<array{tahap: string, jumlah: int, konversi: int|null}>,
     *     tren: list<array{kunci: string, label: string, lead: int, nilai_tagihan: int}>,
     *     top_customer: Collection<int, array{nama: string, jumlah_invoice: int, nilai: int}>,
     *     top_produk: Collection<int, array{nama: string, qty: int, nilai: int}>,
     *     penjualan_per_kategori: Collection<int, array{nama: string, qty: int, nilai: int, persen: int|null}>,
     *     work_order: array{per_status: array<string, int>, dibatalkan: int},
     *     stok: array{ringkasan: array{total_fisik_aktif: int, menipis: int, habis: int, batas_menipis: int}, daftar: Collection<int, array{idbarangjasa: string, nama_barang: string, kategori: string|null, unit: string|null, stok: int, status: string}>},
     *     lead_per_jenis: array<string, int>
     * }
     */
    public function build(DashboardPeriod $periode, ?CarbonImmutable $hariIni = null): array
    {
        $hariIni ??= DashboardPeriod::hariIni();

        return [
            'ringkasan' => $this->metrics->ringkasanPeriode($periode),
            'piutang' => $this->piutang($hariIni),
            'corong' => $this->corong($periode),
            'tren' => $this->tren($hariIni),
            'top_customer' => $this->topCustomer($periode),
            'top_produk' => $this->topProduk($periode),
            'penjualan_per_kategori' => $this->penjualanPerKategori($periode),
            'work_order' => $this->workOrder($periode),
            'stok' => [
                'ringkasan' => $this->metrics->ringkasanStok(),
                'daftar' => $this->metrics->daftarStokMenipis(self::BATAS_BARIS_STOK),
            ],
            'lead_per_jenis' => $this->leadPerJenis($periode),
        ];
    }

    /**
     * Posisi piutang per hari ini: invoice tidak batal yang belum lunas, terlepas dari periode.
     *
     * @return array{nilai: int, jumlah: int, lewat_jatuh_tempo_nilai: int, lewat_jatuh_tempo_jumlah: int, terbesar_lewat_jatuh_tempo: Collection<int, array{invno: string, customer: string, nilai: int, jatuh_tempo: CarbonImmutable, hari_terlambat: int}>}
     */
    public function piutang(CarbonImmutable $hariIni): array
    {
        $tanggalHariIni = $hariIni->toDateString();

        $belumLunas = fn (): Builder => $this->metrics->invoiceTidakBatal()
            ->where('invoice.status_bayar', Invoice::STATUS_BELUM_LUNAS);

        $semua = $belumLunas()->toBase()
            ->selectRaw('count(*) as jumlah, coalesce(sum(invoice.total), 0) as nilai')
            ->first();

        $lewat = $belumLunas()->where('invoice.jatuh_tempo', '<', $tanggalHariIni)->toBase()
            ->selectRaw('count(*) as jumlah, coalesce(sum(invoice.total), 0) as nilai')
            ->first();

        $terbesar = $belumLunas()
            ->where('invoice.jatuh_tempo', '<', $tanggalHariIni)
            ->leftJoin('po', 'po.pono', '=', 'invoice.pono')
            ->leftJoin('customer', 'customer.idcust', '=', 'po.idcust')
            ->orderByDesc('invoice.total')
            ->orderBy('invoice.jatuh_tempo')
            ->orderBy('invoice.invno')
            ->limit(self::BATAS_BARIS)
            ->toBase()
            ->get(['invoice.invno', 'invoice.total', 'invoice.jatuh_tempo', 'customer.nama_pt'])
            ->map(function (object $baris) use ($hariIni): array {
                $jatuhTempo = CarbonImmutable::createFromFormat('!Y-m-d', substr((string) $baris->jatuh_tempo, 0, 10), DashboardPeriod::zonaWaktu());

                return [
                    'invno' => (string) $baris->invno,
                    'customer' => (string) ($baris->nama_pt ?? '-'),
                    'nilai' => DashboardMetrics::rupiah($baris->total),
                    'jatuh_tempo' => $jatuhTempo,
                    'hari_terlambat' => (int) $jatuhTempo->diffInDays($hariIni),
                ];
            });

        return [
            'nilai' => DashboardMetrics::rupiah($semua->nilai ?? 0),
            'jumlah' => (int) ($semua->jumlah ?? 0),
            'lewat_jatuh_tempo_nilai' => DashboardMetrics::rupiah($lewat->nilai ?? 0),
            'lewat_jatuh_tempo_jumlah' => (int) ($lewat->jumlah ?? 0),
            'terbesar_lewat_jatuh_tempo' => $terbesar,
        ];
    }

    /**
     * Corong kohort: lead yang masuk pada periode, lalu berapa di antaranya yang berlanjut.
     * Relasinya tersedia: quotation.lead_id, po.quotation_id, dan invoice.pono.
     *
     * @return list<array{tahap: string, jumlah: int, konversi: int|null}>
     */
    public function corong(DashboardPeriod $periode): array
    {
        $leadPeriode = function () use ($periode): Builder {
            $query = $this->metrics->leadMasuk();
            $periode->filterWaktu($query, 'leads.created_at');

            return $query;
        };

        $quotationTerbit = fn (Builder $quotation): Builder => $quotation->where('status', '!=', Quotation::STATUS_DRAFT);
        $poTidakBatal = fn (Builder $po): Builder => $po->where('status', '!=', Po::STATUS_BATAL);
        $punyaInvoice = fn (Builder $po): Builder => $po->whereExists(function (QueryBuilder $invoice): void {
            $invoice->selectRaw('1')
                ->from('invoice')
                ->whereColumn('invoice.pono', 'po.pono')
                ->whereNull('invoice.dibatalkan_at');
        });

        $jumlah = [
            'Lead masuk' => $leadPeriode()->count(),
            'Mendapat quotation' => $leadPeriode()
                ->whereHas('quotations', $quotationTerbit)
                ->count(),
            'Menjadi PO' => $leadPeriode()
                ->whereHas('quotations', fn (Builder $quotation): Builder => $quotationTerbit($quotation)
                    ->whereHas('po', $poTidakBatal))
                ->count(),
            'Ditagih (invoice)' => $leadPeriode()
                ->whereHas('quotations', fn (Builder $quotation): Builder => $quotationTerbit($quotation)
                    ->whereHas('po', fn (Builder $po): Builder => $punyaInvoice($poTidakBatal($po))))
                ->count(),
        ];

        $tahap = [];
        $sebelumnya = null;

        foreach ($jumlah as $nama => $nilai) {
            $tahap[] = [
                'tahap' => $nama,
                'jumlah' => $nilai,
                'konversi' => $sebelumnya === null ? null : self::persen($nilai, $sebelumnya),
            ];
            $sebelumnya = $nilai;
        }

        return $tahap;
    }

    /**
     * Lead masuk dan nilai tagihan per bulan untuk enam bulan terakhir (termasuk bulan berjalan), menurut WIB.
     *
     * @return list<array{kunci: string, label: string, lead: int, nilai_tagihan: int}>
     */
    public function tren(CarbonImmutable $hariIni): array
    {
        $bulan = [];
        $awalBulanIni = $hariIni->startOfMonth();

        for ($mundur = self::JUMLAH_BULAN_TREN - 1; $mundur >= 0; $mundur--) {
            $mulai = $awalBulanIni->subMonthsNoOverflow($mundur);
            $bulan[] = [
                'kunci' => $mulai->format('Y-m'),
                'label' => $mulai->locale('id')->translatedFormat('M Y'),
                'mulai' => $mulai,
                'akhir' => $mulai->addMonthNoOverflow(),
            ];
        }

        $awalRentang = $bulan[0]['mulai'];
        $akhirRentang = $bulan[array_key_last($bulan)]['akhir'];

        [$kasusLead, $bindingLead] = $this->ekspresiBulan('leads.created_at', $bulan, true);
        [$awalWaktu, $akhirWaktu] = DashboardPeriod::batasWaktu($awalRentang, $akhirRentang);

        $leadPerBulan = $this->metrics->leadMasuk()
            ->where('leads.created_at', '>=', $awalWaktu)
            ->where('leads.created_at', '<', $akhirWaktu)
            ->toBase()
            ->selectRaw("{$kasusLead} as bulan, count(*) as total", $bindingLead)
            ->groupBy('bulan')
            ->pluck('total', 'bulan');

        [$kasusInvoice, $bindingInvoice] = $this->ekspresiBulan('invoice.date', $bulan, false);

        $tagihanPerBulan = $this->metrics->invoiceTidakBatal()
            ->where('invoice.date', '>=', $awalRentang->toDateString())
            ->where('invoice.date', '<', $akhirRentang->toDateString())
            ->toBase()
            ->selectRaw("{$kasusInvoice} as bulan, sum(invoice.total) as nilai", $bindingInvoice)
            ->groupBy('bulan')
            ->pluck('nilai', 'bulan');

        return array_map(fn (array $item): array => [
            'kunci' => $item['kunci'],
            'label' => $item['label'],
            'lead' => (int) ($leadPerBulan[$item['kunci']] ?? 0),
            'nilai_tagihan' => DashboardMetrics::rupiah($tagihanPerBulan[$item['kunci']] ?? 0),
        ], $bulan);
    }

    /**
     * @return Collection<int, array{nama: string, jumlah_invoice: int, nilai: int}>
     */
    public function topCustomer(DashboardPeriod $periode): Collection
    {
        $query = $this->metrics->invoiceTidakBatal()
            ->join('po', 'po.pono', '=', 'invoice.pono')
            ->join('customer', 'customer.idcust', '=', 'po.idcust');
        $periode->filterTanggal($query, 'invoice.date');

        return $query->toBase()
            ->selectRaw('customer.idcust, customer.nama_pt, count(*) as jumlah_invoice, sum(invoice.total) as nilai')
            ->groupBy('customer.idcust', 'customer.nama_pt')
            ->orderByDesc('nilai')
            ->orderBy('customer.nama_pt')
            ->limit(self::BATAS_BARIS)
            ->get()
            ->map(fn (object $baris): array => [
                'nama' => (string) $baris->nama_pt,
                'jumlah_invoice' => (int) $baris->jumlah_invoice,
                'nilai' => DashboardMetrics::rupiah($baris->nilai),
            ]);
    }

    /**
     * Nilai baris invoice (qty x harga, sebelum diskon dan pajak invoice) per produk atau jasa.
     *
     * @return Collection<int, array{nama: string, qty: int, nilai: int}>
     */
    public function topProduk(DashboardPeriod $periode): Collection
    {
        return $this->barisPenjualan($periode)->toBase()
            ->selectRaw(
                'coalesce(detail_po.idbarangjasa, detail_invoice.nama_barang) as kunci, '
                .'max(coalesce(barang_jasa.nama_barang, detail_invoice.nama_barang)) as nama, '
                .'sum(detail_invoice.qty) as qty, sum(detail_invoice.jumlah) as nilai',
            )
            ->groupBy('kunci')
            ->orderByDesc('nilai')
            ->orderBy('nama')
            ->limit(self::BATAS_BARIS)
            ->get()
            ->map(fn (object $baris): array => [
                'nama' => (string) $baris->nama,
                'qty' => (int) $baris->qty,
                'nilai' => DashboardMetrics::rupiah($baris->nilai),
            ]);
    }

    /**
     * Nilai baris invoice seperti pada topProduk, dikelompokkan menurut kategori produk atau jasa saat ini.
     * Persen dihitung terhadap jumlah seluruh baris pada periode.
     *
     * @return Collection<int, array{nama: string, qty: int, nilai: int, persen: int|null}>
     */
    public function penjualanPerKategori(DashboardPeriod $periode): Collection
    {
        $kategori = $this->barisPenjualan($periode)
            ->leftJoin('kategori', 'kategori.id', '=', 'barang_jasa.kategori_id')
            ->toBase()
            ->selectRaw(
                'coalesce(kategori.nama, ?) as nama_kategori, sum(detail_invoice.qty) as qty, sum(detail_invoice.jumlah) as nilai',
                [self::KATEGORI_LAINNYA],
            )
            ->groupBy('nama_kategori')
            ->orderByDesc('nilai')
            ->orderBy('nama_kategori')
            ->get()
            ->map(fn (object $baris): array => [
                'nama' => (string) $baris->nama_kategori,
                'qty' => (int) $baris->qty,
                'nilai' => DashboardMetrics::rupiah($baris->nilai),
            ]);

        $total = (int) $kategori->sum('nilai');

        return $kategori->map(fn (array $baris): array => [...$baris, 'persen' => self::persen($baris['nilai'], $total)]);
    }

    /**
     * Baris invoice tidak batal pada periode, beserta produk atau jasa asalnya bila masih terhubung.
     *
     * @return Builder<DetailInvoice>
     */
    private function barisPenjualan(DashboardPeriod $periode): Builder
    {
        $query = DetailInvoice::query()
            ->join('invoice', 'invoice.invno', '=', 'detail_invoice.invno')
            ->leftJoin('detail_po', 'detail_po.id', '=', 'detail_invoice.detail_po_id')
            ->leftJoin('barang_jasa', 'barang_jasa.idbarangjasa', '=', 'detail_po.idbarangjasa')
            ->whereNull('invoice.dibatalkan_at');
        $periode->filterTanggal($query, 'invoice.date');

        return $query;
    }

    /**
     * Work Order yang terbit pada periode, per status. Yang dibatalkan dihitung terpisah.
     *
     * @return array{per_status: array<string, int>, dibatalkan: int}
     */
    public function workOrder(DashboardPeriod $periode): array
    {
        $query = WorkOrder::query();
        $periode->filterTanggal($query, 'work_order.tanggal_terbit');

        $perStatus = $query->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $hasil = [];

        foreach (WorkOrder::STATUSES as $status => $label) {
            if ($status !== WorkOrder::STATUS_DIBATALKAN) {
                $hasil[$status] = (int) ($perStatus[$status] ?? 0);
            }
        }

        return [
            'per_status' => $hasil,
            'dibatalkan' => (int) ($perStatus[WorkOrder::STATUS_DIBATALKAN] ?? 0),
        ];
    }

    /**
     * Lead dari RFQ pada periode ini, dipisah menurut jenis permintaan.
     *
     * @return array<string, int>
     */
    public function leadPerJenis(DashboardPeriod $periode): array
    {
        $leads = $this->metrics->leadMasuk();
        $periode->filterWaktu($leads, 'leads.created_at');

        $perJenis = $leads->toBase()
            ->selectRaw('jenis, count(*) as total')
            ->groupBy('jenis')
            ->pluck('total', 'jenis');

        $hasil = [];

        foreach (Lead::JENIS as $jenis => $label) {
            $hasil[$jenis] = (int) ($perJenis[$jenis] ?? 0);
        }

        return $hasil;
    }

    public static function persen(int $bagian, int $keseluruhan): ?int
    {
        if ($keseluruhan === 0) {
            return null;
        }

        return intdiv($bagian * 100 + intdiv($keseluruhan, 2), $keseluruhan);
    }

    /**
     * Ekspresi CASE untuk mengelompokkan baris ke bulan WIB. Ekspresi ini berjalan sama di MariaDB dan SQLite.
     *
     * @param  list<array{kunci: string, mulai: CarbonImmutable, akhir: CarbonImmutable}>  $bulan
     * @return array{0: string, 1: list<string>}
     */
    private function ekspresiBulan(string $kolom, array $bulan, bool $kolomWaktu): array
    {
        $sql = 'case';
        $binding = [];

        foreach ($bulan as $item) {
            [$mulai, $akhir] = $kolomWaktu
                ? DashboardPeriod::batasWaktu($item['mulai'], $item['akhir'])
                : [$item['mulai']->toDateString(), $item['akhir']->toDateString()];

            $sql .= " when {$kolom} >= ? and {$kolom} < ? then ?";
            array_push($binding, $mulai, $akhir, $item['kunci']);
        }

        return [$sql.' end', $binding];
    }
}
