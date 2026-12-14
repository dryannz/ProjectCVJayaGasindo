{{-- Isian khusus per barang. Ikut terkirim bersama form-rfq lewat atribut form. --}}
@php
    $id = $produk->idbarangjasa;
    $jenis = $produk->jenisRfq();
    $kunci = fn (string $kolom): string => "items.{$id}.{$kolom}";
    $garis = fn (string $kolom): string => $errors->has("items.{$id}.{$kolom}") ? 'border-red-500' : 'border-slate-300';
    $kelas = 'mt-1 block min-h-11 w-full rounded-lg border bg-white px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300';
    $wajib = '<span class="text-red-600" aria-hidden="true">*</span>';
    $opsional = '<span class="font-normal text-slate-500">(opsional)</span>';
@endphp

<div class="mt-4 space-y-4 rounded-xl border border-slate-200 bg-white p-4">
    @if ($jenis === \App\Models\Kategori::JENIS_GAS)
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="satuan-{{ $id }}" class="block text-sm font-bold text-[#0b1f3a]">Satuan jumlah {!! $wajib !!}</label>
                <select id="satuan-{{ $id }}" name="items[{{ $id }}][satuan_qty]" form="form-rfq" required data-wajib="Pilih satuan jumlah: tabung atau m3." @if ($fokus === $kunci('satuan_qty')) autofocus @endif @error($kunci('satuan_qty')) aria-invalid="true" aria-describedby="satuan-{{ $id }}-error" @enderror class="{{ $kelas }} {{ $garis('satuan_qty') }}">
                    <option value="">Pilih satuan</option>
                    @foreach (\App\Models\LeadItem::SATUAN_QTY as $kode => $label)
                        <option value="{{ $kode }}" @selected(old($kunci('satuan_qty')) === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
                @error($kunci('satuan_qty'))<p id="satuan-{{ $id }}-error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="purity-{{ $id }}" class="block text-sm font-bold text-[#0b1f3a]">Purity level <span class="font-normal text-slate-500">(diisi jika ada)</span></label>
                <input id="purity-{{ $id }}" name="items[{{ $id }}][purity]" form="form-rfq" value="{{ old($kunci('purity')) }}" maxlength="50" placeholder="Misalnya 99,99%" @error($kunci('purity')) aria-invalid="true" aria-describedby="purity-{{ $id }}-error" @enderror class="{{ $kelas }} {{ $garis('purity') }}">
                @error($kunci('purity'))<p id="purity-{{ $id }}-error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
            </div>
        </div>
    @elseif ($jenis === \App\Models\Kategori::JENIS_INSTALASI)
        <div>
            <label for="survey-{{ $id }}" class="block text-sm font-bold text-[#0b1f3a]">Alamat survey {!! $wajib !!}</label>
            <textarea id="survey-{{ $id }}" name="items[{{ $id }}][alamat_survey]" form="form-rfq" rows="2" maxlength="500" required data-wajib="Alamat survey wajib diisi." @if ($fokus === $kunci('alamat_survey')) autofocus @endif @error($kunci('alamat_survey')) aria-invalid="true" aria-describedby="survey-{{ $id }}-error" @enderror class="{{ $kelas }} py-2 {{ $garis('alamat_survey') }}">{{ old($kunci('alamat_survey')) }}</textarea>
            @error($kunci('alamat_survey'))<p id="survey-{{ $id }}-error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
        </div>
    @else
        @php($metode = old($kunci('metode_penyerahan')))
        <fieldset @error($kunci('metode_penyerahan')) aria-describedby="metode-{{ $id }}-error" @enderror>
            <legend class="text-sm font-bold text-[#0b1f3a]">Metode penyerahan {!! $wajib !!}</legend>
            <div class="mt-1 flex flex-col gap-2 sm:flex-row">
                @foreach (\App\Models\LeadItem::METODE_PENYERAHAN as $kode => $label)
                    <label for="metode-{{ $id }}-{{ $kode }}" class="flex min-h-11 flex-1 items-center gap-2 rounded-lg border bg-white px-3 text-sm font-semibold text-[#0b1f3a] hover:border-[#0b1f3a] active:bg-slate-100 has-checked:border-[#0b1f3a] has-checked:bg-yellow-50 {{ $garis('metode_penyerahan') }}">
                        <input id="metode-{{ $id }}-{{ $kode }}" type="radio" name="items[{{ $id }}][metode_penyerahan]" value="{{ $kode }}" form="form-rfq" required data-wajib="Pilih metode penyerahan tangki." data-metode="jemput-{{ $id }}" @checked($metode === $kode) @if ($fokus === $kunci('metode_penyerahan') && $loop->first) autofocus @endif class="size-4 accent-[#0b1f3a]">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            @error($kunci('metode_penyerahan'))<p id="metode-{{ $id }}-error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
        </fieldset>

        {{-- Hanya diminta untuk metode Jemput; app.js mengatur tampil dan wajibnya. --}}
        <div id="jemput-{{ $id }}" @if ($metode !== \App\Models\LeadItem::METODE_JEMPUT) hidden @endif>
            <label for="alamat-jemput-{{ $id }}" class="block text-sm font-bold text-[#0b1f3a]">Alamat penjemputan {!! $wajib !!}</label>
            <textarea id="alamat-jemput-{{ $id }}" name="items[{{ $id }}][alamat_penjemputan]" form="form-rfq" rows="2" maxlength="500" @required($metode === \App\Models\LeadItem::METODE_JEMPUT) data-wajib="Alamat penjemputan wajib diisi untuk metode Jemput." @if ($fokus === $kunci('alamat_penjemputan')) autofocus @endif @error($kunci('alamat_penjemputan')) aria-invalid="true" aria-describedby="alamat-jemput-{{ $id }}-error" @enderror class="{{ $kelas }} py-2 {{ $garis('alamat_penjemputan') }}">{{ old($kunci('alamat_penjemputan')) }}</textarea>
            @error($kunci('alamat_penjemputan'))<p id="alamat-jemput-{{ $id }}-error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="keluhan-{{ $id }}" class="block text-sm font-bold text-[#0b1f3a]">Keluhan tangki {!! $wajib !!}</label>
            <textarea id="keluhan-{{ $id }}" name="items[{{ $id }}][keluhan]" form="form-rfq" rows="2" maxlength="500" required data-wajib="Keluhan tangki wajib diisi." placeholder="Contoh: penyok, bocor, cat mengelupas" @if ($fokus === $kunci('keluhan')) autofocus @endif @error($kunci('keluhan')) aria-invalid="true" aria-describedby="keluhan-{{ $id }}-error" @enderror class="{{ $kelas }} py-2 {{ $garis('keluhan') }}">{{ old($kunci('keluhan')) }}</textarea>
            @error($kunci('keluhan'))<p id="keluhan-{{ $id }}-error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="foto-{{ $id }}" class="block text-sm font-bold text-[#0b1f3a]">Foto tangki {!! $opsional !!}</label>
            <input id="foto-{{ $id }}" type="file" name="items[{{ $id }}][foto_tangki]" form="form-rfq" accept="image/jpeg,image/png,image/webp" data-foto-tangki data-maks-byte="{{ \App\Support\FotoTangki::MAKS_KILOBYTE * 1024 }}" data-maks-total="{{ max(0, ini_parse_quantity((string) ini_get('post_max_size')) - 262144) }}" @if ($fokus === $kunci('foto_tangki')) autofocus @endif aria-describedby="foto-{{ $id }}-bantuan @error($kunci('foto_tangki')) foto-{{ $id }}-error @enderror" @error($kunci('foto_tangki')) aria-invalid="true" @enderror class="mt-1 block min-h-11 w-full cursor-pointer rounded-lg text-sm text-slate-600 file:mr-3 file:min-h-11 file:cursor-pointer file:rounded-lg file:border file:border-slate-300 file:bg-white file:px-4 file:text-sm file:font-bold file:text-[#0b1f3a] hover:file:border-[#0b1f3a] active:file:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">
            <p id="foto-{{ $id }}-bantuan" class="mt-1 text-xs text-slate-500">JPG, PNG, atau WebP, paling besar 2 MB.@if ($errors->any()) Foto yang dipilih sebelumnya perlu dipilih lagi.@endif</p>
            @error($kunci('foto_tangki'))<p id="foto-{{ $id }}-error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
        </div>
    @endif
</div>
