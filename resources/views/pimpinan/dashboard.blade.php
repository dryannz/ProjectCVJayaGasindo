@extends('layouts.pimpinan')

@section('title', 'Dashboard Pimpinan')

@use('App\Models\Lead')
@use('App\Models\WorkOrder')
@use('App\Services\Dashboard\DashboardFormat')

@php
    $ringkasan = $dashboard['ringkasan'];
    $piutang = $dashboard['piutang'];
    $tanggalHariIni = $hariIni->locale('id')->translatedFormat('j F Y');

    $labelPeriode = 'Periode '.$periode->label();
    $labelHariIni = 'Per '.$tanggalHariIni;

    $kartuUang = [
        ['label' => 'Nilai tagihan', 'nilai' => DashboardFormat::rupiah($ringkasan['nilai_tagihan']), 'keterangan' => number_format($ringkasan['invoice'], 0, ',', '.').' invoice pada periode ini'],
        ['label' => 'Nilai penerimaan', 'nilai' => DashboardFormat::rupiah($ringkasan['nilai_penerimaan']), 'keterangan' => 'Sudah lunas pada periode ini'],
    ];

    $kartuAktivitas = [
        'Lead masuk' => $ringkasan['lead'],
        'Quotation terbit' => $ringkasan['quotation'],
        'PO' => $ringkasan['po'],
        'Invoice terbit' => $ringkasan['invoice'],
    ];

    $caraHitung = [
        'Nilai tagihan' => 'Jumlah total invoice yang tidak dibatalkan, menurut tanggal invoice.',
        'Nilai penerimaan' => 'Jumlah total invoice lunas, menurut tanggal lunas.',
        'Piutang' => 'Invoice yang tidak dibatalkan dan belum lunas, tidak dipengaruhi periode.',
        'Lead masuk' => 'Lead dari RFQ menurut waktu masuk, tanpa yang batal.',
        'Quotation terbit' => 'Quotation selain draf, menurut tanggal quotation.',
        'PO' => 'PO selain yang batal, menurut tanggal order.',
        'Invoice terbit' => 'Invoice yang tidak dibatalkan, menurut tanggal invoice.',
    ];

    $ringkasanBuka = 'flex min-h-11 cursor-pointer items-center rounded-lg text-sm font-bold text-[#0b1f3a] underline decoration-red-300 decoration-2 underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]';

    $trenLead = array_map(fn (array $bulan): array => [
        'label' => $bulan['label'],
        'nilai' => $bulan['lead'],
        'teks' => number_format($bulan['lead'], 0, ',', '.'),
        'teks_lengkap' => number_format($bulan['lead'], 0, ',', '.').' lead',
    ], $dashboard['tren']);

    $trenTagihan = array_map(fn (array $bulan): array => [
        'label' => $bulan['label'],
        'nilai' => $bulan['nilai_tagihan'],
        'teks' => DashboardFormat::rupiahSingkat($bulan['nilai_tagihan']),
        'teks_lengkap' => DashboardFormat::rupiah($bulan['nilai_tagihan']),
    ], $dashboard['tren']);

    $grafikKategori = $dashboard['penjualan_per_kategori']->map(function (array $kategori): array {
        $qty = number_format($kategori['qty'], 0, ',', '.');
        $persen = $kategori['persen'] === null ? '–' : $kategori['persen'].'%';

        return [
            'label' => $kategori['nama'],
            'nilai' => $kategori['nilai'],
            'teks' => DashboardFormat::rupiahSingkat($kategori['nilai']),
            'teks_lengkap' => DashboardFormat::rupiah($kategori['nilai']).' ('.$persen.', qty '.$qty.')',
            'keterangan' => $persen.' · qty '.$qty,
        ];
    })->all();

    $corongTertinggi = max(1, $dashboard['corong'][0]['jumlah']);
@endphp

