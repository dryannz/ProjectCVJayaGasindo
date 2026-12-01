@extends('pdf.layout')

@section('document')
    @php
        $rows = $suratJalan->details->map(static fn ($detail): array => [
            'description' => $detail->nama_barang,
            'detail' => null,
            'qty' => $detail->qty,
            'unit' => $detail->unit ?: $detail->detailPo?->unit,
        ])->all();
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
                    <tr><td class="meta-label">Tanggal</td><td>{{ $format::date($suratJalan->tgl) }}</td></tr>
                    <tr><td class="meta-label">SJ No</td><td>{{ $suratJalan->nosuratjalan }}</td></tr>
                    <tr><td class="meta-label">PO No</td><td>{{ $suratJalan->pono ?: '-' }}</td></tr>
                    <tr><td class="meta-label">Rev</td><td>{{ $format::value($suratJalan->rev, 'Rev - 00') }}</td></tr>
                    <tr><td class="meta-label">Mobil</td><td>{{ $format::value($suratJalan->mobil) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="title-bar">SURAT JALAN</div>
    <div class="subtitle">Jenis dokumen: {{ $suratJalan->label_jenis }}</div>

    @include('pdf.components.items-table', ['rows' => $rows, 'withPrices' => false])

    @if ($suratJalan->catatan || $suratJalan->alasan_batal)
        <div class="section-title">Catatan :</div>
        <div class="notes">{{ $suratJalan->catatan ?: $suratJalan->alasan_batal }}</div>
    @endif

    @include('pdf.components.signature', [
        'twoColumn' => true,
        'leftTitle' => 'Penerima',
        'leftName' => $suratJalan->nama_penerima ?: $recipient['name'],
    ])

    @if ($suratJalan->tanggal_diterima)
        <div class="muted">Diterima pada {{ $format::date($suratJalan->tanggal_diterima) }}.</div>
    @endif
@endsection
