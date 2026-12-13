<?php

namespace App\Http\Requests;

use App\Models\Petugas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StorePetugasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin_sales';
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email', ''))),
        ]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'namapetugas' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('petugas', 'email')],
            'notelp' => ['required', 'string', 'max:20', 'regex:/^[0-9+\\-\\s()]{8,20}$/'],
            'role' => ['required', Rule::in(array_keys(Petugas::rolesDikelolaAdmin()))],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'namapetugas.required' => 'Nama petugas wajib diisi.',
            'namapetugas.max' => 'Nama petugas maksimal 255 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email tersebut sudah dipakai akun lain.',
            'notelp.required' => 'Nomor telepon wajib diisi.',
            'notelp.max' => 'Nomor telepon maksimal 20 karakter.',
            'notelp.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda +, -, dan kurung (minimal 8 karakter).',
            'role.required' => 'Pilih peran akun.',
            'role.in' => 'Peran akun tidak dapat dipilih.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Ulangi password tidak sama.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.letters' => 'Password harus mengandung huruf.',
            'password.numbers' => 'Password harus mengandung angka.',
        ];
    }
}
