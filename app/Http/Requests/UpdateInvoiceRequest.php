<?php

namespace App\Http\Requests;

use App\Support\WaktuBisnis;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateInvoiceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date' => ['sometimes', 'required', 'date', 'before_or_equal:'.WaktuBisnis::hariIni()->toDateString()],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.source_type' => ['required', 'string', 'in:surat_jalan,work_order'],
            'items.*.source_id' => ['required', 'integer', 'min:1'],
            'items.*.qty' => ['required', 'integer', 'min:0'],
            'discount' => ['nullable', 'integer', 'min:0'],
            'diskon_persen' => ['nullable', 'numeric', 'between:0,100'],
            'kena_ppn' => ['sometimes', 'boolean'],
            'ppn_persen' => ['nullable', 'numeric', 'between:0,100'],
            'kena_pph' => ['sometimes', 'boolean'],
            'pph_persen' => ['nullable', 'numeric', 'between:0,100'],
            'location' => ['nullable', 'string', 'max:255'],
            'project' => ['nullable', 'string', 'max:255'],
            'attn' => ['nullable', 'string', 'max:255'],
            'rev' => ['sometimes', 'required', 'string', 'max:20'],
            'tgl_bast' => ['nullable', 'date', 'before_or_equal:'.WaktuBisnis::hariIni()->toDateString()],
            'syarat_pembayaran' => ['nullable', 'string', 'max:5000'],
            'catatan_pembayaran' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->has('items')) {
                return;
            }

            $items = $this->input('items', []);

            if (! collect($items)->contains(fn (mixed $item): bool => is_array($item) && (int) ($item['qty'] ?? 0) > 0)) {
                $validator->errors()->add('items', 'Isi jumlah tagihan pada minimal satu item.');
            }
        });
    }
}
