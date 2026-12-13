@php
    $baru = ! $akun->exists;
    $akunSendiri = $akun->is(auth()->user());
    $input = 'mt-2 block min-h-11 w-full rounded-lg border bg-white px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300';
    $fields = [
        ['name' => 'namapetugas', 'label' => 'Nama lengkap', 'type' => 'text', 'autocomplete' => 'off', 'maxlength' => 255],
        ['name' => 'email', 'label' => 'Email (dipakai untuk masuk)', 'type' => 'email', 'autocomplete' => 'off', 'maxlength' => 255],
        ['name' => 'notelp', 'label' => 'Nomor telepon', 'type' => 'tel', 'autocomplete' => 'off', 'maxlength' => 20],
    ];
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    @foreach ($fields as $field)
        <div>
            <label for="{{ $field['name'] }}" class="text-sm font-bold text-[#0b1f3a]">{{ $field['label'] }}</label>
            <input id="{{ $field['name'] }}" name="{{ $field['name'] }}" type="{{ $field['type'] }}" value="{{ old($field['name'], $akun->{$field['name']}) }}" maxlength="{{ $field['maxlength'] }}" autocomplete="{{ $field['autocomplete'] }}" required
                @error($field['name']) aria-invalid="true" aria-describedby="{{ $field['name'] }}-error" @enderror
                class="{{ $input }} @error($field['name']) border-red-500 @else border-slate-300 @enderror">
            @error($field['name'])<p id="{{ $field['name'] }}-error" class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
        </div>
    @endforeach

    <div>
        @if ($akunSendiri)
            <p class="text-sm font-bold text-[#0b1f3a]">Peran</p>
            <input type="hidden" name="role" value="{{ $akun->role }}">
            <p class="mt-2 flex min-h-11 items-center rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm font-semibold text-slate-700">{{ \App\Models\Petugas::ROLES[$akun->role] ?? $akun->role }}</p>
            <p class="mt-1 text-sm text-slate-600">Peran akun sendiri tidak dapat diubah.</p>
        @else
            <label for="role" class="text-sm font-bold text-[#0b1f3a]">Peran</label>
            <select id="role" name="role" required @error('role') aria-invalid="true" aria-describedby="role-error" @enderror class="{{ $input }} @error('role') border-red-500 @else border-slate-300 @enderror">
                <option value="">Pilih peran</option>
                @foreach (\App\Models\Petugas::rolesDikelolaAdmin() as $value => $label)
                    <option value="{{ $value }}" @selected(old('role', $akun->role) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('role')<p id="role-error" class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
        @endif
    </div>

    <div>
        <label for="password" class="text-sm font-bold text-[#0b1f3a]">{{ $baru ? 'Password' : 'Password baru (boleh kosong)' }}</label>
        <input id="password" name="password" type="password" autocomplete="new-password" @required($baru)
            aria-describedby="password-hint @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror
            class="{{ $input }} @error('password') border-red-500 @else border-slate-300 @enderror">
        <p id="password-hint" class="mt-1 text-sm text-slate-600">Minimal 8 karakter, berisi huruf dan angka.{{ $baru ? '' : ' Kosongkan jika tidak diganti.' }}</p>
        @error('password')<p id="password-error" class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="password_confirmation" class="text-sm font-bold text-[#0b1f3a]">Ulangi password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" @required($baru) class="{{ $input }} border-slate-300">
    </div>
</div>

<div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-200 pt-5">
    <a href="{{ route('admin.petugas.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-5 text-sm font-bold text-[#0b1f3a] hover:border-[#0b1f3a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Batal</a>
    <button type="submit" class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-lg bg-red-600 px-5 text-sm font-bold text-white transition hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 disabled:cursor-not-allowed disabled:opacity-60">{{ $baru ? 'Buat akun' : 'Simpan perubahan' }}</button>
</div>
