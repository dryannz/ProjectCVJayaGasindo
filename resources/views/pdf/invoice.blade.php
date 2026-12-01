@extends('pdf.layout')

@section('document')
    @php
        $rows = $invoice->details->map(static fn ($detail): array => [
            'description' => $detail->nama_barang,
            'detail' => null,
            'qty' => $detail->qty,
            'unit' => $detail->unit,
            'unit_price' => $format::money($detail->harga_satuan, false),
            'amount' => $format::money($detail->jumlah, false),
        ])->all();
        $discountLabel = $invoice->diskon_persen !== null && (float) $invoice->diskon_persen > 0
            ? 'DISCOUNT '.$invoice->diskon_persen.'%'
            : 'DISCOUNT';
        $summary = [
            ['label' => 'SUB TOTAL', 'value' => $format::money($invoice->subtotal)],
            ['label' => $discountLabel, 'value' => '-'.$format::money($invoice->discount), 'hidden' => (float) $invoice->discount <= 0],
            ['label' => 'PPN '.$invoice->ppn_persen.'%', 'value' => $format::money($invoice->ppn), 'hidden' => ! $invoice->kena_ppn || (float) $invoice->ppn <= 0],
            ['label' => 'PPH '.$invoice->pph_persen.'%', 'value' => '-'.$format::money($invoice->pph), 'hidden' => ! $invoice->kena_pph || (float) $invoice->pph <= 0],
            ['label' => 'TOTAL', 'value' => $format::money($invoice->total), 'total' => true],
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
                    <tr><td class="meta-label">Tanggal</td><td>{{ $format::date($invoice->date) }}</td></tr>
                    <tr><td class="meta-label">Invoice No</td><td>{{ $invoice->invno }}</td></tr>
                    <tr><td class="meta-label">PO No</td><td>{{ $invoice->pono ?: '-' }}</td></tr>
                    <tr><td class="meta-label">Project</td><td>{{ $format::value($invoice->project) }}</td></tr>
                    <tr><td class="meta-label">Location</td><td>{{ $format::value($invoice->location) }}</td></tr>
                    <tr><td class="meta-label">Rev</td><td>{{ $format::value($invoice->rev, 'Rev- 00') }}</td></tr>
                    <tr><td class="meta-label">Jatuh tempo</td><td>{{ $format::date($invoice->jatuh_tempo) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="title-bar">INVOICE PO NO: {{ $invoice->pono ?: '-' }}</div>

    @include('pdf.components.items-table', ['rows' => $rows, 'withPrices' => true])

    @include('pdf.components.summary', ['lines' => $summary])

    <div class="terbilang">TERBILANG {{ $format::terbilang($invoice->total) }}</div>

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

    @if ($company['bank']['name'] || $company['bank']['number'] || $company['bank']['holder'])
        <div class="section-title">Pembayaran melalui rekening :</div>
        <div>
            {{ $company['bank']['name'] ?: '-' }}
            @if ($company['bank']['number']) No. {{ $company['bank']['number'] }} @endif
            @if ($company['bank']['holder']) a.n. {{ $company['bank']['holder'] }} @endif
        </div>
    @endif

    @include('pdf.components.signature', ['twoColumn' => false])
@endsection
