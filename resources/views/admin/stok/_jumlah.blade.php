@php($status = $product->statusStok($threshold))
<p class="flex items-center gap-2">
    <span @class(['text-2xl font-black tabular-nums', 'text-red-700' => $status !== 'aman', 'text-[#0b1f3a]' => $status === 'aman'])>{{ number_format((int) $product->stok, 0, ',', '.') }}</span>
    @if ($status === 'habis')
        <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-bold text-red-800">Habis</span>
    @elseif ($status === 'menipis')
        <span class="rounded-full bg-yellow-100 px-2 py-1 text-xs font-bold text-yellow-900">Menipis</span>
    @endif
</p>
