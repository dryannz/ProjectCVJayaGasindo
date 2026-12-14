@extends('layouts.admin')

@section('title', 'Akun Petugas')

@section('content')
    @php
        $select = 'mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300';
    @endphp

    <div class="space-y-7">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-700">Pengaturan</p>
                <h1 class="mt-2 text-3xl font-black text-[#0b1f3a] sm:text-4xl">Akun Petugas</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Siapa saja yang boleh masuk ke sistem dan apa perannya. Akun yang sudah tercatat pada transaksi tidak bisa dihapus, hanya dinonaktifkan.</p>
            </div>
            <a href="{{ route('admin.petugas.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-red-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600">Tambah akun</a>
        </div>

        @if ($jumlahAkunContoh > 0)
            <div class="rounded-xl border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm leading-6 text-yellow-900">
                <p class="font-bold">{{ $jumlahAkunContoh }} akun uji coba masih aktif.</p>
                <p>Sebelum dipakai sungguhan, edit akun tersebut dengan data asli atau nonaktifkan. Password akun pimpinan diganti sendiri oleh pimpinan di Profil Saya.</p>
            </div>
        @endif

        <form method="GET" action="{{ route('admin.petugas.index') }}#daftar" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_auto] lg:items-end">
            <div>
                <label for="q" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Cari akun</label>
                <input id="q" name="q" value="{{ request('q') }}" placeholder="ID, nama, atau email" class="{{ $select }}">
            </div>
            <div>
                <label for="filter-role" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Peran</label>
                <select id="filter-role" name="role" class="{{ $select }}">
                    <option value="">Semua peran</option>
                    @foreach (\App\Models\Petugas::ROLES as $value => $label)
                        <option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-status" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Status</label>
                <select id="filter-status" name="status" class="{{ $select }}">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <button type="submit" class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-lg bg-[#0b1f3a] px-5 text-sm font-bold text-white transition hover:bg-[#132c4d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Cari</button>
        </form>

        <div id="daftar" class="scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <ul class="divide-y divide-slate-200">
                @forelse ($akunList as $akun)
                    <li class="grid gap-4 p-5 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_auto] lg:items-center">
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2 font-bold text-[#0b1f3a]">
                                <span class="break-words">{{ $akun->namapetugas }}</span>
                                @if ($akun->is(auth()->user()))<span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-700">Akun Anda</span>@endif
                                @if ($akun->isAkunContoh())<span class="rounded-md bg-yellow-100 px-2 py-0.5 text-xs font-bold text-yellow-900">Uji coba</span>@endif
                            </p>
                            <p class="mt-1 break-all text-sm text-slate-600">{{ $akun->email }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $akun->idpetugas }} · {{ $akun->notelp }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            <span class="font-bold text-[#0b1f3a]">{{ \App\Models\Petugas::ROLES[$akun->role] ?? $akun->role }}</span>
                            <span @class(['rounded-md px-2 py-0.5 text-xs font-bold', 'bg-emerald-100 text-emerald-800' => $akun->is_active, 'bg-slate-200 text-slate-700' => ! $akun->is_active])>{{ $akun->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </div>
                        <div class="flex flex-wrap gap-2 lg:w-72 lg:justify-end">
                            @include('admin.petugas._aksi')
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-14 text-center text-sm text-slate-600">
                        {{ $difilter ? 'Tidak ada akun yang cocok dengan pencarian ini.' : 'Tidak ada akun di halaman ini.' }}
                        <a href="{{ route('admin.petugas.index') }}" class="ml-1 inline-flex min-h-11 items-center font-bold text-red-700 underline focus-visible:outline-2 focus-visible:outline-red-600">Tampilkan semua akun</a>
                    </li>
                @endforelse
            </ul>

            @if ($akunList->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">{{ $akunList->links() }}</div>
            @endif
        </div>
    </div>
@endsection
