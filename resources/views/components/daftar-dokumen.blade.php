{{--
    Satu bentuk halaman daftar untuk Lead Log dan dokumen transaksi (Quotation, PO, Surat Jalan, Work Order, Invoice):
    judul dan aksi utama (bila ada), ringkasan status, pencarian, lalu tabel (kartu di layar kecil).

    $ringkasan : [kode status => ['label' => string, 'jumlah' => int, 'peringatan' => bool]]
    $baris     : tiap item berisi url, nomor, referensi (null|['label', 'url']), customer,
                 tanggal, keteranganTanggal, nilai, status, statusKelas, peringatan, dan
                 keteranganCustomer (opsional).
    $kelasFilter : susunan grid formulir bila filter tambahannya lebih dari satu.
--}}
@props([
    'judul',
    'deskripsi',
    'satuan',
    'rute',
    'aksiLabel' => null,
    'aksiUrl' => null,
    'kategori' => 'Transaksi',
    'ringkasan',
    'total',
    'cariContoh',
    'kolomNilai' => 'Total',
    'kolomNomor' => 'Nomor',
    'kolomCustomer' => 'Customer',
    'kolomTanggal' => 'Tanggal',
    'nomorSatuBaris' => false,
    'kelasFilter' => null,
    'baris',
    'halaman',
    'petunjukKosong',
    'filterTambahan' => [],
])

