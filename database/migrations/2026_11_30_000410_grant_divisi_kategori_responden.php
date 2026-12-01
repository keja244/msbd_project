<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * R1 - Grant SELECT pada msbd_project.kategori_responden untuk tiga akun
 * divisi. Memperbaiki temuan audit controller M3b (R1): query cabang divisi
 * HasilController (show()/kategoriHasil dan rekomendasi()/kelompokQuery)
 * meng-join kategori_responden (alias kr, memakai kr.nama dan kr.kategori_id)
 * sehingga setelah koneksi MySQL divisi diaktifkan, kedua halaman akan gagal
 * tanpa SELECT pada tabel tersebut.
 *
 * Target (disetujui):
 * - GRANT SELECT ON `msbd_project`.`kategori_responden`
 *     TO 'u_sarpras'@'localhost', 'u_kesiswaan'@'localhost',
 *        'u_kurikulum'@'localhost'
 *
 * Isi tabel adalah referensi statis non-PII (kategori_id, nama, deskripsi,
 * wajib; 3 baris), sehingga SELECT tingkat tabel tidak membuka data
 * sensitif. Kolom yang dipakai kode hanya kategori_id dan nama.
 *
 * Migration TERPISAH dari M3b (000400); tidak mengubah migration, view,
 * controller, atau koneksi lain. Registry memakai kunci BARU:
 * - pra_m3b_kr : snapshot tables_priv penuh ketiga akun, ditulis SEBELUM
 *                GRANT pertama, tidak pernah ditimpa.
 * - m3b_kr     : status, operasi (bukti niat + pelaksanaan per akun), dan
 *                delta (hanya GRANT yang terverifikasi berhasil).
 * Kunci registry lain (pra_m1 ... m3b) tidak disentuh. Tanpa password/
 * kredensial.
 *
 * STATUS OPERASI (koreksi celah "GRANT berhasil, delta gagal tersimpan"):
 * - direncanakan : dicatat ke registry SEBELUM GRANT dieksekusi (bukti niat).
 * - dijalankan   : dicatat SETELAH GRANT dieksekusi (sebelum verifikasi).
 * - terverifikasi: dicatat SETELAH SELECT terverifikasi di mysql.tables_priv;
 *                  barulah entri masuk delta_ditambahkan.
 * Setiap operasi menulis registry, sehingga berhenti di titik mana pun
 * meninggalkan jejak yang dapat direkonsiliasi.
 *
 * REKONSILIASI SAAT DILANJUTKAN (up() dijalankan ulang): kondisi aktual
 * MySQL, snapshot pra, dan status operasi dicocokkan; tidak ada asumsi.
 * Status "direncanakan" TIDAK membuktikan kepemilikan GRANT (GRANT belum
 * pernah dieksekusi migration, privilege bisa jadi diberikan manual setelah
 * snapshot):
 * - SELECT ada + tercatat di snapshot pra               -> pra-eksisting,
 *   lewati, jangan dicatat delta.
 * - SELECT ada di tables_priv + operasi dijalankan/
 *   terverifikasi                                        -> milik migration
 *   (GRANT terbukti dieksekusi olehnya); lanjut verifikasi.
 * - SELECT ada di tables_priv + operasi tidak ada ATAU
 *   masih direncanakan                                    -> asal privilege
 *   ambigu (mis. grant manual setelah snapshot) -> migration BERHENTI,
 *   minta pemeriksaan manual. Tidak menebak, tidak masuk delta.
 * - SELECT hanya dari privilege lebih luas (db/global)   -> bukan buatan
 *   migration ini (migration hanya membuat grant tabel-level); lewati tanpa
 *   delta, tanpa mengklaim, dan tanpa GRANT ulang (tidak melawan pencabutan
 *   manual).
 * - Operasi dijalankan/terverifikasi + privilege hilang  -> terbukti milik
 *   migration (GRANT dieksekusi/terverifikasi olehnya + tidak ada di
 *   snapshot pra); dipulihkan dengan GRANT ulang bila tidak ditutup
 *   privilege lebih luas.
 * - Operasi direncanakan + privilege belum ada           -> GRANT belum
 *   pernah dieksekusi; aman dilanjutkan.
 *
 * DELTA DAN ROLLBACK:
 * - Delta hanya entri {tipe:'grant', tabel, priv:['Select'], akun} yang
 *   terverifikasi; tanpa duplikat; duplikat berisi berbeda => tolak.
 * - down() memvalidasi snapshot, status, operasi, delta, allowlist, dan
 *   relasi delta-terverifikasi SEBELUM REVOKE pertama; satu saja tidak
 *   valid/ambigu => seluruh rollback dihentikan tanpa REVOKE apa pun.
 * - REVOKE hanya delta yang MASIH ada dan bukan pra-eksisting; grant yang
 *   sudah dicabut manual dilewati tanpa error.
 * - Selesai: m3b_kr.status = di_rollback, delta dan operasi dikosongkan
 *   sesuai pola registry proyek.
 *
 * SIKLUS DAN PEMULIHAN:
 * - m3b_kr.siklus menghitung siklus eksekusi (mulai 1; bertambah satu
 *   setiap kali migration dijalankan kembali setelah rollback yang
 *   berhasil). Snapshot awal pra_m3b_kr TIDAK pernah ditimpa antar
 *   siklus: set pra-eksisting tetap terbaca benar, dan grant manual
 *   antar siklus tetap terdeteksi ambigu (berhenti, minta pemeriksaan).
 * - Status tidak_ada_perubahan (up() selesai tanpa GRANT, tetapi Laravel
 *   belum sempat mencatat migration sebagai Ran) DAPAT dilanjutkan:
 *   operasi dan delta wajib null atau array kosong; tipe lain ditolak;
 *   kondisi MySQL ambigu tetap ditolak saat rollback.
 * - Status di_rollback (down() berhasil, lalu migration dijalankan
 *   kembali) membuka siklus baru: operasi/delta mulai dari kosong.
 *   Privilege manual antar siklus tidak pernah dianggap milik migration.
 * - Pada status tidak_ada_perubahan dan di_rollback, kondisi privilege
 *   aktual yang tidak dapat dibuktikan => berhenti dengan pesan jelas.
 *
 * GRANT/REVOKE via DB::unprepared(); nilai interpolasi murni dari
 * konstanta migration.
 *
 * MIGRATION INI BELUM DIJALANKAN pada saat dibuat.
 */
