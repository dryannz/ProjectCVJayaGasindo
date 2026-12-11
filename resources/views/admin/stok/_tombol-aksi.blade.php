@foreach (['masuk' => 'Stok masuk', 'koreksi' => 'Koreksi'] as $action => $label)
    <button type="button" data-stock-open="{{ $action }}" data-product-id="{{ $product->idbarangjasa }}" data-product-name="{{ $product->nama_barang }}" data-product-stock="{{ (int) $product->stok }}" aria-haspopup="dialog" @class([
        'min-h-11 rounded-lg px-4 text-sm font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]',
        'bg-[#0b1f3a] text-white hover:bg-[#15345d]' => $action === 'masuk',
        'border border-slate-400 bg-white text-[#0b1f3a] hover:bg-slate-50' => $action === 'koreksi',
    ])>{{ $label }}<span class="sr-only"> {{ $product->nama_barang }}</span></button>
@endforeach
