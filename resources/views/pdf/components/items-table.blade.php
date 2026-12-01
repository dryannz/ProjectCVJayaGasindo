@php
    $withPrices = $withPrices ?? true;
@endphp

<table class="items">
    <thead style="display: table-header-group;">
    <tr>
        <th class="number">No</th>
        <th class="description-cell">Description</th>
        <th class="qty">Volume</th>
        @if ($withPrices)
            <th class="unit-price">Unit Price (Rp)</th>
            <th class="amount">Amount (Rp)</th>
        @endif
    </tr>
    </thead>
    <tbody>
    @forelse ($rows as $index => $row)
        <tr>
            <td class="number">{{ $index + 1 }}</td>
            <td class="description-cell">
                {{ $row['description'] }}
                @if (! empty($row['detail']))
                    <span class="unit">{{ $row['detail'] }}</span>
                @endif
            </td>
            <td class="qty">{{ $row['qty'] }}<span class="unit">{{ $row['unit'] ?: '-' }}</span></td>
            @if ($withPrices)
                <td class="unit-price">{{ $row['unit_price'] }}</td>
                <td class="amount">{{ $row['amount'] }}</td>
            @endif
        </tr>
    @empty
        <tr>
            <td colspan="{{ $withPrices ? 5 : 3 }}" class="empty-row">Belum ada item pada dokumen ini.</td>
        </tr>
    @endforelse
    </tbody>
</table>
