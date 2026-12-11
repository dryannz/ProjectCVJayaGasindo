@extends('layouts.admin')

@section('title', 'Invoice')

@section('content')
    @php
        $baris = $invoices->getCollection()->map(fn ($invoice) => [
            'url' => route('admin.invoice.show', $invoice),
            'nomor' => $invoice->invno,
            'referensi' => $invoice->po
                ? ['label' => $invoice->pono, 'url' => route('admin.po.show', $invoice->po)]
                : ['label' => $invoice->pono ?: 'Tanpa PO', 'url' => null],
            'customer' => $invoice->po?->customer?->nama_pt ?? '-',
            'tanggal' => $invoice->date?->locale('id')->translatedFormat('d M Y') ?? '-',
            'keteranganTanggal' => $invoice->jatuh_tempo ? 'Jatuh tempo '.$invoice->jatuh_tempo->locale('id')->translatedFormat('d M Y') : null,
            'nilai' => 'Rp '.number_format((float) $invoice->total, 0, ',', '.'),
            'status' => $invoice->label_status,
            'statusKelas' => $invoice->status_class,
            'peringatan' => $invoice->isOverdue() ? $invoice->days_overdue.' hari terlambat' : null,
        ]);

        $kartuStatus = [
            'belum_lunas' => ['label' => 'Belum lunas', 'jumlah' => (int) ($statusCounts[\App\Models\Invoice::STATUS_BELUM_LUNAS] ?? 0)],
            'lunas' => ['label' => 'Lunas', 'jumlah' => (int) ($statusCounts[\App\Models\Invoice::STATUS_LUNAS] ?? 0)],
            'jatuh_tempo' => ['label' => 'Jatuh tempo', 'jumlah' => $overdueCount, 'peringatan' => true],
            'dibatalkan' => ['label' => 'Dibatalkan', 'jumlah' => $cancelledCount],
        ];

        // Jatuh tempo adalah bagian dari Belum lunas, jadi tidak ikut dijumlahkan.
        $total = $kartuStatus['belum_lunas']['jumlah'] + $kartuStatus['lunas']['jumlah'] + $cancelledCount;
    @endphp

    <x-daftar-dokumen
        judul="Invoice"
        deskripsi="Tagihan dari pengiriman barang dan pekerjaan jasa yang sudah selesai."
        satuan="invoice"
        rute="admin.invoice.index"
        aksi-label="Buat invoice dari PO"
        :aksi-url="route('admin.po.index', ['status' => 'diproses'])"
        :ringkasan="$kartuStatus"
        :total="$total"
        cari-contoh="Nomor invoice, PO, atau customer"
        :baris="$baris"
        :halaman="$invoices"
        petunjuk-kosong="Invoice dibuat dari PO yang memiliki item pengiriman aktif atau Work Order selesai."
    />
@endsection
