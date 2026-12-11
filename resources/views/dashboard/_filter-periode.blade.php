{{-- Filter periode dashboard. Butuh: $periode, $periodeErrors, $aksi (URL form). --}}
@php
    $pilihanAktif = $periodeErrors->any() ? (string) request('periode', $periode->pilihan) : $periode->pilihan;
    $dariAktif = $periodeErrors->any() ? (string) request('dari', '') : ($periode->pilihan === \App\Services\Dashboard\DashboardPeriod::MANUAL ? $periode->tanggalMulai() : '');
    $sampaiAktif = $periodeErrors->any() ? (string) request('sampai', '') : ($periode->pilihan === \App\Services\Dashboard\DashboardPeriod::MANUAL ? $periode->tanggalSelesai() : '');
@endphp

<form method="GET" action="{{ $aksi }}" data-filter-periode class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-labelledby="filter-periode-judul">
    <div class="flex flex-wrap items-end gap-3">
        <div class="min-w-[12rem] flex-1 sm:flex-none">
            <label id="filter-periode-judul" for="periode" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Periode</label>
            <select id="periode" name="periode" data-periode-pilihan class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">
                @foreach (\App\Services\Dashboard\DashboardPeriod::PILIHAN as $kode => $label)
                    <option value="{{ $kode }}" @selected($pilihanAktif === $kode)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <fieldset data-periode-manual class="flex flex-1 flex-wrap items-end gap-3 sm:flex-none">
            <legend class="sr-only">Rentang tanggal manual</legend>
            <div class="min-w-[10rem] flex-1">
                <label for="dari" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Dari tanggal</label>
                <input id="dari" type="date" name="dari" value="{{ $dariAktif }}" @if ($periodeErrors->has('dari')) aria-invalid="true" aria-describedby="periode-galat" @endif class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">
            </div>
            <div class="min-w-[10rem] flex-1">
                <label for="sampai" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Sampai tanggal</label>
                <input id="sampai" type="date" name="sampai" value="{{ $sampaiAktif }}" @if ($periodeErrors->has('sampai')) aria-invalid="true" aria-describedby="periode-galat" @endif class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">
            </div>
        </fieldset>

        <button type="submit" class="min-h-11 rounded-lg bg-[#0b1f3a] px-5 py-2 text-sm font-bold text-white transition hover:bg-[#12315a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a] active:bg-[#071a31]">Terapkan</button>
        @if ($periode->pilihan !== \App\Services\Dashboard\DashboardPeriod::BULAN_INI || $periodeErrors->any())
            <a href="{{ $aksi }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-bold text-[#0b1f3a] hover:border-[#0b1f3a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a] active:bg-slate-100">Kembali ke bulan ini</a>
        @endif
    </div>

    <p data-periode-bantuan class="mt-2 text-xs text-slate-500">Rentang manual maksimal {{ \App\Services\Dashboard\DashboardPeriod::MAKS_HARI }} hari.</p>

    <p class="mt-3 text-sm text-slate-600" role="status" data-periode-status>
        Menampilkan <strong class="text-[#0b1f3a]">{{ $periode->label() }}</strong> ({{ number_format($periode->jumlahHari()) }} hari, WIB).
    </p>

    @if ($periodeErrors->any())
        <div id="periode-galat" class="mt-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <p class="font-bold">Periode tidak dapat dipakai, angka di bawah memakai bulan ini.</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($periodeErrors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</form>

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('[data-filter-periode]');
            const pilihan = form?.querySelector('[data-periode-pilihan]');
            const manual = form?.querySelector('[data-periode-manual]');

            if (!pilihan || !manual) {
                return;
            }

            const sinkron = () => {
                const isManual = pilihan.value === 'manual';
                manual.hidden = !isManual;
                manual.disabled = !isManual;
                form.querySelector('[data-periode-bantuan]').hidden = !isManual;
            };

            pilihan.addEventListener('change', sinkron);
            sinkron();

            // Tanggal akhir dibatasi sejak tanggal awal, sehingga rentang yang salah tidak bisa dikirim.
            const dari = form.querySelector('#dari');
            const sampai = form.querySelector('#sampai');
            const batasi = () => {
                sampai.min = dari.value;
                sampai.max = '';

                if (dari.value) {
                    const batas = new Date(`${dari.value}T00:00:00Z`);
                    batas.setUTCDate(batas.getUTCDate() + {{ \App\Services\Dashboard\DashboardPeriod::MAKS_HARI - 1 }});
                    sampai.max = batas.toISOString().slice(0, 10);
                }
            };
            dari.addEventListener('change', batasi);
            batasi();

            const tombol = form.querySelector('button[type="submit"]');
            const status = form.querySelector('[data-periode-status]');
            const isiStatus = status.innerHTML;

            form.addEventListener('submit', () => {
                tombol.disabled = true;
                tombol.textContent = 'Memuat...';
                status.textContent = 'Memuat angka periode...';
            });

            // Tombol Kembali memulihkan halaman dari cache dengan tombol masih nonaktif.
            window.addEventListener('pageshow', () => {
                tombol.disabled = false;
                tombol.textContent = 'Terapkan';
                status.innerHTML = isiStatus;
            });
        })();
    </script>
@endpush
