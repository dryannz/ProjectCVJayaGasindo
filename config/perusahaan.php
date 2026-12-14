<?php

return [
    // Master data perusahaan: dipakai situs publik, area petugas, dan dokumen PDF.
    // Isian berawalan [ISI: dianggap belum diisi dan disembunyikan di situs.
    'nama' => env('PERUSAHAAN_NAMA', 'CV. Mandiri Jaya Gasindo Engineering'),
    'singkatan' => env('PERUSAHAAN_SINGKATAN', 'MJGE'),
    'whatsapp' => env('PERUSAHAAN_WHATSAPP', '082213232393'),
    // Nomor WhatsApp dan template ini hanya nilai awal; admin menggantinya di menu Pengaturan WhatsApp.
    'template_rfq' => "Halo Admin MJG, saya {nama} dari {perusahaan}. Saya ingin mengajukan penawaran untuk:\n{daftar_item}\nAlamat/lokasi: {alamat}\nCatatan: {catatan}\nEmail: {email}\nMohon dihubungi di {no_hp}. (No. permintaan: {kode})",
    'telepon' => env('PERUSAHAAN_TELEPON', '[ISI: Telepon perusahaan]'),
    'email' => env('PERUSAHAAN_EMAIL', 'cvmjgengineering@gmail.com'),
    'alamat' => env('PERUSAHAAN_ALAMAT', 'Graha Prima Blok ID No. 539 RT 01 RW 09, Satria Jaya, Tambun Utara, Kab. Bekasi, Jawa Barat 17510'),
    // Lokasi peta di halaman Kontak. Kosong berarti memakai alamat; boleh diisi koordinat "-6.2,107.0".
    'peta' => env('PERUSAHAAN_PETA', '-6.2154267,107.061444'),
    // Kota pada baris tanggal di atas tanda tangan dokumen.
    'kota' => env('PERUSAHAAN_KOTA', 'Bekasi'),
    'tagline' => env('PERUSAHAAN_TAGLINE', 'Mitra terpercaya untuk kebutuhan gas industri, media, instalasi, dan perawatan tangki.'),
    'jam_operasional' => env('PERUSAHAAN_JAM_OPERASIONAL', 'Senin - Sabtu, 08.00 - 17.00 WIB'),

    // Zona waktu bisnis untuk batas hari dan bulan pada dashboard. Timestamp di database tetap disimpan dalam zona app.timezone.
    'zona_waktu' => env('PERUSAHAAN_ZONA_WAKTU', 'Asia/Jakarta'),

    // Dokumen resmi (PDF)
    'logo' => env('PERUSAHAAN_LOGO', 'images/logo.png'),
    'npwp' => env('PERUSAHAAN_NPWP', '0433.9168.9743.5000'),

    'bank' => [
        'nama' => env('PERUSAHAAN_BANK_NAMA', 'Bank Mandiri KCP Bekasi Prima Orchad'),
        'nomor' => env('PERUSAHAAN_BANK_NOMOR', '156-00-1784248-7'),
        'atas_nama' => env('PERUSAHAAN_BANK_ATAS_NAMA', 'CV Mandiri Jaya Gasindo Engineering'),
    ],

    'pajak' => [
        'ppn_persen' => (float) env('PERUSAHAAN_PPN_PERSEN', 11),
        'pph_persen' => (float) env('PERUSAHAAN_PPH_PERSEN', 2),
    ],

    // Teks di bawah garis kop surat, per jenis dokumen
    'deskripsi_usaha' => [
        // Invoice dengan pekerjaan jasa.
        'invoice' => 'General Supplier & Instalation Gas Industri / Medis',
        // Invoice yang seluruh barisnya barang fisik.
        'invoice_gas' => 'Distributor gas N2, O2, Ar, Co2, H2 & Mix Gas Product by PT. Tira austenine.',
        'surat_jalan' => 'DISTRIBUTOR : O2,N2,CO2,CO,C2H2,H2 MIX GAS & INSTALASI GAS MEDIS/INDUSTRI',
        'quotation' => 'General Supplier & Instalation Gas Industri / Medis',
    ],

    'penandatangan' => [
        'quotation' => [
            'nama' => env('PERUSAHAAN_TTD_QUOTATION_NAMA', '[ISI: Nama penandatangan]'),
            'jabatan' => env('PERUSAHAAN_TTD_QUOTATION_JABATAN', '[ISI: Jabatan]'),
        ],
        'invoice' => [
            'nama' => env('PERUSAHAAN_TTD_INVOICE_NAMA', 'Nabiila Azzahra'),
            'jabatan' => env('PERUSAHAAN_TTD_INVOICE_JABATAN', '[ISI: Jabatan]'),
        ],
        'surat_jalan' => [
            'nama' => env('PERUSAHAAN_TTD_SJ_NAMA', 'Sugeng Riyanto'),
            'jabatan' => env('PERUSAHAAN_TTD_SJ_JABATAN', '[ISI: Jabatan]'),
        ],
    ],

    'cap' => env('PERUSAHAAN_CAP', null),
    'tanda_tangan' => env('PERUSAHAAN_TANDA_TANGAN', null),

    'quotation' => [
        'masa_berlaku_hari' => (int) env('PERUSAHAAN_QUOTATION_MASA_BERLAKU', 14),
        'syarat' => [
            '[ISI: Syarat dan ketentuan dari IKM, satu baris per poin]',
        ],
    ],
];
