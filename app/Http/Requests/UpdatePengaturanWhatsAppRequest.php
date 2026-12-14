<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePengaturanWhatsAppRequest extends FormRequest
{
    public const MAKS_TEMPLATE = 1000;

    public function authorize(): bool
    {
        return $this->user()?->role === 'admin_sales';
    }

    /** Spasi dan tanda hubung pada nomor dibuang; baris baru dari textarea disamakan. */
    protected function prepareForValidation(): void
    {
        $this->merge(array_filter([
            'whatsapp' => is_string($this->input('whatsapp')) ? preg_replace('/[\s\-]/', '', $this->input('whatsapp')) : null,
            'template_rfq' => is_string($this->input('template_rfq')) ? str_replace("\r\n", "\n", $this->input('template_rfq')) : null,
        ], fn (?string $nilai): bool => $nilai !== null));
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'whatsapp' => ['required', 'string', 'regex:/^(\+62|62|0)[1-9][0-9]{7,12}$/'],
            'template_rfq' => ['required', 'string', 'max:'.self::MAKS_TEMPLATE, 'regex:/\{daftar_item\}/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex' => 'Nomor WhatsApp hanya boleh berisi angka dan diawali 0, 62, atau +62, misal 081234567890.',
            'template_rfq.required' => 'Template pesan wajib diisi.',
            'template_rfq.max' => 'Template pesan paling panjang '.self::MAKS_TEMPLATE.' karakter.',
            'template_rfq.regex' => 'Template harus memuat {daftar_item}, tempat daftar permintaan customer ditulis.',
        ];
    }
}
