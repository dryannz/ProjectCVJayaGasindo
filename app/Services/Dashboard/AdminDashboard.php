<?php

namespace App\Services\Dashboard;

use App\Models\BarangJasa;
use App\Models\Invoice;
use App\Models\Kategori;
use App\Models\Lead;
use App\Models\Po;
use App\Models\Quotation;
use App\Models\SuratJalan;
use App\Models\WorkOrder;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Ringkasan pekerjaan harian untuk role Admin/Sales.
 */
class AdminDashboard
{
    public const BATAS_BARIS = 5;

    public const BATAS_BARIS_STOK = 10;

    public const BATAS_AKTIVITAS = 10;

    public function __construct(private readonly DashboardMetrics $metrics) {}

    /**
     * @return array{
     *     tindak_lanjut: array{lead_baru: int, lead_total: int, quotation_draft: int, quotation_terkirim: int, quotation_kadaluarsa: int, po_draft: int, po_tanpa_dokumen: int, po_tanpa_dokumen_daftar: Collection<int, Po>, work_order_menunggu: int, surat_jalan_draft: int, surat_jalan_belum_diterima: int, invoice_lewat_jatuh_tempo: int, invoice_lewat_jatuh_tempo_nilai: int},
     *     katalog: array{produk_aktif: int, kategori: int},
     *     stok: array{ringkasan: array{total_fisik_aktif: int, menipis: int, habis: int, batas_menipis: int}, daftar: Collection<int, array{idbarangjasa: string, nama_barang: string, kategori: string|null, unit: string|null, stok: int, status: string}>},
     *     aktivitas: Collection<int, array{jenis: string, nomor: string, pihak: string, status: string, peristiwa: string, waktu: CarbonInterface, url: string}>,
     *     ringkasan: array{lead: int, quotation: int, po: int, surat_jalan: int, invoice: int, nilai_tagihan: int, nilai_penerimaan: int}
     * }
     */
    public function build(DashboardPeriod $periode, ?CarbonImmutable $hariIni = null): array
    {
        $hariIni ??= DashboardPeriod::hariIni();

        return [
            'tindak_lanjut' => $this->tindakLanjut($hariIni),
            'katalog' => [
                'produk_aktif' => BarangJasa::query()->aktif()->count(),
                'kategori' => Kategori::query()->count(),
            ],
            'stok' => [
                'ringkasan' => $this->metrics->ringkasanStok(),
                'daftar' => $this->metrics->daftarStokMenipis(self::BATAS_BARIS_STOK),
            ],
            'aktivitas' => $this->aktivitasTerbaru(),
            'ringkasan' => $this->metrics->ringkasanPeriode($periode),
        ];
    }

    /**
     * Pekerjaan yang menunggu tindakan, per hari ini (tidak bergantung pada periode).
     *
     * @return array{lead_baru: int, lead_total: int, quotation_draft: int, quotation_terkirim: int, quotation_kadaluarsa: int, po_draft: int, po_tanpa_dokumen: int, po_tanpa_dokumen_daftar: Collection<int, Po>, work_order_menunggu: int, surat_jalan_draft: int, surat_jalan_belum_diterima: int, invoice_lewat_jatuh_tempo: int, invoice_lewat_jatuh_tempo_nilai: int}
     */
    public function tindakLanjut(CarbonImmutable $hariIni): array
    {
        $tanggalHariIni = $hariIni->toDateString();

        $quotation = Quotation::query()->toBase()
            ->selectRaw(
                'coalesce(sum(case when status = ? then 1 else 0 end), 0) as draft, '
                .'coalesce(sum(case when status = ? then 1 else 0 end), 0) as terkirim, '
                .'coalesce(sum(case when status = ? and berlaku_sampai is not null and berlaku_sampai < ? then 1 else 0 end), 0) as kadaluarsa',
                [Quotation::STATUS_DRAFT, Quotation::STATUS_TERKIRIM, Quotation::STATUS_TERKIRIM, $tanggalHariIni],
            )
            ->first();

        $suratJalan = SuratJalan::query()->toBase()
            ->selectRaw(
                'coalesce(sum(case when status = ? then 1 else 0 end), 0) as draft, '
                .'coalesce(sum(case when status = ? then 1 else 0 end), 0) as diterbitkan',
                [SuratJalan::STATUS_DRAFT, SuratJalan::STATUS_DITERBITKAN],
            )
            ->first();

        $invoiceLewat = $this->metrics->invoiceTidakBatal()
            ->where('invoice.status_bayar', Invoice::STATUS_BELUM_LUNAS)
            ->where('invoice.jatuh_tempo', '<', $tanggalHariIni)
            ->toBase()
            ->selectRaw('count(*) as jumlah, coalesce(sum(invoice.total), 0) as nilai')
            ->first();

        return [
            'lead_baru' => Lead::query()->baru()->count(),
            'lead_total' => Lead::query()->count(),
            'quotation_draft' => (int) ($quotation->draft ?? 0),
            'quotation_terkirim' => (int) ($quotation->terkirim ?? 0),
            'quotation_kadaluarsa' => (int) ($quotation->kadaluarsa ?? 0),
            'po_draft' => Po::query()->where('status', Po::STATUS_DRAFT)->count(),
            'po_tanpa_dokumen' => $this->poTanpaDokumen()->count(),
            'po_tanpa_dokumen_daftar' => $this->poTanpaDokumen()
                ->with('customer:idcust,nama_pt')
                ->orderBy('tgl_order')
                ->orderBy('pono')
                ->limit(self::BATAS_BARIS)
                ->get(),
            'work_order_menunggu' => WorkOrder::query()->where('status', WorkOrder::STATUS_MENUNGGU)->count(),
            'surat_jalan_draft' => (int) ($suratJalan->draft ?? 0),
            'surat_jalan_belum_diterima' => (int) ($suratJalan->diterbitkan ?? 0),
            'invoice_lewat_jatuh_tempo' => (int) ($invoiceLewat->jumlah ?? 0),
            'invoice_lewat_jatuh_tempo_nilai' => DashboardMetrics::rupiah($invoiceLewat->nilai ?? 0),
        ];
    }

