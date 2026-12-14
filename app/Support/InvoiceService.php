<?php

namespace App\Support;

use App\Models\DetailInvoice;
use App\Models\DetailSuratJalan;
use App\Models\DetailWorkOrder;
use App\Models\Invoice;
use App\Models\NomorDokumen;
use App\Models\Po;
use App\Models\SuratJalan;
use App\Models\WorkOrder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    /**
     * Ambil item fisik dari Surat Jalan aktif dan item jasa dari Work Order selesai.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function availableItems(Po $po, ?string $excludeInvoice = null): Collection
    {
        $items = collect();

        $suratJalans = $po->activeSuratJalans()
            ->with(['details.detailPo'])
            ->get();

        $physicalDetails = $suratJalans->flatMap(fn (SuratJalan $suratJalan) => $suratJalan->details);
        $physicalBilled = $this->billedQuantities('surat_jalan', $physicalDetails->pluck('id')->all(), $excludeInvoice);

        foreach ($physicalDetails as $detail) {
            $this->pushAvailableItem($items, $detail, 'surat_jalan', $excludeInvoice, $physicalBilled);
        }

        $workOrders = $po->workOrders()
            ->where('status', WorkOrder::STATUS_SELESAI)
            ->with(['details.detailPo'])
            ->get();

        $serviceDetails = $workOrders->flatMap(fn (WorkOrder $workOrder) => $workOrder->details);
        $serviceBilled = $this->billedQuantities('work_order', $serviceDetails->pluck('id')->all(), $excludeInvoice);

        foreach ($serviceDetails as $detail) {
            $this->pushAvailableItem($items, $detail, 'work_order', $excludeInvoice, $serviceBilled);
        }

        return $items->values();
    }

    public function create(Po $po, array $data, string $idpetugas): Invoice
    {
        return DB::transaction(function () use ($po, $data, $idpetugas): Invoice {
            $lockedPo = $this->lockPo($po);
            $this->assertPoCanBeInvoiced($lockedPo);
            $this->assertCustomerCode($lockedPo);

            $resolvedItems = $this->resolveItems($lockedPo, $this->inputItems($data), null);
            $calculation = $this->calculate($resolvedItems, $data);
            $invoiceDate = $this->invoiceDate($data);
            $paymentTerms = $this->paymentTerms($lockedPo, $data);
            $invoiceNumber = DocumentNumberService::generate(
                NomorDokumen::JENIS_INVOICE,
                (string) $lockedPo->customer->kode_singkat,
            );

            $invoice = Invoice::query()->create($this->invoiceAttributes(
                $invoiceNumber,
                $lockedPo,
                $data,
                $idpetugas,
                $invoiceDate,
                $paymentTerms,
                $calculation,
            ));

            $this->replaceDetails($invoice, $resolvedItems);

            return $invoice->load(['po.customer', 'details', 'suratJalans']);
        }, attempts: 3);
    }

    public function update(Invoice $invoice, array $data): Invoice
    {
        return DB::transaction(function () use ($invoice, $data): Invoice {
            $lockedInvoice = $this->lockInvoice($invoice);
            $this->assertInvoiceCanBeEdited($lockedInvoice);

            $lockedPo = $this->lockPo($lockedInvoice->po);
            $this->assertCustomerCode($lockedPo);
            $lockedInvoice->load('details');

            $data = array_merge([
                'date' => $lockedInvoice->date?->toDateString(),
                'location' => $lockedInvoice->location,
                'project' => $lockedInvoice->project,
                'attn' => $lockedInvoice->attn,
                'rev' => $lockedInvoice->rev,
                'diskon_persen' => $lockedInvoice->diskon_persen,
                'discount' => $lockedInvoice->discount,
                'kena_ppn' => $lockedInvoice->kena_ppn,
                'ppn_persen' => $lockedInvoice->ppn_persen,
                'kena_pph' => $lockedInvoice->kena_pph,
                'pph_persen' => $lockedInvoice->pph_persen,
                'tgl_bast' => $lockedInvoice->tgl_bast?->toDateString(),
                'syarat_pembayaran' => $lockedInvoice->syarat_pembayaran,
                'catatan_pembayaran' => $lockedInvoice->catatan_pembayaran,
            ], $data);

            $resolvedItems = $this->resolveItems(
                $lockedPo,
                $this->inputItems($data, $lockedInvoice),
                $lockedInvoice->invno,
            );
            $calculation = $this->calculate($resolvedItems, $data, $lockedInvoice);
            $invoiceDate = $this->invoiceDate($data, $lockedInvoice->date);
            $paymentTerms = $this->paymentTerms($lockedPo, $data, $lockedInvoice->syarat_pembayaran);

            $lockedInvoice->fill($this->invoiceAttributes(
                $lockedInvoice->invno,
                $lockedPo,
                $data,
                $lockedInvoice->idpetugas,
                $invoiceDate,
                $paymentTerms,
                $calculation,
            ));
            $lockedInvoice->save();
            $this->replaceDetails($lockedInvoice, $resolvedItems);

            return $lockedInvoice->load(['po.customer', 'details', 'suratJalans']);
        }, attempts: 3);
    }

    public function markPaid(Invoice $invoice, string $paidDate): Invoice
    {
        return DB::transaction(function () use ($invoice, $paidDate): Invoice {
            $lockedInvoice = $this->lockInvoice($invoice);

            if ($lockedInvoice->isCancelled()) {
                throw ValidationException::withMessages(['tgl_lunas' => 'Invoice yang dibatalkan tidak dapat ditandai lunas.']);
            }

            if ($lockedInvoice->isPaid()) {
                throw ValidationException::withMessages(['tgl_lunas' => 'Invoice ini sudah berstatus lunas.']);
            }

            $date = CarbonImmutable::parse($paidDate)->startOfDay();

            if ($date->isAfter(WaktuBisnis::hariIni())) {
                throw ValidationException::withMessages(['tgl_lunas' => 'Tanggal pelunasan tidak boleh melewati hari ini.']);
            }

            $lockedInvoice->forceFill([
                'status_bayar' => Invoice::STATUS_LUNAS,
                'tgl_lunas' => $date->toDateString(),
            ])->save();

            return $lockedInvoice->fresh(['po.customer', 'details', 'suratJalans']);
        });
    }

    public function reversePayment(Invoice $invoice, string $reason): Invoice
    {
        return DB::transaction(function () use ($invoice, $reason): Invoice {
            $lockedInvoice = $this->lockInvoice($invoice);

            if ($lockedInvoice->isCancelled()) {
                throw ValidationException::withMessages(['alasan' => 'Invoice yang dibatalkan tidak memiliki pembayaran aktif.']);
            }

            if (! $lockedInvoice->isPaid()) {
                throw ValidationException::withMessages(['alasan' => 'Hanya invoice lunas yang dapat dibatalkan pelunasannya.']);
            }

            $note = trim((string) $lockedInvoice->catatan_pembayaran);
            $reversal = 'Pembatalan pelunasan: '.trim($reason);

            $lockedInvoice->forceFill([
                'status_bayar' => Invoice::STATUS_BELUM_LUNAS,
                'tgl_lunas' => null,
                'catatan_pembayaran' => $note === '' ? $reversal : $note."\n{$reversal}",
            ])->save();

            return $lockedInvoice->fresh(['po.customer', 'details', 'suratJalans']);
        });
    }

    public function cancel(Invoice $invoice, string $reason): Invoice
    {
        return DB::transaction(function () use ($invoice, $reason): Invoice {
            $lockedInvoice = $this->lockInvoice($invoice);

            if ($lockedInvoice->isCancelled()) {
                throw ValidationException::withMessages(['alasan' => 'Invoice ini sudah dibatalkan.']);
            }

            if ($lockedInvoice->isPaid()) {
                throw ValidationException::withMessages(['alasan' => 'Invoice lunas tidak dapat dibatalkan. Batalkan pelunasannya terlebih dahulu.']);
            }

            $lockedInvoice->forceFill([
                'dibatalkan_at' => now(),
                'alasan_batal' => trim($reason),
            ])->save();

            return $lockedInvoice->fresh(['po.customer', 'details', 'suratJalans']);
        });
    }

    public function updatePaymentNote(Invoice $invoice, ?string $note): Invoice
    {
        return DB::transaction(function () use ($invoice, $note): Invoice {
            $lockedInvoice = $this->lockInvoice($invoice);

            if ($lockedInvoice->isCancelled()) {
                throw ValidationException::withMessages(['catatan_pembayaran' => 'Catatan invoice yang dibatalkan tidak dapat diubah.']);
            }

            $lockedInvoice->forceFill([
                'catatan_pembayaran' => filled($note) ? trim((string) $note) : null,
            ])->save();

            return $lockedInvoice->fresh(['po.customer', 'details', 'suratJalans']);
        });
    }

    private function pushAvailableItem(Collection $items, object $detail, string $sourceType, ?string $excludeInvoice, ?Collection $billedQuantities = null): void
    {
        $detailPo = $detail->detailPo;

        if ($detailPo === null) {
            return;
        }

        $usedQuantity = $billedQuantities?->get((int) $detail->getKey())
            ?? $this->billedQuantity($sourceType, (int) $detail->getKey(), $excludeInvoice);
        $availableQuantity = max(0, (int) $detail->qty - $usedQuantity);

        if ($availableQuantity === 0) {
            return;
        }

        $parent = $sourceType === 'surat_jalan' ? $detail->suratJalan : $detail->workOrder;
        $sourceNumber = $sourceType === 'surat_jalan' ? $parent?->nosuratjalan : $parent?->nomor_wo;
        $sourceDate = $sourceType === 'surat_jalan' ? $parent?->tgl : $parent?->tanggal_selesai;

        $items->push([
            'source_type' => $sourceType,
            'source_id' => (int) $detail->getKey(),
            'source_number' => $sourceNumber,
            'source_date' => $sourceDate,
            'nama_barang' => $detail->nama_barang ?: $detailPo->nama_barang,
            'unit' => $detail->unit ?: $detailPo->unit,
            'qty_source' => (int) $detail->qty,
            'qty_available' => $availableQuantity,
            'harga_satuan' => $this->integer($detailPo->harga_satuan),
            'detail_po_id' => (int) $detailPo->getKey(),
        ]);
    }

    /**
     * @param  array<int, mixed>  $rawItems
     * @return array<int, array<string, mixed>>
     */
    private function resolveItems(Po $po, array $rawItems, ?string $excludeInvoice): array
    {
        if ($rawItems === []) {
            throw ValidationException::withMessages(['items' => 'Pilih minimal satu item untuk ditagihkan.']);
        }

        $normalizedItems = [];
        $seen = [];

        foreach ($rawItems as $index => $rawItem) {
            if (! is_array($rawItem)) {
                continue;
            }

            $sourceType = (string) ($rawItem['source_type'] ?? '');
            $sourceId = (int) ($rawItem['source_id'] ?? 0);
            $qty = (int) ($rawItem['qty'] ?? 0);

            if ($qty === 0) {
                continue;
            }

            if (! in_array($sourceType, ['surat_jalan', 'work_order'], true) || $sourceId < 1) {
                throw ValidationException::withMessages(["items.{$index}.source_id" => 'Sumber item invoice tidak valid.']);
            }

            $key = "{$sourceType}:{$sourceId}";

            if (isset($seen[$key])) {
                throw ValidationException::withMessages(["items.{$index}.source_id" => 'Satu item hanya boleh dipilih satu kali.']);
            }

            $seen[$key] = true;
            $normalizedItems[] = [
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'qty' => $qty,
                'index' => $index,
            ];
        }

        if ($normalizedItems === []) {
            throw ValidationException::withMessages(['items' => 'Isi jumlah tagihan pada minimal satu item.']);
        }

        $physicalIds = collect($normalizedItems)->where('source_type', 'surat_jalan')->pluck('source_id')->sort()->values();
        $serviceIds = collect($normalizedItems)->where('source_type', 'work_order')->pluck('source_id')->sort()->values();

        $physicalDetails = $physicalIds->isEmpty()
            ? collect()
            : DetailSuratJalan::query()
                ->with(['suratJalan', 'detailPo'])
                ->whereIn('id', $physicalIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

        $serviceDetails = $serviceIds->isEmpty()
            ? collect()
            : DetailWorkOrder::query()
                ->with(['workOrder', 'detailPo'])
                ->whereIn('id', $serviceIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

        $resolvedItems = [];

        foreach ($normalizedItems as $item) {
            $detail = $item['source_type'] === 'surat_jalan'
                ? $physicalDetails->get($item['source_id'])
                : $serviceDetails->get($item['source_id']);

            if ($detail === null || $detail->detailPo === null) {
                throw ValidationException::withMessages(["items.{$item['index']}.source_id" => 'Item sumber tidak ditemukan.']);
            }

            $parent = $item['source_type'] === 'surat_jalan' ? $detail->suratJalan : $detail->workOrder;
            $isEligible = $item['source_type'] === 'surat_jalan'
                ? $parent?->pono === $po->pono && $parent->isActive()
                : $parent?->pono === $po->pono && $parent->status === WorkOrder::STATUS_SELESAI;

            if (! $isEligible || $detail->detailPo->pono !== $po->pono) {
                throw ValidationException::withMessages(["items.{$item['index']}.source_id" => 'Item belum memenuhi syarat penagihan untuk PO ini.']);
            }

            $alreadyBilled = $this->billedQuantity($item['source_type'], $item['source_id'], $excludeInvoice);
            $availableQuantity = max(0, (int) $detail->qty - $alreadyBilled);

            if ($item['qty'] > $availableQuantity) {
                throw ValidationException::withMessages([
                    "items.{$item['index']}.qty" => "Jumlah tersedia untuk {$detail->nama_barang} hanya {$availableQuantity}.",
                ]);
            }

            $unitPrice = $this->integer($detail->detailPo->harga_satuan);
            $resolvedItems[] = [
                'source_type' => $item['source_type'],
                'source_id' => $item['source_id'],
                'detail_po_id' => (int) $detail->detailPo->getKey(),
                'detail_surat_jalan_id' => $item['source_type'] === 'surat_jalan' ? $item['source_id'] : null,
                'detail_work_order_id' => $item['source_type'] === 'work_order' ? $item['source_id'] : null,
                'source_number' => $item['source_type'] === 'surat_jalan' ? $parent?->nosuratjalan : $parent?->nomor_wo,
                'nama_barang' => $detail->nama_barang ?: $detail->detailPo->nama_barang,
                'unit' => $detail->unit ?: $detail->detailPo->unit,
                'qty' => $item['qty'],
                'harga_satuan' => $unitPrice,
                'jumlah' => $item['qty'] * $unitPrice,
            ];
        }

        return $resolvedItems;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, int|float|null>
     */
    private function calculate(array $items, array $data, ?Invoice $invoice = null): array
    {
        $input = [
            'subtotal' => array_sum(array_map(fn (array $item): int => (int) $item['jumlah'], $items)),
            // Item jasa berasal dari Work Order, item barang dari Surat Jalan.
            'subtotal_jasa' => $this->subtotalJasa($items),
            'diskon_persen' => array_key_exists('diskon_persen', $data) ? $data['diskon_persen'] : $invoice?->diskon_persen,
            'discount' => array_key_exists('discount', $data) ? $data['discount'] : $invoice?->discount,
            'kena_ppn' => array_key_exists('kena_ppn', $data) ? $data['kena_ppn'] : $invoice?->kena_ppn,
            'ppn_persen' => array_key_exists('ppn_persen', $data) ? $data['ppn_persen'] : $invoice?->ppn_persen,
            'kena_pph' => array_key_exists('kena_pph', $data) ? $data['kena_pph'] : $invoice?->kena_pph,
            'pph_persen' => array_key_exists('pph_persen', $data) ? $data['pph_persen'] : $invoice?->pph_persen,
        ];

        return InvoiceCalculator::calculate($input);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function subtotalJasa(array $items): int
    {
        return (int) collect($items)->where('source_type', 'work_order')->sum('jumlah');
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, int|float|null>  $calculation
     * @return array<string, mixed>
     */
    private function invoiceAttributes(
        string $invoiceNumber,
        Po $po,
        array $data,
        string $idpetugas,
        CarbonImmutable $invoiceDate,
        string $paymentTerms,
        array $calculation,
    ): array {
        return [
            'invno' => $invoiceNumber,
            'idpetugas' => $idpetugas,
            'date' => $invoiceDate->toDateString(),
            'jatuh_tempo' => $this->dueDate($invoiceDate, $paymentTerms)?->toDateString(),
            'location' => $data['location'] ?? $po->project_location,
            'project' => $data['project'] ?? $po->project_name,
            'attn' => $data['attn'] ?? $po->customer?->pic,
            'rev' => $data['rev'] ?? 'Rev- 00',
            'subtotal' => $calculation['subtotal'],
            'discount' => $calculation['discount'],
            'diskon_persen' => $calculation['diskon_persen'],
            'kena_ppn' => (bool) ($data['kena_ppn'] ?? false),
            'ppn_persen' => $data['ppn_persen'] ?? 0,
            'ppn' => $calculation['ppn'],
            'kena_pph' => $calculation['pph'] > 0,
            'pph_persen' => $data['pph_persen'] ?? 0,
            'pph' => $calculation['pph'],
            'pono' => $po->pono,
            'total' => $calculation['total'],
            'status_bayar' => Invoice::STATUS_BELUM_LUNAS,
            'tgl_lunas' => null,
            'tgl_bast' => $data['tgl_bast'] ?? null,
            'syarat_pembayaran' => $paymentTerms,
            'catatan_pembayaran' => $data['catatan_pembayaran'] ?? null,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function replaceDetails(Invoice $invoice, array $items): void
    {
        $invoice->details()->delete();

        foreach ($items as $item) {
            $invoice->details()->create([
                'detail_po_id' => $item['detail_po_id'],
                'detail_surat_jalan_id' => $item['detail_surat_jalan_id'],
                'detail_work_order_id' => $item['detail_work_order_id'],
                'nama_barang' => $item['nama_barang'],
                'unit' => $item['unit'],
                'qty' => $item['qty'],
                'harga_satuan' => $item['harga_satuan'],
                'jumlah' => $item['jumlah'],
            ]);
        }

        $suratJalanNumbers = collect($items)
            ->where('source_type', 'surat_jalan')
            ->pluck('source_number')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $invoice->suratJalans()->sync($suratJalanNumbers);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, mixed>
     */
    private function inputItems(array $data, ?Invoice $invoice = null): array
    {
        if (array_key_exists('items', $data)) {
            return is_array($data['items']) ? $data['items'] : [];
        }

        return $invoice?->details
            ?->map(fn (DetailInvoice $detail): array => [
                'source_type' => $detail->source_type,
                'source_id' => $detail->source_id,
                'qty' => $detail->qty,
            ])
            ->all() ?? [];
    }

    private function billedQuantity(string $sourceType, int $sourceId, ?string $excludeInvoice): int
    {
        $column = $sourceType === 'surat_jalan'
            ? 'detail_surat_jalan_id'
            : 'detail_work_order_id';

        return (int) DetailInvoice::query()
            ->where($column, $sourceId)
            ->whereHas('invoice', function ($query) use ($excludeInvoice): void {
                $query->whereNull('dibatalkan_at')
                    ->when($excludeInvoice !== null, fn ($query) => $query->where('invno', '!=', $excludeInvoice));
            })
            ->sum('qty');
    }

    /**
     * @param  array<int, int>  $sourceIds
     * @return Collection<int, int>
     */
    private function billedQuantities(string $sourceType, array $sourceIds, ?string $excludeInvoice): Collection
    {
        if ($sourceIds === []) {
            return collect();
        }

        $column = $sourceType === 'surat_jalan'
            ? 'detail_surat_jalan_id'
            : 'detail_work_order_id';

        return DetailInvoice::query()
            ->whereIn($column, $sourceIds)
            ->whereHas('invoice', function ($query) use ($excludeInvoice): void {
                $query->whereNull('dibatalkan_at')
                    ->when($excludeInvoice !== null, fn ($query) => $query->where('invno', '!=', $excludeInvoice));
            })
            ->selectRaw("{$column}, SUM(qty) as total_qty")
            ->groupBy($column)
            ->pluck('total_qty', $column)
            ->map(fn (mixed $quantity): int => (int) $quantity);
    }

    private function lockPo(Po $po): Po
    {
        return Po::query()
            ->with('customer')
            ->where('pono', $po->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function lockInvoice(Invoice $invoice): Invoice
    {
        return Invoice::query()
            ->where('invno', $invoice->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function assertPoCanBeInvoiced(Po $po): void
    {
        if (in_array($po->status, [Po::STATUS_DRAFT, Po::STATUS_BATAL], true)) {
            throw ValidationException::withMessages(['pono' => 'PO harus berstatus Diproses atau Selesai sebelum ditagihkan.']);
        }
    }

    private function assertCustomerCode(Po $po): void
    {
        if (! is_string($po->customer?->kode_singkat) || ! preg_match('/^[A-Z0-9]{2,10}$/', $po->customer->kode_singkat)) {
            throw ValidationException::withMessages(['kode_singkat' => 'Customer belum memiliki kode singkat 2 sampai 10 huruf besar atau angka.']);
        }
    }

    private function assertInvoiceCanBeEdited(Invoice $invoice): void
    {
        if ($invoice->isCancelled()) {
            throw ValidationException::withMessages(['invoice' => 'Invoice yang dibatalkan tidak dapat diubah.']);
        }

        if ($invoice->isPaid()) {
            throw ValidationException::withMessages(['invoice' => 'Invoice lunas tidak dapat diubah.']);
        }
    }

    private function invoiceDate(array $data, mixed $fallback = null): CarbonImmutable
    {
        return CarbonImmutable::parse($data['date'] ?? $fallback ?? WaktuBisnis::hariIni())->startOfDay();
    }

    private function paymentTerms(Po $po, array $data, ?string $fallback = null): string
    {
        $value = $data['syarat_pembayaran'] ?? $fallback ?? $po->term_of_payment;

        return trim((string) $value);
    }

    private function dueDate(CarbonImmutable $date, string $paymentTerms): ?CarbonImmutable
    {
        if (preg_match('/(\d{1,3})/', $paymentTerms, $matches) === 1) {
            return $date->addDays((int) $matches[1]);
        }

        if (preg_match('/\b(cod|tunai)\b/i', $paymentTerms) === 1) {
            return $date;
        }

        return null;
    }

    private function integer(mixed $value): int
    {
        return max(0, (int) round((float) $value));
    }
}
