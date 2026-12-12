{{--
    Checkbox daftar ulang. Variabel yang dipakai:
    $kolom, $label, $wajib (opsional), $bawaan (opsional, 1 = tercentang dari awal)
--}}
<div class="pmb-centang">
    <label>
        <input type="checkbox" name="{{ $kolom }}" value="1"
               @checked(old($kolom, $daftarUlang->$kolom ?? $bawaan ?? 0) == 1) @required($wajib ?? false)>
        <span>{{ $label }}</span>
    </label>
    @error($kolom)
        <span class="err">{{ $message }}</span>
    @enderror
</div>
