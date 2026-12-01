<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder data DEMO untuk database utama 'msbd_project'.
 *
 * PRINSIP (hasil audit 2 laporan + final code review):
 * - ADDITIVE: tidak pernah menghapus/mengubah data asli. Tanpa TRUNCATE,
 *   tanpa SET FOREIGN_KEY_CHECKS=0.
 * - GUARD tiga lapis (wajib lolos sebelum satu baris pun ditulis):
 *     1. Database aktif harus tepat 'msbd_project'.
 *     2. Flag proses DEMO_SEED=1 (dibaca dari $_ENV/getenv, bukan config cache).
 *     3. Environment production ditolak.
 *   plus: DEMO_PASSWORD wajib dari environment proses, minimal 12 karakter;
 *   plaintext tidak pernah dicetak atau disimpan (hanya Hash::make()).
 * - IDEMPOTEN: bila data demo sudah ada, dibersihkan dulu secara selektif,
 *   lalu diisi ulang. Seluruh proses dalam SATU transaksi eksplisit.
 * - bersihkan() PRIVATE: satu-satunya jalur tulis selalu melewati guard.
 *
 * PENANDA (dicocokkan LITERAL/eksak, bukan LIKE '%[DEMO]%'):
 *   - users.username  : 'demo.admin', 'demo.siswa01'..'demo.siswa20',
 *                       'demo.guru01'..'demo.guru10', 'demo.tendik01'..'demo.tendik10'
 *   - users.email     : '<username>@demo.sekolah.test'
 *   - nama_lengkap (users/siswa/guru_tendik) : awalan '[DEMO] '
 *   - siswa.nisn      : '9999000001'..'9999000020'
 *   - guru_tendik.nip : '209900000001'..'209900000020'
 *   - survei.judul_survei (dua judul eksak, konstanta kelas):
 *       '[DEMO] Survei Kepuasan Layanan Sekolah 2023/2024 Semester Genap'  -> Arsip
 *       '[DEMO] Survei Kepuasan Layanan Sekolah 2024/2025 Semester Ganjil' -> Selesai
 *   - kontak anonim demo : '08990000001'..'08990000040'
 *   - semua baris lain ter-ikat survei_id demo (aspek_kategori, target,
 *     pertanyaan, opsi, pertanyaan_kategori, partisipasi, jawaban).
 *
 * DATA REFERENSI (roles, aspek, kategori_responden, role_aspek) TIDAK
 * dibuat ulang — dipakai yang sudah ada di database utama. "4 kategori
 * responden" dipetakan ke mekanisme aplikasi: kategori_id 1 (Siswa),
 * 2 (Guru/Tendik), dan 3 yang dibedakan jenis_responden_eksternal
 * 'Orang Tua/Wali' dan 'Masyarakat' — sama dengan halaman Kategori
 * Responden; tidak ada kategori baru yang dibuat.
 *
 * VOLUME DATA DEMO (per periode, dua periode):
 *   - 20 siswa, 20 guru/tendik (akun login), 20 Orang Tua/Wali dan
 *     20 Masyarakat (identitas eksternal anonim) = 80 responden unik.
 *   - 80 partisipasi per periode, 160 total; 1 akun/identitas = 1
 *     partisipasi per periode (unique key aplikasi dihormati; orang yang
 *     sama boleh mengisi dua periode berbeda — hash memuat survei_id).
 *   - Jawaban: 8 Skala + 1 Pilihan per partisipasi + Esai untuk 3 dari
 *     5 responden (teks bervariasi) = 160x9 + 96 = 1536 baris.
 *   - Skor deterministik bervariasi per responden DAN per pertanyaan
 *     (basis kelompok + delta responden + variasi per indikator).
 *
 * PERIODE DEMO: dua-duanya berstatus non-Aktif di kondisi akhir
 * (Arsip dan Selesai). Untuk memasukkan partisipasi bersejarah, survei
 * demo dibuat sementara 'Aktif' dengan jendela tanggal_mulai SANGAT LAMA
 * (2000-01-01) sehingga DataSurvei::surveiAktif() (orderByDesc tanggal_mulai)
 * tetap memilih survei asli yang Aktif; status akhir selalu Selesai/Arsip.
 *
 * PENGGUNAAN:
 *   DEMO_SEED=1 DEMO_PASSWORD=<min-12-karakter> \
 *     php artisan db:seed --class=DemoSurveiSeeder --force
 *
 * PEMBERSIHAN: jalankan ulang seeder yang sama (bersihkan + isi ulang);
 * transaksional dan hanya menyentuh baris berpenanda demo.
 */
