{{-- Langkah 2: data pribadi. Kolom dengan 'kunci' diambil dari tabel biodata. --}}
<div class="pmb-notice">
    Kolom terkunci diambil dari biodata yang sudah dikonfirmasi. Hubungi panitia bila ada yang perlu diperbaiki.
</div>

<section class="card">
    <h2>Identitas</h2>
    <div class="row row--3">
        @include('partials.field', ['kolom' => 'nik', 'label' => 'NIK', 'kunci' => $biodata->nik])
        @include('partials.field', ['kolom' => 'nama', 'label' => 'Nama lengkap', 'kunci' => $biodata->nama])
        @include('partials.field', ['kolom' => 'tempat_lahir', 'kunci' => $biodata->tempat_lahir, 'label' => 'Tempat lahir', 'wajib' => true, 'contoh' => 'Kota Jambi'])
        @include('partials.field', ['kolom' => 'tanggal_lahir', 'label' => 'Tanggal lahir', 'kunci' => $biodata->tanggal_lahir])
        @include('partials.field', ['kolom' => 'nisn', 'kunci' => $biodata->nisn, 'label' => 'NISN', 'wajib' => true])
        @include('partials.field', ['kolom' => 'agama', 'label' => 'Agama', 'kunci' => $biodata->agama ?? '-'])
        @include('partials.field', ['kolom' => 'gender', 'label' => 'Jenis kelamin', 'kunci' => $biodata->gender])
    </div>
    <div class="row">
        @include('partials.field', ['kolom' => 'nama_ibu', 'kunci' => $biodata->nama_ibu, 'label' => 'Nama ibu kandung', 'wajib' => true, 'contoh' => 'Sesuai Kartu Keluarga (KK)'])
        @include('partials.field', ['kolom' => 'kewarganegaraan', 'kunci' => $biodata->kewarganegaraan, 'label' => 'Kewarganegaraan', 'tipe' => 'select', 'wajib' => true,
            'opsi' => ['Indonesia (WNI)', 'Asing (WNA)']])
    </div>
    @include('partials.field', ['kolom' => 'npwp', 'kunci' => $biodata->npwp, 'label' => 'NPWP (opsional)'])
</section>

<section class="card">
    <h2>Alamat sesuai KTP</h2>
    @include('partials.field', ['kolom' => 'alamat', 'label' => 'Jalan dan nomor rumah', 'kunci' => $biodata->alamat])
    <div class="row row--3">
        @include('partials.field', ['kolom' => 'rt', 'label' => 'RT', 'kunci' => $biodata->rt])
        @include('partials.field', ['kolom' => 'rw', 'label' => 'RW', 'kunci' => $biodata->rw])
        @include('partials.field', ['kolom' => 'kelurahan', 'label' => 'Kelurahan / desa', 'kunci' => $biodata->kelurahan])
        @include('partials.field', ['kolom' => 'kecamatan', 'label' => 'Kecamatan', 'kunci' => $biodata->kecamatan])
        @include('partials.field', ['kolom' => 'kabupaten', 'kunci' => $biodata->kabupaten, 'label' => 'Kabupaten / kota', 'wajib' => true, 'contoh' => 'Kota Jambi'])
        @include('partials.field', ['kolom' => 'provinsi', 'kunci' => $biodata->provinsi, 'label' => 'Provinsi', 'wajib' => true, 'contoh' => 'Jambi'])
        @include('partials.field', ['kolom' => 'kode_pos', 'kunci' => $biodata->kode_pos, 'label' => 'Kode pos', 'wajib' => true])
    </div>
    @include('partials.centang', ['kolom' => 'alamat_sama', 'bawaan' => 1,
        'label' => 'Alamat tinggal saat ini sama dengan alamat KTP'])
    <fieldset data-tampil="alamat_sama=0">
        @include('partials.field', ['kolom' => 'alamat_domisili', 'label' => 'Alamat tinggal saat ini', 'tipe' => 'textarea', 'wajib' => true])
    </fieldset>
</section>

<section class="card">
    <h2>Kontak dan tempat tinggal</h2>
    <div class="row row--3">
        @include('partials.field', ['kolom' => 'nomor_hp', 'label' => 'Nomor HP / WhatsApp', 'kunci' => $biodata->nomor_hp])
        @include('partials.field', ['kolom' => 'email', 'label' => 'Email', 'kunci' => $biodata->email])
        @include('partials.field', ['kolom' => 'jenis_tinggal', 'label' => 'Jenis tinggal', 'tipe' => 'select', 'wajib' => true,
            'opsi' => ['Bersama orang tua', 'Wali', 'Kos', 'Asrama', 'Rumah sendiri', 'Lainnya']])
        @include('partials.field', ['kolom' => 'transportasi', 'label' => 'Alat transportasi ke kampus', 'tipe' => 'select', 'wajib' => true,
            'opsi' => ['Jalan kaki', 'Sepeda', 'Sepeda motor', 'Mobil pribadi', 'Angkutan umum', 'Ojek online', 'Lainnya']])
    </div>
</section>

<section class="card">
    <h2>Bantuan pendidikan</h2>
    @include('partials.radio', ['kolom' => 'penerima_kip', 'label' => 'Apakah Anda penerima KIP / KPS?',
        'opsi' => ['tidak' => 'Tidak', 'ya' => 'Ya'], 'bawaan' => 'tidak'])
    <fieldset data-tampil="penerima_kip=ya">
        @include('partials.field', ['kolom' => 'nomor_kip', 'label' => 'Nomor kartu KIP / KPS', 'wajib' => true])
    </fieldset>
</section>
