<?php

namespace Database\Seeders;

use App\Models\Petugas;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class PetugasSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Akun contoh hanya untuk database kosong. Setelah ada akun, data asli tidak boleh ditimpa.
        if (Petugas::query()->exists()) {
            return;
        }

        $password = $this->passwordAkun();

        $petugas = [
            [
                'idpetugas' => 'PTG001',
                'namapetugas' => 'Admin Sales MJG',
                'notelp' => '081200000001',
                'email' => 'admin.sales@jayagasindo.test',
                'role' => 'admin_sales',
            ],
            [
                'idpetugas' => 'PTG002',
                'namapetugas' => 'Teknisi MJG',
                'notelp' => '081200000002',
                'email' => 'teknisi@jayagasindo.test',
                'role' => 'teknisi',
            ],
            [
                'idpetugas' => 'PTG003',
                'namapetugas' => 'Pimpinan MJG',
                'notelp' => '081200000003',
                'email' => 'pimpinan@jayagasindo.test',
                'role' => 'pimpinan',
            ],
        ];

        foreach ($petugas as $data) {
            Petugas::create([...$data, 'password' => $password[$data['role']]]);
        }
    }

    /**
     * Diperiksa sebelum akun pertama dibuat, agar tidak ada akun yang setengah jadi.
     *
     * @return array<string, string>
     */
    private function passwordAkun(): array
    {
        $password = (array) config('seeder.password');
        $variabel = [
            'admin_sales' => 'SEED_ADMIN_PASSWORD',
            'teknisi' => 'SEED_TEKNISI_PASSWORD',
            'pimpinan' => 'SEED_PIMPINAN_PASSWORD',
        ];

        $kosong = array_filter($variabel, fn (string $role): bool => blank($password[$role] ?? null), ARRAY_FILTER_USE_KEY);

        if ($kosong !== []) {
            throw new RuntimeException('Akun awal tidak dibuat. Isi dulu variabel berikut di .env: '.implode(', ', $kosong).'. Bila konfigurasi di-cache, jalankan php artisan config:clear.');
        }

        return $password;
    }
}
