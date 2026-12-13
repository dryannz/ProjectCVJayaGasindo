<?php

namespace App\Http\Requests;

use App\Models\Petugas;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UpdatePetugasRequest extends StorePetugasRequest
{
    public function authorize(): bool
    {
        return parent::authorize() && ! $this->akun()->terlindungi();
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $akun = $this->akun();

        return [
            ...parent::rules(),
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('petugas', 'email')->ignore($akun)],
            // Admin tidak boleh mencabut peran dirinya sendiri, agar selalu ada yang bisa mengelola akun.
            'role' => ['required', Rule::in($akun->is($this->user()) ? [$akun->role] : array_keys(Petugas::rolesDikelolaAdmin()))],
            // Kosong berarti password lama tetap dipakai.
            'password' => ['nullable', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $akun = $this->akun();

                if ($akun->role !== 'teknisi' || $this->input('role') === 'teknisi') {
                    return;
                }

                $jumlah = $akun->jumlahWorkOrderBelumSelesai();

                if ($jumlah > 0) {
                    $validator->errors()->add('role', "Teknisi ini masih memegang {$jumlah} Work Order yang belum selesai. Alihkan dulu ke teknisi lain.");
                }
            },
        ];
    }

    private function akun(): Petugas
    {
        /** @var Petugas $akun */
        $akun = $this->route('petugas');

        return $akun;
    }
}
