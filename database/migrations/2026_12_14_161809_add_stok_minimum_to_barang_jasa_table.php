<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('barang_jasa', function (Blueprint $table) {
            $table->unsignedInteger('stok_minimum')->nullable()->after('stok');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('barang_jasa', function (Blueprint $table) {
            $table->dropColumn('stok_minimum');
        });
    }
};
