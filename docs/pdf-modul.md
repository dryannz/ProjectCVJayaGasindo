# Modul PDF Dokumen Administrasi

Modul ini menghasilkan lima dokumen A4 dengan `barryvdh/laravel-dompdf`:

- Quotation / penawaran harga
- Purchase Order
- Work Order
- Surat Jalan
- Invoice

## Akses

Admin sales dapat mengunduh dan melihat PDF melalui route berikut:

| Dokumen | Route download | Route inline |
| --- | --- | --- |
| Quotation | `admin.quotation.pdf` | Tambahkan `?tampil=1` |
| PO | `admin.po.pdf` | Tambahkan `?tampil=1` |
| Work Order | `admin.work-order.pdf` | Tambahkan `?tampil=1` |
| Surat Jalan | `admin.surat-jalan.pdf` | Tambahkan `?tampil=1` |
| Invoice | `admin.invoice.pdf` | Tambahkan `?tampil=1` |

Teknisi hanya dapat melihat PDF Work Order yang memiliki `idpetugas` sama dengan akun yang sedang login melalui `teknisi.work-order.pdf`.

## Struktur kode

- `app/Services/Pdf/PdfDocument.php` menyimpan metadata dokumen sebagai DTO readonly.
- `app/Services/Pdf/PdfDocumentFactory.php` menyiapkan model, relasi, data perusahaan, watermark, dan nama file.
- `app/Services/Pdf/PdfRenderer.php` mengatur Dompdf, paper A4, mode download, dan mode inline.
- `app/Services/Pdf/PdfFormatter.php` menangani tanggal Indonesia, Rupiah, terbilang, placeholder, dan nama file aman.
- `resources/views/pdf/` berisi layout, komponen tabel, ringkasan, tanda tangan, dan template per dokumen.

## Konfigurasi perusahaan

Identitas dokumen dibaca dari `config/perusahaan.php` dan environment terkait:

- `PERUSAHAAN_NAMA`
- `PERUSAHAAN_ALAMAT`
- `PERUSAHAAN_EMAIL`
- `PERUSAHAAN_TELEPON`
- `PERUSAHAAN_LOGO`
- `PERUSAHAAN_NPWP`
- `PERUSAHAAN_BANK_NAMA`
- `PERUSAHAAN_BANK_NOMOR`
- `PERUSAHAAN_BANK_ATAS_NAMA`
- `PERUSAHAAN_CAP`
- `PERUSAHAAN_TANDA_TANGAN`

Path logo, cap, dan tanda tangan harus menunjuk ke file di dalam `public/`. File yang tidak ada atau berisi placeholder `[ISI: ...]` dilewati agar dokumen tetap dapat dibuat.

## Aturan isi

- Quotation draft diberi watermark `DRAF`.
- Dokumen yang dibatalkan diberi watermark `DIBATALKAN`.
- Work Order dan Surat Jalan tidak menampilkan kolom harga maupun total.
- Nominal invoice, PO, dan quotation menggunakan nilai tersimpan di database.
- Quotation dengan harga nol menampilkan `Harga sesuai penawaran`.
- PDF memakai A4 portrait dan tabel agar tetap stabil saat dirender Dompdf.

## Verifikasi

Test modul:

```text
php artisan test tests/Unit/PdfFormatterTest.php --compact
php artisan test tests/Feature/PdfDocumentTest.php --compact
```

Quality gate proyek:

```text
vendor/bin/pint --dirty --format agent
php artisan view:cache
git diff --check
```
