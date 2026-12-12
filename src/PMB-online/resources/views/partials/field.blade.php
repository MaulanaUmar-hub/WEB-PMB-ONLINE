{{--
    Satu kolom isian, dipakai biodata dan daftar ulang. Variabel yang dipakai:
    $kolom  nama kolom di tabel
    $sumber (opsional) model asal nilai awal, default $daftarUlang
    $label
    $tipe   (opsional) text | date | number | email | select | textarea, default text
    $wajib  (opsional) true = tanda * dan required
    $opsi   (untuk select) daftar pilihan
    $contoh (opsional) placeholder
    $hint   (opsional) teks kecil di bawah isian
    $kunci  (opsional) nilai dari data lain: tampil saja, tidak ikut terkirim
--}}
@php
    $tipe  = $tipe  ?? 'text';
    $wajib = $wajib ?? false;
    $isi   = old($kolom, ($sumber ?? $daftarUlang)->$kolom ?? '');
@endphp

<div class="field">
    <label for="{{ $kolom }}">{{ $label }}{{ $wajib ? ' *' : '' }}</label>

    @if (isset($kunci))
        <input id="{{ $kolom }}" type="text" value="{{ $kunci }}" disabled>
    @elseif ($tipe === 'select')
        <select id="{{ $kolom }}" name="{{ $kolom }}" @required($wajib)>
            <option value="">Pilih</option>
            @foreach ($opsi as $o)
                <option value="{{ $o }}" @selected((string) $isi === (string) $o)>{{ $o }}</option>
            @endforeach
        </select>
    @elseif ($tipe === 'textarea')
        <textarea id="{{ $kolom }}" name="{{ $kolom }}" rows="3" placeholder="{{ $contoh ?? '' }}" @required($wajib)>{{ $isi }}</textarea>
    @else
        <input id="{{ $kolom }}" type="{{ $tipe }}" name="{{ $kolom }}" value="{{ $isi }}"
               placeholder="{{ $contoh ?? '' }}" @required($wajib)>
    @endif

    @isset($hint)
        <span class="hint">{{ $hint }}</span>
    @endisset
    @error($kolom)
        <span class="err">{{ $message }}</span>
    @enderror
</div>
