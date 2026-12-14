<?php

namespace App\Http\Requests;

use App\Models\Kategori;
use App\Models\LeadItem;
use App\Support\FotoProduk;
use App\Support\FotoTangki;
use App\Support\RfqCart;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRfqRequest extends FormRequest
{
    protected $redirectRoute = 'rfq.index';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan kotak Jumlah, hanya untuk barang yang ada di keranjang.
     *
     * @return array<string, array<int, string>>
     */
    public static function aturanJumlah(RfqCart $cart): array
    {
        $aturan = ['qty' => ['sometimes', 'array']];

        foreach (array_keys($cart->raw()) as $id) {
            $aturan["qty.{$id}"] = ['sometimes', 'required', 'integer', 'min:1', 'max:'.RfqCart::MAX_QTY];
        }

        return $aturan;
    }

    /** @return array<string, string> */
    public static function pesanJumlah(): array
    {
        return [
            'qty.array' => 'Jumlah tidak dapat dibaca. Muat ulang halaman lalu coba lagi.',
            'qty.*.required' => 'Jumlah wajib diisi.',
            'qty.*.integer' => 'Jumlah harus berupa angka bulat.',
            'qty.*.min' => 'Jumlah paling sedikit 1.',
            'qty.*.max' => 'Jumlah paling banyak '.RfqCart::MAX_QTY.'.',
        ];
    }

    /**
     * Isian khusus per barang, mengikuti jenis kategori barang yang benar-benar ada di keranjang.
     *
     * @return array<string, array<int, mixed>>
     */
    private function aturanIsianKhusus(RfqCart $cart): array
    {
        $aturan = [];

        foreach ($cart->items() as ['produk' => $produk]) {
            $kunci = "items.{$produk->idbarangjasa}";

            $aturan += match ($produk->jenisRfq()) {
                Kategori::JENIS_GAS => [
                    "{$kunci}.satuan_qty" => ['required', Rule::in(array_keys(LeadItem::SATUAN_QTY))],
                    "{$kunci}.purity" => ['nullable', 'string', 'max:50'],
                ],
                Kategori::JENIS_INSTALASI => [
                    "{$kunci}.alamat_survey" => ['required', 'string', 'max:500'],
                ],
                Kategori::JENIS_REPARASI => [
                    "{$kunci}.metode_penyerahan" => ['required', Rule::in(array_keys(LeadItem::METODE_PENYERAHAN))],
                    "{$kunci}.keluhan" => ['required', 'string', 'max:500'],
                    "{$kunci}.alamat_penjemputan" => [
                        "exclude_unless:{$kunci}.metode_penyerahan,".LeadItem::METODE_JEMPUT,
                        'required', 'string', 'max:500',
                    ],
                    "{$kunci}.foto_tangki" => [
                        'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.FotoTangki::MAKS_KILOBYTE,
                        Rule::dimensions()->maxWidth(FotoProduk::SISI_MAKS_UNGGAH)->maxHeight(FotoProduk::SISI_MAKS_UNGGAH),
                    ],
                ],
                default => [],
            };
        }

        return $aturan;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $cart = app(RfqCart::class);

        return [
            'nama' => ['required', 'string', 'max:100'],
            'perusahaan' => ['required', 'string', 'max:150'],
            'telepon' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{8,30}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            // Honeypot: manusia tidak melihat kolom ini, bot biasanya mengisinya.
            'website' => ['nullable', 'max:0'],
            ...self::aturanJumlah($cart),
            ...$this->aturanIsianKhusus($cart),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama wajib diisi.',
            'perusahaan.required' => 'Nama perusahaan wajib diisi.',
            'telepon.required' => 'Nomor WhatsApp atau telepon wajib diisi.',
            'telepon.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda +, -, dan kurung (minimal 8 karakter).',
            'email.email' => 'Format email belum benar.',
            'alamat.required' => 'Alamat atau lokasi pekerjaan wajib diisi untuk permintaan jasa.',
            'website.max' => 'Permintaan tidak dapat diproses.',
            'items.*.satuan_qty.required' => 'Pilih satuan jumlah: tabung atau m3.',
            'items.*.satuan_qty.in' => 'Pilih satuan jumlah: tabung atau m3.',
            'items.*.purity.max' => 'Purity level paling panjang 50 karakter.',
            'items.*.alamat_survey.required' => 'Alamat survey wajib diisi.',
            'items.*.alamat_survey.max' => 'Alamat survey paling panjang 500 karakter.',
            'items.*.metode_penyerahan.required' => 'Pilih metode penyerahan tangki.',
            'items.*.metode_penyerahan.in' => 'Pilih metode penyerahan tangki.',
            'items.*.keluhan.required' => 'Keluhan tangki wajib diisi.',
            'items.*.keluhan.max' => 'Keluhan tangki paling panjang 500 karakter.',
            'items.*.alamat_penjemputan.required' => 'Alamat penjemputan wajib diisi untuk metode Jemput.',
            'items.*.alamat_penjemputan.max' => 'Alamat penjemputan paling panjang 500 karakter.',
            'items.*.foto_tangki.uploaded' => 'Foto tangki gagal diunggah. Pastikan ukurannya paling besar 2 MB.',
            'items.*.foto_tangki.file' => 'Foto tangki harus berupa gambar JPG, PNG, atau WebP.',
            'items.*.foto_tangki.mimes' => 'Foto tangki harus berupa gambar JPG, PNG, atau WebP.',
            'items.*.foto_tangki.max' => 'Ukuran foto tangki paling besar 2 MB.',
            'items.*.foto_tangki.dimensions' => 'Lebar dan tinggi foto tangki paling besar '.FotoProduk::SISI_MAKS_UNGGAH.' piksel.',
            ...self::pesanJumlah(),
        ];
    }
}
