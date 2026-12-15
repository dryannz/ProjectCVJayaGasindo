<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Primary key petugas (idpetugas) berupa string, sedangkan kolom bawaan Laravel bertipe bigint.
     * Dengan driver session database, user_id yang tidak muat membuat login tidak tersimpan.
     */
    public function up(): void
    {
        DB::table('sessions')->delete();

        Schema::table('sessions', function (Blueprint $table): void {
            $table->string('user_id', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('sessions')->delete();

        Schema::table('sessions', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });
    }
};
