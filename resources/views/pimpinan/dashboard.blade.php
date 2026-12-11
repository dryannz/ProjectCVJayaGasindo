@extends('layouts.pimpinan')

@section('title', 'Dashboard Pimpinan')

@use('App\Models\Lead')
@use('App\Models\WorkOrder')
@use('App\Services\Dashboard\DashboardFormat')

@php
    $ringkasan = $dashboard['ringkasan'];
    $piutang = $dashboard['piutang'];
    $tanggalHariIni = $hariIni->locale('id')->translatedFormat('j F Y');

    $kartuPeriode = [
        ['label' => 'Lead masuk', 'nilai' => number_format($ringkasan['lead'], 0, ',', '.'), 'cara' => 'Lead dari RFQ menurut waktu masuk, tanpa yang batal.'],
        ['label' => 'Quotation terbit', 'nilai' => number_format($ringkasan['quotation'], 0, ',', '.'), 'cara' => 'Quotation selain draf, menurut tanggal quotation.'],
        ['label' => 'PO', 'nilai' => number_format($ringkasan['po'], 0, ',', '.'), 'cara' => 'PO selain yang batal, menurut tanggal order.'],
        ['label' => 'Invoice terbit', 'nilai' => number_format($ringkasan['invoice'], 0, ',', '.'), 'cara' => 'Invoice yang tidak dibatalkan, menurut tanggal invoice.'],
        ['label' => 'Nilai tagihan', 'nilai' => DashboardFormat::rupiah($ringkasan['nilai_tagihan']), 'cara' => 'Jumlah total invoice yang tidak dibatalkan, menurut tanggal invoice.', 'utama' => true],
        ['label' => 'Nilai penerimaan', 'nilai' => DashboardFormat::rupiah($ringkasan['nilai_penerimaan']), 'cara' => 'Jumlah total invoice LUNAS, menurut tanggal lunas.', 'utama' => true],
    ];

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

    $corongTertinggi = max(1, $dashboard['corong'][0]['jumlah']);
@endphp

