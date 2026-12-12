{{-- Langkah 5: bukti pembayaran daftar ulang --}}
<section class="card">
    <h2>Unggah bukti transfer</h2>
    <div class="row row--3">
        @include('partials.field', ['kolom' => 'tanggal_transfer', 'label' => 'Tanggal transfer', 'tipe' => 'date', 'wajib' => true])
        @include('partials.field', ['kolom' => 'bank_pengirim', 'label' => 'Bank pengirim', 'tipe' => 'select', 'wajib' => true,
            'opsi' => ['BRI', 'BNI', 'BCA', 'Mandiri', 'BSI', 'Bank Jambi', 'Lainnya']])
        @include('partials.field', ['kolom' => 'nama_rekening', 'label' => 'Nama pemilik rek. pengirim', 'wajib' => true])
        @include('partials.field', ['kolom' => 'nominal', 'label' => 'Nominal ditransfer (Rp)', 'tipe' => 'number', 'wajib' => true, 'contoh' => 'Angka saja'])
    </div>
    @include('partials.berkas', ['kolom' => 'file_bukti', 'wajib' => true,
        'label' => 'File bukti transfer', 'hint' => 'Nominal dan tanggal transfer harus terlihat jelas. JPG, PNG, atau PDF, maksimal 1 MB.'])
</section>

<div class="pmb-notice">Setelah daftar ulang dikirim, bukti pembayaran menunggu verifikasi panitia.</div>