    /**
     * PO berstatus diproses yang belum memiliki Surat Jalan maupun Work Order yang tidak dibatalkan.
     *
     * @return Builder<Po>
     */
    public function poTanpaDokumen(): Builder
    {
        return Po::query()
            ->where('status', Po::STATUS_DIPROSES)
            ->whereDoesntHave('suratJalans', fn (Builder $suratJalan): Builder => $suratJalan->where('status', '!=', SuratJalan::STATUS_DIBATALKAN))
            ->whereDoesntHave('workOrders', fn (Builder $workOrder): Builder => $workOrder->where('status', '!=', WorkOrder::STATUS_DIBATALKAN));
    }

    /**
     * Dokumen yang terakhir dibuat atau diperbarui, berdasarkan kolom updated_at setiap tabel.
     * Tidak ada tabel log, sehingga perubahan status tidak dibedakan dari perubahan lain.
     *
     * @return Collection<int, array{jenis: string, nomor: string, pihak: string, status: string, peristiwa: string, waktu: CarbonInterface, url: string}>
     */
    public function aktivitasTerbaru(): Collection
    {
        $terbaru = fn (Builder $query): Builder => $query->whereNotNull('updated_at')
            ->latest('updated_at')
            ->limit(self::BATAS_AKTIVITAS);

        $sumber = [
            [$terbaru(Lead::query())->get(), fn (Lead $lead): array => [
                'jenis' => 'Lead',
                'nomor' => $lead->kode,
                'pihak' => $lead->perusahaan ?: $lead->nama,
                'status' => $lead->label_status,
                'url' => route('admin.leads.show', $lead),
            ]],
            [$terbaru(Quotation::query()->with('customer:idcust,nama_pt'))->get(), fn (Quotation $quotation): array => [
                'jenis' => 'Quotation',
                'nomor' => $quotation->nomor_quotation,
                'pihak' => $quotation->customer?->nama_pt ?? '-',
                'status' => $quotation->label_status,
                'url' => route('admin.quotation.show', $quotation),
            ]],
            [$terbaru(Po::query()->with('customer:idcust,nama_pt'))->get(), fn (Po $po): array => [
                'jenis' => 'PO',
                'nomor' => $po->pono,
                'pihak' => $po->customer?->nama_pt ?? '-',
                'status' => $po->label_status,
                'url' => route('admin.po.show', $po),
            ]],
            [$terbaru(SuratJalan::query()->with('customer:idcust,nama_pt'))->get(), fn (SuratJalan $suratJalan): array => [
                'jenis' => 'Surat Jalan',
                'nomor' => $suratJalan->nosuratjalan,
                'pihak' => $suratJalan->customer?->nama_pt ?? '-',
                'status' => $suratJalan->label_status,
                'url' => route('admin.surat-jalan.show', $suratJalan),
            ]],
            [$terbaru(WorkOrder::query()->with('customer:idcust,nama_pt'))->get(), fn (WorkOrder $workOrder): array => [
                'jenis' => 'Work Order',
                'nomor' => $workOrder->nomor_wo,
                'pihak' => $workOrder->customer?->nama_pt ?? '-',
                'status' => $workOrder->label_status,
                'url' => route('admin.work-order.show', $workOrder),
            ]],
            [$terbaru(Invoice::query()->with('po.customer:idcust,nama_pt'))->get(), fn (Invoice $invoice): array => [
                'jenis' => 'Invoice',
                'nomor' => $invoice->invno,
                'pihak' => $invoice->po?->customer?->nama_pt ?? '-',
                'status' => $invoice->label_status,
                'url' => route('admin.invoice.show', $invoice),
            ]],
        ];

        return collect($sumber)
            ->flatMap(fn (array $item): Collection => $item[0]->map(fn (Model $model): array => [
                ...$item[1]($model),
                'peristiwa' => $model->created_at !== null && $model->created_at->equalTo($model->updated_at) ? 'Dibuat' : 'Diperbarui',
                'waktu' => $model->updated_at,
            ]))
            ->sortByDesc(fn (array $aktivitas): int => $aktivitas['waktu']->getTimestamp())
            ->take(self::BATAS_AKTIVITAS)
            ->values();
    }
}