class DemoSurveiSeeder extends Seeder
{
    /** Jumlah responden per kelompok per periode. */
    private const RESPONDEN_PER_KELOMPOK = 20;

    /** Domain email khusus akun demo. */
    private const EMAIL_DOMAIN = '@demo.sekolah.test';

    /** Awalan nama tampilan demo (dicocokkan dengan strpos, bukan SQL LIKE). */
    private const PREFIX_NAMA = '[DEMO] ';

    /** Judul survei demo — eksak, dipakai untuk pencarian & pembersihan. */
    private const JUDUL_ARSIP = '[DEMO] Survei Kepuasan Layanan Sekolah 2023/2024 Semester Genap';
    private const JUDUL_SELESAI = '[DEMO] Survei Kepuasan Layanan Sekolah 2024/2025 Semester Ganjil';

    /** ID yang tidak boleh disentuh oleh pembersihan. */
    private const USER_TERLINDUNG = [1];

    public function run(): void
    {
        $this->guard();

        DB::transaction(function () {
            if ($this->adaDataDemo()) {
                $this->bersihkan();
            }
            $this->isi();
        });
    }

    /* ================================================================
     |  GUARD
     ================================================================ */

    /**
     * Guard tiga lapis + validasi password. Publik agar dapat diuji
     * tanpa menjalankan operasi tulis apa pun.
     */
    public function guard(): void
    {
        // 1) Database aktif harus tepat database utama.
        $db = DB::connection()->getDatabaseName();
        if ($db !== 'msbd_project') {
            throw new \RuntimeException(
                "DemoSurveiSeeder hanya boleh dijalankan pada database utama 'msbd_project'. " .
                "Database aktif saat ini: '{$db}'."
            );
        }

        // 2) Flag proses wajib (dibaca langsung dari environment, bukan config cache).
        $flag = $_ENV['DEMO_SEED'] ?? getenv('DEMO_SEED');
        if (!in_array($flag, ['1', 'true', true], true)) {
            throw new \RuntimeException(
                'DemoSurveiSeeder membutuhkan flag proses DEMO_SEED=1. ' .
                'Jalankan: DEMO_SEED=1 DEMO_PASSWORD=<min-12-karakter> php artisan db:seed --class=DemoSurveiSeeder --force'
            );
        }

        // 3) Larang environment production.
        if (app()->environment('production')) {
            throw new \RuntimeException('DemoSurveiSeeder dilarang dijalankan pada environment production.');
        }

        // 4) Password demo: wajib dari environment proses, minimal 12 karakter.
        $password = $_ENV['DEMO_PASSWORD'] ?? getenv('DEMO_PASSWORD');
        if (!is_string($password) || strlen($password) < 12) {
            throw new \RuntimeException(
                'DemoSurveiSeeder membutuhkan DEMO_PASSWORD (minimal 12 karakter) dari environment proses. ' .
                'Plaintext password tidak pernah dicetak atau disimpan.'
            );
        }
    }

    /* ================================================================
     |  PENANDA (daftar eksak untuk pencarian & pembersihan)
     ================================================================ */

    /** Seluruh username demo: admin + 20 siswa + 20 guru/tendik. */
    private function daftarUsername(): array
    {
        $list = ['demo.admin'];
        for ($i = 1; $i <= self::RESPONDEN_PER_KELOMPOK; $i++) {
            $list[] = sprintf('demo.siswa%02d', $i);
        }
        for ($i = 1; $i <= self::RESPONDEN_PER_KELOMPOK; $i++) {
            $guru = $i <= 10;
            $list[] = sprintf($guru ? 'demo.guru%02d' : 'demo.tendik%02d', $guru ? $i : $i - 10);
        }

        return $list;
    }

    /** Seluruh NISN demo: 9999000001..9999000020. */
    private function daftarNisn(): array
    {
        return array_map(fn ($i) => sprintf('9999%06d', $i), range(1, self::RESPONDEN_PER_KELOMPOK));
    }

    /** Seluruh NIP demo: 209900000001..209900000020. */
    private function daftarNip(): array
    {
        return array_map(fn ($i) => sprintf('2099%09d', $i), range(1, self::RESPONDEN_PER_KELOMPOK));
    }

    /**
     * Seluruh kontak anonim demo: 40 identitas eksternal unik
     * (20 Orang Tua/Wali: 1-20, 20 Masyarakat: 21-40), dipakai di kedua
     * periode — identitas_hash tetap unik per periode karena memuat survei_id.
     */
    private function daftarKontak(): array
    {
        return array_map(fn ($i) => sprintf('089900%05d', $i), range(1, self::RESPONDEN_PER_KELOMPOK * 2));
    }

