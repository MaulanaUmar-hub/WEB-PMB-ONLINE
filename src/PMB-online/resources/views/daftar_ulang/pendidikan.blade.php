{{-- Langkah 4: riwayat pendidikan dan dokumen --}}
@php
    $berkasWajib    = ['file_ijazah', 'file_foto', 'file_ktp', 'file_kk', 'file_pernyataan'];
    $berkasTerunggah = collect($berkasWajib)->filter(fn ($b) => $daftarUlang->$b)->count();
@endphp

<section class="card">
    <h2>Riwayat pendidikan</h2>
    <div class="row row--3">
        @include('partials.field', ['kolom' => 'asal_sekolah', 'label' => 'Sekolah asal', 'wajib' => true])
        @include('partials.field', ['kolom' => 'jurusan', 'label' => 'Jurusan', 'tipe' => 'select', 'wajib' => true,
            'opsi' => ['IPA', 'IPS', 'Bahasa', 'Keagamaan', 'Kejuruan (SMK)', 'Paket C', 'Lainnya']])
        @include('partials.field', ['kolom' => 'tahun_lulus', 'label' => 'Tahun lulus', 'tipe' => 'select', 'wajib' => true,
            'opsi' => range(date('Y'), date('Y') - 15)])
    </div>
    @include('partials.field', ['kolom' => 'nomor_ijazah', 'label' => 'Nomor ijazah (opsional)',
        'hint' => 'Belum punya ijazah? Unggah Surat Keterangan Lulus (SKL) di bawah.'])
</section>

<section class="card">
    <div class="card-head">
        <h2>Dokumen daftar ulang</h2>
        <span class="hint">{{ $berkasTerunggah }} dari {{ count($berkasWajib) }} berkas wajib diunggah</span>
    </div>

    @include('partials.berkas', ['kolom' => 'file_ijazah', 'wajib' => true,
        'label' => 'Ijazah atau Surat Keterangan Lulus (legalisir)', 'hint' => 'Hasil pindai berwarna, semua halaman dalam satu PDF.'])
    @include('partials.berkas', ['kolom' => 'file_foto', 'wajib' => true, 'terima' => '.jpg,.jpeg,.png',
        'label' => 'Pas foto (3 x 4)', 'hint' => 'JPG atau PNG, wajah terlihat jelas. Dipakai untuk KTM.'])
    @include('partials.berkas', ['kolom' => 'file_ktp', 'wajib' => true,
        'label' => 'KTP atau Kartu Pelajar', 'hint' => 'Seluruh bagian kartu terlihat.'])
    @include('partials.berkas', ['kolom' => 'file_kk', 'wajib' => true,
        'label' => 'Kartu Keluarga (KK)', 'hint' => 'Lembar depan, terbaca jelas.'])
    @include('partials.berkas', ['kolom' => 'file_pernyataan', 'wajib' => true,
        'label' => 'Surat Pernyataan Mahasiswa (bermeterai)', 'hint' => 'Ditandatangani di atas meterai, lalu dipindai.'])
    @include('partials.berkas', ['kolom' => 'file_sehat',
        'label' => 'Surat Keterangan Sehat', 'hint' => 'Dari puskesmas, klinik, atau rumah sakit.'])
</section>
