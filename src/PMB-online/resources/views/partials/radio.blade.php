{{--
    Pilihan radio, dipakai biodata dan daftar ulang. Variabel yang dipakai:
    $sumber (opsional) model asal nilai awal, default $daftarUlang
    $kolom, $label, $opsi ([nilai => teks]), $bawaan (opsional, nilai awal),
    $tumpuk (opsional, true = satu pilihan per baris)
--}}
@php $isi = old($kolom, ($sumber ?? $daftarUlang)->$kolom ?? $bawaan ?? ''); @endphp

<div class="pmb-opsi-grup">
    <span class="pmb-opsi-label">{{ $label }} *</span>
    <div class="pmb-opsi {{ ($tumpuk ?? false) ? 'pmb-opsi--tumpuk' : '' }}">
        @foreach ($opsi as $nilai => $teks)
            <label class="pmb-opsi__item">
                <input type="radio" name="{{ $kolom }}" value="{{ $nilai }}" @checked($isi === $nilai) required>
                <span>{{ $teks }}</span>
            </label>
        @endforeach
    </div>
    @error($kolom)
        <span class="err">{{ $message }}</span>
    @enderror
</div>
