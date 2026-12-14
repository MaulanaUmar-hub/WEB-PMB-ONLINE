{{-- Langkah 3: orang tua / wali --}}
@php
    $opsiPendidikan  = ['Tidak sekolah', 'SD', 'SMP', 'SMA / SMK', 'D1 - D3', 'D4 / S1', 'S2', 'S3'];
    $opsiPekerjaan   = ['Tidak bekerja', 'PNS / TNI / Polri', 'Karyawan swasta', 'Wiraswasta', 'Petani', 'Nelayan', 'Buruh', 'Pensiunan', 'Lainnya'];
    $opsiPenghasilan = ['Tidak berpenghasilan', 'Kurang dari Rp1.000.000', 'Rp1.000.000 - Rp2.999.999', 'Rp3.000.000 - Rp4.999.999', 'Rp5.000.000 - Rp9.999.999', 'Rp10.000.000 ke atas'];
@endphp

<section class="card">
    <h2>Ayah</h2>
    @include('partials.centang', ['kolom' => 'ayah_meninggal',
        'label' => 'Ayah sudah meninggal dunia (kolom pekerjaan dan penghasilan tidak wajib diisi)'])
    <div class="row row--3">
        @include('partials.field', ['kolom' => 'nama_ayah', 'label' => 'Nama ayah', 'wajib' => true])
        @include('partials.field', ['kolom' => 'nik_ayah', 'label' => 'NIK ayah (opsional)', 'contoh' => '16 digit'])
        @include('partials.field', ['kolom' => 'tanggal_lahir_ayah', 'label' => 'Tanggal lahir (opsional)', 'tipe' => 'date'])
        @include('partials.field', ['kolom' => 'pendidikan_ayah', 'label' => 'Pendidikan terakhir', 'tipe' => 'select', 'wajib' => true, 'opsi' => $opsiPendidikan])
    </div>
    <fieldset data-tampil="ayah_meninggal=0">
        <div class="row">
            @include('partials.field', ['kolom' => 'pekerjaan_ayah', 'label' => 'Pekerjaan', 'tipe' => 'select', 'wajib' => true, 'opsi' => $opsiPekerjaan])
            @include('partials.field', ['kolom' => 'penghasilan_ayah', 'label' => 'Penghasilan per bulan', 'tipe' => 'select', 'wajib' => true, 'opsi' => $opsiPenghasilan])
        </div>
        @include('partials.field', ['kolom' => 'hp_ayah', 'label' => 'Nomor HP (opsional)', 'contoh' => '08xx xxxx xxxx'])
    </fieldset>
</section>

<section class="card">
    <h2>Ibu</h2>
    <div class="row row--3">
        @include('partials.field', ['kolom' => 'nama_ibu', 'label' => 'Nama ibu', 'kunci' => $daftarUlang->nama_ibu, 'hint' => 'Diambil dari langkah 02.'])
        @include('partials.field', ['kolom' => 'nik_ibu', 'label' => 'NIK ibu (opsional)', 'contoh' => '16 digit'])
        @include('partials.field', ['kolom' => 'tanggal_lahir_ibu', 'label' => 'Tanggal lahir (opsional)', 'tipe' => 'date'])
        @include('partials.field', ['kolom' => 'pendidikan_ibu', 'label' => 'Pendidikan terakhir', 'tipe' => 'select', 'wajib' => true, 'opsi' => $opsiPendidikan])
        @include('partials.field', ['kolom' => 'pekerjaan_ibu', 'label' => 'Pekerjaan', 'tipe' => 'select', 'wajib' => true, 'opsi' => array_merge(['Ibu rumah tangga'], $opsiPekerjaan)])
        @include('partials.field', ['kolom' => 'penghasilan_ibu', 'label' => 'Penghasilan per bulan', 'tipe' => 'select', 'wajib' => true, 'opsi' => $opsiPenghasilan])
        @include('partials.field', ['kolom' => 'hp_ibu', 'label' => 'Nomor HP (opsional)', 'contoh' => '08xx xxxx xxxx'])
    </div>
</section>

<section class="card">
    <h2>Wali</h2>
    <p class="hint">Isi bila Anda tinggal bersama atau dibiayai oleh wali, bukan orang tua.</p>
    @include('partials.radio', ['kolom' => 'ada_wali', 'label' => 'Apakah ada wali?',
        'opsi' => ['tidak' => 'Tidak ada', 'ya' => 'Ya'], 'bawaan' => 'tidak'])
    <fieldset data-tampil="ada_wali=ya">
        <div class="row row--3">
            @include('partials.field', ['kolom' => 'nama_wali', 'label' => 'Nama wali', 'wajib' => true])
            @include('partials.field', ['kolom' => 'hubungan_wali', 'label' => 'Hubungan', 'wajib' => true, 'contoh' => 'Paman, kakak, dll.'])
            @include('partials.field', ['kolom' => 'hp_wali', 'label' => 'Nomor HP wali', 'wajib' => true, 'contoh' => '08xx xxxx xxxx'])
        </div>
    </fieldset>
</section>
