{{-- Langkah 1: konfirmasi kursi --}}
<section class="card">
    <h2>Hasil seleksi</h2>
    <div class="pmb-ringkas">
        <div><span>Nomor pendaftaran</span>{{ $pendaftar->id }}</div>
        <div><span>Diterima di</span>{{ $pendaftar->kelulusan }} - {{ $prodiLulus->nama_prodi ?? '-' }}</div>
        <div><span>Jalur dan gelombang</span>{{ ucfirst($pendaftar->jalur) }} - Gelombang {{ $pendaftar->gelombang }}</div>
        <div><span>Status</span><b class="pmb-badge pmb-badge--selesai">LULUS</b></div>
    </div>
</section>

<section class="card">
    <h2>Konfirmasi kursi</h2>

    @include('partials.radio', [
        'kolom'  => 'ambil_kursi',
        'label'  => 'Apakah Anda mengambil kursi ini?',
        'opsi'   => ['ya' => 'Ya, saya mengambil kursi ini', 'tidak' => 'Tidak, saya mengundurkan diri'],
        'bawaan' => 'ya',
        'tumpuk' => true,
    ])
    <p class="hint">Bila mengundurkan diri, pengunduran diri langsung dikirim ke panitia dan langkah berikutnya ditutup.</p>

    <fieldset data-tampil="ambil_kursi=ya">
        <div class="row">
            @include('partials.field', ['kolom' => 'kelas', 'label' => 'Kelas perkuliahan', 'tipe' => 'select', 'wajib' => true,
                'opsi' => ['Kelas pagi', 'Kelas malam']])
            @include('partials.field', ['kolom' => 'ukuran_jas', 'label' => 'Ukuran jas almamater', 'tipe' => 'select', 'wajib' => true,
                'opsi' => ['S', 'M', 'L', 'XL', 'XXL', 'XXXL']])
        </div>
    </fieldset>
</section>

<fieldset data-tampil="ambil_kursi=ya">
    <section class="card">
        <h2>Pernyataan</h2>
        @include('partials.centang', ['kolom' => 'setuju_peraturan', 'wajib' => true,
            'label' => 'Saya bersedia mematuhi peraturan akademik dan tata tertib Universitas Nurdin Hamzah.'])
        @include('partials.centang', ['kolom' => 'setuju_biaya', 'wajib' => true,
            'label' => 'Saya memahami bahwa biaya daftar ulang yang sudah dibayar mengikuti ketentuan pengembalian biaya dari keuangan.'])
    </section>
</fieldset>
