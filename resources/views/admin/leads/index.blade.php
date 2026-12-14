@extends('layouts.admin')

@section('title', 'Lead Log')

@section('content')
    @php
        $warnaStatus = [
            'baru' => 'bg-red-100 text-red-800',
            'dihubungi' => 'bg-yellow-100 text-yellow-900',
            'quotation' => 'bg-emerald-100 text-emerald-800',
            'batal' => 'bg-slate-100 text-slate-600',
        ];

        $baris = $leads->getCollection()->map(fn ($lead) => [
            'url' => route('admin.leads.show', $lead),
            'nomor' => $lead->kode,
            'referensi' => null,
            'customer' => $lead->nama,
            'keteranganCustomer' => ($lead->perusahaan ?: 'Perorangan').' · '.$lead->telepon,
            'tanggal' => \App\Support\WaktuBisnis::lokal($lead->created_at)->locale('id')->translatedFormat('d M Y'),
            'keteranganTanggal' => 'Pukul '.\App\Support\WaktuBisnis::lokal($lead->created_at)->format('H.i'),
            'nilai' => $lead->jenis === \App\Models\Lead::JENIS_KONTAK ? $lead->label_jenis : $lead->label_jenis.', '.$lead->items_count.' item',
            'status' => $lead->label_status,
            'statusKelas' => $warnaStatus[$lead->status] ?? 'bg-slate-100 text-slate-600',
            'peringatan' => null,
        ]);

        $kartuStatus = collect(\App\Models\Lead::STATUSES)->map(fn (string $label, string $kode) => [
            'label' => $label,
            'jumlah' => (int) ($ringkasan[$kode] ?? 0),
            'peringatan' => $kode === \App\Models\Lead::STATUS_BARU,
        ])->all();

        $isian = 'mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300';
        $label = 'text-xs font-bold uppercase tracking-[0.12em] text-slate-500';
    @endphp

    <x-daftar-dokumen
        kategori="Pelanggan"
        judul="Lead Log"
        deskripsi="Permintaan penawaran dari keranjang RFQ publik dan pesan dari form Kontak tercatat di sini."
        satuan="lead"
        rute="admin.leads.index"
        :ringkasan="$kartuStatus"
        :total="$ringkasan->sum()"
        cari-contoh="Kode, nama, perusahaan, atau no. HP"
        kolom-nomor="Kode"
        kolom-customer="Pemohon"
        kolom-tanggal="Masuk"
        kolom-nilai="Permintaan"
        :nomor-satu-baris="true"
        :baris="$baris"
        :halaman="$leads"
        petunjuk-kosong="Lead masuk dengan sendirinya saat pengunjung mengirim permintaan penawaran atau pesan dari situs."
        :filter-tambahan="['jenis', 'dari', 'sampai']"
        kelas-filter="md:grid-cols-2 md:[&>div:first-of-type]:col-span-2 md:[&>button]:col-span-2 xl:grid-cols-[repeat(4,minmax(0,1fr))_auto] xl:[&>div:first-of-type]:col-span-5 xl:[&>button]:col-span-1"
    >
        <div>
            <label for="jenis" class="{{ $label }}">Jenis</label>
            <select id="jenis" name="jenis" class="{{ $isian }}">
                <option value="">Semua jenis</option>
                @foreach (\App\Models\Lead::JENIS as $kode => $namaJenis)
                    <option value="{{ $kode }}" @selected(request('jenis') === $kode)>{{ $namaJenis }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="dari" class="{{ $label }}">Dari tanggal</label>
            <input id="dari" type="date" name="dari" value="{{ request('dari') }}" class="{{ $isian }}">
        </div>
        <div>
            <label for="sampai" class="{{ $label }}">Sampai tanggal</label>
            <input id="sampai" type="date" name="sampai" value="{{ request('sampai') }}" class="{{ $isian }}">
        </div>
    </x-daftar-dokumen>
@endsection
