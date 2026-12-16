{{--
    Satu baris unggah berkas daftar ulang. Variabel yang dipakai:
    $kolom, $label, $hint, $wajib (opsional), $terima (opsional, default gambar dan PDF)
--}}
@php
    $wajib = $wajib ?? false;
    $path  = $daftarUlang->$kolom;
@endphp

<div class="pmb-berkas">
    <div class="pmb-berkas__info">
        <label class="pmb-berkas__judul" for="{{ $kolom }}">{{ $label }}{{ $wajib ? ' *' : '' }}</label>
        <span class="hint">{{ $hint }}</span>
        @error($kolom)
            <span class="err">{{ $message }}</span>
        @enderror
    </div>
    <div class="pmb-berkas__aksi">
        @if ($path)
            <a class="link-small" href="{{ asset('storage/' . $path) }}" target="_blank">Lihat berkas</a>
            <span class="pmb-badge pmb-badge--selesai">Terunggah</span>
        @else
            <span class="pmb-badge pmb-badge--terkunci">{{ $wajib ? 'Belum diunggah' : 'Opsional' }}</span>
        @endif
        {{-- Sudah pernah diunggah: memilih berkas baru akan mengganti yang lama --}}
        <input id="{{ $kolom }}" type="file" name="{{ $kolom }}"
               accept="{{ $terima ?? '.jpg,.jpeg,.png,.pdf' }}" @required($wajib && ! $path)>
    </div>
</div>
