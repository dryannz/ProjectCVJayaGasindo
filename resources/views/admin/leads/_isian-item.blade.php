{{-- Isian khusus satu item lead, dipakai di detail lead dan halaman buat quotation. --}}
@if ($item->isianKhusus() !== [])
    <dl class="mt-2 space-y-1 text-sm">
        @foreach ($item->isianKhusus() as $label => $nilai)
            <div>
                <dt class="inline text-slate-500">{{ $label }}:</dt>
                <dd class="inline whitespace-pre-line break-words font-semibold text-slate-900">{{ $nilai }}</dd>
            </div>
        @endforeach
    </dl>
@endif

@if ($item->nama_foto_tangki)
    @php($urlFoto = route('admin.leads.foto-tangki', [$lead, $item->nama_foto_tangki]))
    <a href="{{ $urlFoto }}" target="_blank" rel="noopener" class="mt-2 inline-block rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">
        <img src="{{ $urlFoto }}" alt="Foto tangki untuk {{ $item->nama_barang }}, buka ukuran penuh" width="160" height="120" loading="lazy" class="h-30 w-40 rounded-lg border border-slate-200 object-cover hover:border-[#0b1f3a]">
    </a>
@endif
