@php
    $twoColumn = $twoColumn ?? false;
    $leftTitle = $leftTitle ?? 'Penerima';
    $leftName = $leftName ?? null;
@endphp

<table class="signature {{ $twoColumn ? 'two-column-box' : '' }}">
    <tr>
        @if ($twoColumn)
            <td>
                <div>{{ $leftTitle }} :</div>
                <div class="muted">{{ $leftName ?: 'Nama penerima' }}</div>
                <div class="signature-space"></div>
                <div>(____________________)</div>
            </td>
        @endif
        <td @if (! $twoColumn) colspan="2" @endif>
            <div>Hormat kami,</div>
            <div>{{ $company['name'] }}</div>
            <div class="signature-images">
                @if ($company['stamp'])
                    <img src="{{ $company['stamp'] }}" alt="Cap perusahaan" width="72" height="42" class="stamp">
                @endif
                @if ($company['signature'])
                    <img src="{{ $company['signature'] }}" alt="Tanda tangan perusahaan" width="72" height="42" class="signature-image">
                @endif
            </div>
            <div class="signature-space"></div>
            @if ($company['signer']['name'])
                <div class="signer-name">{{ $company['signer']['name'] }}</div>
            @else
                <div class="muted">Nama penandatangan belum diisi</div>
            @endif
            @if ($company['signer']['role'])
                <div class="muted">{{ $company['signer']['role'] }}</div>
            @endif
        </td>
    </tr>
</table>
