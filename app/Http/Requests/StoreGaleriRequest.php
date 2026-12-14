<?php

namespace App\Http\Requests;

use App\Support\FotoProduk;
use Illuminate\Foundation\Http\FormRequest;

class StoreGaleriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin_sales';
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'foto' => ['required', ...$this->aturanFoto()],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<int, string> Syarat berkas foto, sama untuk tambah dan ubah. */
    protected function aturanFoto(): array
    {
        return [
            'file',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:2048',
            'dimensions:max_width='.FotoProduk::SISI_MAKS_UNGGAH.',max_height='.FotoProduk::SISI_MAKS_UNGGAH,
        ];
    }

    public function messages(): array
    {
        return [
            'judul.required' => 'Judul wajib diisi.',
            'judul.string' => 'Judul harus berupa teks.',
            'judul.max' => 'Judul maksimal 150 karakter.',
            'keterangan.string' => 'Keterangan harus berupa teks.',
            'keterangan.max' => 'Keterangan maksimal 500 karakter.',
            'foto.required' => 'Foto wajib dipilih.',
            'foto.file' => 'Foto tidak valid.',
            'foto.uploaded' => 'Foto gagal diunggah. Ukuran maksimal 2 MB.',
            'foto.image' => 'Berkas yang diunggah bukan gambar.',
            'foto.mimes' => 'Foto harus berformat JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'foto.dimensions' => 'Dimensi foto maksimal '.FotoProduk::SISI_MAKS_UNGGAH.' x '.FotoProduk::SISI_MAKS_UNGGAH.' piksel.',
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date_format' => 'Tanggal tidak valid.',
            'urutan.integer' => 'Urutan harus berupa angka bulat.',
            'urutan.min' => 'Urutan tidak boleh kurang dari 0.',
            'urutan.max' => 'Urutan terlalu besar.',
            'is_active.boolean' => 'Status aktif tidak valid.',
        ];
    }
}
