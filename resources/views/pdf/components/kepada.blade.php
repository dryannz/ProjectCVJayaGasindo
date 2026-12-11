{{-- Kotak penerima (kiri) dan rincian dokumen (kanan). --}}
@php
    $tebal = $tebal ?? [];
@endphp

<table class="kotak">
    <tr>
        <td class="kepada">
            <div>Kepada Yth :</div>
            <div class="tujuan"><strong>{{ $recipient['name'] }}</strong><br>{{ $recipient['address'] }}</div>
        </td>
        <td rowspan="2">
            <table class="rincian">
                @foreach ($rincian as $label => $isi)
                    <tr>
                        <td class="label">{{ $label }}</td>
                        <td class="titik">:</td>
                        <td>@if (in_array($label, $tebal, true))<strong>{{ $isi }}</strong>@else{{ $isi }}@endif</td>
                    </tr>
                @endforeach
            </table>
        </td>
    </tr>
    <tr>
        <td class="attn">Attn : @if ($attnTebal ?? false)<strong>{{ $recipient['attn'] }}</strong>@else{{ $recipient['attn'] }}@endif</td>
    </tr>
</table>
