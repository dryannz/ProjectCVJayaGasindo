<?php

namespace Database\Factories;

use App\Models\Galeri;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Galeri>
 */
class GaleriFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'judul' => fake()->sentence(3),
            'keterangan' => fake()->sentence(),
            'foto' => Galeri::FOLDER_FOTO.'/'.fake()->unique()->slug().'.webp',
            'tanggal' => fake()->date(),
            'urutan' => 0,
            'is_active' => true,
        ];
    }

    public function nonaktif(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
