@php
    $withPrices = $withPrices ?? true;
    $totals = $totals ?? [];
@endphp

<table class="grid">
    <thead>
    <tr>
        <th rowspan="2" style="width: {{ $withPrices ? 6 : 10 }}%">No</th>
        <th rowspan="2" style="width: {{ $withPrices ? 44 : 51 }}%">Description</th>
        <th colspan="2">Volume</th>
        @if ($withPrices)
            <th style="width: 17%">Unit Price</th>
            <th style="width: 17%">Amount</th>
        @endif
    </tr>
    <tr>
        <th style="width: {{ $withPrices ? 7 : 10 }}%">Qty</th>
        <th style="width: {{ $withPrices ? 9 : 29 }}%">Unit</th>
        @if ($withPrices)
            <th>Rp</th>
            <th>Rp</th>
        @endif
    </tr>
    </thead>
    <tbody>
    @forelse ($rows as $index => $row)
        <tr>
            <td class="tengah">{{ $index + 1 }}</td>
            <td>
                {{ $row['description'] }}
                @if (! empty($row['detail']))
                    <div class="muted">{{ $row['detail'] }}</div>
                @endif
            </td>
            <td class="tengah">{{ $row['qty'] }}</td>
            <td class="tengah">{{ $row['unit'] ?: '-' }}</td>
            @if ($withPrices)
                @if ($row['unit_price'] === null)
                    <td colspan="2" class="tengah">Harga sesuai penawaran</td>
                @else
                    <td class="kanan">{{ $row['unit_price'] }}</td>
                    <td class="kanan">{{ $row['amount'] }}</td>
                @endif
            @endif
        </tr>
    @empty
        <tr><td colspan="{{ $withPrices ? 6 : 4 }}" class="tengah">Belum ada item pada dokumen ini.</td></tr>
    @endforelse
    @include('pdf.components.summary', ['lines' => $totals])
    </tbody>
</table>
