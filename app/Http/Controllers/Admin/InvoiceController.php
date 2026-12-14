<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelInvoiceRequest;
use App\Http\Requests\MarkInvoicePaidRequest;
use App\Http\Requests\ReverseInvoicePaymentRequest;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoicePaymentNoteRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Models\Invoice;
use App\Models\Petugas;
use App\Models\Po;
use App\Support\InvoiceService;
use App\Support\WaktuBisnis;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $status = (string) $request->input('status', '');

        $invoices = Invoice::query()
            ->with(['po.customer'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('invno', 'like', "%{$search}%")
                        ->orWhere('pono', 'like', "%{$search}%")
                        ->orWhereHas('po.customer', fn (Builder $customer) => $customer->where('nama_pt', 'like', "%{$search}%"));
                });
            })
            ->when($status === 'dibatalkan', fn (Builder $query) => $query->whereNotNull('dibatalkan_at'))
            ->when($status === 'jatuh_tempo', fn (Builder $query) => $query
                ->whereNull('dibatalkan_at')
                ->where('status_bayar', Invoice::STATUS_BELUM_LUNAS)
                ->whereDate('jatuh_tempo', '<', WaktuBisnis::hariIni()))
            ->when(in_array($status, [Invoice::STATUS_BELUM_LUNAS, Invoice::STATUS_LUNAS], true), fn (Builder $query) => $query
                ->whereNull('dibatalkan_at')
                ->where('status_bayar', $status))
            ->latest('date')
            ->latest('created_at')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->fragment('daftar');

        $statusCounts = Invoice::query()
            ->selectRaw('status_bayar, count(*) as total')
            ->whereNull('dibatalkan_at')
            ->groupBy('status_bayar')
            ->pluck('total', 'status_bayar');

        return view('admin.invoice.index', [
            'invoices' => $invoices,
            'statusCounts' => $statusCounts,
            'cancelledCount' => Invoice::query()->whereNotNull('dibatalkan_at')->count(),
            'overdueCount' => Invoice::query()
                ->whereNull('dibatalkan_at')
                ->where('status_bayar', Invoice::STATUS_BELUM_LUNAS)
                ->whereDate('jatuh_tempo', '<', WaktuBisnis::hariIni())
                ->count(),
        ]);
    }

    public function create(Po $po, InvoiceService $invoiceService): View
    {
        abort_unless(in_array($po->status, [Po::STATUS_DIPROSES, Po::STATUS_SELESAI], true), 404);

        $po->load(['customer', 'details']);

        return view('admin.invoice.create', [
            'po' => $po,
            'availableItems' => $invoiceService->availableItems($po),
        ]);
    }

    public function store(StoreInvoiceRequest $request, Po $po, InvoiceService $invoiceService): RedirectResponse
    {
        /** @var Petugas $petugas */
        $petugas = Auth::user();
        $invoice = $invoiceService->create($po, $request->validated(), $petugas->idpetugas);

        return to_route('admin.invoice.show', $invoice)
            ->with('success', "Invoice {$invoice->invno} berhasil dibuat.");
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load([
            'po.customer',
            'petugas',
            'details.detailPo',
            'details.detailSuratJalan.suratJalan',
            'details.detailWorkOrder.workOrder',
            'suratJalans',
        ]);

        return view('admin.invoice.show', [
            'invoice' => $invoice,
        ]);
    }

    public function edit(Invoice $invoice, InvoiceService $invoiceService): View
    {
        abort_unless($invoice->canEdit(), 404);
        $invoice->load(['po.customer', 'details']);

        return view('admin.invoice.edit', [
            'invoice' => $invoice,
            'po' => $invoice->po,
            'availableItems' => $invoiceService->availableItems($invoice->po, $invoice->invno),
        ]);
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice, InvoiceService $invoiceService): RedirectResponse
    {
        $invoice = $invoiceService->update($invoice, $request->validated());

        return to_route('admin.invoice.show', $invoice)
            ->with('success', "Invoice {$invoice->invno} berhasil diperbarui.");
    }

    public function markPaid(MarkInvoicePaidRequest $request, Invoice $invoice, InvoiceService $invoiceService): RedirectResponse
    {
        $invoice = $invoiceService->markPaid($invoice, $request->validated('tgl_lunas'));

        return to_route('admin.invoice.show', $invoice)
            ->with('success', "Invoice {$invoice->invno} ditandai lunas.");
    }

    public function reversePayment(ReverseInvoicePaymentRequest $request, Invoice $invoice, InvoiceService $invoiceService): RedirectResponse
    {
        $invoice = $invoiceService->reversePayment($invoice, $request->validated('alasan'));

        return to_route('admin.invoice.show', $invoice)
            ->with('success', "Pelunasan invoice {$invoice->invno} dibatalkan.");
    }

    public function cancel(CancelInvoiceRequest $request, Invoice $invoice, InvoiceService $invoiceService): RedirectResponse
    {
        $invoice = $invoiceService->cancel($invoice, $request->validated('alasan'));

        return to_route('admin.invoice.show', $invoice)
            ->with('success', "Invoice {$invoice->invno} dibatalkan.");
    }

    public function updatePaymentNote(UpdateInvoicePaymentNoteRequest $request, Invoice $invoice, InvoiceService $invoiceService): RedirectResponse
    {
        $invoice = $invoiceService->updatePaymentNote($invoice, $request->validated('catatan_pembayaran'));

        return to_route('admin.invoice.show', $invoice)
            ->with('success', 'Catatan pembayaran berhasil diperbarui.');
    }
}
