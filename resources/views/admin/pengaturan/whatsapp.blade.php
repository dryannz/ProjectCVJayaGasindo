@extends('layouts.admin')

@section('title', 'Pengaturan WhatsApp')

@section('content')
    @php
        $isiTemplate = (string) old('template_rfq', $template);
        $nilaiContoh = $contoh->variabelPesanRfq();
        $kosong = 'Template masih kosong.';
        $keterangan = [
            '{nama}' => 'Nama pemohon',
            '{perusahaan}' => 'Perusahaan pemohon',
            '{no_hp}' => 'Nomor HP pemohon',
            '{email}' => 'Email pemohon (boleh kosong)',
            '{alamat}' => 'Alamat atau lokasi pekerjaan (boleh kosong)',
            '{catatan}' => 'Catatan pemohon (boleh kosong)',
            '{kode}' => 'Nomor permintaan (RFQ)',
            '{daftar_item}' => 'Satu baris per barang atau jasa beserta isian khususnya (wajib ada)',
        ];
    @endphp
    <div class="max-w-3xl space-y-7">
        <div>
            <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-700">Pengaturan</p>
            <h1 class="mt-2 text-3xl font-black text-[#0b1f3a]">Pengaturan WhatsApp</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">Nomor tujuan tombol WhatsApp di situs dan isi pesan yang dikirim customer saat meminta penawaran.</p>
        </div>

        <form method="POST" action="{{ route('admin.pengaturan-whatsapp.update') }}" data-submit-once class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            @csrf
            @method('PUT')
            <div>
                <label for="whatsapp" class="text-sm font-bold text-[#0b1f3a]">Nomor WhatsApp perusahaan</label>
                <input id="whatsapp" name="whatsapp" type="tel" value="{{ old('whatsapp', $whatsapp) }}" required maxlength="20" autocomplete="off" aria-describedby="whatsapp-bantuan @error('whatsapp') whatsapp-error @enderror" @error('whatsapp') aria-invalid="true" @enderror class="mt-2 block min-h-12 w-full rounded-lg border px-4 text-sm outline-none transition focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300 {{ $errors->has('whatsapp') ? 'border-red-500' : 'border-slate-300' }}">
                <p id="whatsapp-bantuan" class="mt-2 text-sm text-slate-500">Diawali 0, 62, atau +62, misal 081234567890.</p>
                @error('whatsapp')<p id="whatsapp-error" class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="template_rfq" class="text-sm font-bold text-[#0b1f3a]">Template pesan RFQ</label>
                <textarea id="template_rfq" name="template_rfq" data-template-rfq rows="10" required maxlength="{{ \App\Http\Requests\UpdatePengaturanWhatsAppRequest::MAKS_TEMPLATE }}" aria-describedby="template_rfq-variabel @error('template_rfq') template_rfq-error @enderror" @error('template_rfq') aria-invalid="true" @enderror class="mt-2 block w-full rounded-lg border px-4 py-3 text-sm leading-6 outline-none transition focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300 {{ $errors->has('template_rfq') ? 'border-red-500' : 'border-slate-300' }}">{{ $isiTemplate }}</textarea>
                @error('template_rfq')<p id="template_rfq-error" class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror

                <div id="template_rfq-variabel" class="mt-4">
                    <p class="text-sm font-bold text-[#0b1f3a]">Variabel yang bisa dipakai</p>
                    <dl class="mt-2 space-y-2 text-sm">
                        @foreach ($keterangan as $variabel => $arti)
                            <div class="flex flex-col gap-1 sm:flex-row sm:gap-3">
                                <dt class="shrink-0 font-mono font-bold text-[#0b1f3a] sm:w-32">{{ $variabel }}</dt>
                                <dd class="text-slate-600">{{ $arti }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <p class="mt-3 text-sm text-slate-500">Baris yang variabelnya kosong semua tidak ikut dikirim, termasuk labelnya.</p>
                </div>
            </div>

            <section aria-labelledby="pratinjau-judul">
                <h2 id="pratinjau-judul" class="text-sm font-bold text-[#0b1f3a]">Pratinjau dengan data contoh</h2>
                <pre data-pratinjau-rfq data-contoh="{{ json_encode($nilaiContoh) }}" data-kosong="{{ $kosong }}" class="mt-2 whitespace-pre-wrap break-words rounded-lg bg-slate-50 p-4 font-sans text-sm leading-6 text-slate-700">{{ trim($isiTemplate) === '' ? $kosong : $contoh->susunPesanRfq($isiTemplate) }}</pre>
            </section>

            <div class="flex justify-end border-t border-slate-200 pt-6">
                <button type="submit" data-busy-label="Menyimpan..." class="inline-flex min-h-11 items-center rounded-lg bg-red-600 px-5 text-sm font-bold text-white hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 active:bg-red-800 disabled:bg-slate-600">Simpan pengaturan</button>
            </div>
        </form>
    </div>
@endsection
