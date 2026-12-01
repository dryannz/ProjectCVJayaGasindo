<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Petugas;
use App\Models\Po;
use App\Models\Quotation;
use App\Models\SuratJalan;
use App\Models\WorkOrder;
use App\Services\Pdf\PdfDocument;
use App\Services\Pdf\PdfDocumentFactory;
use App\Services\Pdf\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

final class PdfController extends Controller
{
    public function quotation(Request $request, Quotation $quotation, PdfDocumentFactory $documents, PdfRenderer $renderer): Response
    {
        return $this->respond($request, $renderer, $documents->quotation($quotation));
    }

    public function purchaseOrder(Request $request, Po $po, PdfDocumentFactory $documents, PdfRenderer $renderer): Response
    {
        return $this->respond($request, $renderer, $documents->purchaseOrder($po));
    }

    public function workOrder(Request $request, WorkOrder $workOrder, PdfDocumentFactory $documents, PdfRenderer $renderer): Response
    {
        return $this->respond($request, $renderer, $documents->workOrder($workOrder));
    }

    public function technicianWorkOrder(Request $request, WorkOrder $workOrder, PdfDocumentFactory $documents, PdfRenderer $renderer): Response
    {
        /** @var Petugas $petugas */
        $petugas = Auth::user();
        abort_unless($workOrder->idpetugas === $petugas->idpetugas, 404);

        return $this->respond($request, $renderer, $documents->workOrder($workOrder));
    }

    public function deliveryNote(Request $request, SuratJalan $suratJalan, PdfDocumentFactory $documents, PdfRenderer $renderer): Response
    {
        return $this->respond($request, $renderer, $documents->deliveryNote($suratJalan));
    }

    public function invoice(Request $request, Invoice $invoice, PdfDocumentFactory $documents, PdfRenderer $renderer): Response
    {
        return $this->respond($request, $renderer, $documents->invoice($invoice));
    }

    private function respond(Request $request, PdfRenderer $renderer, PdfDocument $document): Response
    {
        return $request->boolean('tampil')
            ? $renderer->stream($document)
            : $renderer->download($document);
    }
}
