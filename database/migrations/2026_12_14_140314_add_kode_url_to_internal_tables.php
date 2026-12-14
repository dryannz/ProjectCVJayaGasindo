<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** Tabel yang halamannya beralamat kode acak, beserta primary key-nya. */
    private const TABEL = [
        'leads' => 'id',
        'quotation' => 'id',
        'po' => 'pono',
        'surat_jalan' => 'nosuratjalan',
        'work_order' => 'nomor_wo',
        'invoice' => 'invno',
        'customer' => 'idcust',
        'petugas' => 'idpetugas',
    ];

    public function up(): void
    {
        foreach (self::TABEL as $tabel => $kunci) {
            // DDL di MariaDB tidak bisa di-rollback, jadi tiap langkah aman diulang.
            if (! Schema::hasColumn($tabel, 'kode_url')) {
                Schema::table($tabel, fn (Blueprint $table) => $table->string('kode_url', 26)->nullable()->after($kunci));
            }

            // Lewat query builder supaya updated_at data lama tidak berubah.
            foreach (DB::table($tabel)->whereNull('kode_url')->pluck($kunci) as $nilai) {
                DB::table($tabel)->where($kunci, $nilai)->update(['kode_url' => Str::lower(Str::random(26))]);
            }

            if (! Schema::hasIndex($tabel, ['kode_url'], 'unique')) {
                Schema::table($tabel, fn (Blueprint $table) => $table->unique('kode_url'));
            }
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::TABEL) as $tabel) {
            if (Schema::hasColumn($tabel, 'kode_url')) {
                Schema::table($tabel, function (Blueprint $table): void {
                    $table->dropUnique(['kode_url']);
                    $table->dropColumn('kode_url');
                });
            }
        }
    }
};
