@if ($paginator->hasPages())
    @php
        $item = 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border px-3 text-sm font-bold tabular-nums';
        $tautan = $item.' border-slate-300 bg-white text-[#0b1f3a] hover:border-[#0b1f3a] hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]';
        $mati = $item.' cursor-not-allowed border-slate-200 bg-slate-50 text-slate-500';
    @endphp

    <nav class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" aria-label="Navigasi halaman">
        <p class="text-sm text-slate-600">
            Menampilkan <span class="font-bold text-[#0b1f3a]">{{ $paginator->firstItem() ?? 0 }}</span> sampai <span class="font-bold text-[#0b1f3a]">{{ $paginator->lastItem() ?? 0 }}</span> dari <span class="font-bold text-[#0b1f3a]">{{ $paginator->total() }}</span>
        </p>

        <ul class="flex flex-wrap items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="{{ $mati }}" aria-disabled="true">Sebelumnya</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $tautan }}">Sebelumnya</a>
                @endif
            </li>

            {{-- Nomor halaman disembunyikan di layar kecil, diganti ringkasan "2 / 5". --}}
            <li class="px-2 text-sm font-bold tabular-nums text-slate-600 sm:hidden">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="hidden px-1 text-sm text-slate-600 sm:block" aria-hidden="true">{{ $element }}</li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li class="hidden sm:block">
                            @if ($page == $paginator->currentPage())
                                <span class="{{ $item }} border-[#0b1f3a] bg-[#0b1f3a] text-white" aria-current="page">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="{{ $tautan }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $tautan }}">Berikutnya</a>
                @else
                    <span class="{{ $mati }}" aria-disabled="true">Berikutnya</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
