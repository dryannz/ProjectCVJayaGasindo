@extends('layouts.admin')

@section('title', 'Detail '.$invoice->invno)

@section('content')
    <div class="space-y-6">
        <section class="flex flex-col justify-between gap-5 rounded-[1.75rem] bg-[#0b1f3a] px-6 py-8 text-white shadow-xl shadow-[#0b1f3a]/15 sm:flex-row sm:items-end sm:px-9">
            <div>
                <a href="{{ route('admin.invoice.index') }}" class="inline-flex min-h-11 items-center font-bold text-yellow-300 underline decoration-yellow-300 decoration-2 underline-offset-4 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-300">Kembali ke daftar invoice</a>
                <p class="mt-5 text-sm font-bold uppercase tracking-[0.16em] text-yellow-300">Detail invoice</p>
                <h1 class="mt-3 break-all font-mono text-2xl font-black sm:text-4xl">{{ $invoice->invno }}</h1>
                <p class="mt-3 text-sm text-slate-300">PO {{ $invoice->pono }} - {{ $invoice->po?->customer?->nama_pt ?? 'Customer tidak tersedia' }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <span class="inline-flex min-h-11 items-center rounded-full px-4 py-2 text-sm font-black {{ $invoice->status_class }}">{{ $invoice->label_status }}</span>
                <a href="{{ route('admin.invoice.pdf', $invoice) }}" class="inline-flex min-h-11 items-center rounded-lg border border-white/30 px-4 text-sm font-bold text-white hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-300">Unduh PDF</a>
                <a href="{{ route('admin.invoice.pdf', ['invoice' => $invoice, 'tampil' => 1]) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center rounded-lg bg-yellow-300 px-4 text-sm font-bold text-[#0b1f3a] hover:bg-yellow-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-300">Lihat PDF</a>
                @if ($invoice->canEdit())
                    <a href="{{ route('admin.invoice.edit', $invoice) }}" class="inline-flex min-h-11 items-center rounded-lg border border-white/30 px-4 text-sm font-bold text-white hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-300">Edit invoice</a>
                @endif
            </div>
        </section>

        @if ($invoice->isOverdue())
            <section class="rounded-2xl border border-red-200 bg-red-50 p-5" role="status">
                <p class="font-black text-red-800">Invoice melewati jatuh tempo {{ $invoice->days_overdue }} hari.</p>
                <p class="mt-1 text-sm leading-6 text-red-700">Jatuh tempo pada {{ $invoice->jatuh_tempo?->translatedFormat('d F Y') }}. Perbarui catatan pembayaran setelah menerima konfirmasi dari customer.</p>
            </section>
        @endif

        @if ($invoice->isCancelled())
            <section class="rounded-2xl border border-red-200 bg-red-50 p-5" role="alert">
                <p class="font-black text-red-800">Invoice ini dibatalkan.</p>
                <p class="mt-1 text-sm leading-6 text-red-700">{{ $invoice->alasan_batal }}</p>
                <p class="mt-1 text-xs text-red-700">Dibatalkan {{ $invoice->dibatalkan_at?->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB.</p>
            </section>
        @endif

        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Data ringkas invoice">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Tanggal invoice</p><p class="mt-3 font-black text-[#0b1f3a]">{{ $invoice->date?->translatedFormat('d F Y') }}</p></div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Jatuh tempo</p><p class="mt-3 font-black text-[#0b1f3a]">{{ $invoice->jatuh_tempo?->translatedFormat('d F Y') ?? 'Tidak ditentukan' }}</p></div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Termin</p><p class="mt-3 font-black text-[#0b1f3a]">{{ $invoice->syarat_pembayaran ?: 'Tidak diisi' }}</p></div>
            <div class="rounded-2xl border border-yellow-200 bg-yellow-50 p-5 shadow-sm"><p class="text-xs font-bold uppercase tracking-[0.12em] text-yellow-900">Total invoice</p><p class="mt-3 text-xl font-black text-[#0b1f3a]">Rp {{ number_format((float) $invoice->total, 0, ',', '.') }}</p></div>
        </section>

        @if (! $invoice->isCancelled())
            <section class="flex flex-wrap gap-3 rounded-2xl border border-yellow-200 bg-yellow-50 p-5" aria-label="Aksi pembayaran invoice">
                @if (! $invoice->isPaid())
                    <form method="POST" action="{{ route('admin.invoice.lunas', $invoice) }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="invoice-paid-date" class="text-xs font-bold uppercase tracking-[0.12em] text-yellow-900">Tanggal pembayaran</label>
                            <input id="invoice-paid-date" name="tgl_lunas" type="date" value="{{ old('tgl_lunas', \App\Support\WaktuBisnis::hariIni()->format('Y-m-d')) }}" class="mt-2 min-h-11 rounded-lg border border-yellow-300 bg-white px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300" required>
                        </div>
                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-[#0b1f3a] px-5 text-sm font-bold text-white transition hover:bg-[#14345d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Tandai sudah dibayar</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.invoice.reverse-payment', $invoice) }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="invoice-reverse-reason" class="text-xs font-bold uppercase tracking-[0.12em] text-yellow-900">Alasan pembatalan pelunasan</label>
                            <input id="invoice-reverse-reason" name="alasan" class="mt-2 min-h-11 min-w-[min(22rem,80vw)] rounded-lg border border-yellow-300 bg-white px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300" required>
                        </div>
                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-red-600 px-5 text-sm font-bold text-red-700 transition hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600">Batalkan pelunasan</button>
                    </form>
                @endif
                <details class="rounded-lg border border-yellow-300 bg-white">
                    <summary class="flex min-h-11 cursor-pointer items-center px-4 text-sm font-bold text-[#0b1f3a]">Batalkan invoice</summary>
                    <form method="POST" action="{{ route('admin.invoice.cancel', $invoice) }}" class="grid gap-3 border-t border-yellow-200 p-4">
                        @csrf
                        @method('PATCH')
                        <label for="invoice-cancel-reason" class="text-xs font-bold uppercase tracking-[0.12em] text-red-700">Alasan pembatalan</label>
                        <textarea id="invoice-cancel-reason" name="alasan" rows="3" class="min-w-[min(24rem,80vw)] rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-red-600 focus:ring-2 focus:ring-red-200" required></textarea>
                        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-red-600 px-4 text-sm font-bold text-white hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600">Simpan pembatalan</button>
                    </form>
                </details>
            </section>
        @endif

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="invoice-items-title">
            <div class="border-b border-slate-200 p-5 sm:p-7"><p class="text-sm font-bold uppercase tracking-[0.15em] text-red-700">Snapshot invoice</p><h2 id="invoice-items-title" class="mt-2 text-xl font-black text-[#0b1f3a]">Rincian item</h2></div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <caption class="sr-only">Rincian item invoice</caption>
                    <thead class="bg-[#0b1f3a] text-xs uppercase tracking-[0.12em] text-slate-200"><tr><th class="px-5 py-4 font-bold">Sumber</th><th class="px-5 py-4 font-bold">Item</th><th class="px-5 py-4 text-center font-bold">Qty</th><th class="px-5 py-4 text-right font-bold">Harga</th><th class="px-5 py-4 text-right font-bold">Jumlah</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($invoice->details as $detail)
                            @php
                                $source = $detail->detailSuratJalan?->suratJalan?->nosuratjalan ?? $detail->detailWorkOrder?->workOrder?->nomor_wo ?? 'Sumber tidak tersedia';
                                $sourceType = $detail->detail_surat_jalan_id !== null ? 'Surat Jalan' : 'Work Order';
                            @endphp
                            <tr class="align-top"><td class="px-5 py-4"><span class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">{{ $sourceType }}</span><p class="mt-2 break-all font-mono text-xs font-bold text-slate-500">{{ $source }}</p></td><td class="px-5 py-4"><p class="font-bold text-slate-900">{{ $detail->nama_barang }}</p><p class="mt-1 text-xs text-slate-500">{{ $detail->unit ?: 'Unit tidak diisi' }}</p></td><td class="px-5 py-4 text-center text-slate-700">{{ $detail->qty }}</td><td class="px-5 py-4 text-right text-slate-700">Rp {{ number_format((float) $detail->harga_satuan, 0, ',', '.') }}</td><td class="px-5 py-4 text-right font-bold text-slate-900">Rp {{ number_format((float) $detail->jumlah, 0, ',', '.') }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">Rincian invoice belum tersedia.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-50 text-sm"><tr><td colspan="4" class="px-5 py-2 text-right text-slate-500">Subtotal</td><td class="px-5 py-2 text-right font-bold">Rp {{ number_format((float) $invoice->subtotal, 0, ',', '.') }}</td></tr><tr><td colspan="4" class="px-5 py-2 text-right text-slate-500">Diskon{{ $invoice->diskon_persen !== null ? ' ('.$invoice->diskon_persen.'%)' : '' }}</td><td class="px-5 py-2 text-right font-bold">-Rp {{ number_format((float) $invoice->discount, 0, ',', '.') }}</td></tr><tr><td colspan="4" class="px-5 py-2 text-right text-slate-500">PPN{{ $invoice->kena_ppn ? ' ('.$invoice->ppn_persen.'%)' : '' }}</td><td class="px-5 py-2 text-right font-bold">Rp {{ number_format((float) $invoice->ppn, 0, ',', '.') }}</td></tr><tr><td colspan="4" class="px-5 py-2 text-right text-slate-500">PPh{{ $invoice->kena_pph ? ' ('.$invoice->pph_persen.'%)' : '' }}</td><td class="px-5 py-2 text-right font-bold">-Rp {{ number_format((float) $invoice->pph, 0, ',', '.') }}</td></tr><tr class="text-base"><td colspan="4" class="px-5 py-3 text-right font-black text-[#0b1f3a]">Total</td><td class="px-5 py-3 text-right font-black text-[#0b1f3a]">Rp {{ number_format((float) $invoice->total, 0, ',', '.') }}</td></tr></tfoot>
                </table>
            </div>
            <div class="border-t border-slate-200 bg-yellow-50 px-5 py-4 sm:px-7"><p class="text-xs font-bold uppercase tracking-[0.12em] text-yellow-900">Terbilang</p><p class="mt-2 text-sm font-bold leading-6 text-[#0b1f3a]">{{ \App\Support\Terbilang::make((int) $invoice->total) }}</p></div>
        </section>

        <section class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-700">Data penagihan</p>
                <h2 class="mt-2 text-xl font-black text-[#0b1f3a]">Informasi customer</h2>
                <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2"><div><dt class="text-slate-500">Customer</dt><dd class="mt-1 font-bold text-slate-900">{{ $invoice->po?->customer?->nama_pt ?? '-' }}</dd></div><div><dt class="text-slate-500">Attn</dt><dd class="mt-1 font-bold text-slate-900">{{ $invoice->attn ?: '-' }}</dd></div><div><dt class="text-slate-500">Proyek</dt><dd class="mt-1 font-bold text-slate-900">{{ $invoice->project ?: '-' }}</dd></div><div><dt class="text-slate-500">Lokasi</dt><dd class="mt-1 font-bold text-slate-900">{{ $invoice->location ?: '-' }}</dd></div><div><dt class="text-slate-500">Tanggal BAST</dt><dd class="mt-1 font-bold text-slate-900">{{ $invoice->tgl_bast?->translatedFormat('d F Y') ?? '-' }}</dd></div><div><dt class="text-slate-500">Dibuat oleh</dt><dd class="mt-1 font-bold text-slate-900">{{ $invoice->petugas?->namapetugas ?? $invoice->idpetugas }}</dd></div></dl>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div class="flex flex-wrap items-start justify-between gap-4"><div><p class="text-sm font-bold uppercase tracking-[0.15em] text-red-700">Catatan penerimaan</p><h2 class="mt-2 text-xl font-black text-[#0b1f3a]">Catatan pembayaran</h2></div>@if (! $invoice->isCancelled())<span class="text-xs font-semibold text-slate-500">{{ $invoice->isPaid() ? 'Dibayar pada '.($invoice->tgl_lunas?->translatedFormat('d F Y')) : 'Belum lunas' }}</span>@endif</div>
                @if (! $invoice->isCancelled())
                    <form method="POST" action="{{ route('admin.invoice.payment-note', $invoice) }}" class="mt-5 space-y-3">
                        @csrf
                        @method('PATCH')
                        <label for="payment-note" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Isi catatan</label>
                        <textarea id="payment-note" name="catatan_pembayaran" rows="5" class="block w-full rounded-lg border border-slate-300 px-3 py-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">{{ $invoice->catatan_pembayaran }}</textarea>
                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-[#0b1f3a] px-4 text-sm font-bold text-[#0b1f3a] hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Simpan catatan</button>
                    </form>
                @else
                    <p class="mt-5 whitespace-pre-line text-sm leading-7 text-slate-700">{{ $invoice->catatan_pembayaran ?: 'Tidak ada catatan pembayaran.' }}</p>
                @endif
            </div>
        </section>
    </div>
@endsection
