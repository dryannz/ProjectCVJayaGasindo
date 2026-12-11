@extends('pdf.layout')

@section('document')
    @php
        $rows = $po->details->map(static fn ($detail): array => [
            'description' => $detail->nama_barang,
            'detail' => null,
            'qty' => $detail->qty,
            'unit' => $detail->unit,
            'unit_price' => $format::money($detail->harga_satuan, false),
            'amount' => $format::money($detail->amount, false),
        ])->all();
        $totals = [['SUB TOTAL', $format::money($po->subtotal, false)]];
        if ((float) $po->diskon > 0) {
            $totals[] = ['Discount', $format::money($po->diskon, false)];
        }
        if ((float) $po->ppn > 0) {
            $totals[] = ['PPN', $format::money($po->ppn, false)];
        }
        $totals[] = ['TOTAL', $format::money($po->total, false)];
    @endphp

    @include('pdf.components.kepada', ['rincian' => [
        'Date' => $format::date($po->tgl_order),
        'PO. No' => $po->pono,
        'PO Customer' => $format::value($po->no_po_customer),
        'Project' => $format::value($po->project_name),
        'Location' => $format::value($po->project_location),
        'Jadwal' => $format::date($po->schedule_delivery),
        'Rev.' => 'Rev- 00',
    ], 'tebal' => ['PO. No']])

    <div class="judul">PURCHASE ORDER</div>

    @include('pdf.components.items-table', ['rows' => $rows, 'totals' => $totals])

    @include('pdf.components.syarat-bayar', ['judul' => 'Term of payment', 'baris' => $format::lines($po->term_of_payment)])

    @if ($po->catatan)
        <div class="syarat">
            <div class="syarat-judul">Catatan :</div>
            <div class="notes">{{ $po->catatan }}</div>
        </div>
    @endif

    @include('pdf.components.signature', ['tanggal' => $po->tgl_order])
@endsection
