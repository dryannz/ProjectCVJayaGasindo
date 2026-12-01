@extends('pdf.layout')

@section('document')
    @php
        $rows = $po->details->map(static function ($detail) use ($format): array {
            return [
                'description' => $detail->nama_barang,
                'detail' => $detail->barangJasa?->tipe ? ucfirst($detail->barangJasa->tipe) : null,
                'qty' => $detail->qty,
                'unit' => $detail->unit,
                'unit_price' => $format::money($detail->harga_satuan, false),
                'amount' => $format::money($detail->amount, false),
            ];
        })->all();
        $summary = [
            ['label' => 'SUB TOTAL', 'value' => $format::money($po->subtotal)],
            ['label' => 'DISCOUNT', 'value' => '-'.$format::money($po->diskon), 'hidden' => (float) $po->diskon <= 0],
            ['label' => 'PPN', 'value' => $format::money($po->ppn), 'hidden' => (float) $po->ppn <= 0],
            ['label' => 'TOTAL', 'value' => $format::money($po->total), 'total' => true],
        ];
        $terms = $format::lines($po->term_of_payment);
    @endphp

    <table class="identity">
        <tr>
            <td class="identity-left">
                <div class="identity-label">Kepada Yth :</div>
                <div class="identity-name">{{ $recipient['name'] }}</div>
                <div>{{ $recipient['address'] }}</div>
                <div><span class="identity-label">Attn :</span> {{ $recipient['attn'] }}</div>
            </td>
            <td class="identity-right">
                <table class="meta">
                    <tr><td class="meta-label">Tanggal</td><td>{{ $format::date($po->tgl_order) }}</td></tr>
                    <tr><td class="meta-label">PO No</td><td>{{ $po->pono }}</td></tr>
                    <tr><td class="meta-label">No PO customer</td><td>{{ $format::value($po->no_po_customer) }}</td></tr>
                    <tr><td class="meta-label">Project</td><td>{{ $format::value($po->project_name) }}</td></tr>
                    <tr><td class="meta-label">Location</td><td>{{ $format::value($po->project_location) }}</td></tr>
                    <tr><td class="meta-label">Jadwal</td><td>{{ $format::date($po->schedule_delivery) }}</td></tr>
                    <tr><td class="meta-label">Rev</td><td>Rev- 00</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="title-bar">PURCHASE ORDER</div>

    @include('pdf.components.items-table', ['rows' => $rows, 'withPrices' => true])

    @include('pdf.components.summary', ['lines' => $summary])

    <div class="section-title">Term of payment :</div>
    @if ($terms !== [])
        <ol class="terms">
            @foreach ($terms as $term)
                <li>{{ $term }}</li>
            @endforeach
        </ol>
    @else
        <div class="muted">-</div>
    @endif

    @if ($po->catatan)
        <div class="section-title">Catatan :</div>
        <div class="notes">{{ $po->catatan }}</div>
    @endif

    @include('pdf.components.signature', ['twoColumn' => false])
@endsection
