@extends('pdf.layout')

@section('document')
    @php
        $persen = static fn ($nilai): string => rtrim(rtrim(number_format((float) $nilai, 2, ',', '.'), '0'), ',');
        $rows = $invoice->details->map(static fn ($detail): array => [
            'description' => $detail->nama_barang,
            'detail' => null,
            'qty' => $detail->qty,
            'unit' => $detail->unit,
            'unit_price' => $format::money($detail->harga_satuan, false),
            'amount' => $format::money($detail->jumlah, false),
        ])->all();
        $totals = [['SUB TOTAL', $format::money($invoice->subtotal, false)]];
        if ((float) $invoice->discount > 0) {
            $totals[] = ['Discount', $format::money($invoice->discount, false)];
        }
        if ($invoice->kena_ppn && (float) $invoice->ppn > 0) {
            $totals[] = ['PPN '.$persen($invoice->ppn_persen).'%', $format::money($invoice->ppn, false)];
        }
        if ($invoice->kena_pph && (float) $invoice->pph > 0) {
            $totals[] = ['PPH', $format::money($invoice->pph, false)];
        }
        $totals[] = ['TOTAL', $format::money($invoice->total, false)];
        $rincian = ['Date' => $format::date($invoice->date)]
            + ($invoice->jatuh_tempo ? ['Jatuh Tempo' => $format::date($invoice->jatuh_tempo)] : [])
            + [
                'Inv. No' => $invoice->invno,
                'PO. No' => $invoice->pono ?: '-',
                'Project' => $format::value($invoice->project),
                'Location' => $format::value($invoice->location),
                'Rev.' => $format::value($invoice->rev, 'Rev- 00'),
            ];
    @endphp

    @include('pdf.components.kepada', ['rincian' => $rincian, 'tebal' => ['PO. No'], 'attnTebal' => true])

    <div class="judul">INVOICE PO NO: {{ $invoice->pono ?: '-' }}</div>

    @include('pdf.components.items-table', ['rows' => $rows, 'totals' => $totals])

    <div class="terbilang-kotak">TERBILANG {{ $format::terbilang($invoice->total) }}</div>

    @include('pdf.components.syarat-bayar', ['judul' => 'Term of payment', 'baris' => $terms, 'denganRekening' => true])

    @include('pdf.components.signature', ['tanggal' => $invoice->date])
@endsection
