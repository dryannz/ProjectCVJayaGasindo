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

    @include('pdf.components.kepada', ['rincian' => [
        'SJ. Date' => $format::date($suratJalan->tgl),
        'SJ. No' => $suratJalan->nosuratjalan,
        'Rev.' => $format::value($suratJalan->rev, 'Rev - 00'),
        'Mobil' => $format::value($suratJalan->mobil, ''),
    ]])

    <div class="judul">SURAT JALAN</div>
    @if ($suratJalan->jenis !== \App\Models\SuratJalan::JENIS_PENGIRIMAN)
        <div class="tengah">Jenis dokumen: {{ $suratJalan->label_jenis }}</div>
    @endif

    @include('pdf.components.items-table', ['rows' => $rows, 'withPrices' => false])

    @if ($suratJalan->catatan || $suratJalan->alasan_batal)
        <div class="syarat">
            <div class="syarat-judul">Catatan :</div>
            <div class="notes">{{ $suratJalan->catatan ?: $suratJalan->alasan_batal }}</div>
        </div>
    @endif

    @include('pdf.components.signature', ['kiri' => [
        'judul' => 'Penerima',
        'pihak' => $recipient['name'],
        'nama' => $suratJalan->nama_penerima,
        'catatan' => $suratJalan->tanggal_diterima ? 'Diterima pada '.$format::date($suratJalan->tanggal_diterima) : null,
    ]])
@endsection
