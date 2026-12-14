<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lead_items', function (Blueprint $table): void {
            $table->string('satuan_qty', 10)->nullable();
            $table->string('purity', 50)->nullable();
            $table->text('alamat_survey')->nullable();
            $table->string('metode_penyerahan', 10)->nullable();
            $table->text('keluhan')->nullable();
            $table->string('foto_tangki')->nullable();
            $table->text('alamat_penjemputan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('lead_items', function (Blueprint $table): void {
            $table->dropColumn(['satuan_qty', 'purity', 'alamat_survey', 'metode_penyerahan', 'keluhan', 'foto_tangki', 'alamat_penjemputan']);
        });
    }
};
