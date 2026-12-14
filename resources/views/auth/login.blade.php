<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="Halaman login petugas {{ config('perusahaan.nama') }}.">
    <meta name="theme-color" content="#0b1f3a">
    <title>Login Petugas | {{ config('perusahaan.nama') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-dvh flex-col bg-[#f7f4ec] font-sans text-slate-900 antialiased lg:grid lg:grid-cols-[minmax(0,1fr)_minmax(28rem,1fr)]">
    <a href="#login-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-yellow-400 focus:px-4 focus:py-3 focus:font-bold focus:text-[#071a31]">Lewati ke formulir login</a>

    <header class="flex flex-col bg-[#0b1f3a] px-5 py-4 text-white sm:px-8 lg:justify-between lg:gap-10 lg:px-14 lg:py-10">
        <a href="{{ route('home') }}" class="inline-flex min-h-11 w-fit items-center gap-3 rounded-xl text-white hover:text-yellow-300 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-yellow-300">
            <x-logo class="h-11 w-11 rounded-xl text-lg" width="44" height="44" />
            <span class="text-sm font-extrabold leading-5">{{ config('perusahaan.nama') }}</span>
        </a>

        <div class="hidden max-w-md lg:block">
            <span class="block h-1.5 w-16 rounded-full bg-yellow-400" aria-hidden="true"></span>
            <p class="mt-6 text-4xl font-black leading-tight xl:text-5xl">Portal petugas</p>
            <p class="mt-4 text-base leading-7 text-slate-300">Admin/Sales, Teknisi, dan Pimpinan masuk lewat halaman ini, lalu diarahkan ke area kerja masing-masing.</p>
        </div>

        <p class="hidden text-sm leading-6 text-slate-300 lg:block">Akun petugas dibuat oleh admin. Pendaftaran publik tidak tersedia.</p>
    </header>

    <div class="flex flex-1 flex-col justify-center px-5 py-8 sm:px-8 lg:py-6">
        <main id="login-content" class="mx-auto w-full max-w-md">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <h1 class="text-2xl font-black leading-tight text-[#0b1f3a] sm:text-3xl">Masuk ke ruang kerja</h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">Gunakan email dan password yang diberikan oleh admin.</p>

                @if ($errors->any())
                    <div id="login-error" class="mt-5 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
                        <p class="font-bold">Login belum berhasil.</p>
                        @foreach ($errors->all() as $error)
                            <p class="mt-1">{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('login.attempt') }}" data-submit-once class="mt-6 space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="block text-sm font-bold text-[#0b1f3a]">Email petugas</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" inputmode="email" required @if (! old('email')) autofocus @endif @if ($errors->has('email')) aria-invalid="true" aria-describedby="login-error" @endif class="mt-2 min-h-12 w-full rounded-xl border border-slate-500 bg-white px-4 text-base text-slate-900 outline-none focus:border-[#0b1f3a] focus:ring-4 focus:ring-yellow-300 aria-invalid:border-red-600">
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-bold text-[#0b1f3a]">Password</label>
                        <div class="relative mt-2">
                            <input id="password" name="password" type="password" autocomplete="current-password" required @if (old('email')) autofocus @endif @if ($errors->has('password')) aria-invalid="true" aria-describedby="login-error" @endif class="min-h-12 w-full rounded-xl border border-slate-500 bg-white pl-4 pr-32 text-base text-slate-900 outline-none focus:border-[#0b1f3a] focus:ring-4 focus:ring-yellow-300 aria-invalid:border-red-600">
                            <button type="button" data-password-toggle="#password" aria-controls="password" aria-label="Tampilkan password" class="absolute inset-y-0.5 right-1 min-h-11 rounded-lg px-3 text-sm font-bold text-[#0b1f3a] hover:bg-yellow-100 focus-visible:outline-2 focus-visible:outline-[#0b1f3a] active:bg-yellow-200">Tampilkan</button>
                        </div>
                    </div>

                    <label for="remember" class="flex min-h-11 w-fit items-center gap-3 text-sm text-slate-700">
                        <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember')) class="h-5 w-5 rounded border-slate-500 accent-[#0b1f3a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">
                        <span>Ingat saya di perangkat ini</span>
                    </label>

                    <button type="submit" data-busy-label="Memeriksa akun..." class="min-h-12 w-full rounded-xl bg-[#0b1f3a] px-5 py-3 text-base font-extrabold text-white transition-colors hover:bg-[#15345d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a] active:bg-[#071a31] disabled:bg-slate-600 motion-reduce:transition-none">Masuk ke area kerja</button>
                </form>

                {{-- Password diganti oleh admin lewat menu Akun Petugas; tautan ini hanya membuka percakapan ke admin. --}}
                @php
                    // Email ikut di pesan hanya setelah login gagal; sebelum mencoba dibiarkan kosong.
                    $emailGagal = $errors->any() && is_string(old('email')) ? old('email') : '';
                    $pesanLupa = 'Halo Admin, saya lupa password akun petugas. Email akun saya: ';
                    $waLupa = \App\Support\WhatsApp::urlPerusahaan($pesanLupa.$emailGagal);
                    $emailAdmin = \App\Support\Perusahaan::isi('email');
                    $urlLupa = $waLupa ?? ($emailAdmin ? 'mailto:'.$emailAdmin.'?subject='.rawurlencode('Lupa password akun petugas').'&body='.rawurlencode($pesanLupa.$emailGagal) : null);
                @endphp
                <p class="mt-4 flex flex-wrap items-center gap-x-1 text-sm leading-6 text-slate-600">
                    <span>Lupa password?</span>
                    @if ($urlLupa)
                        <a href="{{ $urlLupa }}" @if ($waLupa) target="_blank" rel="noopener" @endif @if ($waLupa && $emailGagal !== '') data-lupa-password="{{ $pesanLupa }}" @endif class="inline-flex min-h-11 items-center rounded-lg px-1 font-bold text-[#0b1f3a] underline decoration-red-500 decoration-2 underline-offset-4 hover:bg-yellow-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Hubungi admin lewat {{ $waLupa ? 'WhatsApp' : 'email' }}</a>
                    @else
                        <span>Hubungi admin.</span>
                    @endif
                </p>
            </div>
        </main>

        <footer class="mx-auto mt-4 w-full max-w-md text-center">
            <nav aria-label="Navigasi halaman login">
                <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-bold text-[#0b1f3a] underline decoration-red-500 decoration-2 underline-offset-4 hover:bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Kembali ke Beranda</a>
            </nav>
        </footer>
    </div>
</body>
</html>