return new class extends Migration
{
    private const DATABASE = 'msbd_project';

    private const TABEL = 'kategori_responden';

    private const PRIV = ['Select'];

    /**
     * Allowlist akun divisi (host harus localhost).
     */
    private const RENCANA = [
        ['u_sarpras', 'localhost'],
        ['u_kesiswaan', 'localhost'],
        ['u_kurikulum', 'localhost'],
    ];

    public function up(): void
    {
        $this->pastikanKoneksiAman();
        $this->pastikanAkunAda();
        $this->pastikanTabelAda();

        $registri = $this->bacaRegistri();

        // Snapshot pra-M3b-kr: ditulis sekali SEBELUM GRANT pertama dan
        // tidak pernah ditimpa (idempoten).
        if (!array_key_exists('pra_m3b_kr', $registri)) {
            $registri['pra_m3b_kr'] = [
                'dicatat_pada' => date('c'),
                'tabel' => self::TABEL,
                'akun' => $this->snapshotAkun(),
            ];

            $this->tulisRegistri($registri);
        }

        // Snapshot wajib valid sebelum operasi apa pun.
        $pra = $this->praM3bKrTervalidasi();

        // Status + operasi + delta awal, tervalidasi allowlist penuh.
        $m3bKr = $this->m3bKrAwalTervalidasi($registri);

        // Konsistensi snapshot vs registry SEBELUM GRANT berikutnya: tidak
        // boleh ada akun yang tercatat dalam delta ATAU operasi, tetapi
        // SELECT-nya tercatat pra-eksisting pada snapshot pra. Kontradiksi
        // seperti itu tidak diperbaiki otomatis; migration dihentikan.
        foreach ($m3bKr['delta'] as $item) {
            if ($this->praPunyaSelect($pra, $item['akun'])) {
                throw new RuntimeException(
                    "Delta '".self::TABEL."' untuk '{$item['akun']}' bertentangan "
                    .'dengan snapshot pra_m3b_kr (SELECT tercatat pra-eksisting). '
                    .'Registry tidak konsisten; migration dihentikan sebelum GRANT '
                    .'berikutnya. Periksa manual; delta tidak diubah otomatis.'
                );
            }
        }

        foreach ($m3bKr['operasi'] as $item) {
            if ($this->praPunyaSelect($pra, $item['akun'])) {
                throw new RuntimeException(
                    "Operasi '".self::TABEL."' untuk '{$item['akun']}' (status "
                    ."{$item['status']}) bertentangan dengan snapshot pra_m3b_kr "
                    .'(SELECT tercatat pra-eksisting). Registry tidak konsisten; '
                    .'migration dihentikan sebelum GRANT berikutnya. Periksa manual.'
                );
            }
        }

        foreach (self::RENCANA as [$user, $host]) {
            $akun = "{$user}@{$host}";

            // 1) Pra-eksisting terbukti dari snapshot: jangan sentuh.
            if ($this->praPunyaSelect($pra, $akun)) {
                continue;
            }

            $punyaSekarang = $this->punyaSelectTabel($user, $host);
            $operasi = $this->operasiUntuk($m3bKr['operasi'], $akun);
            $statusOperasi = is_array($operasi) ? ($operasi['status'] ?? null) : null;

            if ($punyaSekarang) {
                // Privilege tables_priv sudah ada. Hanya diterima sebagai
                // milik migration bila operasi membuktikan GRANT pernah
                // dieksekusi migration ini (dijalankan/terverifikasi).
                // Status direncanakan TIDAK cukup: GRANT belum pernah
                // dieksekusi migration, privilege bisa jadi manual.
                if ($operasi === null || $statusOperasi === 'direncanakan') {
                    throw new RuntimeException(
                        "SELECT pada '".self::TABEL."' untuk '{$akun}' sudah ada di "
                        .'mysql.tables_priv tetapi tidak ada bukti bahwa GRANT itu '
                        .'dieksekusi migration ini (status operasi: '
                        .($statusOperasi ?? 'tidak ada operasi').'; snapshot pra '
                        .'tidak memuatnya). Asal privilege ambigu; migration '
                        .'dihentikan. Periksa manual.'
                    );
                }

                // dijalankan / terverifikasi: milik migration ini; lanjut
                // verifikasi tanpa GRANT ulang (langkah 6-7 di bawah).
            } else {
                // Privilege tables_priv tidak ada.
                if ($this->punyaSelectLebihLuas($user, $host)) {
                    // Akses sudah ditutup privilege lebih luas: jangan
                    // mengklaim, jangan melawan pencabutan manual dengan
                    // GRANT ulang; lewati tanpa delta. Delta lama (bila
                    // ada) tetap tercatat; rollback melewatinya karena
                    // grant tidak ada.
                    continue;
                }

                if ($operasi === null) {
                    // 4) Rencanakan operasi SEBELUM GRANT pertama (bukti niat).
                    $m3bKr['operasi'][] = [
                        'akun' => $akun,
                        'tabel' => self::TABEL,
                        'priv' => self::PRIV,
                        'status' => 'direncanakan',
                    ];

                    $this->tulisProgres($registri, $m3bKr);
                }
                // Operasi dijalankan/terverifikasi dengan privilege hilang:
                // terbukti milik migration ini (GRANT pernah dieksekusi/
                // terverifikasi olehnya, tidak ada di snapshot pra, dan
                // tidak ditutup privilege lebih luas) -> dipulihkan dengan
                // GRANT ulang pada langkah 5 di bawah.
            }

            // 5) GRANT bila tables_priv belum memuatnya.
            if (!$punyaSekarang) {
                DB::unprepared(sprintf(
                    'GRANT SELECT ON `%s`.`%s` TO \'%s\'@\'%s\'',
                    self::DATABASE,
                    self::TABEL,
                    $user,
                    $host
                ));

                $this->ubahStatusOperasi($registri, $m3bKr, $akun, 'dijalankan');
            }

            // 6) Verifikasi keberhasilan GRANT di mysql.tables_priv.
            if (!$this->punyaSelectTabel($user, $host)) {
                throw new RuntimeException(
                    "GRANT SELECT pada '".self::TABEL."' untuk '{$akun}' tidak "
                    .'terverifikasi di mysql.tables_priv; migration dihentikan. '
                    .'Status operasi tetap tercatat di registry untuk penelusuran.'
                );
            }

            // 7) Terverifikasi: barulah entri masuk delta.
            $this->ubahStatusOperasi($registri, $m3bKr, $akun, 'terverifikasi');

            if (!$this->deltaMemuat($m3bKr['delta'], $akun)) {
                $m3bKr['delta'][] = [
                    'tipe' => 'grant',
                    'tabel' => self::TABEL,
                    'priv' => self::PRIV,
                    'akun' => $akun,
                ];
            }

            $this->tulisProgres($registri, $m3bKr);
        }

        $this->catatHasil($registri, $m3bKr);
    }

    public function down(): void
    {
        $this->pastikanKoneksiAman();

        // Validasi ketat snapshot + registry + delta; SEMUA pemeriksaan
        // selesai sebelum REVOKE pertama. Satu saja bermasalah => rollback
        // dihentikan total tanpa REVOKE apa pun.
        $pra = $this->praM3bKrTervalidasi();

        $m3bKr = $this->m3bKrUntukRollback();

        // Pra-pemeriksaan menyeluruh terhadap seluruh entri delta:
        // - setiap delta wajib punya operasi berstatus terverifikasi
        //   (bukti bahwa migration ini yang menambahkannya);
        // - delta untuk privilege pra-eksisting adalah kontradiksi
        //   (up() tidak pernah mencatatnya) => registry ambigu.
        foreach ($m3bKr['delta'] as $item) {
            $operasi = $this->operasiUntuk($m3bKr['operasi'], $item['akun']);

            if ($operasi === null || $operasi['status'] !== 'terverifikasi') {
                throw new RuntimeException(
                    "Delta '".self::TABEL."' untuk '{$item['akun']}' tidak memiliki "
                    .'operasi berstatus terverifikasi; kepemilikan migration tidak '
                    .'terbukti. Rollback dihentikan SEBELUM REVOKE apa pun.'
                );
            }

            if ($this->praPunyaSelect($pra, $item['akun'])) {
                throw new RuntimeException(
                    "Delta '".self::TABEL."' untuk '{$item['akun']}' bertentangan dengan "
                    .'snapshot pra_m3b_kr (privilege tercatat pra-eksisting). Registry '
                    .'tidak konsisten; rollback dihentikan SEBELUM REVOKE apa pun.'
                );
            }
        }

        // REVOKE hanya delta yang masih ada dan bukan pra-eksisting.
        // Grant yang sudah dicabut manual: dilewati tanpa error.
        foreach ($m3bKr['delta'] as $item) {
            [$user, $host] = explode('@', $item['akun'], 2);

            if (!$this->punyaSelectTabel($user, $host)) {
                continue;
            }

            if ($this->praPunyaSelect($pra, $item['akun'])) {
                continue;
            }

            DB::unprepared(sprintf(
                'REVOKE SELECT ON `%s`.`%s` FROM \'%s\'@\'%s\'',
                self::DATABASE,
                self::TABEL,
                $user,
                $host
            ));
        }

        // Sebelum menandai rollback pada status tidak_ada_perubahan:
        // pastikan tidak ada privilege tabel aktual yang tidak tercatat di
        // snapshot pra (kondisi ambigu tidak boleh ditandai selesai).
        if ($m3bKr['status'] === 'tidak_ada_perubahan') {
            foreach (self::RENCANA as [$user, $host]) {
                $akun = "{$user}@{$host}";

                if ($this->punyaSelectTabel($user, $host)
                    && !$this->praPunyaSelect($pra, $akun)
                ) {
                    throw new RuntimeException(
                        "Status tidak_ada_perubahan tetapi SELECT '".self::TABEL
                        ."' untuk '{$akun}' ada di mysql.tables_priv tanpa tercatat "
                        .'di snapshot pra. Kondisi ambigu; rollback dihentikan '
                        .'sebelum penandaan. Periksa manual.'
                    );
                }
            }
        }

        $this->tandaiRollback();
    }

    private function pastikanKoneksiAman(): void
    {
        if (DB::connection()->getDatabaseName() !== self::DATABASE) {
            throw new RuntimeException(
                'R1 hanya boleh dijalankan pada database '.self::DATABASE.', bukan pada database pengujian.'
            );
        }

        try {
            DB::table('mysql.db')->limit(1)->get();
        } catch (Throwable $e) {
            throw new RuntimeException(
                'Koneksi aktif tidak memiliki akses ke tabel grant mysql.*. '
                .'Jalankan migration ini melalui koneksi mysql_auth (akun pengelola privilege).'
            );
        }
    }

    private function pastikanAkunAda(): void
    {
        foreach (self::RENCANA as [$user, $host]) {
            $ada = (bool) DB::table('mysql.user')
                ->where('User', $user)
                ->where('Host', $host)
                ->exists();

            if (!$ada) {
                throw new RuntimeException(
                    "Akun MySQL '{$user}'@'{$host}' tidak ditemukan; R1 tidak dijalankan."
                );
            }
        }
    }

    private function pastikanTabelAda(): void
    {
        $ada = (bool) DB::table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', self::DATABASE)
            ->where('TABLE_NAME', self::TABEL)
            ->exists();

        if (!$ada) {
            throw new RuntimeException(
                "Tabel '".self::DATABASE.".".self::TABEL."' tidak ditemukan; R1 tidak dijalankan."
            );
        }
    }

    /**
     * SELECT pada tabel dari level lebih luas (global mysql.user host
     * eksak, atau mysql.db host eksak/'%'). BATASAN (seperti M3b): host
     * pattern lain dan jalur MySQL role tidak diperiksa; audit aktual
     * menunjukkan ketiga akun tanpa role dan Select_priv = N, sehingga
     * cakupan ini memadai. Konsekuensi batasan hanya GRANT yang bisa
     * terlewat, bukan pencabutan yang salah.
     */
    private function punyaSelectLebihLuas(string $user, string $host): bool
    {
        $global = (bool) DB::table('mysql.user')
            ->where('User', $user)
            ->where('Host', $host)
            ->where('Select_priv', 'Y')
            ->exists();

        if ($global) {
            return true;
        }

        return (bool) DB::table('mysql.db')
            ->where('Db', self::DATABASE)
            ->where('User', $user)
            ->whereIn('Host', [$host, '%'])
            ->where('Select_priv', 'Y')
            ->exists();
    }

    private function punyaSelectTabel(string $user, string $host): bool
    {
        return (bool) DB::table('mysql.tables_priv')
            ->where('Db', self::DATABASE)
            ->where('User', $user)
            ->where('Host', $host)
            ->where('Table_name', self::TABEL)
            ->whereRaw("FIND_IN_SET('Select', Table_priv)")
            ->exists();
    }

    private function praPunyaSelect(array $pra, string $akun): bool
    {
        return in_array(
            'Select',
            $pra['akun'][$akun]['tabel_priv'][self::TABEL] ?? [],
            true
        );
    }

    private function operasiUntuk(array $operasi, string $akun): ?array
    {
        foreach ($operasi as $item) {
            if (($item['akun'] ?? null) === $akun) {
                return $item;
            }
        }

        return null;
    }

    private function deltaMemuat(array $delta, string $akun): bool
    {
        foreach ($delta as $item) {
            if (($item['akun'] ?? null) === $akun) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ubah status satu operasi lalu tulis registry segera.
     */
    private function ubahStatusOperasi(
        array $registri,
        array &$m3bKr,
        string $akun,
        string $status
    ): void {
        foreach ($m3bKr['operasi'] as $kunci => $item) {
            if (($item['akun'] ?? null) === $akun) {
                $m3bKr['operasi'][$kunci]['status'] = $status;

                $this->tulisProgres($registri, $m3bKr);

                return;
            }
        }

        throw new RuntimeException(
            "Operasi untuk '{$akun}' tidak ditemukan saat mengubah status "
            ."menjadi '{$status}'; registry tidak konsisten."
        );
    }

    /**
     * Snapshot tables_priv penuh ketiga akun.
     */
    private function snapshotAkun(): array
    {
        $pra = [];

        foreach (self::RENCANA as [$user, $host]) {
            $hasil = [];
            $baris = DB::table('mysql.tables_priv')
                ->where('Db', self::DATABASE)
                ->where('User', $user)
                ->where('Host', $host)
                ->orderBy('Table_name')
                ->get(['Table_name', 'Table_priv']);

            foreach ($baris as $b) {
                $hasil[$b->Table_name] = array_values(
                    array_filter(explode(',', (string) $b->Table_priv))
                );
            }

            $pra["{$user}@{$host}"] = ['tabel_priv' => $hasil];
        }

        return $pra;
    }

    /**
     * Validasi struktur snapshot pra_m3b_kr (untuk up dan down). Gagal =>
     * exception; tidak ada operasi database yang dijalankan.
     */
    private function praM3bKrTervalidasi(): array
    {
        $pra = $this->bacaRegistri()['pra_m3b_kr'] ?? null;

        if (!is_array($pra)) {
            throw new RuntimeException(
                'Snapshot pra_m3b_kr tidak ditemukan atau bukan objek di '
                .'database/registry-privilege-akun.json. R1 tidak dijalankan.'
            );
        }

        foreach (['tabel', 'akun'] as $kunci) {
            if (!isset($pra[$kunci])) {
                throw new RuntimeException(
                    "Snapshot pra_m3b_kr tidak valid: kunci '{$kunci}' hilang."
                );
            }
        }

        if ($pra['tabel'] !== self::TABEL) {
            throw new RuntimeException(
                'Snapshot pra_m3b_kr tidak untuk tabel '.self::TABEL.'.'
            );
        }

        if (!is_array($pra['akun'])) {
            throw new RuntimeException('pra_m3b_kr.akun bukan objek.');
        }

        // Snapshot wajib memuat TEPAT tiga akun allowlist: tidak boleh ada
        // akun tambahan, akun hilang, maupun tipe kunci yang salah.
        $kunciHarapan = array_map(
            fn ($r) => "{$r[0]}@{$r[1]}",
            self::RENCANA
        );

        if (count($pra['akun']) !== count($kunciHarapan)) {
            throw new RuntimeException(
                'Snapshot pra_m3b_kr memuat '.count($pra['akun']).' akun; '
                .'harus tepat '.count($kunciHarapan).' akun allowlist.'
            );
        }

        foreach ($pra['akun'] as $kunci => $nilai) {
            if (!is_string($kunci) || !in_array($kunci, $kunciHarapan, true)) {
                throw new RuntimeException(
                    'Snapshot pra_m3b_kr memuat akun di luar allowlist ('
                    .var_export($kunci, true).').'
                );
            }

            if (!is_array($nilai)) {
                throw new RuntimeException(
                    "Entri snapshot pra_m3b_kr untuk '{$kunci}' bukan objek."
                );
            }
        }

        foreach (self::RENCANA as [$user, $host]) {
            $kunci = "{$user}@{$host}";
            $akun = $pra['akun'][$kunci] ?? null;

            if (!is_array($akun)
                || !isset($akun['tabel_priv'])
                || !is_array($akun['tabel_priv'])
            ) {
                throw new RuntimeException(
                    "Snapshot pra_m3b_kr tidak memiliki tabel_priv untuk akun '{$kunci}'."
                );
            }

            foreach ($akun['tabel_priv'] as $tabel => $privs) {
                if (!is_string($tabel) || $tabel === '' || !is_array($privs)) {
                    throw new RuntimeException(
                        "Entri snapshot pra_m3b_kr untuk '{$kunci}' tidak valid."
                    );
                }

                foreach ($privs as $priv) {
                    if (!is_string($priv) || $priv === '') {
                        throw new RuntimeException(
                            "Privilege snapshot pra_m3b_kr untuk '{$kunci}.{$tabel}' tidak valid."
                        );
                    }
                }
            }
        }

        return $pra;
    }

    /**
     * Kondisi awal m3b_kr untuk up():
     * - belum_dijalankan (atau kunci belum ada) => mulai bersih, siklus 1
     *   (atau siklus tercatat bila ada).
     * - tidak_ada_perubahan => eksekusi sebelumnya selesai tanpa GRANT
     *   tetapi Laravel belum mencatat Ran; dilanjutkan dengan validasi
     *   ketat: operasi dan delta wajib null atau array kosong; tipe lain
     *   ditolak.
     * - di_rollback => rollback sebelumnya berhasil; siklus baru dibuka:
     *   siklus + 1, operasi/delta mulai kosong. Snapshot awal tidak
     *   ditimpa; grant manual antar siklus tetap ditolak oleh
     *   rekonsiliasi per-akun (punyaSekarang tanpa operasi => berhenti).
     * - berjalan/dijalankan => operasi dan delta wajib ada serta lolos
     *   validasi allowlist dan relasi.
     * Selain itu => tidak dapat dilanjutkan.
     */
    private function m3bKrAwalTervalidasi(array $registri): array
    {
        $m3bKr = $registri['m3b_kr'] ?? null;

        if ($m3bKr === null) {
            return [
                'status' => 'belum_dijalankan',
                'siklus' => 1,
                'operasi' => [],
                'delta' => [],
            ];
        }

        if (!is_array($m3bKr)) {
            throw new RuntimeException('Kunci m3b_kr bukan objek; R1 tidak dijalankan.');
        }

        $status = $m3bKr['status'] ?? null;

        $siklus = isset($m3bKr['siklus'])
            && is_int($m3bKr['siklus'])
            && $m3bKr['siklus'] >= 1
                ? $m3bKr['siklus']
                : 1;

        if ($status === 'belum_dijalankan') {
            foreach (['operasi', 'delta_ditambahkan'] as $kunci) {
                if (array_key_exists($kunci, $m3bKr) && $m3bKr[$kunci] !== null) {
                    throw new RuntimeException(
                        "Registry m3b_kr berstatus belum_dijalankan tetapi '{$kunci}' "
                        .'tidak null; registry tidak konsisten. R1 tidak dijalankan.'
                    );
                }
            }

            return [
                'status' => $status,
                'siklus' => $siklus,
                'operasi' => [],
                'delta' => [],
            ];
        }

        if ($status === 'tidak_ada_perubahan') {
            // Eksekusi sebelumnya selesai tanpa GRANT; Laravel mungkin
            // belum mencatat Ran. Dilanjutkan hanya bila delta DAN operasi
            // benar-benar null atau array kosong: tipe lain (string,
            // angka, boolean, array berisi) tidak boleh diabaikan.
            $delta = $m3bKr['delta_ditambahkan'] ?? null;

            if ($delta !== null && $delta !== []) {
                throw new RuntimeException(
                    'Registry m3b_kr berstatus tidak_ada_perubahan tetapi '
                    ."delta_ditambahkan tidak null/kosong (tipe: ".gettype($delta)
                    .'); registry tidak konsisten. R1 tidak dijalankan.'
                );
            }

            $operasi = $m3bKr['operasi'] ?? null;

            if ($operasi !== null && $operasi !== []) {
                throw new RuntimeException(
                    'Registry m3b_kr berstatus tidak_ada_perubahan tetapi '
                    ."operasi tidak null/kosong (tipe: ".gettype($operasi)
                    .'); bukti operasi tidak boleh diabaikan tanpa pemeriksaan. '
                    .'R1 tidak dijalankan.'
                );
            }

            return [
                'status' => $status,
                'siklus' => $siklus,
                'operasi' => [],
                'delta' => [],
            ];
        }

        if ($status === 'di_rollback') {
            // Siklus baru setelah rollback yang berhasil. Sebelum membuka
            // siklus baru, operasi DAN delta wajib null ATAU array kosong:
            // tipe lain (string, angka, boolean) maupun array berisi tidak
            // boleh diabaikan — bukti tersebut tidak dihapus dan tidak
            // ditimpa; migration berhenti minta pemeriksaan manual.
            $delta = $m3bKr['delta_ditambahkan'] ?? null;

            if ($delta !== null && $delta !== []) {
                throw new RuntimeException(
                    'Registry m3b_kr berstatus di_rollback tetapi '
                    ."delta_ditambahkan tidak null/kosong (tipe: ".gettype($delta)
                    .'); bukti tidak boleh ditimpa siklus baru. R1 tidak dijalankan.'
                );
            }

            $operasi = $m3bKr['operasi'] ?? null;

            if ($operasi !== null && $operasi !== []) {
                throw new RuntimeException(
                    'Registry m3b_kr berstatus di_rollback tetapi '
                    ."operasi tidak null/kosong (tipe: ".gettype($operasi)
                    .'); bukti operasi tidak boleh ditimpa siklus baru tanpa '
                    .'pemeriksaan. R1 tidak dijalankan.'
                );
            }

            // Operasi/delta bersih: siklus baru dibuka. Snapshot
            // pra_m3b_kr tidak ditimpa. Grant manual antar siklus
            // (tables_priv ada, snapshot pra tidak memuatnya, tidak ada
            // operasi) tetap berhenti dengan pesan ambigu pada
            // rekonsiliasi per-akun di up().
            return [
                'status' => 'belum_dijalankan',
                'siklus' => $siklus + 1,
                'operasi' => [],
                'delta' => [],
            ];
        }

        if ($status === 'berjalan' || $status === 'dijalankan') {
            $hasil = $this->rekonsiliasiM3bKr($m3bKr, $status);
            $hasil['siklus'] = $siklus;

            return $hasil;
        }

        throw new RuntimeException(
            "Status m3b_kr '{$status}' tidak dapat dilanjutkan oleh migration "
            .'(harus belum_dijalankan, berjalan, dijalankan, '
            .'tidak_ada_perubahan, atau di_rollback).'
        );
    }

    /**
     * Kondisi m3b_kr untuk down(): status dijalankan (delta + operasi
     * valid) atau tidak_ada_perubahan (tanpa REVOKE apa pun; rollback
     * hanya menandai di_rollback). Selain itu => exception.
     */
    private function m3bKrUntukRollback(): array
    {
        $m3bKr = $this->bacaRegistri()['m3b_kr'] ?? null;

        if (!is_array($m3bKr)) {
            throw new RuntimeException(
                'Rollback R1 dibatalkan: registry m3b_kr tidak valid.'
            );
        }

        $status = $m3bKr['status'] ?? null;

        if ($status === 'tidak_ada_perubahan') {
            // up() tidak menambahkan grant apa pun (semua pra-eksisting
            // atau tertutup privilege lebih luas): tidak ada yang boleh
            // dicabut. Delta DAN operasi wajib null ATAU array kosong;
            // tipe lain (string, angka, boolean) tidak boleh diabaikan.
            $delta = $m3bKr['delta_ditambahkan'] ?? null;

            if ($delta !== null && $delta !== []) {
                throw new RuntimeException(
                    'Rollback R1 dibatalkan: status tidak_ada_perubahan tetapi '
                    .'delta_ditambahkan tidak null/kosong (tipe: '
                    .gettype($delta).'); registry tidak konsisten.'
                );
            }

            // Isi operasi TIDAK diabaikan: validasi struktur, lalu tolak
            // bila ada entri apa pun. Operasi direncanakan/dijalankan
            // berarti ada GRANT yang belum selesai (bukti tidak boleh
            // dihapus tanpa pemeriksaan); operasi terverifikasi tanpa
            // delta adalah kontradiksi (terverifikasi selalu diikuti
            // entri delta).
            $operasi = $m3bKr['operasi'] ?? null;

            if ($operasi !== null && $operasi !== []) {
                if (!is_array($operasi)) {
                    throw new RuntimeException(
                        'Rollback R1 dibatalkan: status tidak_ada_perubahan '
                        .'tetapi operasi bertipe '.gettype($operasi)
                        .'; registry tidak konsisten.'
                    );
                }

                $operasi = $this->validasiOperasi($operasi);

                $statusPertama = $operasi[0]['status'];

                throw new RuntimeException(
                    'Rollback R1 dibatalkan: status tidak_ada_perubahan tetapi ada '
                    ."operasi belum terekonsiliasi (status pertama: {$statusPertama}; "
                    .'total '.count($operasi).' entri). Bukti operasi tidak boleh '
                    .'dihapus tanpa pemeriksaan; periksa manual.'
                );
            }

            return ['status' => $status, 'operasi' => [], 'delta' => []];
        }

        if ($status !== 'dijalankan') {
            throw new RuntimeException(
                'Rollback R1 dibatalkan: registry m3b_kr tidak valid '
                .'(status harus "dijalankan" atau "tidak_ada_perubahan").'
            );
        }

        return $this->rekonsiliasiM3bKr($m3bKr, $status);
    }

    /**
     * Validasi menyeluruh operasi + delta + relasi di antara keduanya.
     */
    private function rekonsiliasiM3bKr(array $m3bKr, string $status): array
    {
        $operasi = $m3bKr['operasi'] ?? null;
        $delta = $m3bKr['delta_ditambahkan'] ?? null;

        if (!is_array($operasi) || !is_array($delta)) {
            throw new RuntimeException(
                "Registry m3b_kr berstatus '{$status}' tetapi operasi/delta hilang "
                .'atau bukan array. R1 tidak dijalankan.'
            );
        }

        $operasi = $this->validasiOperasi($operasi);
        $delta = $this->validasiDelta($delta);

        // Relasi: setiap delta wajib punya operasi pendamping berstatus
        // terverifikasi (bukti GRANT benar-benar berhasil dan milik
        // migration ini).
        foreach ($delta as $item) {
            $operasiItem = $this->operasiUntuk($operasi, $item['akun']);

            if ($operasiItem === null || $operasiItem['status'] !== 'terverifikasi') {
                $statusOperasi = $operasiItem['status'] ?? '(tidak ada)';

                throw new RuntimeException(
                    "Delta untuk '{$item['akun']}' tidak memiliki operasi berstatus "
                    ."terverifikasi (status: {$statusOperasi}); registry "
                    .'tidak konsisten. R1 tidak dijalankan.'
                );
            }
        }

        return ['status' => $status, 'operasi' => $operasi, 'delta' => $delta];
    }

    /**
     * Validasi allowlist operasi: satu operasi per akun, tabel dan
     * privilege tepat sesuai rencana, status dikenal. Duplikat ambigu =>
     * tolak.
     */
    private function validasiOperasi(array $operasi): array
    {
        $akunValid = array_map(
            fn ($r) => "{$r[0]}@{$r[1]}",
            self::RENCANA
        );

        $hasil = [];

        foreach ($operasi as $item) {
            if (!is_array($item)) {
                throw new RuntimeException('Operasi m3b_kr berisi entri bukan objek.');
            }

            $akun = $item['akun'] ?? null;

            if (!is_string($akun) || !in_array($akun, $akunValid, true)) {
                throw new RuntimeException(
                    'Operasi m3b_kr berisi akun di luar allowlist ('
                    .var_export($akun, true).').'
                );
            }

            if (($item['tabel'] ?? null) !== self::TABEL) {
                throw new RuntimeException(
                    "Operasi m3b_kr untuk '{$akun}' bukan pada tabel ".self::TABEL.'.'
                );
            }

            if (($item['priv'] ?? null) !== self::PRIV) {
                throw new RuntimeException(
                    "Operasi m3b_kr untuk '{$akun}' bukan tepat SELECT."
                );
            }

            $status = $item['status'] ?? null;

            if (!in_array($status, ['direncanakan', 'dijalankan', 'terverifikasi'], true)) {
                throw new RuntimeException(
                    "Operasi m3b_kr untuk '{$akun}' memiliki status tidak dikenal "
                    .'('.var_export($status, true).').'
                );
            }

            // Satu akun hanya boleh satu entri operasi — duplikat apa pun
            // (identik maupun berbeda) ditolak.
            if (isset($hasil[$akun])) {
                throw new RuntimeException(
                    "Operasi m3b_kr memuat entri duplikat untuk '{$akun}'; "
                    .'registry ambigu dan tidak dapat dilanjutkan.'
                );
            }

            $hasil[$akun] = $item;
        }

        return array_values($hasil);
    }

    /**
     * Validasi allowlist delta: hanya grant pada tabel yang disetujui,
     * tepat SELECT, akun dalam allowlist. Duplikat akun apa pun => tolak.
     */
    private function validasiDelta(array $delta): array
    {
        $akunValid = array_map(
            fn ($r) => "{$r[0]}@{$r[1]}",
            self::RENCANA
        );

        $hasil = [];

        foreach ($delta as $item) {
            if (!is_array($item)) {
                throw new RuntimeException('Delta m3b_kr berisi entri bukan objek.');
            }

            if (($item['tipe'] ?? null) !== 'grant') {
                throw new RuntimeException(
                    'Delta m3b_kr berisi tipe tidak valid (hanya grant diizinkan).'
                );
            }

            if (($item['tabel'] ?? null) !== self::TABEL) {
                throw new RuntimeException(
                    'Delta m3b_kr menunjuk tabel di luar rencana ('
                    .var_export($item['tabel'] ?? null, true).').'
                );
            }

            if (($item['priv'] ?? null) !== self::PRIV) {
                throw new RuntimeException(
                    'Delta m3b_kr bukan tepat SELECT.'
                );
            }

            $akun = $item['akun'] ?? null;

            if (!is_string($akun) || !in_array($akun, $akunValid, true)) {
                throw new RuntimeException(
                    'Delta m3b_kr berisi akun di luar allowlist ('
                    .var_export($akun, true).').'
                );
            }

            // Satu akun hanya boleh satu entri delta — duplikat apa pun
            // (identik maupun berbeda) ditolak.
            if (isset($hasil[$akun])) {
                throw new RuntimeException(
                    "Delta m3b_kr memuat entri duplikat untuk '{$akun}'; "
                    .'registry ambigu dan tidak dapat dilanjutkan.'
                );
            }

            $hasil[$akun] = $item;
        }

        return array_values($hasil);
    }

    /**
     * Tulis progres (status berjalan + operasi + delta) SETELAH setiap
     * operasi/verifikasi berhasil, tanpa mengubah kunci registry lain.
     */
    private function tulisProgres(array $registri, array $m3bKr): void
    {
        $registri['m3b_kr'] = [
            'status' => 'berjalan',
            'siklus' => $m3bKr['siklus'],
            'operasi' => $this->validasiOperasi($m3bKr['operasi']),
            'delta_ditambahkan' => $this->validasiDelta($m3bKr['delta']),
        ];

        $this->tulisRegistri($registri);
    }

    private function catatHasil(array $registri, array $m3bKr): void
    {
        $praSaatEksekusi = [];

        foreach (self::RENCANA as [$user, $host]) {
            $praSaatEksekusi["{$user}@{$host}"] = [
                'tabel_priv' => $this->tabelPrivSaatIni($user, $host),
            ];
        }

        $registri['m3b_kr'] = [
            'status' => $m3bKr['delta'] === [] ? 'tidak_ada_perubahan' : 'dijalankan',
            'siklus' => $m3bKr['siklus'],
            'operasi' => $this->validasiOperasi($m3bKr['operasi']),
            'delta_ditambahkan' => $this->validasiDelta($m3bKr['delta']),
            'dijalankan_pada' => date('c'),
            'pra_grants_saat_eksekusi' => $praSaatEksekusi,
        ];

        $this->tulisRegistri($registri);
    }

    private function tabelPrivSaatIni(string $user, string $host): array
    {
        $hasil = [];
        $baris = DB::table('mysql.tables_priv')
            ->where('Db', self::DATABASE)
            ->where('User', $user)
            ->where('Host', $host)
            ->orderBy('Table_name')
            ->get(['Table_name', 'Table_priv']);

        foreach ($baris as $b) {
            $hasil[$b->Table_name] = array_values(
                array_filter(explode(',', (string) $b->Table_priv))
            );
        }

        return $hasil;
    }

    private function tandaiRollback(): void
    {
        $registri = $this->bacaRegistri();

        // Siklus tercatat dipertahankan agar up() berikutnya membuka
        // siklus + 1 (snapshot awal tidak ditimpa antar siklus).
        $siklus = is_array($registri['m3b_kr'] ?? null)
            && isset($registri['m3b_kr']['siklus'])
            && is_int($registri['m3b_kr']['siklus'])
            && $registri['m3b_kr']['siklus'] >= 1
                ? $registri['m3b_kr']['siklus']
                : 1;

        $registri['m3b_kr'] = [
            'status' => 'di_rollback',
            'siklus' => $siklus,
            'operasi' => null,
            'delta_ditambahkan' => null,
            'rollback_pada' => date('c'),
        ];

        $this->tulisRegistri($registri);
    }

    private function bacaRegistri(): array
    {
        $path = database_path('registry-privilege-akun.json');

        if (!is_file($path)) {
            throw new RuntimeException(
                'Registri database/registry-privilege-akun.json tidak ditemukan; '
                .'R1 tidak boleh berjalan tanpa catatan snapshot/delta.'
            );
        }

        $isi = json_decode((string) file_get_contents($path), true);

        if (!is_array($isi)) {
            throw new RuntimeException(
                'Registri database/registry-privilege-akun.json tidak dapat dibaca sebagai JSON.'
            );
        }

        return $isi;
    }

    /**
     * Penulisan registry yang kuat: JSON wajib valid, ditulis ke file
     * sementara pada direktori yang sama (LOCK_EX), lalu di-rename untuk
     * menggantikan file registry.
     *
     * KETERBATASAN WINDOWS (terverifikasi uji terpisah, PHP 8.3.30):
     * - rename() dapat menggantikan file yang sudah ada dan bekerja
     *   berulang; kegagalan rename (mis. target dikunci proses lain)
     *   meninggalkan file lama UTUH dan file sementara dibersihkan.
     * - Namun rename() di Windows TIDAK memberi jaminan atomisitas penuh
     *   seperti POSIX; ada jendela kecil di mana pembaca bisa melihat
     *   file lama atau baru. Yang dijamin: registry tidak pernah
     *   terpotong/kosong oleh kegagalan tulis.
     * - Kegagalan di titik mana pun => RuntimeException. Kunci lain tidak
     *   berubah format/isi.
     */
    private function tulisRegistri(array $registri): void
    {
        $path = database_path('registry-privilege-akun.json');

        $json = json_encode(
            $registri,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        if ($json === false) {
            throw new RuntimeException(
                'Gagal men-serialisasi registri menjadi JSON: '.json_last_error_msg()
            );
        }

        $json .= "\n";

        $sementara = $path.'.tmp-'.uniqid('', true);

        if (@file_put_contents($sementara, $json, LOCK_EX) === false) {
            @unlink($sementara);

            throw new RuntimeException(
                'Gagal menulis file registry sementara; registry tidak diubah.'
            );
        }

        if (!@rename($sementara, $path)) {
            @unlink($sementara);

            throw new RuntimeException(
                'Gagal mengganti file registry (rename); registry lama tetap utuh.'
            );
        }
    }
};
