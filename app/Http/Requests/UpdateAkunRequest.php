<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

class UpdateAkunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Hanya nama dan telepon: peran, email, status, dan ID tidak pernah ikut tersimpan.
     * Aturannya diambil dari form akun petugas agar tetap sama.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return Arr::only((new StorePetugasRequest)->rules(), ['namapetugas', 'notelp']);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return (new StorePetugasRequest)->messages();
    }
}
