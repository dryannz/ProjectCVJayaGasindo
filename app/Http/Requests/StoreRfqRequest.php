<?php

namespace App\Http\Requests;

use App\Support\RfqCart;
use Illuminate\Foundation\Http\FormRequest;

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

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'perusahaan' => ['nullable', 'string', 'max:150'],
            'telepon' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{8,30}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            // Honeypot: manusia tidak melihat kolom ini, bot biasanya mengisinya.
            'website' => ['nullable', 'max:0'],
            ...self::aturanJumlah(app(RfqCart::class)),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama wajib diisi.',
            'telepon.required' => 'Nomor WhatsApp atau telepon wajib diisi.',
            'telepon.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda +, -, dan kurung (minimal 8 karakter).',
            'email.email' => 'Format email belum benar.',
            'alamat.required' => 'Alamat atau lokasi pekerjaan wajib diisi untuk permintaan jasa.',
            'website.max' => 'Permintaan tidak dapat diproses.',
            ...self::pesanJumlah(),
        ];
    }
}
