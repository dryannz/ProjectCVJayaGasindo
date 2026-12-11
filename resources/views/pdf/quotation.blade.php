@extends('pdf.layout')

@section('document')
    @php
        $rows = $quotation->details->map(static function ($detail) use ($format): array {
            $hasPrice = (float) $detail->harga_satuan > 0;

            return [
                'description' => $detail->nama_barang,
                'detail' => $detail->ukuran,
                'qty' => $detail->qty,
                'unit' => $detail->unit,
                'unit_price' => $hasPrice ? $format::money($detail->harga_satuan, false) : null,
                'amount' => $hasPrice ? $format::money($detail->jumlah, false) : null,
            ];
        })->all();
        $totals = [['SUB TOTAL', $format::money($quotation->subtotal, false)]];
        if ((float) $quotation->diskon > 0) {
            $totals[] = ['Discount', $format::money($quotation->diskon, false)];
        }
        if ((float) $quotation->ppn > 0) {
            $totals[] = ['PPN', $format::money($quotation->ppn, false)];
        }
        $totals[] = ['TOTAL', $format::money($quotation->total, false)];
    @endphp

    @include('pdf.components.kepada', ['rincian' => [
        'Date' => $format::date($quotation->tanggal),
        'Quo. No' => $quotation->nomor_quotation,
        'Berlaku' => $format::date($quotation->berlaku_sampai),
        'Rev.' => 'Rev- 00',
    ]])

    <div class="judul">PENAWARAN HARGA</div>

    @include('pdf.components.items-table', ['rows' => $rows, 'totals' => $totals])

    <div class="terbilang-kotak">TERBILANG {{ $format::terbilang($quotation->total) }}</div>

    @include('pdf.components.syarat-bayar', ['judul' => 'Syarat dan ketentuan', 'baris' => $terms, 'denganRekening' => true])

    @if ($quotation->catatan)
        <div class="syarat">
            <div class="syarat-judul">Catatan :</div>
            <div class="notes">{{ $quotation->catatan }}</div>
        </div>
    @endif

    @include('pdf.components.signature', ['tanggal' => $quotation->tanggal])
@endsection
