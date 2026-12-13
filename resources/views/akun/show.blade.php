@extends($layout)

@section('title', 'Profil Saya')

@section('content')
    @php
        // Class input dan tombol sama dengan admin/petugas/_form agar halamannya seragam.
        $input = 'mt-2 block min-h-11 w-full rounded-lg border bg-white px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300';
        $tombol = 'inline-flex min-h-11 cursor-pointer items-center justify-center rounded-lg bg-red-600 px-5 text-sm font-bold text-white transition hover:bg-red-700 active:bg-red-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 disabled:cursor-not-allowed disabled:opacity-60';
        $kartu = 'rounded-2xl border border-slate-200 bg-white p-5 shadow-sm';
        $dataDiri = [
            ['name' => 'namapetugas', 'label' => 'Nama', 'type' => 'text', 'autocomplete' => 'name', 'maxlength' => 255],
            ['name' => 'notelp', 'label' => 'Nomor telepon', 'type' => 'tel', 'autocomplete' => 'tel', 'maxlength' => 20],
        ];
        $password = [
            ['name' => 'current_password', 'label' => 'Password lama', 'autocomplete' => 'current-password', 'bantuan' => null],
            ['name' => 'password', 'label' => 'Password baru', 'autocomplete' => 'new-password', 'bantuan' => 'Minimal 8 karakter, berisi huruf dan angka, berbeda dari password lama.'],
            ['name' => 'password_confirmation', 'label' => 'Ulangi password baru', 'autocomplete' => 'new-password', 'bantuan' => null],
        ];
    @endphp

    <div class="mx-auto max-w-3xl space-y-7">
        <div>
            <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-700">Pengaturan</p>
            <h1 class="mt-2 text-3xl font-black text-[#0b1f3a] sm:text-4xl">Profil Saya</h1>
            <dl class="mt-3 flex flex-wrap gap-x-6 gap-y-1 text-sm">
                <div class="flex gap-1.5">
                    <dt class="text-slate-600">ID petugas</dt>
                    <dd class="font-bold text-[#0b1f3a]">{{ $akun->idpetugas }}</dd>
                </div>
                <div class="flex min-w-0 gap-1.5">
                    <dt class="text-slate-600">Email</dt>
                    <dd class="min-w-0 break-all font-bold text-[#0b1f3a]">{{ $akun->email }}</dd>
                </div>
                <div class="flex gap-1.5">
                    <dt class="text-slate-600">Peran</dt>
                    <dd class="font-bold text-[#0b1f3a]">{{ \App\Models\Petugas::ROLES[$akun->role] ?? $akun->role }}</dd>
                </div>
            </dl>
            <p class="mt-1 text-xs text-slate-600">Email dan peran tidak dapat diubah dari halaman ini.</p>
        </div>

        <div class="grid items-start gap-5 lg:grid-cols-2">
            <section class="{{ $kartu }}" aria-labelledby="data-akun">
                <h2 id="data-akun" class="text-lg font-black text-[#0b1f3a]">Data akun</h2>

                <form method="POST" action="{{ route('akun.update') }}" data-submit-once class="mt-4">
                    @csrf
                    @method('PUT')
                    <div class="space-y-4">
                        @foreach ($dataDiri as $field)
                            <div>
                                <label for="{{ $field['name'] }}" class="text-sm font-bold text-[#0b1f3a]">{{ $field['label'] }}</label>
                                <input id="{{ $field['name'] }}" name="{{ $field['name'] }}" type="{{ $field['type'] }}" value="{{ old($field['name'], $akun->{$field['name']}) }}" maxlength="{{ $field['maxlength'] }}" autocomplete="{{ $field['autocomplete'] }}" required
                                    @error($field['name']) aria-invalid="true" aria-describedby="{{ $field['name'] }}-error" @enderror
                                    class="{{ $input }} @error($field['name']) border-red-500 @else border-slate-300 @enderror">
                                @error($field['name'])<p id="{{ $field['name'] }}-error" class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-5 flex justify-end border-t border-slate-200 pt-4">
                        <button type="submit" data-busy-label="Menyimpan..." class="{{ $tombol }}">Simpan profil</button>
                    </div>
                </form>
            </section>

            <section class="{{ $kartu }}" aria-labelledby="ganti-password">
                <h2 id="ganti-password" class="text-lg font-black text-[#0b1f3a]">Ganti password</h2>

                <form method="POST" action="{{ route('akun.password') }}" data-submit-once class="mt-4">
                    @csrf
                    @method('PUT')
                    <div class="space-y-4">
                        @foreach ($password as $field)
                            @php
                                $keterangan = implode(' ', array_filter([
                                    $field['bantuan'] ? $field['name'].'-bantuan' : null,
                                    $errors->has($field['name']) ? $field['name'].'-error' : null,
                                ]));
                            @endphp
                            <div>
                                <label for="{{ $field['name'] }}" class="text-sm font-bold text-[#0b1f3a]">{{ $field['label'] }}</label>
                                <input id="{{ $field['name'] }}" name="{{ $field['name'] }}" type="password" autocomplete="{{ $field['autocomplete'] }}" required
                                    @if ($keterangan !== '') aria-describedby="{{ $keterangan }}" @endif
                                    @error($field['name']) aria-invalid="true" @enderror
                                    class="{{ $input }} @error($field['name']) border-red-500 @else border-slate-300 @enderror">
                                @if ($field['bantuan'])<p id="{{ $field['name'] }}-bantuan" class="mt-1 text-xs text-slate-600">{{ $field['bantuan'] }}</p>@endif
                                @error($field['name'])<p id="{{ $field['name'] }}-error" class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-3 text-xs text-slate-600">Perangkat lain yang masih masuk dengan akun ini akan dikeluarkan.</p>
                    <div class="mt-5 flex justify-end border-t border-slate-200 pt-4">
                        <button type="submit" data-busy-label="Mengganti..." class="{{ $tombol }}">Ganti password</button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection
