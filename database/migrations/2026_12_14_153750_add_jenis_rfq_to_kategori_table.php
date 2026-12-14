<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kategori', function (Blueprint $table): void {
            $table->string('jenis_rfq', 20)->default('umum');
        });

        $jenisPerSlug = [
            'gas' => ['gas-industri', 'gas-media'],
            'instalasi' => ['jasa-instalasi'],
            'reparasi' => ['jasa-reparasi-dan-perawatan'],
        ];

        foreach ($jenisPerSlug as $jenis => $slug) {
            DB::table('kategori')->whereIn('slug', $slug)->update(['jenis_rfq' => $jenis]);
        }
    }

    public function down(): void
    {
        Schema::table('kategori', function (Blueprint $table): void {
            $table->dropColumn('jenis_rfq');
        });
    }
};
