<?php

namespace App\Http\Controllers;

use App\Models\biodata;
use App\Models\daftar_ulang;
use App\Models\data_pendaftar;
use App\Models\data_pmb;
use App\Models\pembayaran;
use App\Models\prodi;
use App\Models\ruang;
use App\Models\seleksi;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class crud_admin extends Controller
{
    public function dashboard()
    {
        $pendaftar = data_pendaftar::with('dataPembayaran')
            ->where('status', 1)
            ->get()
            // Urutan: menunggu verifikasi dulu, lalu belum upload, terakhir yang sudah verified
            ->sortBy(function ($p) {
                $bayar = $p->dataPembayaran;
                $rank = ! $bayar || ! $bayar->path ? 1 : ($bayar->confirmed ? 2 : 0);

                return [$rank, $p->id];
            })
            ->values();

        // Nama peserta ada di tabel biodata
        $nama = biodata::whereIn('email', $pendaftar->pluck('email'))->pluck('nama', 'email');

        return view('verifikasi', compact('pendaftar', 'nama'));
    }

    public function verify($id)
    {
        $pendaftar = data_pendaftar::where('status', 1)->where('id', $id)->first();
        if (! $pendaftar) {
            return back()->with('error', 'Data pendaftar tidak ditemukan.');
        }

        $pembayaran = pembayaran::where('id_daftar', $id)->first();
        if (! $pembayaran) {
            return back()->with('error', 'Data pembayaran tidak ditemukan.');
        }

        if ($pembayaran->confirmed == 1) {
            return back()->with('error', 'Pembayaran ini sudah diverifikasi.');
        }

        // Ruang dicek sebelum pembayaran dikonfirmasi, supaya tidak terjadi
        // pembayaran terverifikasi tetapi peserta tidak mendapat ruangan.
        $ruang = ruang::where('gelombang', $pendaftar->gelombang)->first();
        if (! $ruang) {
            return back()->with('error', "Ruang untuk gelombang {$pendaftar->gelombang} belum tersedia. Tambahkan ruang terlebih dahulu.");
        }

        DB::transaction(function () use ($pembayaran, $pendaftar, $ruang) {
            $pembayaran->confirmed = 1;
            $pembayaran->save();
            $pendaftar->update(['ruangan' => $ruang->nama_ruang]);
        });

        return back()->with('success', 'Pembayaran berhasil diverifikasi.');
    }

    public function nilai()
    {
        // Hanya peserta yang pembayarannya sudah diverifikasi dan belum ditetapkan prodinya
        $pendaftar = $this->calonSeleksi()
            ->where('status', 1)
            ->orderBy('id')
            ->get();

        // Nama peserta ada di tabel biodata
        $nama = biodata::whereIn('email', $pendaftar->pluck('email'))->pluck('nama', 'email');

        return view('penilaian', compact('pendaftar', 'nama'));
    }

    public function store_nilai(Request $request)
    {
        // Input berbentuk nilai[ID_PENDAFTAR] => nilai. Kosong = lewati (nilai lama tetap).
        $request->validate([
            'nilai' => 'required|array',
            'nilai.*' => 'nullable|numeric|min:0',
        ], [
            'nilai.*.numeric' => 'Nilai harus berupa angka.',
            'nilai.*.min' => 'Nilai tidak boleh kurang dari 0.',
        ]);

        // [id => nilai lama], hanya untuk peserta yang memang boleh dinilai
        $lama = $this->calonSeleksi()->where('status', 1)->pluck('nilai', 'id');

        $diperbarui = 0;

        DB::transaction(function () use ($request, $lama, &$diperbarui) {
            foreach ($request->input('nilai') as $id => $nilai) {
                if ($nilai === null || $nilai === '' || ! $lama->has($id)) {
                    continue;
                }

                if ((float) $lama[$id] === (float) $nilai) {
                    continue; // tidak berubah
                }

                data_pendaftar::where('id', $id)->update(['nilai' => $nilai]);
                $diperbarui++;
            }
        });

        return back()->with('success', $diperbarui > 0
            ? "{$diperbarui} nilai berhasil disimpan."
            : 'Tidak ada nilai yang berubah.');
    }

    /**
     * Peserta yang berhak ikut penentuan prodi: pendaftaran sudah dikonfirmasi
     * dan pembayaran sudah diverifikasi panitia. Syaratnya sama dengan syarat
     * peserta boleh membuka halaman kelulusan.
     */
    private function calonSeleksi()
    {
        return data_pendaftar::where('confirmed', 1)
            ->whereHas('dataPembayaran', fn ($q) => $q->where('confirmed', 1));
    }

    public function konfirmasi_prodi(Request $request)
    {
        // Pilihan yang ditampilkan: 1, 2, atau 3 (?pilihan=2). Default 1.
        $pilihan = in_array((int) $request->query('pilihan'), [1, 2, 3], true)
            ? (int) $request->query('pilihan')
            : 1;

        // Semua peserta yang berhak (konfirmasi + pembayaran terverifikasi),
        // termasuk yang sudah diterima, supaya hasilnya tetap terlihat.
        $pendaftar = $this->calonSeleksi()
            ->orderBy('nilai', 'desc')
            ->orderBy('id')
            ->get();

        $prodi = prodi::orderBy('kode_prodi')->get();

        // Jumlah kursi terisi per prodi: [kode_prodi => jumlah]
        // Dibandingkan sebagai string ('0') karena di MySQL 'TI01' = 0 bernilai true.
        $terisi = data_pendaftar::whereNotIn('kelulusan', data_pendaftar::BUKAN_PRODI)
            ->selectRaw('kelulusan, COUNT(*) AS total')
            ->groupBy('kelulusan')
            ->pluck('total', 'kelulusan');

        // Nama peserta ada di tabel biodata
        $nama = biodata::whereIn('email', $pendaftar->pluck('email'))->pluck('nama', 'email');

        // Peserta dikelompokkan per prodi yang mereka pilih di pilihan terpilih.
        // Urutan nilai tertinggi tetap terjaga dari query di atas.
        $perProdi = $pendaftar->groupBy("Pilihan{$pilihan}");

        return view('konfirmasi_prodi', compact('pendaftar', 'prodi', 'terisi', 'nama', 'pilihan', 'perProdi'));
    }

    /**
     * Satu putaran seleksi untuk satu urutan pilihan ('Pilihan1' | 'Pilihan2' | 'Pilihan3').
     * Mengembalikan jumlah peserta yang diterima pada putaran ini.
     *
     * Aturan:
     * - Putaran dijalankan berurutan Pilihan1 -> Pilihan2 -> Pilihan3, jadi pilihan yang
     *   lebih awal diprioritaskan. Peserta yang tidak lolos di pilihan 1 baru dicoba di pilihan 2.
     * - Di dalam satu prodi, peserta diurutkan dari nilai tertinggi (seri: ID terkecil).
     * - Syarat: nilai sudah terisi (> 0), nilai >= passing grade prodi, belum diterima di mana pun.
     * - Jumlah yang diterima dibatasi SISA kuota, bukan kuota penuh.
     */
    public function penentuan_prodi($pilihan)
    {
        if (! in_array($pilihan, ['Pilihan1', 'Pilihan2', 'Pilihan3'], true)) {
            throw new \InvalidArgumentException("Kolom pilihan tidak valid: {$pilihan}");
        }

        $jumlahDiterima = 0;

        // lockForUpdate: kalau dua admin menekan tombol bersamaan, yang kedua menunggu
        // yang pertama selesai, jadi kuota tidak bisa terisi dua kali (berlaku di dalam transaksi).
        foreach (prodi::lockForUpdate()->get() as $prodi) {
            $terisi = data_pendaftar::where('kelulusan', $prodi->kode_prodi)->count();
            $sisa = $prodi->kuota - $terisi;

            if ($sisa <= 0) {
                continue;
            }

            $ids = $this->calonSeleksi()
                ->where($pilihan, $prodi->kode_prodi)
                ->where('nilai', '>', 0)                    // 0 = belum dinilai
                ->where('nilai', '>=', $prodi->nilai)       // passing grade
                ->where('kelulusan', '0')                   // belum diterima (teks, bukan angka)
                ->orderBy('nilai', 'desc')
                ->orderBy('id')                             // seri nilai: urutan daftar
                ->limit($sisa)
                ->pluck('id');

            if ($ids->isEmpty()) {
                continue;
            }

            data_pendaftar::whereIn('id', $ids)->update([
                'kelulusan' => $prodi->kode_prodi,
                'status' => 0,
            ]);

            $jumlahDiterima += $ids->count();
        }

        return $jumlahDiterima;
    }

    public function tentukan_prodi()
    {
        if (prodi::count() === 0) {
            return back()->with('error', 'Belum ada program studi.');
        }

        // Satu transaksi: kalau ada error di tengah jalan, semua putaran dibatalkan
        [$hasil, $tidakLulus] = DB::transaction(function () {
            $hasil = [
                1 => $this->penentuan_prodi('Pilihan1'),
                2 => $this->penentuan_prodi('Pilihan2'),
                3 => $this->penentuan_prodi('Pilihan3'),
            ];

            // Sudah dinilai tetapi tidak diterima di ketiga pilihan
            $tidakLulus = $this->calonSeleksi()
                ->where('kelulusan', '0')
                ->where('nilai', '>', 0)
                ->update(['kelulusan' => data_pendaftar::TIDAK_LULUS, 'status' => 0]);

            return [$hasil, $tidakLulus];
        });

        $total = array_sum($hasil);

        // Peserta terverifikasi yang masih bernilai 0 dilewati
        $belumDinilai = $this->calonSeleksi()
            ->where('kelulusan', '0')
            ->where('nilai', '<=', 0)
            ->count();

        $pesan = "Seleksi selesai. {$total} peserta baru diterima"
               ." (pilihan 1: {$hasil[1]}, pilihan 2: {$hasil[2]}, pilihan 3: {$hasil[3]}).";

        if ($tidakLulus > 0) {
            $pesan .= " {$tidakLulus} peserta tidak lulus.";
        }

        if ($belumDinilai > 0) {
            $pesan .= " {$belumDinilai} peserta belum dinilai sehingga dilewati.";
        }

        return back()->with('success', $pesan);
    }

    /**
     * Daftar ulang yang sudah dikirim peserta. Yang mengundurkan diri tidak perlu diverifikasi.
     */
    public function daftar_ulang()
    {
        $daftarUlang = daftar_ulang::with('pendaftar')
            ->where('terkirim', 1)
            ->where('ambil_kursi', 'ya')
            ->orderBy('confirmed')
            ->orderBy('id')
            ->get();

        $nama = biodata::whereIn('email', $daftarUlang->pluck('email'))->pluck('nama', 'email');

        return view('verifikasi_daftar_ulang', compact('daftarUlang', 'nama'));
    }

    public function verify_daftar_ulang($id)
    {
        $daftarUlang = daftar_ulang::where('terkirim', 1)->where('ambil_kursi', 'ya')->find($id);

        if (! $daftarUlang) {
            return back()->with('error', 'Data daftar ulang tidak ditemukan.');
        }

        $daftarUlang->update(['confirmed' => 1]);

        return back()->with('success', 'Daftar ulang berhasil diverifikasi.');
    }

    /* ===================== Kirim ke Siakad ===================== */

    public function siakad()
    {
        $peserta = $this->pesertaSiapKirim();
        $nama = biodata::whereIn('email', $peserta->pluck('email'))->pluck('nama', 'email');
        $terkirim = data_pmb::pluck('updated_at', 'nomor_pendaftaran');
        $tanggalKirim = $this->tanggalKirim();
        $bisaKirim = $this->bolehKirim();

        return view('kirim_siakad', compact('peserta', 'nama', 'terkirim', 'tanggalKirim', 'bisaKirim'));
    }

    public function kirim_siakad()
    {
        // Dicek di server juga, tombol yang nonaktif saja tidak cukup
        if (! $this->bolehKirim()) {
            return back()->with('error', 'Data hanya boleh dikirim pada tanggal '.$this->tanggalKirim()->format('d-m-Y').'.');
        }

        $peserta = $this->pesertaSiapKirim();

        if ($peserta->isEmpty()) {
            return back()->with('error', 'Belum ada peserta dengan daftar ulang terverifikasi.');
        }

        $biodata = biodata::whereIn('email', $peserta->pluck('email'))->get()->keyBy('email');
        $namaProdi = prodi::pluck('nama_prodi', 'kode_prodi');

        // Kirim ulang memperbarui baris yang sama, jadi data tidak dobel
        DB::connection('siakad')->transaction(function () use ($peserta, $biodata, $namaProdi) {
            foreach ($peserta as $daftarUlang) {
                $orang = $biodata->get($daftarUlang->email);
                $pendaftar = $daftarUlang->pendaftar;

                data_pmb::updateOrCreate(['nomor_pendaftaran' => $pendaftar->id], [
                    'email' => $daftarUlang->email,
                    'nama' => $orang?->nama ?? '-',
                    'nik' => $orang?->nik ?? '-',
                    'nisn' => $daftarUlang->nisn ?: $orang?->nisn,
                    'tempat_lahir' => $daftarUlang->tempat_lahir ?: $orang?->tempat_lahir,
                    'tanggal_lahir' => $orang?->tanggal_lahir,
                    'gender' => $orang?->gender,
                    'agama' => $orang?->agama,
                    'nama_ibu' => $daftarUlang->nama_ibu ?: $orang?->nama_ibu,
                    'alamat' => $orang?->alamat,
                    'nomor_hp' => $orang?->nomor_hp,
                    'kode_prodi' => $pendaftar->kelulusan,
                    'nama_prodi' => $namaProdi->get($pendaftar->kelulusan),
                    'kelas' => $daftarUlang->kelas,
                    'jalur' => $pendaftar->jalur,
                    'gelombang' => $pendaftar->gelombang,
                    'nilai' => $pendaftar->nilai,
                ])->touch();
            }
        });

        return back()->with('success', "{$peserta->count()} data peserta berhasil dikirim ke SiakadUNH.");
    }

    /**
     * Peserta yang resmi diterima: daftar ulang terkirim, mengambil kursi, dan sudah diverifikasi.
     */
    private function pesertaSiapKirim()
    {
        return daftar_ulang::with('pendaftar')
            ->where('terkirim', 1)
            ->where('ambil_kursi', 'ya')
            ->where('confirmed', 1)
            ->whereHas('pendaftar', fn ($q) => $q->whereNotIn('kelulusan', data_pendaftar::BUKAN_PRODI))
            ->orderBy('id')
            ->get();
    }

    private function tanggalKirim(): Carbon
    {
        return Carbon::parse(config('pmb.tanggal_kirim_siakad'), 'Asia/Jakarta');
    }

    private function bolehKirim(): bool
    {
        return config('pmb.kirim_siakad_bebas')
            || $this->tanggalKirim()->isSameDay(now('Asia/Jakarta'));
    }
}