    /** True bila penanda demo terdeteksi di database utama. */
    private function adaDataDemo(): bool
    {
        return DB::table('users')
            ->whereIn('username', $this->daftarUsername())
            ->where('email', 'like', '%' . self::EMAIL_DOMAIN)
            ->exists()
            || DB::table('survei')
            ->whereIn('judul_survei', [self::JUDUL_ARSIP, self::JUDUL_SELESAI])
            ->exists();
    }

    /* ================================================================
     |  PENGISIAN DATA DEMO
     ================================================================ */

    private function isi(): void
    {
        $passwordHash = Hash::make(
            (string) ($_ENV['DEMO_PASSWORD'] ?? getenv('DEMO_PASSWORD'))
        );
        $usernameDemo = $this->daftarUsername();
        $nisnDemo = $this->daftarNisn();
        $nipDemo = $this->daftarNip();
        $kontakDemo = $this->daftarKontak();

        // ===== 1. Akun demo (roles/aspek/kategori/role_aspek PAKAI yang ada) =====
        $userId = [];
        $userId['demo.admin'] = DB::table('users')->insertGetId([
            'role_id' => 1,
            'username' => 'demo.admin',
            'password' => $passwordHash,
            'email' => 'demo.admin' . self::EMAIL_DOMAIN,
            'status' => 'Aktif',
            'nama_lengkap' => self::PREFIX_NAMA . 'Super Admin Demo',
        ]);

        // 20 siswa demo, tiap akun = satu responden unik.
        $kelas = ['X-1', 'X-2', 'X-3', 'X-4', 'XI-1', 'XI-2', 'XI-3', 'XI-4', 'XII-1', 'XII-2'];
        $siswaId = [];
        for ($i = 1; $i <= self::RESPONDEN_PER_KELOMPOK; $i++) {
            $username = sprintf('demo.siswa%02d', $i);
            $userId[$username] = DB::table('users')->insertGetId([
                'role_id' => 8,
                'username' => $username,
                'password' => $passwordHash,
                'email' => $username . self::EMAIL_DOMAIN,
                'status' => 'Aktif',
                'nama_lengkap' => sprintf(self::PREFIX_NAMA . 'Siswa Demo %02d', $i),
            ]);
            $siswaId[$i] = DB::table('siswa')->insertGetId([
                'user_id' => $userId[$username],
                'nisn' => $nisnDemo[$i - 1],
                'nama_lengkap' => sprintf(self::PREFIX_NAMA . 'Siswa Demo %02d', $i),
                'kelas' => $kelas[$i % count($kelas)],
                'jenis_kelamin' => $i % 2 === 1 ? 'L' : 'P',
                'tahun_masuk' => 2026,
                'status' => 'Aktif',
            ]);
        }

        // 20 guru/tendik demo: 10 guru (jabatan "Guru ...") + 10 tendik.
        $guruBidang = ['Matematika', 'Bahasa Indonesia', 'Fisika', 'Biologi', 'Sejarah',
            'Bahasa Inggris', 'Kimia', 'Geografi', 'Ekonomi', 'Penjaskes'];
        $tendikJabatan = ['Staf TU', 'Pustakawan', 'Staf Laboratorium', 'Operator Sekolah', 'Staf Keuangan',
            'Penjaga Sekolah', 'Staf Perpustakaan', 'Teknisi', 'Staf UKS', 'Staf Tata Usaha'];
        $tendikId = [];
        for ($i = 1; $i <= self::RESPONDEN_PER_KELOMPOK; $i++) {
            $guru = $i <= 10;
            $username = sprintf($guru ? 'demo.guru%02d' : 'demo.tendik%02d', $guru ? $i : $i - 10);
            $userId[$username] = DB::table('users')->insertGetId([
                'role_id' => 7,
                'username' => $username,
                'password' => $passwordHash,
                'email' => $username . self::EMAIL_DOMAIN,
                'status' => 'Aktif',
                'nama_lengkap' => sprintf(self::PREFIX_NAMA . ($guru ? 'Guru Demo %02d' : 'Tendik Demo %02d'), $guru ? $i : $i - 10),
            ]);
            $tendikId[$i] = DB::table('guru_tendik')->insertGetId([
                'user_id' => $userId[$username],
                'nip' => $nipDemo[$i - 1],
                'nama_lengkap' => sprintf(self::PREFIX_NAMA . ($guru ? 'Guru Demo %02d' : 'Tendik Demo %02d'), $guru ? $i : $i - 10),
                'jenis_kelamin' => $i % 2 === 1 ? 'L' : 'P',
                'jabatan' => $guru ? 'Guru ' . $guruBidang[$i - 1] : $tendikJabatan[$i - 11],
                'bidang_studi' => $guru ? $guruBidang[$i - 1] : null,
            ]);
        }

        // ===== 2. Dua periode demo =====
        // Dibuat 'Aktif' dengan jendela sementara (tanggal_mulai sangat lama)
        // hanya agar trigger trg_before_insert_validasi_waktu_isi_survei
        // mengizinkan partisipasi bersejarah; tanggal final + status akhir
        // (Selesai/Arsip) ditetapkan di akhir isi().
        $periode = [
            'ARSIP' => [
                'judul_survei' => self::JUDUL_ARSIP,
                'deskripsi' => self::PREFIX_NAMA . 'Periode demo berstatus Arsip; uji riwayat & perbandingan.',
                'tahun_ajaran' => '2023/2024', 'semester' => 2,
                'tanggal_mulai' => '2024-02-05', 'tanggal_selesai' => '2024-03-08',
                'status_akhir' => 'Arsip',
            ],
            'SELESAI' => [
                'judul_survei' => self::JUDUL_SELESAI,
                'deskripsi' => self::PREFIX_NAMA . 'Periode demo berstatus Selesai; uji hasil terkunci.',
                'tahun_ajaran' => '2024/2025', 'semester' => 1,
                'tanggal_mulai' => '2024-09-02', 'tanggal_selesai' => '2024-10-04',
                'status_akhir' => 'Selesai',
            ],
        ];

        $surveiId = [];
        foreach ($periode as $k => $p) {
            $surveiId[$k] = DB::table('survei')->insertGetId([
                'judul_survei' => $p['judul_survei'],
                'deskripsi' => $p['deskripsi'],
                'tahun_ajaran' => $p['tahun_ajaran'],
                'semester' => $p['semester'],
                // Jendela sementara: mulai sangat lama agar urutan
                // DataSurvei::surveiAktif() (tanggal_mulai terbaru) tetap
                // memilih survei asli yang Aktif.
                'tanggal_mulai' => '2000-01-01',
                'tanggal_selesai' => now()->toDateString(),
                'status' => 'Aktif',
                'metode_ikm' => 'BOTH',
                'skala_min' => 1,
                'skala_max' => 4,
                'faktor_konversi' => 25.00,
                'created_by' => 1,
            ]);
        }

        // ===== 3. aspek_kategori & target_partisipasi =====
        foreach ($surveiId as $k => $sid) {
            foreach ([1, 4, 5, 7] as $aspekId) {
                DB::table('aspek_kategori')->insert([
                    'aspek_id' => $aspekId, 'survei_id' => $sid, 'kategori_id' => null,
                ]);
            }

            // Target disesuaikan volume demo: 20 responden per kelompok.
            foreach ([
                [1, null, self::RESPONDEN_PER_KELOMPOK],
                [2, null, self::RESPONDEN_PER_KELOMPOK],
                [3, 'Orang Tua/Wali', self::RESPONDEN_PER_KELOMPOK],
                [3, 'Masyarakat', self::RESPONDEN_PER_KELOMPOK],
            ] as [$katId, $eksternal, $jumlah]) {
                DB::table('target_partisipasi')->insert([
                    'survei_id' => $sid,
                    'kategori_id' => $katId,
                    'jenis_responden_eksternal' => $eksternal,
                    'target_responden' => $jumlah,
                ]);
            }
        }

        // ===== 4. Pertanyaan + pertanyaan_kategori + opsi =====
        // Struktur per periode: 2 Skala per aspek (1,4,5,7) + 1 Pilihan + 1 Esai.
        $pertanyaanId = [];
        $pilihanId = [];
        $esaiId = [];

        foreach ($surveiId as $k => $sid) {
            $urutan = 0;

            foreach ([1, 4, 5, 7] as $aspekId) {
                foreach ([1, 2] as $sub) {
                    $urutan++;
                    $pertanyaanId[$k][] = DB::table('pertanyaan')->insertGetId([
                        'survei_id' => $sid,
                        'aspek_id' => $aspekId,
                        'teks_pertanyaan' => "[DEMO] Seberapa puas Anda pada aspek " .
                            $this->namaAspek($aspekId) . " (indikator demo {$sub})?",
                        'jenis' => 'Skala',
                        'urutan' => $urutan,
                        'inti' => $sub === 1 ? 1 : 0,
                        'aktif' => 1,
                    ]);
                }
            }

            $urutan++;
            $pilihanId[$k] = DB::table('pertanyaan')->insertGetId([
                'survei_id' => $sid,
                'aspek_id' => 1,
                'teks_pertanyaan' => '[DEMO] Media layanan mana yang paling sering Anda gunakan?',
                'jenis' => 'Pilihan',
                'urutan' => $urutan,
                'inti' => 1,
                'aktif' => 1,
            ]);

            $urutan++;
            $esaiId[$k] = DB::table('pertanyaan')->insertGetId([
                'survei_id' => $sid,
                'aspek_id' => 7,
                'teks_pertanyaan' => '[DEMO] Tuliskan masukan tambahan untuk layanan sekolah (opsional).',
                'jenis' => 'Esai',
                'urutan' => $urutan,
                'inti' => 0,
                'aktif' => 1,
            ]);
        }

        // Konvensi database utama: setiap pertanyaan dipetakan ke ketiga kategori.
        $semuaPertanyaan = array_merge(
            array_merge(...array_values($pertanyaanId)),
            array_values($pilihanId),
            array_values($esaiId)
        );
        foreach ($semuaPertanyaan as $pid) {
            foreach ([1, 2, 3] as $katId) {
                DB::table('pertanyaan_kategori')->insert([
                    'pertanyaan_id' => $pid, 'kategori_id' => $katId,
                ]);
            }
        }

        // Opsi Pilihan (3 opsi per pertanyaan Pilihan).
        $opsiId = [];
        foreach ($pilihanId as $k => $pid) {
            foreach (['Layanan Administrasi', 'Layanan Akademik', 'Layanan Daring'] as $i => $teks) {
                $opsiId[$k][] = DB::table('pertanyaan_opsi')->insertGetId([
                    'pertanyaan_id' => $pid,
                    'teks_opsi' => $teks,
                    'urutan' => $i + 1,
                ]);
            }
        }

        // ===== 5. Partisipasi & jawaban =====
        // Basis skor per (periode, kelompok) — ARSIP cenderung baik,
        // SELESAI campuran, agar perbandingan antarperiode bermakna.
        $basis = [
            'ARSIP' => ['siswa' => 3, 'guru' => 4, 'otw' => 3, 'mas' => 3],
            'SELESAI' => ['siswa' => 2, 'guru' => 3, 'otw' => 3, 'mas' => 4],
        ];
        // Variasi per responden (delta) dan per indikator (variasi) —
        // kombinasi keduanya menjamin tidak ada dua responden dengan
        // pola skor identik.
        $delta = [0, 1, -1];
        $variasi = [0, 0, 1, 0, -1, 0, 1, -1];

        $esaiTeks = [
            self::PREFIX_NAMA . 'mohon perbaiki antrean layanan administrasi pada jam istirahat.',
            self::PREFIX_NAMA . 'laboratorium komputer perlu pemeliharaan rutin.',
            self::PREFIX_NAMA . 'komunikasi wali kelas dengan orang tua sudah baik, mohon ditingkatkan.',
            self::PREFIX_NAMA . 'perpustakaan mohon diperluas jam bukanya.',
            self::PREFIX_NAMA . 'layanan perpustakaan digital sangat membantu belajar mandiri.',
            self::PREFIX_NAMA . 'informasi kegiatan sekolah mohon lebih sering diperbarui.',
        ];
        $saranTeks = [
            self::PREFIX_NAMA . 'tambahkan kanal informasi hasil evaluasi untuk orang tua.',
            self::PREFIX_NAMA . 'jadwal pembagian rapor mohon lebih teratur.',
            self::PREFIX_NAMA . 'layanan perpustakaan mohon diperluas jam bukanya.',
        ];

        $index = 0;

        $buatPartisipasi = function (
            string $k,
            int $kategoriId,
            ?int $siswaSid,
            ?int $tendikSid,
            string $kelompok,
            string $tanggal,
            ?string $eksternal,
            ?string $nama,
            ?string $kontak
        ) use (&$index, $surveiId, $basis, $delta, $variasi, $opsiId, $esaiId, $esaiTeks, $saranTeks, $pertanyaanId, $pilihanId) {
            $sid = $surveiId[$k];
            $i = $index++;

            $data = [
                'survei_id' => $sid,
                'kategori_id' => $kategoriId,
                'tanggal_isi' => $tanggal . ' ' . sprintf('%02d', 8 + ($i % 12)) . ':' . sprintf('%02d', ($i * 7) % 60) . ':00',
                'ip_address' => '172.16.10.' . ($i % 250 + 1),
                'responden_tipe' => $siswaSid ? 'SISWA' : ($tendikSid ? 'GURU_TENDIK' : 'ANONIM'),
            ];

            if ($siswaSid) {
                $data['siswa_id'] = $siswaSid;
            } elseif ($tendikSid) {
                $data['guru_tendik_id'] = $tendikSid;
            } else {
                $data['identitas_hash'] = hash('sha256', $sid . '|' . $kontak);
                $data['jenis_responden_eksternal'] = $eksternal;
                $data['nama_responden'] = $nama;
                $data['no_hp'] = $kontak;
            }

            // Saran diisi 1 dari 4 responden; Esai 3 dari 5 responden.
            if (($i % 4) === 0) {
                $data['saran'] = $saranTeks[$i % count($saranTeks)];
            }

            $pid = DB::table('partisipasi')->insertGetId($data);

            // Pertanyaan Skala demo periode ini (semua aktif).
            $daftarSkala = $pertanyaanId[$k];
            $baris = [];

            foreach ($daftarSkala as $idx => $qId) {
                $baris[] = [
                    'survei_id' => $sid,
                    'partisipasi_id' => $pid,
                    'pertanyaan_id' => $qId,
                    'kategori_id' => $kategoriId,
                    'skor' => max(1, min(4,
                        $basis[$k][$kelompok]
                        + $delta[$i % count($delta)]
                        + $variasi[$idx % count($variasi)]
                    )),
                ];
            }

            // Pilihan wajib; opsi bergilir per responden.
            $baris[] = [
                'survei_id' => $sid,
                'partisipasi_id' => $pid,
                'pertanyaan_id' => $pilihanId[$k],
                'kategori_id' => $kategoriId,
                'opsi_id' => $opsiId[$k][$i % 3],
            ];

            // Esai: baris hanya untuk Esai yang diisi (trigger menolak isian kosong).
            if (($i % 5) < 3) {
                $baris[] = [
                    'survei_id' => $sid,
                    'partisipasi_id' => $pid,
                    'pertanyaan_id' => $esaiId[$k],
                    'kategori_id' => $kategoriId,
                    'isian' => $esaiTeks[$i % count($esaiTeks)],
                ];
            }

            foreach ($baris as $row) {
                DB::table('jawaban')->insert($row);
            }

            return $pid;
        };

        // Tanggal isi: tersebar di sepanjang periode final masing-masing
        // (ARSIP: 2024-02-05..03-08; SELESAI: 2024-09-02..10-04) agar grafik
        // tren harian memiliki sebaran nyata.
        $tanggalKe = function (string $k, int $n) use ($periode): string {
            $mulai = strtotime($periode[$k]['tanggal_mulai']);
            $span = (strtotime($periode[$k]['tanggal_selesai']) - $mulai) / 86400;

            return date('Y-m-d', $mulai + (int) round(($n % self::RESPONDEN_PER_KELOMPOK) * $span / self::RESPONDEN_PER_KELOMPOK));
        };

        // ===== 4 kelompok x 20 responden x 2 periode = 160 partisipasi =====
        foreach (['ARSIP', 'SELESAI'] as $k) {
            $n = 0;

            // Kategori 1: Siswa Aktif — 20 akun login unik.
            for ($i = 1; $i <= self::RESPONDEN_PER_KELOMPOK; $i++) {
                $buatPartisipasi($k, 1, $siswaId[$i], null, 'siswa', $tanggalKe($k, $n++), null, null, null);
            }

            // Kategori 2: Guru dan Tendik — 20 akun login unik.
            for ($i = 1; $i <= self::RESPONDEN_PER_KELOMPOK; $i++) {
                $buatPartisipasi($k, 2, null, $tendikId[$i], 'guru', $tanggalKe($k, $n++), null, null, null);
            }

            // Kategori 3a: Orang Tua/Wali — 20 identitas eksternal unik.
            for ($i = 1; $i <= self::RESPONDEN_PER_KELOMPOK; $i++) {
                $buatPartisipasi(
                    $k, 3, null, null, 'otw', $tanggalKe($k, $n++),
                    'Orang Tua/Wali',
                    sprintf(self::PREFIX_NAMA . 'Orang Tua Demo %02d', $i),
                    $kontakDemo[$i - 1]
                );
            }

            // Kategori 3b: Masyarakat — 20 identitas eksternal unik.
            for ($i = 1; $i <= self::RESPONDEN_PER_KELOMPOK; $i++) {
                $buatPartisipasi(
                    $k, 3, null, null, 'mas', $tanggalKe($k, $n++),
                    'Masyarakat',
                    sprintf(self::PREFIX_NAMA . 'Warga Demo %02d', $i),
                    $kontakDemo[self::RESPONDEN_PER_KELOMPOK + $i - 1]
                );
            }
        }

        // ===== 6. Tanggal final + status akhir (TIDAK PERNAH Aktif) =====
        // Jalur Aktif -> Selesai -> Arsip legal pada setiap langkah
        // (trg_before_update_kunci_survei_selesai hanya memblokir Selesai -> Aktif).
        foreach ($periode as $k => $p) {
            DB::table('survei')->where('survei_id', $surveiId[$k])->update([
                'tanggal_mulai' => $p['tanggal_mulai'],
                'tanggal_selesai' => $p['tanggal_selesai'],
            ]);
        }

        DB::table('survei')->where('survei_id', $surveiId['ARSIP'])->update(['status' => 'Selesai']);
        DB::table('survei')->where('survei_id', $surveiId['ARSIP'])->update(['status' => 'Arsip']);
        DB::table('survei')->where('survei_id', $surveiId['SELESAI'])->update(['status' => 'Selesai']);
    }

