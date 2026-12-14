<?php

namespace App\Http\Requests;

/** Sama dengan tambah, kecuali foto lama dipertahankan bila tidak ada unggahan baru. */
class UpdateGaleriRequest extends StoreGaleriRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'foto' => ['nullable', ...$this->aturanFoto()],
        ]);
    }
}