@section('content')
    <div class="space-y-8">
        <section aria-labelledby="dashboard-title" class="space-y-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-600">Laporan penjualan dan stok</p>
                <h1 id="dashboard-title" class="mt-2 text-3xl font-black text-[#0b1f3a] sm:text-4xl">Dashboard Pimpinan</h1>
                <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">Selamat datang, {{ $petugas->namapetugas }}. Halaman ini hanya untuk dibaca. Bagian bertanda "per hari ini" adalah posisi pada {{ $tanggalHariIni }} dan tidak dipengaruhi periode.</p>
            </div>

            @include('dashboard._filter-periode', ['aksi' => route('pimpinan.dashboard')])
        </section>

        <section aria-labelledby="ringkasan-title">
            <h2 id="ringkasan-title" class="text-2xl font-black text-[#0b1f3a]">Ringkasan periode</h2>
            <dl class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-6">
                @foreach ($kartuPeriode as $kartu)
                    <div @class([
                        'flex flex-col rounded-2xl border p-4 shadow-sm',
                        'border-[#0b1f3a]/20 bg-white' => $kartu['utama'] ?? false,
                        'border-slate-200 bg-white' => ! ($kartu['utama'] ?? false),
                    ])>
                        <dt class="text-sm font-semibold text-slate-500">{{ $kartu['label'] }}</dt>
                        <dd class="mt-2 text-2xl font-black tabular-nums break-words text-[#0b1f3a]">{{ $kartu['nilai'] }}</dd>
                        <dd class="mt-2 text-xs leading-5 text-slate-500">{{ $kartu['cara'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="piutang-title">
            <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-600">Per hari ini</p>
            <h2 id="piutang-title" class="mt-2 text-2xl font-black text-[#0b1f3a]">Piutang</h2>
            <p class="mt-1 text-sm text-slate-600">Invoice yang tidak dibatalkan dan berstatus BELUM LUNAS. Lewat jatuh tempo berarti tanggal jatuh tempo sebelum {{ $tanggalHariIni }}.</p>

            <dl class="mt-5 grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <dt class="text-sm font-semibold text-slate-500">Total piutang</dt>
                    <dd class="mt-2 text-3xl font-black tabular-nums text-[#0b1f3a]">{{ DashboardFormat::rupiah($piutang['nilai']) }}</dd>
                    <dd class="mt-1 text-sm text-slate-600">{{ number_format($piutang['jumlah'], 0, ',', '.') }} invoice belum lunas</dd>
                </div>
                <div @class([
                    'rounded-xl border p-4',
                    'border-red-200 bg-red-50' => $piutang['lewat_jatuh_tempo_jumlah'] > 0,
                    'border-slate-200 bg-slate-50' => $piutang['lewat_jatuh_tempo_jumlah'] === 0,
                ])>
                    <dt class="text-sm font-semibold text-slate-600">Lewat jatuh tempo</dt>
                    <dd class="mt-2 text-3xl font-black tabular-nums text-[#0b1f3a]">{{ DashboardFormat::rupiah($piutang['lewat_jatuh_tempo_nilai']) }}</dd>
                    <dd class="mt-1 text-sm text-slate-600">{{ number_format($piutang['lewat_jatuh_tempo_jumlah'], 0, ',', '.') }} invoice</dd>
                </div>
            </dl>

            <h3 class="mt-6 text-lg font-black text-[#0b1f3a]">5 invoice lewat jatuh tempo terbesar</h3>
            @if ($piutang['terbesar_lewat_jatuh_tempo']->isEmpty())
                <p class="mt-3 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm font-semibold text-slate-500">Belum ada data. Tidak ada invoice yang lewat jatuh tempo.</p>
            @else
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
            <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-600">Menurut periode</p>
            <h2 id="corong-title" class="mt-2 text-2xl font-black text-[#0b1f3a]">Corong penjualan</h2>
            <p class="mt-1 max-w-3xl text-sm leading-6 text-slate-600">Dimulai dari lead yang masuk pada periode ini, lalu dihitung berapa yang berlanjut lewat dokumen yang terhubung (quotation dari lead, PO dari quotation, invoice dari PO), kapan pun dokumen lanjutannya dibuat. Quotation yang dibuat tanpa lead tidak masuk corong. Persentase dihitung terhadap tahap sebelumnya.</p>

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
            @endif
        </section>

        <section aria-labelledby="tren-title">
            <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-600">6 bulan terakhir, per hari ini</p>
            <h2 id="tren-title" class="mt-2 text-2xl font-black text-[#0b1f3a]">Tren bulanan</h2>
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

        <section class="grid gap-5 lg:grid-cols-2" aria-label="Customer dan produk teratas">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-600">Menurut periode</p>
                <h2 class="mt-2 text-xl font-black text-[#0b1f3a]">5 customer dengan tagihan terbesar</h2>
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
                <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-600">Menurut periode</p>
                <h2 class="mt-2 text-xl font-black text-[#0b1f3a]">5 produk atau jasa dengan tagihan terbesar</h2>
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
                <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-600">Menurut periode</p>
                <h2 class="mt-2 text-xl font-black text-[#0b1f3a]">Operasional</h2>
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
                <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-600">Per hari ini</p>
                <h2 class="mt-2 text-xl font-black text-[#0b1f3a]">Stok per hari ini</h2>
                <p class="mt-1 text-sm text-slate-600">Produk fisik aktif yang menipis ({{ $dashboard['stok']['ringkasan']['batas_menipis'] }} atau kurang) atau habis, maksimal {{ \App\Services\Dashboard\PimpinanDashboard::BATAS_BARIS_STOK }} dari stok terendah.</p>
                @include('dashboard._stok-menipis', ['stok' => $dashboard['stok'], 'tautanUbah' => false])
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="kpi-title">
            <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-600">Indikator PRD</p>
            <h2 id="kpi-title" class="mt-2 text-2xl font-black text-[#0b1f3a]">Indikator yang terukur dari data</h2>

            <div class="mt-5 grid gap-5 lg:grid-cols-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-700">KPI-03 · Lead dari RFQ pada periode, per jenis</h3>
                    <p class="mt-1 text-xs leading-5 text-slate-500">Setiap pengiriman RFQ ke WhatsApp tersimpan sebagai lead. Lead batal tidak dihitung.</p>
                    <dl class="mt-3 grid grid-cols-3 gap-3">
                        @foreach ($dashboard['kpi']['lead_per_jenis'] as $jenis => $jumlah)
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                                <dt class="text-xs font-semibold text-slate-500">{{ Lead::JENIS[$jenis] }}</dt>
                                <dd class="mt-1 text-2xl font-black tabular-nums text-[#0b1f3a]">{{ number_format($jumlah, 0, ',', '.') }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>

                <div>
                    <h3 class="text-sm font-bold text-slate-700">KPI-02 · Isi E-Catalog per hari ini</h3>
                    <p class="mt-1 text-xs leading-5 text-slate-500">{{ number_format($dashboard['kpi']['katalog_aktif'], 0, ',', '.') }} produk dan jasa aktif tampil di katalog. Kecocokan dengan data IKM tetap dicek manual.</p>
                    @if ($dashboard['kpi']['katalog_per_kategori']->isEmpty())
                        <p class="mt-3 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-4 text-center text-sm font-semibold text-slate-500">Belum ada data.</p>
                    @else
                        <ul class="mt-3 divide-y divide-slate-200 text-sm">
                            @foreach ($dashboard['kpi']['katalog_per_kategori'] as $kategori)
                                <li class="flex justify-between gap-4 py-2"><span class="text-slate-700">{{ $kategori['nama'] }}</span><strong class="tabular-nums text-[#0b1f3a]">{{ number_format($kategori['jumlah'], 0, ',', '.') }}</strong></li>
                            @endforeach
                            @if ($dashboard['kpi']['katalog_tanpa_kategori'] > 0)
                                <li class="flex justify-between gap-4 py-2"><span class="text-slate-700">Tanpa kategori</span><strong class="tabular-nums text-[#0b1f3a]">{{ number_format($dashboard['kpi']['katalog_tanpa_kategori'], 0, ',', '.') }}</strong></li>
                            @endif
                        </ul>
                    @endif
                </div>
            </div>

            <p class="mt-5 border-t border-slate-200 pt-4 text-xs leading-5 text-slate-500">KPI-01, KPI-04, KPI-05, KPI-06, KPI-07, dan KPI-08 pada PRD diverifikasi lewat uji fungsional, review bersama IKM, dan UAT, sehingga tidak dihitung dari data di sini.</p>
        </section>
    </div>
@endsection
