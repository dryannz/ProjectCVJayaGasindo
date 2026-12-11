{{-- Logo perusahaan dari config('perusahaan.logo'). Tanpa file, tampil teks pengganti. --}}
@props(['teks' => 'MJ'])

@php
    $path = ltrim((string) config('perusahaan.logo'), '/\\');
    $file = $path === '' ? '' : public_path($path);
@endphp

@if ($file !== '' && is_file($file))
    <img src="{{ asset($path) }}?v={{ filemtime($file) }}" {{ $attributes->merge(['alt' => ''])->class('shrink-0 bg-white object-contain p-0.5') }}>
@elseif ($teks !== null)
    <span {{ $attributes->except(['alt', 'width', 'height'])->class('flex shrink-0 items-center justify-center bg-yellow-400 font-black text-[#0b1f3a]') }} aria-hidden="true">{{ $teks }}</span>
@endif
