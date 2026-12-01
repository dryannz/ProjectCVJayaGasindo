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
            font-family: "DejaVu Serif", serif;
            font-size: 9pt;
            line-height: 1.35;
        }

        .page {
            min-height: 257mm;
            border: 0.8pt solid #3b3b98;
            padding: 7mm;
            position: relative;
        }

        .header { border-bottom: 0.8pt solid #3b3b98; padding-bottom: 5pt; }
        .header-table, .identity, .signature, .summary, .items { border-collapse: collapse; width: 100%; }
        .header-table td { vertical-align: middle; }
        .logo-cell { width: 58pt; }
        .logo { height: 48pt; width: 48pt; object-fit: contain; }
        .logo-fallback { color: #3b3b98; font-size: 8pt; font-weight: bold; line-height: 1.15; }
        .company-name { color: #3b3b98; font-size: 15pt; font-style: italic; font-weight: bold; text-transform: uppercase; }
        .company-line { font-size: 8pt; }
        .company-label { color: #3b3b98; font-weight: bold; }
        .description { margin: 5pt 0 0; text-align: center; font-size: 7.5pt; font-style: italic; }
        .identity { margin-top: 8pt; border: 0.6pt solid #333; }
        .identity td { padding: 5pt; vertical-align: top; }
        .identity-left { width: 53%; border-right: 0.6pt solid #333; }
        .identity-right { width: 47%; }
        .identity-label { color: #3b3b98; font-weight: bold; }
        .identity-name { font-size: 10.5pt; font-weight: bold; }
        .meta td { padding: 1.5pt 0; vertical-align: top; }
        .meta-label { width: 34%; color: #3b3b98; font-weight: bold; }
        .title-bar { margin: 8pt 0 7pt; padding: 5pt; background: #eeedf7; color: #3b3b98; text-align: center; font-size: 12pt; font-weight: bold; }
        .subtitle { margin: -3pt 0 7pt; text-align: center; font-size: 8pt; }
        .items { border: 0.6pt solid #333; }
        .items th { background: #3b3b98; color: #fff; font-size: 8pt; font-weight: bold; padding: 5pt 4pt; text-align: center; }
        .items td { border-top: 0.5pt solid #999; padding: 5pt 4pt; vertical-align: top; }
        .items tr { page-break-inside: avoid; }
        .items .number { text-align: center; width: 5%; }
        .items .description-cell { width: 42%; }
        .items .qty { text-align: center; width: 13%; }
        .items .unit-price, .items .amount { text-align: right; white-space: nowrap; width: 20%; }
        .items .unit { display: block; color: #555; font-size: 7.5pt; }
        .empty-row { color: #555; text-align: center; }
        .summary { margin-top: 7pt; width: 52%; margin-left: auto; }
        .summary td { padding: 2.5pt 4pt; }
        .summary-label { text-align: right; }
        .summary-value { text-align: right; white-space: nowrap; }
        .summary-total td { border-top: 1pt solid #3b3b98; color: #3b3b98; font-size: 10.5pt; font-weight: bold; padding-top: 5pt; }
        .terbilang { margin-top: 6pt; padding: 5pt; border-top: 0.6pt solid #3b3b98; border-bottom: 0.6pt solid #3b3b98; font-weight: bold; }
        .section-title { margin: 8pt 0 3pt; color: #3b3b98; font-weight: bold; }
        .terms { margin: 2pt 0 0 16pt; padding: 0; }
        .terms li { margin-bottom: 2pt; }
        .notes { margin-top: 6pt; white-space: pre-line; }
        .signature { margin-top: 18pt; page-break-inside: avoid; }
        .signature td { width: 50%; padding: 0 10pt; text-align: center; vertical-align: top; }
        .signature td:first-child { padding-left: 0; }
        .signature td:last-child { padding-right: 0; }
        .signature-space { height: 55pt; }
        .signature-images { height: 46pt; }
        .stamp, .signature-image { height: 42pt; width: 72pt; object-fit: contain; }
        .signer-name { display: inline-block; border-bottom: 0.6pt solid #222; font-weight: bold; }
        .two-column-box { margin-top: 12pt; page-break-inside: avoid; }
        .two-column-box td { border: 0.6pt solid #333; height: 125pt; padding: 6pt; vertical-align: top; width: 50%; }
        .watermark { color: #c7c6db; font-size: 42pt; font-weight: bold; left: 15%; position: fixed; text-align: center; top: 45%; transform: rotate(-32deg); width: 70%; z-index: -1; }
        .muted { color: #555; }
        .nowrap { white-space: nowrap; }
        .page-break-avoid { page-break-inside: avoid; }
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
                        <img src="{{ $company['logo'] }}" alt="Logo {{ $company['name'] }}" width="48" height="48" class="logo">
                    @else
                        <div class="logo-fallback">{{ $company['name'] }}</div>
                    @endif
                </td>
                <td>
                    <div class="company-name">{{ $company['name'] }}</div>
                    <div class="company-line"><span class="company-label">Alamat :</span> {{ $company['address'] }}</div>
                    @if ($company['email'])
                        <div class="company-line"><span class="company-label">E-mail :</span> {{ $company['email'] }}</div>
                    @endif
                    @if ($company['phone'])
                        <div class="company-line"><span class="company-label">Telepon :</span> {{ $company['phone'] }}</div>
                    @endif
                    @if ($company['npwp'])
                        <div class="company-line"><span class="company-label">NPWP :</span> {{ $company['npwp'] }}</div>
                    @endif
                </td>
            </tr>
        </table>
        @if ($company['description'])
            <p class="description">{{ $company['description'] }}</p>
        @endif
    </header>

    @yield('document')
</div>
</body>
</html>
