-- BACKUP REQUIRED: export the database before running this script on an existing MariaDB database.
-- This script mirrors the Laravel migration. Prefer `php artisan migrate` when the app can run.
-- Import order: 1) invoice columns and key widths, 2) detail_invoice_sj key widths,
-- 3) detail_invoice table, 4) foreign keys and indexes.

SET FOREIGN_KEY_CHECKS = 0;

ALTER TABLE `invoice`
    MODIFY `invno` VARCHAR(100) NOT NULL;

ALTER TABLE `surat_jalan`
    MODIFY `nosuratjalan` VARCHAR(50) NOT NULL;

ALTER TABLE `detail_invoice_sj`
    MODIFY `invno` VARCHAR(100) NOT NULL,
    MODIFY `nosuratjalan` VARCHAR(50) NOT NULL;

ALTER TABLE `invoice`
    ADD COLUMN IF NOT EXISTS `jatuh_tempo` DATE NULL,
    ADD COLUMN IF NOT EXISTS `project` VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS `attn` VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS `rev` VARCHAR(20) NOT NULL DEFAULT 'Rev- 00',
    ADD COLUMN IF NOT EXISTS `diskon_persen` DECIMAL(5, 2) NULL,
    ADD COLUMN IF NOT EXISTS `kena_ppn` TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `ppn_persen` DECIMAL(5, 2) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `kena_pph` TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `pph_persen` DECIMAL(5, 2) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `tgl_bast` DATE NULL,
    ADD COLUMN IF NOT EXISTS `syarat_pembayaran` TEXT NULL,
    ADD COLUMN IF NOT EXISTS `catatan_pembayaran` TEXT NULL,
    ADD COLUMN IF NOT EXISTS `dibatalkan_at` TIMESTAMP NULL,
    ADD COLUMN IF NOT EXISTS `alasan_batal` TEXT NULL;

CREATE TABLE IF NOT EXISTS `detail_invoice` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `invno` VARCHAR(100) NOT NULL,
    `detail_po_id` BIGINT UNSIGNED NULL,
    `detail_surat_jalan_id` BIGINT UNSIGNED NULL,
    `detail_work_order_id` BIGINT UNSIGNED NULL,
    `nama_barang` VARCHAR(255) NOT NULL,
    `unit` VARCHAR(30) NULL,
    `qty` INT UNSIGNED NOT NULL,
    `harga_satuan` DECIMAL(15, 0) NOT NULL DEFAULT 0,
    `jumlah` DECIMAL(15, 0) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    KEY `detail_invoice_invno_index` (`invno`),
    KEY `detail_invoice_sj_source_index` (`detail_po_id`, `detail_surat_jalan_id`),
    KEY `detail_invoice_wo_source_index` (`detail_po_id`, `detail_work_order_id`),
    CONSTRAINT `detail_invoice_invno_foreign` FOREIGN KEY (`invno`) REFERENCES `invoice` (`invno`) ON DELETE CASCADE,
    CONSTRAINT `detail_invoice_detail_po_id_foreign` FOREIGN KEY (`detail_po_id`) REFERENCES `detail_po` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `detail_invoice_detail_surat_jalan_id_foreign` FOREIGN KEY (`detail_surat_jalan_id`) REFERENCES `detail_surat_jalan` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `detail_invoice_detail_work_order_id_foreign` FOREIGN KEY (`detail_work_order_id`) REFERENCES `detail_work_order` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