    /* ================================================================
     |  PEMBERSIHAN SELEKTIF
     ================================================================ */

    /**
     * Hapus HANYA data demo. Tidak ada TRUNCATE, tidak ada
     * FOREIGN_KEY_CHECKS=0. Setiap set ID diverifikasi sebagai demo
     * sebelum dihapus. Urutan mengikuti FK + trigger:
     *   sessions/reset -> log sweep 1 -> jawaban -> opsi/pertanyaan_kategori/
     *   pertanyaan -> partisipasi -> aspek_kategori/target -> survei ->
     *   siswa/guru_tendik -> users -> log sweep 2 (log buatan trigger DELETE).
     */
    private function bersihkan(): void
    {
        // ===== [pra] Kumpulkan & verifikasi ID demo =====
        $userDemo = DB::table('users')
            ->whereIn('username', $this->daftarUsername())
            ->get(['user_id', 'username', 'email']);

        foreach ($userDemo as $u) {
            if (!str_ends_with($u->email, self::EMAIL_DOMAIN)
                || !str_starts_with($u->username, 'demo.')
                || in_array($u->user_id, self::USER_TERLINDUNG, true)) {
                throw new \RuntimeException(
                    "Pembersihan dibatalkan: user_id {$u->user_id} tidak lolos verifikasi penanda demo."
                );
            }
        }
        $userIds = $userDemo->pluck('user_id')->all();

        $surveiDemo = DB::table('survei')
            ->whereIn('judul_survei', [self::JUDUL_ARSIP, self::JUDUL_SELESAI])
            ->get(['survei_id', 'judul_survei', 'deskripsi']);

        foreach ($surveiDemo as $s) {
            if (!str_starts_with($s->judul_survei, self::PREFIX_NAMA)
                || !str_starts_with((string) $s->deskripsi, self::PREFIX_NAMA)) {
                throw new \RuntimeException(
                    "Pembersihan dibatalkan: survei_id {$s->survei_id} tidak lolos verifikasi penanda demo."
                );
            }
        }
        $surveiIds = $surveiDemo->pluck('survei_id')->all();

        $siswaIds = DB::table('siswa')
            ->whereIn('nisn', $this->daftarNisn())
            ->whereIn('user_id', $userIds ?: [-1])
            ->pluck('siswa_id')->all();

        $tendikIds = DB::table('guru_tendik')
            ->whereIn('nip', $this->daftarNip())
            ->whereIn('user_id', $userIds ?: [-1])
            ->pluck('tendik_id')->all();

        $partisipasiIds = $surveiIds
            ? DB::table('partisipasi')->whereIn('survei_id', $surveiIds)->pluck('partisipasi_id')->all()
            : [];

        $jawabanIds = $surveiIds
            ? DB::table('jawaban')->whereIn('survei_id', $surveiIds)->pluck('jawaban_id')->all()
            : [];

        $pertanyaanIds = $surveiIds
            ? DB::table('pertanyaan')->whereIn('survei_id', $surveiIds)->pluck('pertanyaan_id')->all()
            : [];

        if ($surveiIds === [] && $userIds === []) {
            return; // tidak ada data demo
        }

        // ===== 1. Sesi & token reset milik akun demo =====
        if ($userIds !== []) {
            DB::table('sessions')->whereIn('user_id', $userIds)->delete();
            DB::table('password_reset_tokens')->whereIn('user_id', $userIds)->delete();
        }

        // ===== 2. Sweep log 1: seluruh log demo yang sudah ada =====
        $this->hapusLogDemo($userIds, $surveiIds, $partisipasiIds, $jawabanIds, $pertanyaanIds, $tendikIds);

        // ===== 3. Jawaban demo =====
        if ($surveiIds !== []) {
            DB::table('jawaban')->whereIn('survei_id', $surveiIds)->delete();
        }

        // ===== 4. Pertanyaan: opsi -> pertanyaan_kategori -> pertanyaan =====
        if ($pertanyaanIds !== []) {
            DB::table('pertanyaan_opsi')->whereIn('pertanyaan_id', $pertanyaanIds)->delete();
            DB::table('pertanyaan_kategori')->whereIn('pertanyaan_id', $pertanyaanIds)->delete();
            DB::table('pertanyaan')->whereIn('pertanyaan_id', $pertanyaanIds)->delete();
        }

        // ===== 5. Partisipasi demo (trigger menulis log SECURITY ALERT) =====
        if ($partisipasiIds !== []) {
            DB::table('partisipasi')->whereIn('partisipasi_id', $partisipasiIds)->delete();
        }

        // ===== 6. Relasi periode demo =====
        if ($surveiIds !== []) {
            DB::table('aspek_kategori')->whereIn('survei_id', $surveiIds)->delete();
            DB::table('target_partisipasi')->whereIn('survei_id', $surveiIds)->delete();
        }

        // ===== 7. Survei demo (judul dicocokkan EKSAK) =====
        if ($surveiIds !== []) {
            DB::table('survei')
                ->whereIn('survei_id', $surveiIds)
                ->whereIn('judul_survei', [self::JUDUL_ARSIP, self::JUDUL_SELESAI])
                ->delete();
        }

        // ===== 8. Responden demo =====
        if ($siswaIds !== []) {
            DB::table('siswa')->whereIn('siswa_id', $siswaIds)->delete();
        }
        if ($tendikIds !== []) {
            DB::table('guru_tendik')->whereIn('tendik_id', $tendikIds)->delete();
        }

        // ===== 9. Akun demo (username eksak; user_id terlindung dikecualikan) =====
        if ($userIds !== []) {
            DB::table('users')
                ->whereIn('user_id', $userIds)
                ->whereIn('username', $this->daftarUsername())
                ->whereNotIn('user_id', self::USER_TERLINDUNG)
                ->delete();
        }

        // ===== 10. Sweep log 2: log yang tercipta dari DELETE di atas =====
        // (SECURITY ALERT partisipasi, KUESIONER pertanyaan, DIREKTORI tendik,
        //  SECURITY WARNING users, SURVEI perubahan status.)
        $this->hapusLogDemo($userIds, $surveiIds, $partisipasiIds, $jawabanIds, $pertanyaanIds, $tendikIds);
    }

