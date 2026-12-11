{{-- Blok tanda tangan: perusahaan di kanan, dan penerima atau teknisi di kiri bila diisi. --}}
@php
    $kiri = $kiri ?? null;
    $tanggal = $tanggal ?? null;
@endphp

<table class="ttd {{ $kiri ? 'ttd-kotak' : '' }}">
    <tr>
        <td>
            @if ($kiri)
                <div>{{ $kiri['judul'] }} :</div>
                <div>{{ $kiri['pihak'] }}</div>
                <div class="ruang-ttd"></div>
                <div>( {{ $kiri['nama'] ?: '______________________' }} )</div>
                @if (! empty($kiri['catatan']))
                    <div class="muted">{{ $kiri['catatan'] }}</div>
                @endif
            @endif
        </td>
        <td>
            @if ($tanggal && $company['city'])
                <div>{{ $company['city'] }}, {{ $format::date($tanggal) }}</div>
            @endif
            <div>{{ $kiri ? 'Hormat Kami :' : 'Hormat kami,' }}</div>
            <div style="text-transform: uppercase">{{ $company['name'] }}</div>
            @include('pdf.components.cap-ttd')
        </td>
    </tr>
</table>
