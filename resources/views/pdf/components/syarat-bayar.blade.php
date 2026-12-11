{{-- Kotak syarat bergaris; rekening dan NPWP ikut dicetak pada tagihan dan penawaran. --}}
@php
    $baris = array_map(static fn (string $isi): string => ltrim($isi, '- '), $baris);

    if ($denganRekening ?? false) {
        if ($company['bank']['number']) {
            $baris[] = trim('Transfer '.$company['bank']['name']).' Rek. Nomor : '.$company['bank']['number'];
        }
        if ($company['bank']['holder']) {
            $baris[] = 'Atas Nama : '.$company['bank']['holder'];
        }
        if ($company['npwp']) {
            $baris[] = 'NPWP : '.$company['npwp'];
        }
    }
@endphp

<div class="syarat">
    <div class="syarat-judul">{{ $judul }} :</div>
    @forelse ($baris as $isi)
        <div>- {{ $isi }}</div>
    @empty
        <div>-</div>
    @endforelse
</div>