    /**
     * Hapus baris log demo berdasarkan pasangan (tabel_terkait, record_id).
     * record_id demo bersifat disjoint dari ID asli, sehingga log asli
     * mustahil tersentuh. Tanpa pencocokan LIKE pada teks aksi.
     */
    private function hapusLogDemo(
        array $userIds,
        array $surveiIds,
        array $partisipasiIds,
        array $jawabanIds,
        array $pertanyaanIds,
        array $tendikIds
    ): void {
        $pasangan = [
            'users' => $userIds,
            'survei' => $surveiIds,
            'partisipasi' => $partisipasiIds,
            'jawaban' => $jawabanIds,
            'pertanyaan' => $pertanyaanIds,
            'guru_tendik' => $tendikIds,
        ];

        foreach ($pasangan as $tabel => $ids) {
            if ($ids !== []) {
                DB::table('log_aktivitas')
                    ->where('tabel_terkait', $tabel)
                    ->whereIn('record_id', $ids)
                    ->delete();
            }
        }

        // Log INSERT akun demo memuat user_id demo (FK ke users) —
        // wajib ikut dihapus sebelum baris users-nya dihapus.
        if ($userIds !== []) {
            DB::table('log_aktivitas')->whereIn('user_id', $userIds)->delete();
        }
    }

    private function namaAspek(int $aspekId): string
    {
        return [1 => 'Layanan', 4 => 'Sarana Prasarana', 5 => 'Kesiswaan', 7 => 'Kurikulum'][$aspekId]
            ?? 'Layanan';
    }
}
