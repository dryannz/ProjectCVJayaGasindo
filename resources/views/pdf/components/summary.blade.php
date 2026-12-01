<table class="summary">
    <tbody>
    @foreach ($lines as $line)
        @if (! ($line['hidden'] ?? false))
            <tr class="{{ ($line['total'] ?? false) ? 'summary-total' : '' }}">
                <td class="summary-label">{{ $line['label'] }}</td>
                <td class="summary-value">{{ $line['value'] }}</td>
            </tr>
        @endif
    @endforeach
    </tbody>
</table>
