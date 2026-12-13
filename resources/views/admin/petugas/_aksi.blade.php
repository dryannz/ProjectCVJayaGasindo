@php
    $tombol = 'inline-flex min-h-11 cursor-pointer items-center rounded-lg border px-3 text-sm font-bold focus-visible:outline-2 focus-visible:outline-offset-2';
@endphp

@if ($akun->terlindungi())
    <p class="flex min-h-11 items-center text-sm text-slate-600">Pimpinan mengurus akunnya di Profil Saya.</p>
@else
    <a href="{{ route('admin.petugas.edit', $akun) }}" class="{{ $tombol }} border-slate-300 text-[#0b1f3a] hover:border-[#0b1f3a] focus-visible:outline-[#0b1f3a]">Edit<span class="sr-only"> akun {{ $akun->namapetugas }}</span></a>

    @unless ($akun->is(auth()->user()))
        <form method="POST" action="{{ route('admin.petugas.status', $akun) }}" @if ($akun->is_active) onsubmit="return confirm({{ Js::from('Nonaktifkan akun '.$akun->namapetugas.'? Orang ini tidak bisa masuk lagi sampai diaktifkan.') }});" @endif>
            @csrf
            @method('PATCH')
            <button type="submit" class="{{ $tombol }} border-slate-300 text-[#0b1f3a] hover:border-[#0b1f3a] focus-visible:outline-[#0b1f3a]">{{ $akun->is_active ? 'Nonaktifkan' : 'Aktifkan' }}<span class="sr-only"> akun {{ $akun->namapetugas }}</span></button>
        </form>

        @unless ($akun->punyaRiwayat())
            <form method="POST" action="{{ route('admin.petugas.destroy', $akun) }}" onsubmit="return confirm({{ Js::from('Hapus akun '.$akun->namapetugas.'? Tindakan ini tidak dapat dibatalkan.') }});">
                @csrf
                @method('DELETE')
                <button type="submit" class="{{ $tombol }} border-red-200 text-red-700 hover:border-red-500 hover:bg-red-50 focus-visible:outline-red-600">Hapus<span class="sr-only"> akun {{ $akun->namapetugas }}</span></button>
            </form>
        @endunless
    @endunless
@endif
