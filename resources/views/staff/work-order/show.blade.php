@extends('layouts.staff')

@section('title', 'Detail '.$workOrder->nomor_wo)

@section('content')
    <div class="space-y-6">
        <div>
            <a href="{{ route('teknisi.work-order') }}" class="inline-flex min-h-11 items-center font-bold text-red-700 underline decoration-red-300 decoration-2 underline-offset-4 hover:text-red-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Kembali ke daftar Work Order</a>
            <p class="mt-5 text-sm font-bold uppercase tracking-[0.15em] text-red-600">Pekerjaan saya</p>
            <div class="mt-2 flex flex-col justify-between gap-4 sm:flex-row sm:items-start"><div><h1 class="break-words font-mono text-2xl font-black text-[#0b1f3a] sm:text-4xl">{{ $workOrder->nomor_wo }}</h1><p class="mt-2 text-sm text-slate-600">PO {{ $workOrder->pono }} · {{ $workOrder->customer?->nama_pt ?? '-' }}</p></div><span class="inline-flex w-fit rounded-full px-4 py-2 text-sm font-black {{ $workOrder->status_class }}">{{ $workOrder->label_status }}</span></div>
        </div>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('teknisi.work-order.pdf', $workOrder) }}" class="inline-flex min-h-11 items-center rounded-lg border border-[#0b1f3a] px-4 text-sm font-bold text-[#0b1f3a] hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Unduh PDF</a>
            <a href="{{ route('teknisi.work-order.pdf', ['workOrder' => $workOrder, 'tampil' => 1]) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center rounded-lg bg-[#0b1f3a] px-4 text-sm font-bold text-white hover:bg-[#14345d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Lihat PDF</a>
        </div>

        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" aria-label="Data pekerjaan">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Tanggal terbit</p><p class="mt-3 font-black text-[#0b1f3a]">{{ $workOrder->tanggal_terbit?->translatedFormat('d F Y') }}</p></div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Lokasi pekerjaan</p><p class="mt-3 font-black text-[#0b1f3a]">{{ $workOrder->lokasi_pekerjaan }}</p></div>
            <div class="rounded-2xl border border-yellow-200 bg-yellow-50 p-5 shadow-sm"><p class="text-xs font-bold uppercase tracking-[0.12em] text-yellow-900">Qty item jasa</p><p class="mt-3 font-black text-[#0b1f3a]">{{ $workOrder->details->sum('qty') }}</p></div>
        </section>

        <section class="grid gap-6 lg:grid-cols-[minmax(0,1.2fr)_minmax(20rem,0.8fr)]">
            <div class="space-y-6">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7"><h2 class="text-xl font-black text-[#0b1f3a]">Item pekerjaan</h2><div class="mt-5 space-y-3">@forelse ($workOrder->details as $detail)<div class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 p-4"><span class="font-semibold text-slate-800">{{ $detail->nama_barang }}</span><span class="font-black text-[#0b1f3a]">{{ $detail->qty }}</span></div>@empty<p class="text-sm text-slate-500">Belum ada item pekerjaan.</p>@endforelse</div></section>
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7"><h2 class="text-xl font-black text-[#0b1f3a]">Uraian pekerjaan</h2><p class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-700">{{ $workOrder->uraian_pekerjaan }}</p>@if ($workOrder->keluhan_tangki)<h3 class="mt-6 text-sm font-bold text-[#0b1f3a]">Keluhan tangki</h3><p class="mt-2 whitespace-pre-line text-sm leading-7 text-slate-700">{{ $workOrder->keluhan_tangki }}</p>@endif</section>
                @if ($workOrder->catatan_admin)<section class="rounded-2xl border border-yellow-200 bg-yellow-50 p-5 sm:p-7"><h2 class="text-xl font-black text-[#0b1f3a]">Catatan admin</h2><p class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-800">{{ $workOrder->catatan_admin }}</p></section>@endif
            </div>

            <div class="space-y-6">
                @if ($workOrder->status === \App\Models\WorkOrder::STATUS_DITUGASKAN)
                    <section class="rounded-2xl border border-yellow-200 bg-yellow-50 p-5 sm:p-7"><h2 class="text-xl font-black text-[#0b1f3a]">Mulai pekerjaan</h2><p class="mt-2 text-sm leading-6 text-slate-700">Simpan tanggal mulai dan catatan awal pekerjaan.</p><form method="POST" action="{{ route('teknisi.work-order.start', $workOrder) }}" class="mt-5 space-y-4">@csrf @method('PATCH')<div><label for="tanggal_mulai" class="text-sm font-bold text-[#0b1f3a]">Tanggal mulai</label><input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai', now()->format('Y-m-d')) }}" class="mt-2 block min-h-12 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300"></div><div><label for="start_catatan_teknisi" class="text-sm font-bold text-[#0b1f3a]">Catatan awal <span class="font-normal text-slate-500">(opsional)</span></label><textarea id="start_catatan_teknisi" name="catatan_teknisi" rows="4" maxlength="5000" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300"></textarea></div><button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-[#0b1f3a] px-4 text-sm font-bold text-white hover:bg-[#14345d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Mulai pekerjaan</button></form></section>
                @endif

                @if (in_array($workOrder->status, [\App\Models\WorkOrder::STATUS_DITUGASKAN, \App\Models\WorkOrder::STATUS_DIKERJAKAN], true))
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7"><h2 class="text-xl font-black text-[#0b1f3a]">Catatan teknisi</h2><form method="POST" action="{{ route('teknisi.work-order.notes', $workOrder) }}" class="mt-5 space-y-4">@csrf @method('PATCH')<textarea id="catatan_teknisi" name="catatan_teknisi" rows="6" required maxlength="5000" class="block w-full rounded-lg border border-slate-300 px-3 py-3 text-sm focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300" placeholder="Tulis perkembangan pekerjaan">{{ old('catatan_teknisi', $workOrder->catatan_teknisi) }}</textarea><button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-[#0b1f3a] px-4 text-sm font-bold text-[#0b1f3a] hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Simpan catatan</button></form></section>
                @endif

                @if ($workOrder->status === \App\Models\WorkOrder::STATUS_DIKERJAKAN)
                    <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 sm:p-7"><h2 class="text-xl font-black text-[#0b1f3a]">Selesaikan pekerjaan</h2><p class="mt-2 text-sm leading-6 text-slate-700">Tanggal BAST tidak boleh lebih awal dari tanggal selesai.</p><form method="POST" action="{{ route('teknisi.work-order.complete', $workOrder) }}" class="mt-5 space-y-4">@csrf @method('PATCH')<div><label for="tanggal_selesai" class="text-sm font-bold text-[#0b1f3a]">Tanggal selesai</label><input id="tanggal_selesai" name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai', now()->format('Y-m-d')) }}" required class="mt-2 block min-h-12 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300"></div><div><label for="tanggal_bast" class="text-sm font-bold text-[#0b1f3a]">Tanggal BAST</label><input id="tanggal_bast" name="tanggal_bast" type="date" value="{{ old('tanggal_bast', now()->format('Y-m-d')) }}" required class="mt-2 block min-h-12 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300"></div><div><label for="complete_catatan_teknisi" class="text-sm font-bold text-[#0b1f3a]">Catatan akhir <span class="font-normal text-slate-500">(opsional)</span></label><textarea id="complete_catatan_teknisi" name="catatan_teknisi" rows="4" maxlength="5000" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">{{ old('catatan_teknisi', $workOrder->catatan_teknisi) }}</textarea></div><button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-emerald-700 px-4 text-sm font-bold text-white hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">Tandai selesai</button></form></section>
                @endif

                @if ($workOrder->tanggal_mulai || $workOrder->tanggal_selesai || $workOrder->tanggal_bast)
                    <section class="rounded-2xl border border-slate-200 bg-slate-50 p-5 sm:p-7"><h2 class="text-xl font-black text-[#0b1f3a]">Jejak waktu</h2><dl class="mt-4 space-y-3 text-sm">@if ($workOrder->tanggal_mulai)<div class="flex justify-between gap-4"><dt class="text-slate-500">Mulai</dt><dd class="font-semibold text-slate-800">{{ $workOrder->tanggal_mulai->translatedFormat('d F Y') }}</dd></div>@endif @if ($workOrder->tanggal_selesai)<div class="flex justify-between gap-4"><dt class="text-slate-500">Selesai</dt><dd class="font-semibold text-slate-800">{{ $workOrder->tanggal_selesai->translatedFormat('d F Y') }}</dd></div>@endif @if ($workOrder->tanggal_bast)<div class="flex justify-between gap-4"><dt class="text-slate-500">BAST</dt><dd class="font-semibold text-slate-800">{{ $workOrder->tanggal_bast->translatedFormat('d F Y') }}</dd></div>@endif</dl></section>
                @endif
            </div>
        </section>
    </div>
@endsection
