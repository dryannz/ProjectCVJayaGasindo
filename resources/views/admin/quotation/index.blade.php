@extends('layouts.admin')

@section('title', 'Quotation')

@section('content')
    @php
        $baris = $quotations->getCollection()->map(fn ($quotation) => [
            'url' => route('admin.quotation.show', $quotation),
            'nomor' => $quotation->nomor_quotation,
            'referensi' => null,
            'customer' => $quotation->customer?->nama_pt ?? '-',
            'tanggal' => $quotation->tanggal->locale('id')->translatedFormat('d M Y'),
            'keteranganTanggal' => $quotation->berlaku_sampai ? 'Berlaku sampai '.$quotation->berlaku_sampai->locale('id')->translatedFormat('d M Y') : null,
            'nilai' => 'Rp '.number_format((float) $quotation->total, 0, ',', '.'),
            'status' => $quotation->label_status,
            'statusKelas' => $quotation->label_warna_status,
            'peringatan' => null,
        ]);

        $kartuStatus = collect(\App\Models\Quotation::STATUSES)
            ->map(fn ($label, $kode) => ['label' => $label, 'jumlah' => (int) ($ringkasan[$kode] ?? 0)])
            ->all();
    @endphp

    <x-daftar-dokumen
        judul="Quotation"
        deskripsi="Penawaran harga untuk customer, dibuat dari lead atau langsung."
        satuan="quotation"
        rute="admin.quotation.index"
        aksi-label="Buat quotation"
        :aksi-url="route('admin.quotation.create')"
        :ringkasan="$kartuStatus"
        :total="array_sum(array_column($kartuStatus, 'jumlah'))"
        cari-contoh="Nomor quotation atau nama PT"
        :baris="$baris"
        :halaman="$quotations"
        petunjuk-kosong="Buat quotation pertama dari lead yang masuk atau langsung untuk customer."
    />
@endsection
