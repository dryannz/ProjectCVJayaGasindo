@extends('pdf.layout')

@section('document')
    @php
        $rows = $quotation->details->map(static function ($detail) use ($format): array {
            $hasPrice = (float) $detail->harga_satuan > 0;

            return [
                'description' => $detail->nama_barang,
                'detail' => collect([$detail->ukuran, $detail->tipe])->filter()->implode(' / '),
                'qty' => $detail->qty,
                'unit' => $detail->unit,
                'unit_price' => $hasPrice ? $format::money($detail->harga_satuan, false) : 'Harga sesuai penawaran',
                'amount' => $hasPrice ? $format::money($detail->jumlah, false) : 'Harga sesuai penawaran',
            ];
        })->all();
        $summary = [
            ['label' => 'SUB TOTAL', 'value' => $format::money($quotation->subtotal)],
            ['label' => 'DISCOUNT', 'value' => '-'.$format::money($quotation->diskon), 'hidden' => (float) $quotation->diskon <= 0],
            ['label' => 'PPN', 'value' => $format::money($quotation->ppn), 'hidden' => (float) $quotation->ppn <= 0],
            ['label' => 'TOTAL', 'value' => $format::money($quotation->total), 'total' => true],
        ];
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
                    <tr><td class="meta-label">Tanggal</td><td>{{ $format::date($quotation->tanggal) }}</td></tr>
                    <tr><td class="meta-label">Quo. No</td><td>{{ $quotation->nomor_quotation }}</td></tr>
                    <tr><td class="meta-label">Berlaku</td><td>{{ $format::date($quotation->berlaku_sampai) }}</td></tr>
                    <tr><td class="meta-label">Rev</td><td>Rev- 00</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="title-bar">PENAWARAN HARGA</div>

    @include('pdf.components.items-table', ['rows' => $rows, 'withPrices' => true])

    @include('pdf.components.summary', ['lines' => $summary])

    <div class="terbilang">TERBILANG {{ $format::terbilang($quotation->total) }}</div>

    <div class="section-title">Syarat dan ketentuan :</div>
    @if ($terms !== [])
        <ol class="terms">
            @foreach ($terms as $term)
                <li>{{ $term }}</li>
            @endforeach
        </ol>
    @else
        <div class="muted">-</div>
    @endif

    @if ($quotation->catatan)
        <div class="section-title">Catatan :</div>
        <div class="notes">{{ $quotation->catatan }}</div>
    @endif

    @if ($company['bank']['name'] || $company['bank']['number'] || $company['bank']['holder'])
        <div class="section-title">Rekening pembayaran :</div>
        <div>
            {{ $company['bank']['name'] ?: '-' }}
            @if ($company['bank']['number']) No. {{ $company['bank']['number'] }} @endif
            @if ($company['bank']['holder']) a.n. {{ $company['bank']['holder'] }} @endif
        </div>
    @endif

    @include('pdf.components.signature', ['twoColumn' => false])
@endsection
