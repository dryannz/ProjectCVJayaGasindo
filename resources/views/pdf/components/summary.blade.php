{{-- Baris jumlah di bawah item; baris terakhir (TOTAL) ditebalkan. --}}
@foreach ($lines as [$label, $nilai])
    <tr>
        <td colspan="2"></td>
        <td colspan="3" class="kanan">@if ($loop->last)<strong>{{ $label }}</strong>@else{{ $label }}@endif</td>
        <td class="kanan">@if ($loop->last)<strong>{{ $nilai }}</strong>@else{{ $nilai }}@endif</td>
    </tr>
@endforeach
