@extends('layouts.admin')

@section('title', 'Dashboard Admin Sales')

@use('App\Services\Dashboard\DashboardFormat')

@php
    $tugas = $dashboard['tindak_lanjut'];
    $ringkasan = $dashboard['ringkasan'];
    $tanggalHariIni = $hariIni->locale('id')->translatedFormat('j F Y');

    $kartuTugas = [
        [
            'judul' => 'Lead baru',
            'jumlah' => $tugas['lead_baru'],
            'tambahan' => 'baru dari '.number_format($tugas['lead_total'], 0, ',', '.').' lead',
            'keterangan' => 'Permintaan RFQ yang belum dihubungi.',
            'url' => route('admin.leads.index', ['status' => 'baru']),
            'tautan' => 'Hubungi lead baru',
        ],
        [
            'judul' => 'Quotation draf',
            'jumlah' => $tugas['quotation_draft'],
            'keterangan' => 'Belum dikirim ke customer.',
            'url' => route('admin.quotation.index', ['status' => 'draft']),
            'tautan' => 'Lihat quotation draf',
        ],
        [
            'judul' => 'Quotation menunggu jawaban',
            'jumlah' => $tugas['quotation_terkirim'],
            'keterangan' => $tugas['quotation_kadaluarsa'] > 0
                ? 'Sudah terkirim. '.$tugas['quotation_kadaluarsa'].' di antaranya sudah lewat masa berlaku.'
                : 'Sudah terkirim, belum disetujui atau ditolak.',
            'url' => route('admin.quotation.index', ['status' => 'terkirim']),
            'tautan' => 'Tindak lanjuti quotation',
        ],
        [
            'judul' => 'PO draf',
            'jumlah' => $tugas['po_draft'],
            'keterangan' => 'Belum diproses.',
            'url' => route('admin.po.index', ['status' => 'draft']),
            'tautan' => 'Proses PO draf',
        ],
        [
            'judul' => 'PO tanpa Surat Jalan / Work Order',
            'jumlah' => $tugas['po_tanpa_dokumen'],
            'keterangan' => 'PO diproses tanpa dokumen aktif. Tautan membuka semua PO diproses.',
            'url' => route('admin.po.index', ['status' => 'diproses']),
            'tautan' => 'Lihat PO diproses',
        ],
        [
            'judul' => 'Work Order belum ditugaskan',
            'jumlah' => $tugas['work_order_menunggu'],
            'keterangan' => 'Status menunggu, belum ada teknisi.',
            'url' => route('admin.work-order.index', ['status' => 'menunggu']),
            'tautan' => 'Tugaskan teknisi',
        ],
        [
            'judul' => 'Surat Jalan belum diterima',
            'jumlah' => $tugas['surat_jalan_belum_diterima'],
            'keterangan' => $tugas['surat_jalan_draft'] > 0
                ? 'Sudah diterbitkan, menunggu konfirmasi penerima. Ada '.$tugas['surat_jalan_draft'].' draf yang belum diterbitkan.'
                : 'Sudah diterbitkan, menunggu konfirmasi penerima.',
            'url' => route('admin.surat-jalan.index', ['status' => 'diterbitkan']),
            'tautan' => 'Lihat Surat Jalan terbit',
        ],
        [
            'judul' => 'Invoice lewat jatuh tempo',
            'jumlah' => $tugas['invoice_lewat_jatuh_tempo'],
            'keterangan' => 'Total '.DashboardFormat::rupiah($tugas['invoice_lewat_jatuh_tempo_nilai']).' belum lunas.',
            'url' => route('admin.invoice.index', ['status' => 'jatuh_tempo']),
            'tautan' => 'Tagih invoice',
            'mendesak' => true,
        ],
    ];

    $kartuPeriode = [
        ['label' => 'Lead masuk', 'nilai' => number_format($ringkasan['lead'], 0, ',', '.')],
        ['label' => 'Quotation terbit', 'nilai' => number_format($ringkasan['quotation'], 0, ',', '.')],
        ['label' => 'PO', 'nilai' => number_format($ringkasan['po'], 0, ',', '.')],
        ['label' => 'Surat Jalan terbit', 'nilai' => number_format($ringkasan['surat_jalan'], 0, ',', '.')],
        ['label' => 'Invoice terbit', 'nilai' => number_format($ringkasan['invoice'], 0, ',', '.')],
        ['label' => 'Nilai tagihan', 'nilai' => DashboardFormat::rupiah($ringkasan['nilai_tagihan'])],
    ];