@section('content')
    <div class="space-y-8">
        <section aria-labelledby="dashboard-title" class="space-y-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-700">Laporan penjualan dan stok</p>
                <h1 id="dashboard-title" class="mt-2 text-3xl font-black text-[#0b1f3a] sm:text-4xl">Dashboard Pimpinan</h1>
                <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">Selamat datang, {{ $petugas->namapetugas }}. Tiap bagian menyebutkan periode atau tanggal yang dipakai.</p>
            </div>

            @include('dashboard._filter-periode', ['aksi' => route('pimpinan.dashboard')])
        </section>

        <section aria-labelledby="ringkasan-title">
            @include('dashboard._judul-bagian', ['keterangan' => $labelPeriode, 'judul' => 'Ringkasan keuangan', 'id' => 'ringkasan-title'])

            <dl class="mt-4 grid gap-3 lg:grid-cols-3">
                @foreach ($kartuUang as $kartu)
                    <div class="flex flex-col rounded-2xl border border-[#0b1f3a] bg-[#0b1f3a] p-5 text-white shadow-sm">
                        <dt class="text-sm font-semibold text-slate-200">{{ $kartu['label'] }}</dt>
                        <dd class="mt-2 text-3xl font-black tabular-nums break-words">{{ $kartu['nilai'] }}</dd>
                        <dd class="mt-2 text-sm text-slate-300">{{ $kartu['keterangan'] }}</dd>
                    </div>
                @endforeach
                <div class="flex flex-col rounded-2xl border border-slate-300 bg-white p-5 shadow-sm">
                    <dt class="text-sm font-semibold text-slate-600">Piutang per {{ $tanggalHariIni }}</dt>
                    <dd class="mt-2 text-3xl font-black tabular-nums break-words text-[#0b1f3a]">{{ DashboardFormat::rupiah($piutang['nilai']) }}</dd>
                    <dd class="mt-2 text-sm text-slate-600">{{ number_format($piutang['jumlah'], 0, ',', '.') }} invoice belum lunas</dd>
                    @if ($piutang['lewat_jatuh_tempo_jumlah'] > 0)
                        <dd class="mt-1 text-sm font-bold text-red-700">Lewat jatuh tempo {{ DashboardFormat::rupiah($piutang['lewat_jatuh_tempo_nilai']) }} ({{ number_format($piutang['lewat_jatuh_tempo_jumlah'], 0, ',', '.') }} invoice)</dd>
                    @endif
                </div>
            </dl>

            <dl class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-4">
                @foreach ($kartuAktivitas as $label => $jumlah)
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <dt class="text-sm font-semibold text-slate-600">{{ $label }}</dt>
                        <dd class="mt-1 text-2xl font-black tabular-nums text-[#0b1f3a]">{{ number_format($jumlah, 0, ',', '.') }}</dd>
                    </div>
                @endforeach
            </dl>

            <details class="mt-2">
                <summary class="{{ $ringkasanBuka }}">Cara hitung angka di atas</summary>
                <dl class="mt-2 grid gap-x-8 gap-y-2 rounded-2xl border border-slate-200 bg-white p-4 text-sm md:grid-cols-2">
                    @foreach ($caraHitung as $label => $penjelasan)
                        <div>
                            <dt class="font-bold text-[#0b1f3a]">{{ $label }}</dt>
                            <dd class="leading-6 text-slate-600">{{ $penjelasan }}</dd>
                        </div>
                    @endforeach
                </dl>
            </details>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="piutang-title">
            @include('dashboard._judul-bagian', ['keterangan' => $labelHariIni, 'judul' => 'Invoice lewat jatuh tempo', 'id' => 'piutang-title'])

            @if ($piutang['terbesar_lewat_jatuh_tempo']->isEmpty())
                <p class="mt-3 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm font-semibold text-slate-500">Belum ada data. Tidak ada invoice yang lewat jatuh tempo.</p>
            @else
                <p class="mt-1 text-sm text-slate-600">Menampilkan {{ $piutang['terbesar_lewat_jatuh_tempo']->count() }} dari {{ number_format($piutang['lewat_jatuh_tempo_jumlah'], 0, ',', '.') }} invoice, nilai terbesar lebih dulu.</p>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[34rem] text-left text-sm">
                        <thead class="text-xs uppercase tracking-[0.1em] text-slate-500">
                            <tr>
                                <th scope="col" class="py-2 pr-4">Nomor invoice</th>
                                <th scope="col" class="py-2 pr-4">Customer</th>
                                <th scope="col" class="py-2 pr-4 text-right">Nilai</th>
                                <th scope="col" class="py-2 text-right">Terlambat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($piutang['terbesar_lewat_jatuh_tempo'] as $invoice)
                                <tr>
                                    <th scope="row" class="py-3 pr-4 font-bold break-all text-[#0b1f3a]">{{ $invoice['invno'] }}</th>
                                    <td class="py-3 pr-4 text-slate-700">{{ $invoice['customer'] }}</td>
                                    <td class="py-3 pr-4 text-right font-bold tabular-nums text-[#0b1f3a]">{{ DashboardFormat::rupiah($invoice['nilai']) }}</td>
                                    <td class="py-3 text-right tabular-nums text-red-800">
                                        {{ number_format($invoice['hari_terlambat'], 0, ',', '.') }} hari
                                        <span class="block text-xs text-slate-500">jatuh tempo {{ $invoice['jatuh_tempo']->locale('id')->translatedFormat('j M Y') }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="corong-title">
            @include('dashboard._judul-bagian', ['keterangan' => $labelPeriode, 'judul' => 'Corong penjualan', 'id' => 'corong-title'])
            <details>
                <summary class="{{ $ringkasanBuka }}">Cara hitung corong</summary>
                <p class="max-w-3xl text-sm leading-6 text-slate-600">Dimulai dari lead yang masuk pada periode ini, lalu dihitung berapa yang berlanjut lewat dokumen yang terhubung (quotation dari lead, PO dari quotation, invoice dari PO), kapan pun dokumen lanjutannya dibuat. Quotation yang dibuat tanpa lead tidak masuk corong. Persentase dihitung terhadap tahap sebelumnya.</p>
            </details>

            @if ($dashboard['corong'][0]['jumlah'] === 0)
                <p class="mt-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm font-semibold text-slate-500">Belum ada data. Tidak ada lead yang masuk pada periode ini.</p>
            @else
                <ol class="mt-5 space-y-3">
                    @foreach ($dashboard['corong'] as $tahap)
                        <li class="grid gap-2 sm:grid-cols-[12rem_1fr_auto] sm:items-center sm:gap-4">
                            <span class="text-sm font-bold text-slate-700">{{ $tahap['tahap'] }}</span>
                            <span class="h-7 rounded bg-slate-100" aria-hidden="true">
                                <span class="block h-full rounded bg-[#0b1f3a]" style="width: {{ $tahap['jumlah'] === 0 ? 0 : max(1, intdiv($tahap['jumlah'] * 100, $corongTertinggi)) }}%"></span>
                            </span>
                            <span class="text-sm tabular-nums text-slate-700">
                                <strong class="text-lg font-black text-[#0b1f3a]">{{ number_format($tahap['jumlah'], 0, ',', '.') }}</strong>
                                @if ($tahap['konversi'] !== null)
                                    <span>({{ $tahap['konversi'] }}% dari tahap sebelumnya)</span>
                                @elseif ($loop->index > 0)
                                    <span>(–)</span>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ol>

                <div class="mt-5 border-t border-slate-200 pt-4">
                    <h3 class="text-sm font-bold text-slate-700">Jenis permintaan dari lead yang masuk</h3>
                    <dl class="mt-2 flex flex-wrap gap-x-8 gap-y-2">
                        @foreach ($dashboard['lead_per_jenis'] as $jenis => $jumlah)
                            <div class="flex items-baseline gap-2">
                                <dt class="text-sm text-slate-600">{{ Lead::JENIS[$jenis] }}</dt>
                                <dd class="text-lg font-black tabular-nums text-[#0b1f3a]">{{ number_format($jumlah, 0, ',', '.') }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif
        </section>

        <section aria-labelledby="tren-title">
            @include('dashboard._judul-bagian', ['keterangan' => '6 bulan terakhir sampai '.$tanggalHariIni, 'judul' => 'Tren bulanan', 'id' => 'tren-title'])
            <div class="mt-4 grid gap-5 lg:grid-cols-2">
                <figure class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <figcaption>
                        <h3 class="text-lg font-black text-[#0b1f3a]">Lead masuk per bulan</h3>
                        <p class="mt-1 text-sm text-slate-600">Tanpa lead batal, menurut waktu masuk WIB.</p>
                    </figcaption>
                    @include('dashboard._grafik-batang', ['idGrafik' => 'tren-lead', 'judulKolom' => 'Lead masuk', 'baris' => $trenLead])
                </figure>
                <figure class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <figcaption>
                        <h3 class="text-lg font-black text-[#0b1f3a]">Nilai tagihan per bulan</h3>
                        <p class="mt-1 text-sm text-slate-600">Total invoice yang tidak dibatalkan, menurut tanggal invoice.</p>
                    </figcaption>
                    @include('dashboard._grafik-batang', ['idGrafik' => 'tren-tagihan', 'judulKolom' => 'Nilai tagihan', 'baris' => $trenTagihan])
                </figure>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="kategori-title">
            @include('dashboard._judul-bagian', ['keterangan' => $labelPeriode, 'judul' => 'Penjualan per kategori', 'id' => 'kategori-title'])
            <p class="mt-1 text-sm text-slate-600">Jumlah baris invoice (qty × harga) sebelum diskon dan pajak invoice. Item tanpa kategori masuk "Lainnya".</p>
            @include('dashboard._grafik-batang', ['idGrafik' => 'penjualan-kategori', 'judulLabel' => 'Kategori', 'judulKolom' => 'Nilai tagihan', 'lebarKolom' => 5, 'baris' => $grafikKategori])
        </section>

        <section class="grid gap-5 lg:grid-cols-2" aria-label="Customer dan produk teratas">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                @include('dashboard._judul-bagian', ['keterangan' => $labelPeriode, 'judul' => '5 customer dengan tagihan terbesar'])
                <p class="mt-1 text-sm text-slate-600">Total invoice tidak batal, dikelompokkan menurut customer pada PO.</p>
                @if ($dashboard['top_customer']->isEmpty())
                    <p class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm font-semibold text-slate-500">Belum ada data.</p>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="text-xs uppercase tracking-[0.1em] text-slate-500">
                                <tr>
                                    <th scope="col" class="py-2 pr-4">Customer</th>
                                    <th scope="col" class="py-2 pr-4 text-right">Invoice</th>
                                    <th scope="col" class="py-2 text-right">Nilai tagihan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach ($dashboard['top_customer'] as $customer)
                                    <tr>
                                        <th scope="row" class="py-3 pr-4 font-semibold text-slate-800">{{ $customer['nama'] }}</th>
                                        <td class="py-3 pr-4 text-right tabular-nums text-slate-700">{{ number_format($customer['jumlah_invoice'], 0, ',', '.') }}</td>
                                        <td class="py-3 text-right font-bold tabular-nums text-[#0b1f3a]">{{ DashboardFormat::rupiah($customer['nilai']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                @include('dashboard._judul-bagian', ['keterangan' => $labelPeriode, 'judul' => '5 produk atau jasa dengan tagihan terbesar'])
                <p class="mt-1 text-sm text-slate-600">Jumlah baris invoice (qty × harga) sebelum diskon dan pajak invoice.</p>
                @if ($dashboard['top_produk']->isEmpty())
                    <p class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm font-semibold text-slate-500">Belum ada data.</p>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="text-xs uppercase tracking-[0.1em] text-slate-500">
                                <tr>
                                    <th scope="col" class="py-2 pr-4">Produk / jasa</th>
                                    <th scope="col" class="py-2 pr-4 text-right">Qty</th>
                                    <th scope="col" class="py-2 text-right">Nilai tagihan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach ($dashboard['top_produk'] as $produk)
                                    <tr>
                                        <th scope="row" class="py-3 pr-4 font-semibold text-slate-800">{{ $produk['nama'] }}</th>
                                        <td class="py-3 pr-4 text-right tabular-nums text-slate-700">{{ number_format($produk['qty'], 0, ',', '.') }}</td>
                                        <td class="py-3 text-right font-bold tabular-nums text-[#0b1f3a]">{{ DashboardFormat::rupiah($produk['nilai']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        <section class="grid gap-5 lg:grid-cols-[0.8fr_1.2fr]" aria-label="Operasional">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                @include('dashboard._judul-bagian', ['keterangan' => $labelPeriode, 'judul' => 'Operasional'])
                <h3 class="mt-4 text-sm font-bold text-slate-700">Work Order terbit, per status saat ini</h3>
                <dl class="mt-3 grid grid-cols-2 gap-3">
                    @foreach ($dashboard['work_order']['per_status'] as $status => $jumlah)
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <dt class="text-xs font-semibold text-slate-500">{{ WorkOrder::STATUSES[$status] }}</dt>
                            <dd class="mt-1 text-2xl font-black tabular-nums text-[#0b1f3a]">{{ number_format($jumlah, 0, ',', '.') }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="mt-2 text-xs text-slate-500">Dibatalkan: {{ number_format($dashboard['work_order']['dibatalkan'], 0, ',', '.') }} (tidak dihitung di atas).</p>

                <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-3">
                    <p class="text-xs font-semibold text-slate-500">Surat Jalan terbit</p>
                    <p class="mt-1 text-2xl font-black tabular-nums text-[#0b1f3a]">{{ number_format($ringkasan['surat_jalan'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-slate-500">Diterbitkan atau sudah diterima, menurut tanggal Surat Jalan.</p>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                @include('dashboard._judul-bagian', ['keterangan' => $labelHariIni, 'judul' => 'Stok produk'])
                <p class="mt-1 text-sm text-slate-600">Produk fisik aktif yang menipis ({{ $dashboard['stok']['ringkasan']['batas_menipis'] }} atau kurang) atau habis, maksimal {{ \App\Services\Dashboard\PimpinanDashboard::BATAS_BARIS_STOK }} dari stok terendah.</p>
                @include('dashboard._stok-menipis', ['stok' => $dashboard['stok'], 'tautanUbah' => false])
            </div>
        </section>
    </div>
@endsection
