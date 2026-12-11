@extends('layouts.admin')

@section('title', 'Surat Jalan')

@section('content')
    @php
        $baris = $suratJalans->getCollection()->map(fn ($suratJalan) => [
            'url' => route('admin.surat-jalan.show', $suratJalan),
            'nomor' => $suratJalan->nosuratjalan,
            'referensi' => $suratJalan->po
                ? ['label' => $suratJalan->pono, 'url' => route('admin.po.show', $suratJalan->po)]
                : ['label' => $suratJalan->pono ?: 'Tanpa PO', 'url' => null],
            'customer' => $suratJalan->customer?->nama_pt ?? '-',
            'tanggal' => $suratJalan->tgl?->locale('id')->translatedFormat('d M Y') ?? '-',
            'keteranganTanggal' => $suratJalan->tanggal_diterima ? 'Diterima '.$suratJalan->tanggal_diterima->locale('id')->translatedFormat('d M Y') : null,
            'nilai' => $suratJalan->label_jenis,
            'status' => $suratJalan->label_status,
            'statusKelas' => $suratJalan->status_class,
            'peringatan' => null,
        ]);

        $kartuStatus = collect($statuses)
            ->map(fn ($label, $kode) => ['label' => $label, 'jumlah' => (int) ($statusCounts[$kode] ?? 0)])
            ->all();
    @endphp

    <x-daftar-dokumen
        judul="Surat Jalan"
        deskripsi="Dokumen pengiriman dari PO yang sedang diproses, dari terbit sampai diterima."
        satuan="surat jalan"
        rute="admin.surat-jalan.index"
        aksi-label="Buat surat jalan dari PO"
        :aksi-url="route('admin.po.index', ['status' => 'diproses'])"
        :ringkasan="$kartuStatus"
        :total="array_sum(array_column($kartuStatus, 'jumlah'))"
        cari-contoh="Nomor SJ, PO, atau customer"
        kolom-nilai="Jenis"
        :baris="$baris"
        :halaman="$suratJalans"
        petunjuk-kosong="Surat Jalan dibuat dari detail PO yang berstatus Diproses."
        :filter-tambahan="['jenis']"
    >
        <div>
            <label for="daftar-jenis" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Jenis</label>
            <select id="daftar-jenis" name="jenis" class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">
                <option value="">Semua jenis</option>
                @foreach ($jenis as $value => $label)
                    <option value="{{ $value }}" @selected(request('jenis') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </x-daftar-dokumen>
@endsection
