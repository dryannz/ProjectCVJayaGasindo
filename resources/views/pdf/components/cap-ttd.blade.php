{{-- Ruang cap, meterai, dan tanda tangan beserta nama penandatangan. --}}
<div class="ruang-ttd">
    @if ($company['stamp'])
        <img src="{{ $company['stamp'] }}" alt="Cap perusahaan" width="72" height="58" class="stamp">
    @endif
    @if ($company['signature'])
        <img src="{{ $company['signature'] }}" alt="Tanda tangan perusahaan" width="72" height="58" class="signature-image">
    @endif
</div>
@if ($company['signer']['name'])
    <div class="nama-ttd">{{ $company['signer']['name'] }}</div>
@else
    <div class="muted">Nama penandatangan belum diisi</div>
@endif
@if ($company['signer']['role'])
    <div class="muted">{{ $company['signer']['role'] }}</div>
@endif
