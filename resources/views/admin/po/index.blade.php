@extends('layouts.admin')

@section('title', 'Purchase Order')

@section('content')
    @php
        $baris = $pos->getCollection()->map(fn ($po) => [
            'url' => route('admin.po.show', $po),
            'nomor' => $po->pono,
            'referensi' => $po->quotation
                ? ['label' => $po->quotation->nomor_quotation, 'url' => route('admin.quotation.show', $po->quotation)]
                : null,
            'customer' => $po->customer?->nama_pt ?? '-',
            'tanggal' => $po->tgl_order?->locale('id')->translatedFormat('d M Y') ?? '-',
            'keteranganTanggal' => $po->schedule_delivery ? 'Jadwal kirim '.$po->schedule_delivery->locale('id')->translatedFormat('d M Y') : null,
            'nilai' => 'Rp '.number_format((float) $po->total, 0, ',', '.'),
            'status' => $po->label_status,
            'statusKelas' => $po->status_class,
            'peringatan' => null,
        ]);

        $kartuStatus = collect($statuses)
            ->map(fn ($label, $kode) => ['label' => $label, 'jumlah' => (int) ($statusCounts[$kode] ?? 0)])
            ->all();
    @endphp

    <x-daftar-dokumen
        judul="Purchase Order"
        deskripsi="Pesanan dari quotation yang disetujui, beserta status pengerjaannya."
        satuan="PO"
        rute="admin.po.index"
        aksi-label="Buat PO dari quotation"
        :aksi-url="route('admin.quotation.index', ['status' => 'disetujui'])"
        :ringkasan="$kartuStatus"
        :total="array_sum(array_column($kartuStatus, 'jumlah'))"
        cari-contoh="Nomor PO atau customer"
        :baris="$baris"
        :halaman="$pos"
        petunjuk-kosong="PO dibuat dari quotation yang berstatus Disetujui."
    />
@endsection
