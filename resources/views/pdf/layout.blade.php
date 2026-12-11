<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $document->title() }} {{ $document->documentNumber() }}</title>
    <style>
        @page {
            size: {{ $document->paperSize() }} {{ $document->orientation() }};
            margin: 12mm 12mm 15mm;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            color: #202020;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 8.2pt;
            line-height: 1.18;
        }

        /* Bentuk dokumen mengikuti invoice dan surat jalan cetak milik perusahaan. */
        .page {
            border: 0.8pt solid #222;
            padding: 4mm;
            position: relative;
        }

        .header { border-bottom: 1.2pt solid #3b3b98; padding-bottom: 4pt; }
        .header-table, .kotak, .grid, .ttd, .rincian { border-collapse: collapse; width: 100%; }
        .header-table td { vertical-align: middle; }
        .logo-cell { width: 70pt; }
        .logo { height: 64pt; width: 64pt; object-fit: contain; }
        .logo-fallback { color: #3b3b98; font-size: 8pt; font-weight: bold; line-height: 1.15; }
        .company-cell { text-align: center; }
        .company-name { color: #3b3b98; font-size: 15.5pt; font-style: italic; font-weight: bold; text-transform: uppercase; white-space: nowrap; }
        .company-line { font-size: 8pt; }
        .description { margin: 4pt 0 0; text-align: center; font-size: 7.5pt; font-style: italic; }

        .kotak { margin-top: 5pt; border: 0.7pt solid #222; }
        .kotak td { padding: 3pt 5pt; vertical-align: top; }
        .kotak .kepada { width: 54%; border-right: 0.7pt solid #222; }
        .kotak .tujuan { padding-left: 24pt; }
        .kotak .attn { vertical-align: bottom; border-right: 0.7pt solid #222; }
        .rincian td { padding: 1pt 0; }
        .rincian .label { width: 31%; }
        .rincian .titik { width: 4%; }
        .judul { margin-top: 4pt; padding: 5pt; border: 0.7pt solid #222; background: #e4e3ee; text-align: center; font-size: 11.5pt; font-weight: bold; }
        .grid { margin-top: 4pt; }
        .grid th, .grid td { border: 0.7pt solid #222; padding: 2.5pt 5pt; }
        .grid th { text-align: center; }
        .grid td { vertical-align: top; }
        .grid tr { page-break-inside: avoid; }
        .tengah { text-align: center; }
        .kanan { text-align: right; white-space: nowrap; }
        .terbilang-kotak { margin-top: 4pt; padding: 6pt; border: 0.7pt solid #222; background: #efeef5; text-align: center; font-weight: bold; font-style: italic; page-break-inside: avoid; }
        .syarat { margin-top: 4pt; padding: 4pt 5pt; border: 0.7pt solid #222; page-break-inside: avoid; }
        .syarat-judul { font-weight: bold; text-decoration: underline; }
        .ttd { margin-top: 3pt; page-break-inside: avoid; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; padding: 4pt; }
        .ttd-kotak { border: 0.7pt solid #222; }
        .ruang-ttd { height: 56pt; }
        .nama-ttd { text-decoration: underline; }
        .stamp, .signature-image { height: 42pt; width: 72pt; object-fit: contain; }
        .watermark { color: #c7c6db; font-size: 42pt; font-weight: bold; left: 15%; position: fixed; text-align: center; top: 45%; transform: rotate(-32deg); width: 70%; z-index: -1; }
        .muted { color: #555; }
        .notes { white-space: pre-line; }
    </style>
</head>
<body>
<div class="page">
    @if ($document->watermark())
        <div class="watermark">{{ $document->watermark() }}</div>
    @endif

    <header class="header">
        <table class="header-table">
            <tr>
                <td class="logo-cell">
                    @if ($company['logo'])
                        <img src="{{ $company['logo'] }}" alt="Logo {{ $company['name'] }}" width="64" height="64" class="logo">
                    @else
                        <div class="logo-fallback">{{ $company['name'] }}</div>
                    @endif
                </td>
                <td class="company-cell">
                    <div class="company-name">{{ $company['name'] }}</div>
                    <div class="company-line">Alamat :</div>
                    <div class="company-line">{{ $company['address'] }}</div>
                    @if ($company['email'])
                        <div class="company-line">E-mail. {{ $company['email'] }}</div>
                    @endif
                </td>
            </tr>
        </table>
    </header>
    @if ($company['description'])
        <p class="description">{{ $company['description'] }}</p>
    @endif

    @yield('document')
</div>
</body>
</html>
