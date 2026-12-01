@extends('pdf.layout')

@section('document')
    @php
        $rows = $workOrder->details->map(static fn ($detail): array => [
            'description' => $detail->nama_barang,
            'detail' => null,
            'qty' => $detail->qty,
            'unit' => $detail->detailPo?->unit,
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
                    <tr><td class="meta-label">Tanggal</td><td>{{ $format::date($workOrder->tanggal_terbit) }}</td></tr>
                    <tr><td class="meta-label">WO No</td><td>{{ $workOrder->nomor_wo }}</td></tr>
                    <tr><td class="meta-label">PO No</td><td>{{ $workOrder->pono ?: '-' }}</td></tr>
                    <tr><td class="meta-label">Project</td><td>{{ $format::value($workOrder->po?->project_name) }}</td></tr>
                    <tr><td class="meta-label">Location</td><td>{{ $format::value($workOrder->lokasi_pekerjaan) }}</td></tr>
                    <tr><td class="meta-label">Rev</td><td>Rev- 00</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="title-bar">WORK ORDER</div>

    @include('pdf.components.items-table', ['rows' => $rows, 'withPrices' => false])

    <div class="section-title">Uraian pekerjaan :</div>
    <div class="notes">{{ $workOrder->uraian_pekerjaan ?: '-' }}</div>

    @if ($workOrder->keluhan_tangki)
        <div class="section-title">Keluhan tangki :</div>
        <div class="notes">{{ $workOrder->keluhan_tangki }}</div>
    @endif

    <div class="section-title">Teknisi dan jadwal :</div>
    <table class="meta page-break-avoid">
        <tr><td class="meta-label">Teknisi</td><td>{{ $workOrder->petugas?->namapetugas ?: 'Belum ditugaskan' }}</td></tr>
        <tr><td class="meta-label">Mulai</td><td>{{ $format::date($workOrder->tanggal_mulai) }}</td></tr>
        <tr><td class="meta-label">Selesai</td><td>{{ $format::date($workOrder->tanggal_selesai) }}</td></tr>
        <tr><td class="meta-label">BAST</td><td>{{ $format::date($workOrder->tanggal_bast) }}</td></tr>
    </table>

    @if ($workOrder->catatan_admin || $workOrder->catatan_teknisi || $workOrder->alasan_batal)
        <div class="section-title">Catatan :</div>
        <div class="notes">{{ $workOrder->catatan_admin ?: $workOrder->catatan_teknisi ?: $workOrder->alasan_batal }}</div>
    @endif

    @include('pdf.components.signature', [
        'twoColumn' => true,
        'leftTitle' => 'Teknisi',
        'leftName' => $workOrder->petugas?->namapetugas,
    ])
@endsection