@endphp

@section('content')
    <div class="space-y-7">
        <section class="rounded-2xl bg-[#0b1f3a] px-5 py-5 text-white sm:px-7" aria-labelledby="dashboard-title">
            <p class="text-sm font-bold text-yellow-300">Pekerjaan hari ini, {{ $tanggalHariIni }}</p>
            <h1 id="dashboard-title" class="mt-1 text-2xl font-black leading-tight sm:text-3xl">Selamat datang, {{ $petugas->namapetugas }}.</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-300">Mulai dari dokumen yang menunggu tindakan.</p>
        </section>

        <section class="@container" aria-labelledby="tugas-title">
            <h2 id="tugas-title" class="text-xl font-black text-[#0b1f3a]">Perlu ditindaklanjuti</h2>
            <p class="mt-1 text-sm text-slate-600">Posisi per hari ini, tidak dipengaruhi periode.</p>

            <ul class="mt-4 grid grid-cols-2 gap-3 @3xl:grid-cols-4">
                @foreach ($kartuTugas as $kartu)
                    @php($adaTugas = $kartu['jumlah'] > 0)
                    <li class="flex min-w-0">
                        <a href="{{ $kartu['url'] }}" @class([
                            'group flex w-full min-w-0 flex-col rounded-xl border p-4 transition-colors hover:border-[#0b1f3a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a] active:bg-slate-100 motion-reduce:transition-none',
                            'border-red-300 bg-red-50' => $adaTugas && ($kartu['mendesak'] ?? false),
                            'border-yellow-300 bg-yellow-50' => $adaTugas && ! ($kartu['mendesak'] ?? false),
                            'border-slate-200 bg-white' => ! $adaTugas,
                        ])>
                            <h3 class="text-sm font-bold leading-5 text-slate-700">{{ $kartu['judul'] }}</h3>
                            <p @class(['mt-2 text-3xl font-black leading-none tabular-nums', 'text-[#0b1f3a]' => $adaTugas, 'text-slate-500' => ! $adaTugas])>{{ number_format($kartu['jumlah'], 0, ',', '.') }}@isset($kartu['tambahan']) <span class="text-xs font-bold text-slate-600">{{ $kartu['tambahan'] }}</span>@endisset</p>
                            <p class="mt-2 flex-1 text-xs leading-5 text-slate-600">{{ $kartu['keterangan'] }}</p>
                            <span class="mt-3 text-sm font-bold leading-5 text-red-700 underline decoration-red-300 decoration-2 underline-offset-4 group-hover:text-red-900">{{ $kartu['tautan'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>

            @if ($tugas['po_tanpa_dokumen_daftar']->isNotEmpty())
                <div class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="text-lg font-black text-[#0b1f3a]">PO diproses yang belum punya Surat Jalan atau Work Order</h3>
                    <p class="mt-1 text-sm text-slate-600">Diurutkan dari tanggal order terlama, maksimal {{ \App\Services\Dashboard\AdminDashboard::BATAS_BARIS }} PO.</p>
                    <ul class="mt-4 divide-y divide-slate-200">
                        @foreach ($tugas['po_tanpa_dokumen_daftar'] as $po)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                                <div>
                                    <a href="{{ route('admin.po.show', $po) }}" class="inline-flex min-h-11 items-center rounded font-bold text-[#0b1f3a] underline decoration-red-300 decoration-2 underline-offset-4 hover:text-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">{{ $po->pono }}</a>
                                    <p class="text-sm text-slate-600">{{ $po->customer?->nama_pt ?? '-' }}</p>
                                </div>
                                <p class="text-sm text-slate-600">Order {{ $po->tgl_order?->locale('id')->translatedFormat('j M Y') }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="stok-title">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="stok-title" class="text-xl font-black text-[#0b1f3a]">Stok fisik menipis dan habis</h2>
                    <p class="mt-1 text-sm text-slate-600">Per hari ini. Produk fisik aktif dengan stok {{ $dashboard['stok']['ringkasan']['batas_menipis'] }} atau kurang, dari yang terendah.</p>
                </div>
                <div class="flex flex-wrap gap-x-5">
                    <a href="{{ route('admin.stok.index') }}" class="inline-flex min-h-11 items-center rounded-lg font-bold text-red-700 underline decoration-red-300 decoration-2 underline-offset-4 hover:text-red-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Buka halaman stok</a>
                    <a href="{{ route('admin.produk.index', ['status' => 'aktif']) }}" class="inline-flex min-h-11 items-center rounded-lg font-bold text-red-700 underline decoration-red-300 decoration-2 underline-offset-4 hover:text-red-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Kelola produk</a>
                </div>
            </div>
            <p class="mt-3 text-sm text-slate-600">Katalog per hari ini: Produk aktif <strong class="tabular-nums text-[#0b1f3a]">{{ number_format($dashboard['katalog']['produk_aktif'], 0, ',', '.') }}</strong> · Kategori <strong class="tabular-nums text-[#0b1f3a]">{{ number_format($dashboard['katalog']['kategori'], 0, ',', '.') }}</strong></p>
            @include('dashboard._stok-menipis', ['stok' => $dashboard['stok'], 'tautanUbah' => true])
        </section>

        <section aria-labelledby="periode-title" class="@container space-y-4">
            <div>
                <h2 id="periode-title" class="text-xl font-black text-[#0b1f3a]">Ringkasan periode</h2>
                <p class="mt-1 text-sm text-slate-600">Dokumen batal tidak dihitung. Rincian kinerja ada di Dashboard Pimpinan.</p>
            </div>

            @include('dashboard._filter-periode', ['aksi' => route('admin.dashboard')])

            <dl class="grid grid-cols-2 gap-3 @2xl:grid-cols-3">
                @foreach ($kartuPeriode as $kartu)
                    <div class="min-w-0 rounded-xl border border-slate-200 bg-white p-3 @md:p-4">
                        <dt class="text-sm font-semibold text-slate-600">{{ $kartu['label'] }}</dt>
                        <dd class="mt-1 text-lg font-black tabular-nums text-[#0b1f3a] @md:text-2xl">{{ $kartu['nilai'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="aktivitas-title">
            <h2 id="aktivitas-title" class="text-xl font-black text-[#0b1f3a]">Aktivitas dokumen terbaru</h2>
            <p class="mt-1 text-sm text-slate-600">{{ \App\Services\Dashboard\AdminDashboard::BATAS_AKTIVITAS }} dokumen terakhir yang dibuat atau diperbarui.</p>

            @if ($dashboard['aktivitas']->isEmpty())
                <p class="mt-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm font-semibold text-slate-500">Belum ada data.</p>
            @else
                <ol class="mt-4 divide-y divide-slate-200">
                    @foreach ($dashboard['aktivitas'] as $aktivitas)
                        <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-600">{{ $aktivitas['jenis'] }} · {{ $aktivitas['peristiwa'] }}</p>
                                <a href="{{ $aktivitas['url'] }}" class="inline-flex min-h-11 items-center rounded font-bold break-all text-[#0b1f3a] underline decoration-red-300 decoration-2 underline-offset-4 hover:text-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">{{ $aktivitas['nomor'] }}</a>
                                <p class="text-sm text-slate-600">{{ $aktivitas['pihak'] }} · {{ $aktivitas['status'] }}</p>
                            </div>
                            <time datetime="{{ $aktivitas['waktu']->toIso8601String() }}" title="{{ $aktivitas['waktu']->copy()->setTimezone(\App\Services\Dashboard\DashboardPeriod::zonaWaktu())->locale('id')->translatedFormat('j F Y, H:i') }} WIB" class="text-sm font-semibold text-slate-500">{{ $aktivitas['waktu']->copy()->locale('id')->diffForHumans() }}</time>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>
@endsection
