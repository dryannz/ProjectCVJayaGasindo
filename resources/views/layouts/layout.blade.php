<!DOCTYPE html>
<html lang="id" class="scroll-smooth motion-reduce:scroll-auto">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $judul = ($title ?? 'Company Profile').' | '.config('perusahaan.nama');
        $deskripsi = \App\Support\Seo::deskripsi($description ?? null);
        $urlHalaman = \App\Support\Seo::url(request()->path());
        $gambarBagikan = ($ogImage ?? null) ?: \App\Support\Seo::logo();
    @endphp
    <meta name="description" content="{{ $deskripsi }}">
    @if ($noindex ?? false)
        <meta name="robots" content="noindex, nofollow">
    @else
        {{-- Tanpa query string: hasil filter dan pencarian menunjuk ke halaman utamanya. --}}
        <link rel="canonical" href="{{ $urlHalaman }}">
    @endif
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:site_name" content="{{ config('perusahaan.nama') }}">
    <meta property="og:title" content="{{ $judul }}">
    <meta property="og:description" content="{{ $deskripsi }}">
    <meta property="og:url" content="{{ $urlHalaman }}">
    <meta name="twitter:card" content="{{ ($ogImage ?? null) ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $judul }}">
    <meta name="twitter:description" content="{{ $deskripsi }}">
    @if ($gambarBagikan)
        <meta property="og:image" content="{{ $gambarBagikan }}">
        <meta name="twitter:image" content="{{ $gambarBagikan }}">
    @endif
    <meta name="theme-color" content="#0b1f3a">
    <title>{{ $judul }}</title>
    @foreach (array_filter([\App\Support\Seo::organisasi(), $dataProduk ?? null]) as $data)
        <script type="application/ld+json">{!! \App\Support\Seo::json($data) !!}</script>
    @endforeach
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 font-sans text-slate-800 antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-yellow-400 focus:px-4 focus:py-2 focus:font-bold">Lewati ke konten utama</a>
    <header class="sticky top-0 z-50 border-b border-white/10 bg-[#0b1f3a] text-white shadow-lg">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-4 lg:flex-nowrap lg:px-8"><a href="{{ route('home') }}" class="flex min-w-0 flex-1 items-center gap-3" aria-label="{{ config('perusahaan.nama') }} - Beranda"><x-logo class="h-11 w-11 rounded-xl text-xl" width="44" height="44" /><span class="min-w-0 text-xs font-extrabold uppercase leading-5 tracking-[0.08em] sm:text-base">{{ config('perusahaan.nama') }}</span></a>
            <nav class="order-3 grid w-full grid-cols-3 items-center text-xs font-semibold sm:flex sm:justify-between sm:text-sm lg:order-none lg:w-auto lg:shrink-0 lg:gap-1 xl:gap-2" aria-label="Navigasi utama">@foreach ([['home', 'Beranda', 'home'], ['about', 'Tentang Kami', 'about'], ['services', 'Layanan', 'services'], ['katalog.index', 'Katalog', 'katalog.*'], ['gallery', 'Galeri', 'gallery'], ['contact', 'Kontak', 'contact']] as [$route, $label, $match])<a href="{{ route($route) }}" class="inline-flex min-h-11 items-center justify-center whitespace-nowrap rounded-lg px-1.5 transition sm:px-3 hover:bg-white/10 hover:text-yellow-300 {{ request()->routeIs($match) ? 'bg-white/10 text-yellow-300' : 'text-slate-100' }}">{{ $label }}</a>@endforeach</nav>
            <a href="{{ route('rfq.index') }}" class="relative inline-flex min-h-11 shrink-0 items-center gap-2 rounded-lg border px-3 py-2 text-sm font-bold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-300 active:bg-yellow-500 active:text-[#0b1f3a] {{ request()->routeIs('rfq.*') ? 'border-yellow-400 bg-yellow-400 text-[#0b1f3a] hover:border-yellow-300 hover:bg-yellow-300' : 'border-yellow-400/60 text-yellow-300 hover:bg-yellow-400 hover:text-[#0b1f3a]' }}" @if (request()->routeIs('rfq.*')) aria-current="page" @endif aria-label="Keranjang RFQ, {{ $rfqCount }} item">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true">
                    <circle cx="9" cy="20" r="1.5" />
                    <circle cx="18" cy="20" r="1.5" />
                    <path d="M2 3h3l2.6 12.2a1 1 0 0 0 1 .8h9.3a1 1 0 0 0 1-.8L21 7H6" />
                </svg>
                <span class="hidden xl:inline">Keranjang RFQ</span>
                <span class="inline-flex min-w-6 items-center justify-center rounded-full bg-red-600 px-1.5 py-0.5 text-xs font-black text-white" data-rfq-count>{{ $rfqCount }}</span>
            </a>
        </div>
    </header>
    @if (session('rfq_added'))<div class="border-b border-emerald-200 bg-emerald-50" role="status">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm font-semibold text-emerald-900 lg:px-8"><span>{{ session('rfq_added') }}</span><a href="{{ route('rfq.index') }}" class="inline-flex min-h-10 items-center rounded-lg bg-emerald-700 px-4 font-bold text-white hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">Lihat keranjang</a></div>
    </div>@endif
    <main id="main-content">@yield('content')</main>
    <footer class="bg-[#0b1f3a] text-white">
        <div class="mx-auto grid max-w-7xl gap-8 px-5 py-12 sm:grid-cols-2 lg:grid-cols-3 lg:px-8">
            <div>
                <div class="mb-4 flex items-center gap-3"><x-logo class="h-10 w-10 rounded-lg" width="40" height="40" /><span class="font-bold">{{ config('perusahaan.nama') }}</span></div>
                <p class="max-w-sm text-sm leading-6 text-slate-300">{{ config('perusahaan.tagline') }}</p>
            </div>
            <div>
                <h2 class="mb-4 text-base font-bold">Navigasi</h2>
                <div class="grid gap-2 text-sm text-slate-300"><a class="hover:text-yellow-300" href="{{ route('about') }}">Tentang Kami</a><a class="hover:text-yellow-300" href="{{ route('services') }}">Layanan</a><a class="hover:text-yellow-300" href="{{ route('katalog.index') }}">Katalog</a><a class="hover:text-yellow-300" href="{{ route('gallery') }}">Galeri</a><a class="hover:text-yellow-300" href="{{ route('contact') }}">Hubungi Kami</a></div>
            </div>
            <div>
                <h2 class="mb-4 text-base font-bold">Hubungi Kami</h2>
                @php($tautanKontak = 'inline-flex min-h-11 items-center break-all hover:text-yellow-300 focus-visible:outline-2 focus-visible:outline-yellow-300')
                <ul class="text-sm leading-6 text-slate-300">
                    @if ($jam = \App\Support\Perusahaan::isi('jam_operasional'))<li>{{ $jam }}</li>@endif
                    @if ($telepon = \App\Support\Perusahaan::isi('telepon'))<li><a href="{{ \App\Support\Perusahaan::urlTelepon() }}" class="{{ $tautanKontak }}">Telepon: {{ $telepon }}</a></li>@endif
                    @if ($urlWhatsApp = \App\Support\Perusahaan::urlWhatsApp())<li><a href="{{ $urlWhatsApp }}" target="_blank" rel="noopener" class="{{ $tautanKontak }}">WhatsApp: {{ \App\Support\Perusahaan::isi('whatsapp') }}</a></li>@endif
                    @if ($email = \App\Support\Perusahaan::isi('email'))<li><a href="mailto:{{ $email }}" class="{{ $tautanKontak }}">Email: {{ $email }}</a></li>@endif
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10 px-5 py-5 text-center text-xs text-slate-400">© {{ date('Y') }} {{ config('perusahaan.nama') }}. Semua hak dilindungi.</div>
    </footer>
</body>

</html>