@extends('layouts.admin')

@section('title', 'Invoice')

@section('content')
    <div class="space-y-7">
        <section class="flex flex-col justify-between gap-5 rounded-[1.75rem] bg-[#0b1f3a] px-6 py-8 text-white shadow-xl shadow-[#0b1f3a]/15 sm:flex-row sm:items-end sm:px-9">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.16em] text-yellow-300">Dokumen penagihan</p>
                <h1 class="mt-3 text-3xl font-black leading-tight sm:text-5xl">Invoice</h1>
                <p class="mt-3 max-w-2xl text-sm leading-7 text-slate-300">Pantau tagihan yang berasal dari pengiriman barang dan pekerjaan jasa yang sudah selesai.</p>
            </div>
            <a href="{{ route('admin.po.index', ['status' => 'diproses']) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-yellow-400 px-5 py-3 text-sm font-black text-[#0b1f3a] transition hover:bg-yellow-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-300">Pilih PO untuk ditagihkan</a>
        </section>

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan invoice">
            <a href="{{ route('admin.invoice.index', ['status' => 'belum_lunas']) }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-[#0b1f3a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">
                <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Belum lunas</p>
                <p class="mt-3 text-3xl font-black text-[#0b1f3a]">{{ number_format((int) ($statusCounts[\App\Models\Invoice::STATUS_BELUM_LUNAS] ?? 0)) }}</p>
            </a>
            <a href="{{ route('admin.invoice.index', ['status' => 'lunas']) }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-[#0b1f3a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">
                <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Lunas</p>
                <p class="mt-3 text-3xl font-black text-[#0b1f3a]">{{ number_format((int) ($statusCounts[\App\Models\Invoice::STATUS_LUNAS] ?? 0)) }}</p>
            </a>
            <a href="{{ route('admin.invoice.index', ['status' => 'jatuh_tempo']) }}" class="rounded-2xl border border-red-200 bg-red-50 p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-red-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600">
                <p class="text-xs font-bold uppercase tracking-[0.12em] text-red-700">Jatuh tempo</p>
                <p class="mt-3 text-3xl font-black text-red-800">{{ number_format($overdueCount) }}</p>
            </a>
            <a href="{{ route('admin.invoice.index', ['status' => 'dibatalkan']) }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-[#0b1f3a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">
                <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Dibatalkan</p>
                <p class="mt-3 text-3xl font-black text-[#0b1f3a]">{{ number_format($cancelledCount) }}</p>
            </a>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="invoice-list-title">
            <div class="flex flex-col gap-4 border-b border-slate-200 p-5 sm:p-7 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-600">Daftar dokumen</p>
                    <h2 id="invoice-list-title" class="mt-2 text-2xl font-black text-[#0b1f3a]">Invoice tersimpan</h2>
                </div>
                <form method="GET" action="{{ route('admin.invoice.index') }}" class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_12rem_auto]" data-invoice-filter>
                    <div>
                        <label for="invoice-search" class="sr-only">Cari invoice</label>
                        <input id="invoice-search" name="q" value="{{ request('q') }}" placeholder="Nomor invoice, PO, atau customer" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">
                    </div>
                    <div>
                        <label for="invoice-status" class="sr-only">Filter status invoice</label>
                        <select id="invoice-status" name="status" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">
                            <option value="">Semua status</option>
                            <option value="belum_lunas" @selected(request('status') === 'belum_lunas')>Belum lunas</option>
                            <option value="lunas" @selected(request('status') === 'lunas')>Lunas</option>
                            <option value="jatuh_tempo" @selected(request('status') === 'jatuh_tempo')>Jatuh tempo</option>
                            <option value="dibatalkan" @selected(request('status') === 'dibatalkan')>Dibatalkan</option>
                        </select>
                    </div>
                    <button type="submit" class="min-h-11 rounded-lg bg-[#0b1f3a] px-4 text-sm font-bold text-white transition hover:bg-[#14345d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Terapkan</button>
                </form>
            </div>

            <div data-invoice-loading hidden class="border-b border-yellow-200 bg-yellow-50 px-5 py-3 text-sm font-semibold text-yellow-900" role="status">Memuat daftar invoice...</div>

            @if ($invoices->isEmpty())
                <div class="px-5 py-14 text-center">
                    <p class="font-bold text-[#0b1f3a]">Belum ada invoice yang cocok.</p>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Invoice dibuat dari PO yang memiliki item pengiriman aktif atau Work Order selesai.</p>
                </div>
            @else
                <div class="hidden overflow-x-auto lg:block">
                    <table class="w-full min-w-[980px] text-left text-sm">
                        <caption class="sr-only">Daftar invoice admin</caption>
                        <thead class="bg-[#0b1f3a] text-xs uppercase tracking-[0.12em] text-slate-200">
                            <tr>
                                <th class="px-5 py-4 font-bold">Nomor invoice</th>
                                <th class="px-5 py-4 font-bold">Customer</th>
                                <th class="px-5 py-4 font-bold">PO</th>
                                <th class="px-5 py-4 font-bold">Tanggal</th>
                                <th class="px-5 py-4 text-right font-bold">Total</th>
                                <th class="px-5 py-4 font-bold">Status</th>
                                <th class="px-5 py-4 text-right font-bold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($invoices as $invoice)
                                <tr class="align-top hover:bg-slate-50">
                                    <td class="px-5 py-4"><a href="{{ route('admin.invoice.show', $invoice) }}" class="break-all font-mono text-xs font-bold text-[#0b1f3a] underline decoration-yellow-400 decoration-2 underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">{{ $invoice->invno }}</a></td>
                                    <td class="px-5 py-4 font-semibold text-slate-800">{{ $invoice->po?->customer?->nama_pt ?? '-' }}</td>
                                    <td class="px-5 py-4"><a href="{{ route('admin.po.show', $invoice->po) }}" class="font-mono text-xs font-bold text-red-700 underline decoration-red-300 decoration-2 underline-offset-4">{{ $invoice->pono }}</a></td>
                                    <td class="px-5 py-4 text-slate-700">{{ $invoice->date?->translatedFormat('d M Y') }}</td>
                                    <td class="px-5 py-4 text-right font-black text-[#0b1f3a]">Rp {{ number_format((float) $invoice->total, 0, ',', '.') }}</td>
                                    <td class="px-5 py-4"><span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $invoice->status_class }}">{{ $invoice->label_status }}</span>@if ($invoice->isOverdue())<p class="mt-1 text-xs font-bold text-red-700">{{ $invoice->days_overdue }} hari terlambat</p>@endif</td>
                                    <td class="px-5 py-4 text-right"><a href="{{ route('admin.invoice.show', $invoice) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-3 text-sm font-bold text-[#0b1f3a] hover:border-[#0b1f3a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Buka detail</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="grid gap-3 p-4 lg:hidden">
                    @foreach ($invoices as $invoice)
                        <a href="{{ route('admin.invoice.show', $invoice) }}" class="block rounded-xl border border-slate-200 p-4 transition hover:-translate-y-0.5 hover:border-[#0b1f3a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">
                            <div class="flex flex-wrap items-start justify-between gap-3"><span class="max-w-[75%] break-all font-mono text-xs font-bold text-[#0b1f3a]">{{ $invoice->invno }}</span><span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $invoice->status_class }}">{{ $invoice->label_status }}</span></div>
                            <p class="mt-3 font-bold text-slate-900">{{ $invoice->po?->customer?->nama_pt ?? '-' }}</p>
                            <div class="mt-2 flex flex-wrap justify-between gap-2 text-sm text-slate-600"><span>{{ $invoice->pono }} - {{ $invoice->date?->translatedFormat('d M Y') }}</span><strong class="text-[#0b1f3a]">Rp {{ number_format((float) $invoice->total, 0, ',', '.') }}</strong></div>
                            @if ($invoice->isOverdue())<p class="mt-2 text-xs font-bold text-red-700">Jatuh tempo {{ $invoice->days_overdue }} hari lalu</p>@endif
                        </a>
                    @endforeach
                </div>

                <div class="border-t border-slate-200 px-5 py-4 sm:px-7">{{ $invoices->links() }}</div>
            @endif
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelector('[data-invoice-filter]')?.addEventListener('submit', (event) => {
            const form = event.currentTarget;
            const button = form.querySelector('button[type="submit"]');
            const loading = document.querySelector('[data-invoice-loading]');

            if (button) {
                button.disabled = true;
                button.textContent = 'Memuat...';
            }

            if (loading) {
                loading.hidden = false;
            }
        });
    </script>
@endpush
