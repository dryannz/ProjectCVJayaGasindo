<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('invoice')) {
            $this->extendInvoiceTable();
        } else {
            $this->createInvoiceTable();
        }

        $this->widenInvoiceAndSuratJalanKeys();
        $this->createOrExtendDetailInvoiceSuratJalanTable();
        $this->createDetailInvoiceTable();
    }

    public function down(): void
    {
        // The legacy invoice tables may be provisioned by phpMyAdmin. Keep them intact on rollback.
        if (Schema::hasTable('detail_invoice') && ! DB::table('detail_invoice')->exists()) {
            Schema::drop('detail_invoice');
        }
    }

    private function createInvoiceTable(): void
    {
        Schema::create('invoice', function (Blueprint $table): void {
            $table->string('invno', 100)->primary();
            $table->string('idpetugas', 20);
            $table->date('date');
            $table->date('jatuh_tempo')->nullable();
            $table->string('location')->nullable();
            $table->string('project')->nullable();
            $table->string('attn')->nullable();
            $table->string('rev', 20)->default('Rev- 00');
            $table->decimal('subtotal', 15, 0)->default(0);
            $table->decimal('discount', 15, 0)->default(0);
            $table->decimal('diskon_persen', 5, 2)->nullable();
            $table->boolean('kena_ppn')->default(false);
            $table->decimal('ppn_persen', 5, 2)->default(0);
            $table->decimal('ppn', 15, 0)->default(0);
            $table->boolean('kena_pph')->default(false);
            $table->decimal('pph_persen', 5, 2)->default(0);
            $table->decimal('pph', 15, 0)->default(0);
            $table->string('pono', 20);
            $table->decimal('total', 15, 0)->default(0);
            $table->string('status_bayar', 20)->default('belum_lunas');
            $table->date('tgl_lunas')->nullable();
            $table->date('tgl_bast')->nullable();
            $table->text('syarat_pembayaran')->nullable();
            $table->text('catatan_pembayaran')->nullable();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->text('alasan_batal')->nullable();
            $table->timestamps();

            $table->foreign('idpetugas', 'invoice_idpetugas_foreign')
                ->references('idpetugas')
                ->on('petugas')
                ->restrictOnDelete();
            $table->foreign('pono', 'invoice_pono_foreign')
                ->references('pono')
                ->on('po')
                ->restrictOnDelete();
            $table->index(['pono', 'date'], 'invoice_pono_date_index');
            $table->index(['status_bayar', 'date'], 'invoice_status_date_index');
            $table->index('dibatalkan_at', 'invoice_cancelled_index');
        });
    }

    private function extendInvoiceTable(): void
    {
        Schema::table('invoice', function (Blueprint $table): void {
            if (! Schema::hasColumn('invoice', 'idpetugas')) {
                $table->string('idpetugas', 20)->nullable();
            }

            if (! Schema::hasColumn('invoice', 'date')) {
                $table->date('date')->nullable();
            }

            if (! Schema::hasColumn('invoice', 'jatuh_tempo')) {
                $table->date('jatuh_tempo')->nullable();
            }

            if (! Schema::hasColumn('invoice', 'location')) {
                $table->string('location')->nullable();
            }

            if (! Schema::hasColumn('invoice', 'project')) {
                $table->string('project')->nullable();
            }

            if (! Schema::hasColumn('invoice', 'attn')) {
                $table->string('attn')->nullable();
            }

            if (! Schema::hasColumn('invoice', 'rev')) {
                $table->string('rev', 20)->default('Rev- 00');
            }

            if (! Schema::hasColumn('invoice', 'subtotal')) {
                $table->decimal('subtotal', 15, 0)->default(0);
            }

            if (! Schema::hasColumn('invoice', 'discount')) {
                $table->decimal('discount', 15, 0)->default(0);
            }

            if (! Schema::hasColumn('invoice', 'diskon_persen')) {
                $table->decimal('diskon_persen', 5, 2)->nullable();
            }

            if (! Schema::hasColumn('invoice', 'kena_ppn')) {
                $table->boolean('kena_ppn')->default(false);
            }

            if (! Schema::hasColumn('invoice', 'ppn_persen')) {
                $table->decimal('ppn_persen', 5, 2)->default(0);
            }

            if (! Schema::hasColumn('invoice', 'ppn')) {
                $table->decimal('ppn', 15, 0)->default(0);
            }

            if (! Schema::hasColumn('invoice', 'kena_pph')) {
                $table->boolean('kena_pph')->default(false);
            }

            if (! Schema::hasColumn('invoice', 'pph_persen')) {
                $table->decimal('pph_persen', 5, 2)->default(0);
            }

            if (! Schema::hasColumn('invoice', 'pph')) {
                $table->decimal('pph', 15, 0)->default(0);
            }

            if (! Schema::hasColumn('invoice', 'pono')) {
                $table->string('pono', 20)->nullable();
            }

            if (! Schema::hasColumn('invoice', 'total')) {
                $table->decimal('total', 15, 0)->default(0);
            }

            if (! Schema::hasColumn('invoice', 'status_bayar')) {
                $table->string('status_bayar', 20)->default('belum_lunas');
            }

            if (! Schema::hasColumn('invoice', 'tgl_lunas')) {
                $table->date('tgl_lunas')->nullable();
            }

            if (! Schema::hasColumn('invoice', 'tgl_bast')) {
                $table->date('tgl_bast')->nullable();
            }

            if (! Schema::hasColumn('invoice', 'syarat_pembayaran')) {
                $table->text('syarat_pembayaran')->nullable();
            }

            if (! Schema::hasColumn('invoice', 'catatan_pembayaran')) {
                $table->text('catatan_pembayaran')->nullable();
            }

            if (! Schema::hasColumn('invoice', 'dibatalkan_at')) {
                $table->timestamp('dibatalkan_at')->nullable();
            }

            if (! Schema::hasColumn('invoice', 'alasan_batal')) {
                $table->text('alasan_batal')->nullable();
            }

            if (! Schema::hasColumn('invoice', 'created_at')) {
                $table->timestamp('created_at')->nullable();
            }

            if (! Schema::hasColumn('invoice', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
        });

        $this->addInvoiceForeignKeysIfMissing();
        $this->addInvoiceIndexesIfMissing();
    }

    private function addInvoiceForeignKeysIfMissing(): void
    {
        if (DB::getDriverName() !== 'mysql' || ! Schema::hasTable('invoice')) {
            return;
        }

        $foreignKeys = DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
            ->where('TABLE_NAME', 'invoice')
            ->whereIn('COLUMN_NAME', ['idpetugas', 'pono'])
            ->whereNotNull('REFERENCED_TABLE_NAME')
            ->pluck('COLUMN_NAME')
            ->all();

        if (Schema::hasColumn('invoice', 'idpetugas') && ! in_array('idpetugas', $foreignKeys, true)) {
            DB::statement('ALTER TABLE `invoice` ADD CONSTRAINT `invoice_idpetugas_foreign` FOREIGN KEY (`idpetugas`) REFERENCES `petugas` (`idpetugas`) ON DELETE RESTRICT');
        }

        if (Schema::hasColumn('invoice', 'pono') && ! in_array('pono', $foreignKeys, true)) {
            DB::statement('ALTER TABLE `invoice` ADD CONSTRAINT `invoice_pono_foreign` FOREIGN KEY (`pono`) REFERENCES `po` (`pono`) ON DELETE RESTRICT');
        }
    }

    private function addInvoiceIndexesIfMissing(): void
    {
        foreach ([
            'invoice_pono_date_index' => ['pono', 'date'],
            'invoice_status_date_index' => ['status_bayar', 'date'],
            'invoice_cancelled_index' => ['dibatalkan_at'],
        ] as $name => $columns) {
            if (! Schema::hasIndex('invoice', $name)) {
                Schema::table('invoice', function (Blueprint $table) use ($name, $columns): void {
                    $table->index($columns, $name);
                });
            }
        }
    }

    private function widenInvoiceAndSuratJalanKeys(): void
    {
        if (DB::getDriverName() === 'mysql') {
            $this->dropForeignKeyByReference('detail_invoice_sj', 'invno', 'invoice');
            $this->dropForeignKeyByReference('detail_invoice_sj', 'nosuratjalan', 'surat_jalan');
        }

        if (Schema::hasTable('invoice') && Schema::hasColumn('invoice', 'invno')) {
            Schema::table('invoice', function (Blueprint $table): void {
                $table->string('invno', 100)->change();
            });
        }

        if (Schema::hasTable('surat_jalan') && Schema::hasColumn('surat_jalan', 'nosuratjalan')) {
            Schema::table('surat_jalan', function (Blueprint $table): void {
                $table->string('nosuratjalan', 50)->change();
            });
        }

        if (Schema::hasTable('detail_invoice_sj')) {
            if (Schema::hasColumn('detail_invoice_sj', 'invno')) {
                Schema::table('detail_invoice_sj', function (Blueprint $table): void {
                    $table->string('invno', 100)->change();
                });
            }

            if (Schema::hasColumn('detail_invoice_sj', 'nosuratjalan')) {
                Schema::table('detail_invoice_sj', function (Blueprint $table): void {
                    $table->string('nosuratjalan', 50)->change();
                });
            }
        }

        if (DB::getDriverName() === 'mysql') {
            $this->restoreForeignKey('detail_invoice_sj', 'fk_invoicesj', 'invno', 'invoice', 'invno');
            $this->restoreForeignKey('detail_invoice_sj', 'fk_sjinvoice', 'nosuratjalan', 'surat_jalan', 'nosuratjalan');
        }
    }

    private function createOrExtendDetailInvoiceSuratJalanTable(): void
    {
        if (! Schema::hasTable('detail_invoice_sj')) {
            Schema::create('detail_invoice_sj', function (Blueprint $table): void {
                $table->string('invno', 100);
                $table->string('nosuratjalan', 50);
                $table->unique(['invno', 'nosuratjalan'], 'detail_invoice_sj_unique');
                $table->foreign('invno', 'fk_invoicesj')
                    ->references('invno')
                    ->on('invoice')
                    ->cascadeOnDelete();
                $table->foreign('nosuratjalan', 'fk_sjinvoice')
                    ->references('nosuratjalan')
                    ->on('surat_jalan')
                    ->restrictOnDelete();
            });

            return;
        }

        if (! Schema::hasIndex('detail_invoice_sj', 'detail_invoice_sj_unique')) {
            Schema::table('detail_invoice_sj', function (Blueprint $table): void {
                $table->unique(['invno', 'nosuratjalan'], 'detail_invoice_sj_unique');
            });
        }
    }

    private function createDetailInvoiceTable(): void
    {
        if (Schema::hasTable('detail_invoice')) {
            return;
        }

        Schema::create('detail_invoice', function (Blueprint $table): void {
            $table->id();
            $table->string('invno', 100);
            $table->unsignedBigInteger('detail_po_id')->nullable();
            $table->unsignedBigInteger('detail_surat_jalan_id')->nullable();
            $table->unsignedBigInteger('detail_work_order_id')->nullable();
            $table->string('nama_barang');
            $table->string('unit', 30)->nullable();
            $table->unsignedInteger('qty');
            $table->decimal('harga_satuan', 15, 0)->default(0);
            $table->decimal('jumlah', 15, 0)->default(0);
            $table->timestamps();

            $table->foreign('invno', 'detail_invoice_invno_foreign')
                ->references('invno')
                ->on('invoice')
                ->cascadeOnDelete();
            $table->foreign('detail_po_id', 'detail_invoice_detail_po_id_foreign')
                ->references('id')
                ->on('detail_po')
                ->restrictOnDelete();
            $table->foreign('detail_surat_jalan_id', 'detail_invoice_detail_surat_jalan_id_foreign')
                ->references('id')
                ->on('detail_surat_jalan')
                ->restrictOnDelete();
            $table->foreign('detail_work_order_id', 'detail_invoice_detail_work_order_id_foreign')
                ->references('id')
                ->on('detail_work_order')
                ->restrictOnDelete();
            $table->index(['detail_po_id', 'detail_surat_jalan_id'], 'detail_invoice_sj_source_index');
            $table->index(['detail_po_id', 'detail_work_order_id'], 'detail_invoice_wo_source_index');
        });
    }

    private function dropForeignKeyByReference(string $table, string $column, string $referencedTable): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $constraints = DB::select(
            <<<'SQL'
            SELECT DISTINCT CONSTRAINT_NAME AS constraint_name
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND COLUMN_NAME = ?
              AND REFERENCED_TABLE_NAME = ?
            SQL,
            [$table, $column, $referencedTable],
        );

        foreach ($constraints as $constraint) {
            $name = (string) $constraint->constraint_name;
            DB::statement('ALTER TABLE `'.$this->quoteIdentifier($table).'` DROP FOREIGN KEY `'.$this->quoteIdentifier($name).'`');
        }
    }

    private function restoreForeignKey(string $table, string $name, string $column, string $referencedTable, string $referencedColumn): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasTable($referencedTable)) {
            return;
        }

        $exists = DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
            ->where('TABLE_NAME', $table)
            ->where('COLUMN_NAME', $column)
            ->where('REFERENCED_TABLE_NAME', $referencedTable)
            ->exists();

        if (! $exists) {
            DB::statement(
                'ALTER TABLE `'.$this->quoteIdentifier($table).'` ADD CONSTRAINT `'.$this->quoteIdentifier($name).'` FOREIGN KEY (`'.$this->quoteIdentifier($column).'`) REFERENCES `'.$this->quoteIdentifier($referencedTable).'` (`'.$this->quoteIdentifier($referencedColumn).'`)',
            );
        }
    }

    private function quoteIdentifier(string $identifier): string
    {
        return str_replace('`', '``', $identifier);
    }
};
