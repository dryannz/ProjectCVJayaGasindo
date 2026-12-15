@extends('layouts.layout', ['title' => 'Kontak', 'description' => 'Hubungi ' . config('perusahaan.nama') . ' untuk kebutuhan gas industri atau instalasi: kirim pesan, WhatsApp, atau lihat lokasi kami.'])

@section('content')
<section class="bg-[#0b1f3a] py-16 text-white">
    <div class="mx-auto max-w-7xl px-5 lg:px-8">
        <p class="text-sm font-bold uppercase tracking-widest text-yellow-300">Mari berdiskusi</p>
        <h1 class="mt-3 text-4xl font-black sm:text-5xl">Hubungi Kami</h1>
        <p class="mt-5 max-w-2xl text-lg leading-8 text-slate-300">Ceritakan kebutuhan gas industri atau instalasi Anda kepada tim kami.</p>
    </div>
</section>

<section class="mx-auto grid max-w-7xl gap-10 px-5 py-16 lg:grid-cols-2 lg:px-8">
    <div class="rounded-2xl bg-white p-6 shadow-sm sm:p-8">
        <h2 class="text-2xl font-black text-[#0b1f3a]">Kirim pesan</h2>

        @if (session('success'))
            <div class="mt-5 rounded-lg bg-green-50 p-4 text-sm text-green-700">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="mt-5 rounded-lg bg-red-50 p-4 text-sm text-red-700">Mohon periksa kembali data yang Anda isi.</div>
        @endif

        <form action="{{ route('contact.submit') }}" method="POST" class="mt-6 space-y-5">
            @csrf
            <div>
                <label for="name" class="mb-2 block text-sm font-bold">Nama</label>
                <input id="name" name="name" value="{{ old('name') }}" required class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none focus:border-red-600 focus:ring-2 focus:ring-red-100">
            </div>
            <div>
                <label for="phone" class="mb-2 block text-sm font-bold">No HP</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none focus:border-red-600 focus:ring-2 focus:ring-red-100">
            </div>
            <div>
                <label for="message" class="mb-2 block text-sm font-bold">Pesan</label>
                <textarea id="message" name="message" rows="5" required class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none focus:border-red-600 focus:ring-2 focus:ring-red-100">{{ old('message') }}</textarea>
            </div>
            {{-- Honeypot anti-bot: disembunyikan dari pengguna dan pembaca layar. --}}
            <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true">
                <label for="website">Jangan diisi</label>
                <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
            </div>
            <button class="w-full rounded-lg bg-yellow-400 px-5 py-3 font-extrabold text-[#0b1f3a] transition hover:bg-yellow-300">Kirim Pesan</button>
        </form>
    </div>

    <div>
        <div class="rounded-2xl bg-slate-100 p-6 sm:p-8">
            <h2 class="text-2xl font-black text-[#0b1f3a]">Informasi kontak</h2>
            @php($tautanKontak = 'inline-flex min-h-11 items-center break-all font-semibold text-[#0b1f3a] underline hover:text-red-700 focus-visible:outline-2 focus-visible:outline-[#0b1f3a]')
            <dl class="mt-6 space-y-4 text-slate-600">
                @if ($alamat = \App\Support\Perusahaan::isi('alamat'))<div><dt class="font-bold text-[#0b1f3a]">Alamat</dt><dd>{{ $alamat }}</dd></div>@endif
                @if ($telepon = \App\Support\Perusahaan::isi('telepon'))<div><dt class="font-bold text-[#0b1f3a]">Telepon</dt><dd><a href="{{ \App\Support\Perusahaan::urlTelepon() }}" class="{{ $tautanKontak }}">{{ $telepon }}</a></dd></div>@endif
                @if ($urlWhatsApp = \App\Support\Perusahaan::urlWhatsApp())<div><dt class="font-bold text-[#0b1f3a]">WhatsApp</dt><dd><a href="{{ $urlWhatsApp }}" target="_blank" rel="noopener" class="{{ $tautanKontak }}">{{ \App\Support\Perusahaan::isi('whatsapp') }}</a></dd></div>@endif
                @if ($email = \App\Support\Perusahaan::isi('email'))<div><dt class="font-bold text-[#0b1f3a]">Email</dt><dd><a href="mailto:{{ $email }}" class="{{ $tautanKontak }}">{{ $email }}</a></dd></div>@endif
                @if ($jam = \App\Support\Perusahaan::isi('jam_operasional'))<div><dt class="font-bold text-[#0b1f3a]">Jam operasional</dt><dd>{{ $jam }}</dd></div>@endif
            </dl>
        </div>
        @if ($urlPeta = \App\Support\Perusahaan::urlPeta())
            <div class="mt-6 overflow-hidden rounded-2xl bg-slate-200">
                <iframe title="Peta lokasi {{ config('perusahaan.nama') }}" src="{{ $urlPeta }}" class="h-72 w-full border-0" loading="lazy" width="600" height="288"></iframe>
            </div>
        @endif
    </div>
</section>
@endsection