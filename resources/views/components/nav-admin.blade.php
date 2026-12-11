@props(['item'])

@php($aktif = request()->routeIs($item['match']))

<a href="{{ route($item['route']) }}" @if ($aktif) aria-current="page" @endif {{ $attributes->class([
    'flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-bold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-300',
    'bg-yellow-400 text-[#0b1f3a]' => $aktif,
    'text-slate-200 hover:bg-white/10 hover:text-white' => ! $aktif,
]) }}>
    <span class="flex-1">{{ $item['label'] }}</span>
    @if (($item['badge'] ?? 0) > 0)
        <span class="inline-flex min-w-6 items-center justify-center rounded-full bg-red-600 px-1.5 py-0.5 text-xs font-black text-white" aria-label="{{ $item['badge'] }} baru">{{ $item['badge'] }}</span>
    @endif
</a>
