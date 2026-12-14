@extends('layouts.admin')

@section('title', 'Work Order')

@section('content')
    @php
        $baris = $workOrders->getCollection()->map(fn ($workOrder) => [
            'url' => route('admin.work-order.show', $workOrder),
            'nomor' => $workOrder->nomor_wo,
            'referensi' => $workOrder->po
                ? ['label' => $workOrder->pono, 'url' => route('admin.po.show', $workOrder->po)]
                : ['label' => $workOrder->pono ?: 'Tanpa PO', 'url' => null],
            'customer' => $workOrder->customer?->nama_pt ?? '-',
            'tanggal' => $workOrder->tanggal_terbit?->locale('id')->translatedFormat('d M Y') ?? '-',
            'keteranganTanggal' => match (true) {
                $workOrder->tanggal_selesai !== null => 'Selesai '.$workOrder->tanggal_selesai->locale('id')->translatedFormat('d M Y'),
                $workOrder->tanggal_mulai !== null => 'Mulai '.$workOrder->tanggal_mulai->locale('id')->translatedFormat('d M Y'),
                $workOrder->jadwal !== null => 'Jadwal '.$workOrder->jadwal->locale('id')->translatedFormat('d M Y'),
                default => null,
            },
            'nilai' => $workOrder->petugas?->namapetugas ?? 'Belum ditugaskan',
            'status' => $workOrder->label_status,
            'statusKelas' => $workOrder->status_class,
            'peringatan' => null,
        ]);

        $kartuStatus = collect($statuses)
            ->map(fn ($label, $kode) => ['label' => $label, 'jumlah' => (int) ($statusCounts[$kode] ?? 0)])
            ->all();
    @endphp

    <x-daftar-dokumen
        judul="Work Order"
        deskripsi="Pekerjaan jasa dari PO, status pelaksanaan, dan teknisi yang bertugas."
        satuan="Work Order"
        rute="admin.work-order.index"
        aksi-label="Buat Work Order dari PO"
        :aksi-url="route('admin.po.index', ['status' => 'diproses'])"
        :ringkasan="$kartuStatus"
        :total="array_sum(array_column($kartuStatus, 'jumlah'))"
        cari-contoh="Nomor WO, PO, atau customer"
        kolom-nilai="Teknisi"
        :baris="$baris"
        :halaman="$workOrders"
        petunjuk-kosong="Work Order dibuat dari detail PO yang memiliki item jasa dan berstatus Diproses atau Selesai."
        :filter-tambahan="['teknisi']"
    >
        <div>
            <label for="daftar-teknisi" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Teknisi</label>
            <select id="daftar-teknisi" name="teknisi" class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">
                <option value="">Semua teknisi</option>
                @foreach ($technicians as $technician)
                    <option value="{{ $technician->kode_url }}" @selected(request('teknisi') === $technician->kode_url)>{{ $technician->namapetugas }}{{ $technician->is_active ? '' : ' (nonaktif)' }}</option>
                @endforeach
            </select>
        </div>
    </x-daftar-dokumen>
@endsection
