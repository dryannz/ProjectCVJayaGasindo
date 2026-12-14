@php
    $isEdit = $galeri !== null;
    $kelasIsian = 'mt-2 block w-full rounded-lg border border-slate-300 px-4 text-sm outline-none transition focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300';
@endphp

<form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" data-submit-once class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    @csrf
    @if ($formMethod !== 'POST')
        @method($formMethod)
    @endif

    <div>
        <label for="judul" class="text-sm font-bold text-[#0b1f3a]">Judul</label>
        <input id="judul" name="judul" value="{{ old('judul', $galeri?->judul) }}" required maxlength="150" aria-describedby="judul-bantuan" class="{{ $kelasIsian }} min-h-12">
        <p id="judul-bantuan" class="mt-2 text-xs leading-5 text-slate-500">Juga dipakai sebagai teks pengganti foto bagi pembaca layar dan mesin pencari, jadi sebutkan isi fotonya.</p>
        @error('judul')<p class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="keterangan" class="text-sm font-bold text-[#0b1f3a]">Keterangan <span class="font-normal text-slate-500">(opsional)</span></label>
        <textarea id="keterangan" name="keterangan" rows="3" maxlength="500" class="{{ $kelasIsian }} py-3">{{ old('keterangan', $galeri?->keterangan) }}</textarea>
        @error('keterangan')<p class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="foto" class="text-sm font-bold text-[#0b1f3a]">{{ $isEdit ? 'Ganti foto' : 'Foto' }} @if ($isEdit)<span class="font-normal text-slate-500">(opsional)</span>@endif</label>
        <img data-foto-pratinjau src="{{ $galeri?->urlFoto() }}" alt="{{ $isEdit ? 'Foto saat ini: '.$galeri->judul : 'Pratinjau foto yang dipilih' }}" class="mt-2 aspect-[4/3] w-full max-w-xs rounded-lg bg-slate-100 object-cover ring-1 ring-slate-200 {{ $isEdit ? '' : 'hidden' }}">
        <input id="foto" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp" @required(! $isEdit) data-foto-galeri aria-describedby="foto-bantuan" class="mt-2 block min-h-12 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-yellow-100 file:px-3 file:py-2 file:font-bold file:text-[#0b1f3a] focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">
        <p id="foto-bantuan" class="mt-2 text-xs leading-5 text-slate-500">JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</p>
        @error('foto')<p class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="tanggal" class="text-sm font-bold text-[#0b1f3a]">Tanggal pekerjaan</label>
            <input id="tanggal" name="tanggal" type="date" value="{{ old('tanggal', $isEdit ? $galeri->tanggal->toDateString() : $hariIni->toDateString()) }}" required class="{{ $kelasIsian }} min-h-12">
            @error('tanggal')<p class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="urutan" class="text-sm font-bold text-[#0b1f3a]">Urutan tampil <span class="font-normal text-slate-500">(opsional)</span></label>
            <input id="urutan" name="urutan" type="number" min="0" step="1" value="{{ old('urutan', $galeri?->urutan ?? 0) }}" aria-describedby="urutan-bantuan" class="{{ $kelasIsian }} min-h-12">
            <p id="urutan-bantuan" class="mt-2 text-xs leading-5 text-slate-500">Angka lebih kecil tampil lebih dulu.</p>
            @error('urutan')<p class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="flex items-start gap-3 rounded-xl bg-slate-50 p-4">
        <input type="hidden" name="is_active" value="0">
        <input id="is_active" name="is_active" value="1" type="checkbox" @checked(old('is_active', $galeri?->is_active ?? true)) class="mt-1 h-4 w-4 rounded border-slate-300 text-red-600 focus:ring-red-500">
        <div><label for="is_active" class="text-sm font-bold text-[#0b1f3a]">Tampilkan di halaman Galeri</label><p class="mt-1 text-xs leading-5 text-slate-500">Jika tidak dicentang, foto tetap tersimpan tetapi tidak tampil ke pengunjung.</p></div>
    </div>

    <div class="flex flex-wrap justify-end gap-3 border-t border-slate-200 pt-6">
        <a href="{{ route('admin.galeri.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-5 text-sm font-bold text-[#0b1f3a] hover:border-[#0b1f3a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a] active:bg-slate-50">Batal</a>
        <button type="submit" data-busy-label="Menyimpan..." class="inline-flex min-h-11 items-center rounded-lg bg-red-600 px-5 text-sm font-bold text-white hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 active:bg-red-800 disabled:bg-slate-400">{{ $isEdit ? 'Simpan perubahan' : 'Simpan foto' }}</button>
    </div>
</form>

@push('scripts')
    <script>
        (() => {
            const input = document.querySelector('[data-foto-galeri]');
            const pratinjau = document.querySelector('[data-foto-pratinjau]');

            input?.addEventListener('change', () => {
                const [berkas] = input.files;

                if (berkas) {
                    pratinjau.src = URL.createObjectURL(berkas);
                    pratinjau.classList.remove('hidden');
                }
            });
        })();
    </script>
@endpush