@php
    $statusAktif = (string) request('status', '');
    $adaFilter = collect(['q', 'status', ...$filterTambahan])->contains(fn (string $kunci): bool => filled(request($kunci)));

    $kartu = ['' => ['label' => 'Semua', 'jumlah' => $total]] + $ringkasan;
    $kolomRingkasan = count($kartu) > 5 ? 'md:grid-cols-6' : 'md:grid-cols-5';

    $fokus = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]';
    $isian = 'mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300';
    $label = 'text-xs font-bold uppercase tracking-[0.12em] text-slate-500';
    $tombolAksi = 'inline-flex min-h-11 items-center justify-center rounded-lg bg-red-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-red-700 active:bg-red-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600';
    $tombolGaris = 'inline-flex min-h-11 items-center justify-center whitespace-nowrap rounded-lg border border-slate-300 bg-white px-3 text-sm font-bold text-[#0b1f3a] hover:border-[#0b1f3a] active:bg-slate-100 '.$fokus;
    $tautanNomor = 'font-mono text-xs font-bold text-[#0b1f3a] underline decoration-yellow-400 decoration-2 underline-offset-4 hover:text-red-700 '.$fokus;
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-700">{{ $kategori }}</p>
            <h1 class="mt-2 text-3xl font-black text-[#0b1f3a] sm:text-4xl">{{ $judul }}</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">{{ $deskripsi }}</p>
        </div>
        @if ($aksiUrl)
            <a href="{{ $aksiUrl }}" class="{{ $tombolAksi }}">{{ $aksiLabel }}</a>
        @endif
    </div>

    <nav class="grid grid-cols-2 gap-3 sm:grid-cols-3 {{ $kolomRingkasan }}" aria-label="Ringkasan status {{ $satuan }}">
        @foreach ($kartu as $kode => $item)
            @php($terpilih = $kode === '' ? ! $adaFilter : $statusAktif === (string) $kode)
            <a
                href="{{ $kode === '' ? route($rute) : route($rute, ['status' => $kode]) }}#daftar"
                @if ($terpilih) aria-current="true" @endif
                @class([
                    'rounded-2xl border p-3 shadow-sm transition hover:border-[#0b1f3a]',
                    $fokus,
                    'border-[#0b1f3a] bg-[#0b1f3a] text-white' => $terpilih,
                    'border-slate-200 bg-white text-[#0b1f3a]' => ! $terpilih,
                    'col-span-2 sm:col-span-1' => $kode === '' && count($kartu) % 2 === 1,
                ])
            >
                <span @class(['block text-sm font-semibold', 'text-slate-200' => $terpilih, 'text-slate-600' => ! $terpilih])>{{ $item['label'] }}</span>
                <span @class(['mt-1 block text-2xl font-black tabular-nums', 'text-red-700' => ! $terpilih && ($item['peringatan'] ?? false) && $item['jumlah'] > 0])>{{ number_format($item['jumlah'], 0, ',', '.') }}</span>
            </a>
        @endforeach
    </nav>

    <form method="GET" action="{{ route($rute) }}#daftar" data-daftar-filter @class([
        'grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm md:items-end',
        $kelasFilter => (bool) $kelasFilter,
        'md:grid-cols-[minmax(0,1fr)_12rem_auto]' => ! $kelasFilter && ! $filterTambahan,
        'md:grid-cols-[1fr_1fr_auto] md:[&>div:first-of-type]:col-span-3 xl:grid-cols-[minmax(0,1fr)_10rem_12rem_auto] xl:[&>div:first-of-type]:col-span-1' => ! $kelasFilter && (bool) $filterTambahan,
    ])>
        <div>
            <label for="daftar-cari" class="{{ $label }}">Cari {{ $satuan }}</label>
            <input id="daftar-cari" type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="{{ $cariContoh }}" class="{{ $isian }}">
        </div>
        <div>
            <label for="daftar-status" class="{{ $label }}">Status</label>
            <select id="daftar-status" name="status" class="{{ $isian }}">
                <option value="">Semua status</option>
                @foreach ($ringkasan as $kode => $item)
                    <option value="{{ $kode }}" @selected($statusAktif === (string) $kode)>{{ $item['label'] }}</option>
                @endforeach
            </select>
        </div>
        {{ $slot }}
        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#0b1f3a] px-5 text-sm font-bold text-white transition hover:bg-[#14345d] active:bg-[#071a31] disabled:opacity-60 {{ $fokus }}">Terapkan</button>
    </form>

    <section id="daftar" class="scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="daftar-judul">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-3">
            <div class="flex min-h-11 flex-wrap items-center gap-x-3">
                <h2 id="daftar-judul" class="text-lg font-black text-[#0b1f3a]">Daftar {{ $judul }}</h2>
                <p class="text-sm text-slate-600" role="status" data-daftar-status>{{ number_format($halaman->total(), 0, ',', '.') }} {{ $satuan }}{{ $adaFilter ? ' cocok dengan pencarian' : '' }}</p>
            </div>
            @if ($adaFilter)
                <a href="{{ route($rute) }}" class="{{ $tombolGaris }}">Hapus pencarian</a>
            @endif
        </div>

        @if ($halaman->isEmpty())
            <div class="px-5 py-14 text-center">
                @if ($adaFilter)
                    <p class="font-bold text-[#0b1f3a]">Tidak ada {{ $satuan }} yang cocok.</p>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Ubah kata kunci atau status, atau hapus pencarian untuk melihat semuanya.</p>
                @else
                    <p class="font-bold text-[#0b1f3a]">Belum ada {{ $satuan }}.</p>
                    <p class="mt-2 text-sm leading-6 text-slate-600">{{ $petunjukKosong }}</p>
                    @if ($aksiUrl)
                        <a href="{{ $aksiUrl }}" class="mt-4 {{ $tombolAksi }}">{{ $aksiLabel }}</a>
                    @endif
                @endif
            </div>
        @else
            <div class="hidden overflow-x-auto xl:block">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Daftar {{ $judul }}</caption>
                    <thead class="bg-[#0b1f3a] text-xs uppercase tracking-[0.12em] text-slate-200">
                        <tr>
                            <th scope="col" class="px-4 py-4 font-bold">{{ $kolomNomor }}</th>
                            <th scope="col" class="px-4 py-4 font-bold">{{ $kolomCustomer }}</th>
                            <th scope="col" class="px-4 py-4 font-bold">{{ $kolomTanggal }}</th>
                            <th scope="col" @class(['px-4 py-4 font-bold', 'text-right' => $kolomNilai === 'Total'])>{{ $kolomNilai }}</th>
                            <th scope="col" class="px-4 py-4 font-bold">Status</th>
                            <th scope="col" class="px-4 py-4 text-right font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($baris as $item)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="px-4 py-4">
                                    <a href="{{ $item['url'] }}" @class([$tautanNomor, 'whitespace-nowrap' => $nomorSatuBaris])>{{ $item['nomor'] }}</a>
                                    @if ($item['referensi'])
                                        <p class="mt-1 text-xs text-slate-500">
                                            @if ($item['referensi']['url'])
                                                <a href="{{ $item['referensi']['url'] }}" class="font-mono font-bold text-slate-600 hover:text-red-700 {{ $fokus }}">{{ $item['referensi']['label'] }}</a>
                                            @else
                                                {{ $item['referensi']['label'] }}
                                            @endif
                                        </p>
                                    @endif
                                </td>
                                <td class="px-4 py-4 font-bold text-[#0b1f3a]">
                                    {{ $item['customer'] }}
                                    @if ($item['keteranganCustomer'] ?? null)
                                        <p class="mt-1 text-xs font-normal text-slate-500">{{ $item['keteranganCustomer'] }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-slate-700">
                                    {{ $item['tanggal'] }}
                                    @if ($item['keteranganTanggal'])
                                        <p class="mt-1 text-xs text-slate-500">{{ $item['keteranganTanggal'] }}</p>
                                    @endif
                                </td>
                                <td @class(['px-4 py-4', 'whitespace-nowrap text-right font-bold text-[#0b1f3a] tabular-nums' => $kolomNilai === 'Total', 'text-slate-700' => $kolomNilai !== 'Total'])>{{ $item['nilai'] }}</td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex whitespace-nowrap rounded-lg px-2.5 py-1 text-xs font-bold {{ $item['statusKelas'] }}">{{ $item['status'] }}</span>
                                    @if ($item['peringatan'])
                                        <p class="mt-1 whitespace-nowrap text-xs font-bold text-red-700">{{ $item['peringatan'] }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ $item['url'] }}" class="{{ $tombolGaris }}" aria-label="Buka detail {{ $item['nomor'] }}">Buka detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <ul class="grid gap-3 p-4 md:grid-cols-2 xl:hidden">
                @foreach ($baris as $item)
                    <li>
                        <a href="{{ $item['url'] }}" class="flex h-full flex-col gap-2 rounded-xl border border-slate-200 p-4 transition hover:border-[#0b1f3a] hover:bg-slate-50 {{ $fokus }}">
                            <span class="flex flex-wrap items-start justify-between gap-2">
                                <span class="break-all font-mono text-xs font-bold text-[#0b1f3a]">{{ $item['nomor'] }}</span>
                                <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold {{ $item['statusKelas'] }}">{{ $item['status'] }}</span>
                            </span>
                            <span class="font-bold text-[#0b1f3a]">{{ $item['customer'] }}</span>
                            @if ($item['keteranganCustomer'] ?? null)
                                <span class="text-sm text-slate-600">{{ $item['keteranganCustomer'] }}</span>
                            @endif
                            <span class="flex flex-wrap justify-between gap-2 text-sm text-slate-600">
                                <span>{{ $item['tanggal'] }}</span>
                                <span class="font-bold text-[#0b1f3a] tabular-nums">{{ $item['nilai'] }}</span>
                            </span>
                            @if ($item['referensi'] || $item['keteranganTanggal'])
                                <span class="break-all text-xs text-slate-500">{{ implode(' · ', array_filter([$item['referensi']['label'] ?? null, $item['keteranganTanggal']])) }}</span>
                            @endif
                            @if ($item['peringatan'])
                                <span class="text-xs font-bold text-red-700">{{ $item['peringatan'] }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>

            @if ($halaman->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">{{ $halaman->links() }}</div>
            @endif
        @endif
    </section>
</div>

@once
    @push('scripts')
        <script>
            (() => {
                const form = document.querySelector('[data-daftar-filter]');
                const button = form?.querySelector('button[type="submit"]');
                const status = document.querySelector('[data-daftar-status]');

                if (!form || !button || !status) {
                    return;
                }

                const jumlah = status.textContent;

                form.addEventListener('submit', () => {
                    const tujuan = new URL(form.action);
                    tujuan.search = new URLSearchParams(new FormData(form));

                    // Isian yang sama dengan halaman ini hanya menggulir ke #daftar, tanpa memuat ulang.
                    if (tujuan.pathname + tujuan.search === window.location.pathname + window.location.search) {
                        return;
                    }

                    button.disabled = true;
                    button.textContent = 'Memuat...';
                    status.textContent = 'Memuat daftar...';
                });

                // Tombol Kembali memulihkan halaman dari cache dengan tombol masih nonaktif.
                window.addEventListener('pageshow', () => {
                    button.disabled = false;
                    button.textContent = 'Terapkan';
                    status.textContent = jumlah;
                });
            })();
        </script>
    @endpush
@endonce
