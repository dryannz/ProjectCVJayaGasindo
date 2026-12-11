<?php

namespace App\Services\Pdf;

use App\Models\DetailPo;
use App\Models\Invoice;
use App\Models\Po;
use App\Models\Quotation;
use App\Models\SuratJalan;
use App\Models\WorkOrder;

final class PdfDocumentFactory
{
    public function quotation(Quotation $quotation): PdfDocument
    {
        $quotation->loadMissing(['customer', 'details', 'petugas']);

        return new PdfDocument(
            title: 'PENAWARAN HARGA',
            documentNumber: $quotation->nomor_quotation,
            date: $quotation->tanggal,
            view: 'pdf.quotation',
            data: [
                'quotation' => $quotation,
                'company' => $this->company('quotation', 'quotation'),
                'recipient' => $this->recipient($quotation->customer, $quotation->customer?->pic),
                'terms' => PdfFormatter::lines($quotation->syarat) ?: $this->quotationTerms(),
                'format' => PdfFormatter::class,
            ],
            filename: PdfFormatter::safeFilename('Quotation', $quotation->nomor_quotation),
            watermark: $quotation->status === Quotation::STATUS_DRAFT ? 'DRAF' : null,
        );
    }

    public function purchaseOrder(Po $po): PdfDocument
    {
        $po->loadMissing(['customer', 'quotation', 'details.barangJasa', 'petugas']);

        return new PdfDocument(
            title: 'PURCHASE ORDER',
            documentNumber: $po->pono,
            date: $po->tgl_order,
            view: 'pdf.purchase-order',
            data: [
                'po' => $po,
                'company' => $this->company('quotation', 'quotation'),
                'recipient' => $this->recipient($po->customer, $po->customer?->pic),
                'format' => PdfFormatter::class,
            ],
            filename: PdfFormatter::safeFilename('Purchase-Order', $po->pono),
            watermark: $po->status === Po::STATUS_BATAL ? 'DIBATALKAN' : null,
        );
    }

    public function workOrder(WorkOrder $workOrder): PdfDocument
    {
        $workOrder->loadMissing(['customer', 'po', 'details.detailPo', 'petugas']);

        return new PdfDocument(
            title: 'WORK ORDER',
            documentNumber: $workOrder->nomor_wo,
            date: $workOrder->tanggal_terbit,
            view: 'pdf.work-order',
            data: [
                'workOrder' => $workOrder,
                'company' => $this->company('quotation', 'quotation'),
                'recipient' => $this->recipient($workOrder->customer, $workOrder->customer?->pic),
                'format' => PdfFormatter::class,
            ],
            filename: PdfFormatter::safeFilename('Work-Order', $workOrder->nomor_wo),
            watermark: $workOrder->status === WorkOrder::STATUS_DIBATALKAN ? 'DIBATALKAN' : null,
        );
    }

    public function deliveryNote(SuratJalan $suratJalan): PdfDocument
    {
        $suratJalan->loadMissing(['customer', 'po', 'details.detailPo', 'petugas']);

        return new PdfDocument(
            title: 'SURAT JALAN',
            documentNumber: $suratJalan->nosuratjalan,
            date: $suratJalan->tgl,
            view: 'pdf.delivery-note',
            data: [
                'suratJalan' => $suratJalan,
                'company' => $this->company('surat_jalan', 'surat_jalan'),
                'recipient' => $this->recipient($suratJalan->customer, $suratJalan->attn ?: $suratJalan->customer?->pic),
                'format' => PdfFormatter::class,
            ],
            filename: PdfFormatter::safeFilename('Surat-Jalan', $suratJalan->nosuratjalan),
            watermark: $suratJalan->status === SuratJalan::STATUS_DIBATALKAN ? 'DIBATALKAN' : null,
        );
    }

    public function invoice(Invoice $invoice): PdfDocument
    {
        $invoice->loadMissing(['po.customer', 'po.details.barangJasa', 'details']);

        // Kop invoice penjualan barang berbeda dengan invoice yang memuat jasa.
        $semuaBarang = $invoice->po?->details->isNotEmpty() === true
            && $invoice->po->details->every(static fn (DetailPo $detail): bool => $detail->barangJasa?->tipe === 'fisik');

        return new PdfDocument(
            title: 'INVOICE',
            documentNumber: $invoice->invno,
            date: $invoice->date,
            view: 'pdf.invoice',
            data: [
                'invoice' => $invoice,
                'company' => $this->company($semuaBarang ? 'invoice_gas' : 'invoice', 'invoice'),
                'recipient' => $this->recipient($invoice->po?->customer, $invoice->attn ?: $invoice->po?->customer?->pic),
                'terms' => PdfFormatter::lines($invoice->syarat_pembayaran),
                'format' => PdfFormatter::class,
            ],
            filename: PdfFormatter::safeFilename('Invoice', $invoice->invno),
            watermark: $invoice->isCancelled() ? 'DIBATALKAN' : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function company(string $descriptionKey, string $signerKey): array
    {
        $bank = config('perusahaan.bank', []);
        $signer = config('perusahaan.penandatangan.'.$signerKey, []);

        return [
            'name' => PdfFormatter::value(config('perusahaan.nama')),
            'address' => PdfFormatter::value(config('perusahaan.alamat')),
            'email' => PdfFormatter::value(config('perusahaan.email'), ''),
            'city' => $this->optional(config('perusahaan.kota')),
            'npwp' => $this->optional(config('perusahaan.npwp')),
            'description' => $this->optional(config('perusahaan.deskripsi_usaha.'.$descriptionKey)),
            'logo' => $this->localImage(config('perusahaan.logo')),
            'stamp' => $this->localImage(config('perusahaan.cap')),
            'signature' => $this->localImage(config('perusahaan.tanda_tangan')),
            'bank' => [
                'name' => $this->optional($bank['nama'] ?? null),
                'number' => $this->optional($bank['nomor'] ?? null),
                'holder' => $this->optional($bank['atas_nama'] ?? null),
            ],
            'signer' => [
                'name' => $this->optional($signer['nama'] ?? null),
                'role' => $this->optional($signer['jabatan'] ?? null),
            ],
        ];
    }

    /**
     * @return array{name: string, address: string, attn: string}
     */
    private function recipient(mixed $customer, ?string $attn): array
    {
        return [
            'name' => PdfFormatter::value($customer?->nama_pt),
            'address' => PdfFormatter::value($customer?->alamat_pt),
            'attn' => PdfFormatter::value($attn ?: $customer?->pic),
        ];
    }

    /**
     * Convert a configured public asset into a local data URI for Dompdf.
     */
    private function localImage(?string $configuredPath): ?string
    {
        if ($configuredPath === null || PdfFormatter::isPlaceholder($configuredPath)) {
            return null;
        }

        $publicRoot = realpath(public_path());
        $path = realpath(public_path(ltrim($configuredPath, '/\\')));

        if ($publicRoot === false || $path === false || ! str_starts_with($path, $publicRoot.DIRECTORY_SEPARATOR) || ! is_file($path)) {
            return null;
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            return null;
        }

        $mime = match (strtolower((string) pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            default => 'image/png',
        };

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }

    private function optional(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' || PdfFormatter::isPlaceholder($value) ? null : $value;
    }

    /**
     * @return array<int, string>
     */
    private function quotationTerms(): array
    {
        $terms = config('perusahaan.quotation.syarat', []);

        return array_values(array_filter(
            array_map(static fn (mixed $term): string => trim((string) $term), $terms),
            static fn (string $term): bool => $term !== '' && ! PdfFormatter::isPlaceholder($term),
        ));
    }
}
