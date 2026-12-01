<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('detail_po', 'created_at') || Schema::hasColumn('detail_po', 'updated_at')) {
            return;
        }

        Schema::table('detail_po', function (Blueprint $table) {
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('detail_po', 'created_at') && ! Schema::hasColumn('detail_po', 'updated_at')) {
            return;
        }

        Schema::table('detail_po', function (Blueprint $table) {
            $table->dropTimestamps();
        });
    }
};
