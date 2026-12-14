@extends('pdf.layout')

@section('document')
    @php
        $rows = $workOrder->details->map(static fn ($detail): array => [
            'description' => $detail->nama_barang,
            'detail' => null,
            'qty' => $detail->qty,
            'unit' => $detail->detailPo?->unit,
        ])->all();
        $catatan = $workOrder->catatan_admin ?: $workOrder->catatan_teknisi ?: $workOrder->alasan_batal;
    @endphp

    @include('pdf.components.kepada', ['rincian' => [
        'Date' => $format::date($workOrder->tanggal_terbit),
        'WO. No' => $workOrder->nomor_wo,
        'PO. No' => $workOrder->pono ?: '-',
        'Project' => $format::value($workOrder->po?->project_name),
        'Location' => $format::value($workOrder->lokasi_pekerjaan),
        'Rev.' => 'Rev- 00',
    ]])

    <div class="judul">WORK ORDER</div>

    @include('pdf.components.items-table', ['rows' => $rows, 'withPrices' => false])

    <div class="syarat">
        <div class="syarat-judul">Uraian pekerjaan :</div>
        <div class="notes">{{ $workOrder->uraian_pekerjaan ?: '-' }}</div>
    </div>

    @if ($workOrder->keluhan_tangki)
        <div class="syarat">
            <div class="syarat-judul">Keluhan tangki :</div>
            <div class="notes">{{ $workOrder->keluhan_tangki }}</div>
        </div>
    @endif

    <div class="syarat">
        <div class="syarat-judul">Teknisi dan jadwal :</div>
        <table class="rincian">
            <tr><td class="label">Teknisi</td><td class="titik">:</td><td>{{ $workOrder->petugas?->namapetugas ?: 'Belum ditugaskan' }}</td></tr>
            <tr><td class="label">Jadwal</td><td class="titik">:</td><td>{{ $format::date($workOrder->jadwal) }}</td></tr>
            <tr><td class="label">Mulai</td><td class="titik">:</td><td>{{ $format::date($workOrder->tanggal_mulai) }}</td></tr>
            <tr><td class="label">Selesai</td><td class="titik">:</td><td>{{ $format::date($workOrder->tanggal_selesai) }}</td></tr>
            <tr><td class="label">BAST</td><td class="titik">:</td><td>{{ $format::date($workOrder->tanggal_bast) }}</td></tr>
        </table>
    </div>

    @if ($catatan)
        <div class="syarat">
            <div class="syarat-judul">Catatan :</div>
            <div class="notes">{{ $catatan }}</div>
        </div>
    @endif

    @include('pdf.components.signature', ['kiri' => [
        'judul' => 'Teknisi',
        'pihak' => 'Pelaksana pekerjaan',
        'nama' => $workOrder->petugas?->namapetugas,
    ]])
@endsection
