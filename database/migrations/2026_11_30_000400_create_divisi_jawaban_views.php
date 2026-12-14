<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * M3b - View jawaban per divisi + privilege SELECT view.
 *
 * Membuat tiga view ber-SECURITY DEFINER (root) yang membatasi jawaban pada
 * aspek masing-masing divisi di LEVEL DATABASE (filter aspek_id hardcoded,
 * pola konsisten dengan v_pertanyaan_*), lalu memberikan SELECT view yang
 * sesuai hanya kepada akun divisi terkait:
 *
 * - v_jawaban_sarpras    (aspek_id = 4) -> u_sarpras@localhost
 * - v_jawaban_kesiswaan  (aspek_id = 5) -> u_kesiswaan@localhost
 * - v_jawaban_kurikulum  (aspek_id = 7) -> u_kurikulum@localhost
 *
 * Kolom view: jawaban_id, partisipasi_id, pertanyaan_id, survei_id, skor,
 * kategori_id, jenis_responden_eksternal. TANPA kolom identitas responden
 * (nama_responden, no_hp, identitas_hash, ip_address, saran) dan tanpa
 * isian/opsi_id/tanggal_isi. INNER JOIN aman: pertanyaan_id dan
 * partisipasi_id adalah PK (tidak menggandakan baris) dan jawaban tanpa
 * partisipasi terbukti tidak ada (audit M3b: 0 baris yatim).
 *
 * Akses tabel dasar jawaban/partisipasi TIDAK diberikan kepada divisi —
 * controller cabang divisi diarahkan membaca view (rewiring terpisah).
 *
 * ATURAN KEAMANAN (konservatif, prioritas keamanan di atas retry otomatis):
 * - DDL (CREATE/DROP VIEW) dan GRANT/REVOKE memicu implicit commit di MySQL
 *   8.4 sehingga TIDAK dapat dibungkus transaksi; kegagalan parsial mungkin.
 *   Karena itu setiap operasi yang BERHASIL langsung dicatat ke registri
 *   (progres per operasi) sebelum operasi berikutnya.
 * - View dalam snapshot pra_m3b.view_sudah_ada => up() MENOLAK berjalan
 *   (view pra-eksisting tidak boleh ditimpa atau dihapus).
 * - View yang muncul setelah snapshot hanya diterima sebagai sisa eksekusi
 *   sebagian bila registri m3b memiliki delta buatan migration ini DAN
 *   fingerprint LENGKAP masih sama persis. Fingerprint mencakup seluruh
 *   atribut identitas dan konfigurasi view dari information_schema.VIEWS:
 *   VIEW_DEFINITION, DEFINER, SECURITY_TYPE, CHECK_OPTION, IS_UPDATABLE
 *   (disimpan sebagai JSON deterministik). Perubahan isi query ATAU
 *   konfigurasi keamanan (mis. SECURITY DEFINER -> INVOKER) karenanya
 *   terdeteksi. Tanpa bukti delta => berhenti, minta pemeriksaan manual.
 *   Pemeriksaan keyword sederhana TIDAK dipakai.
 * - CREATE VIEW tanpa OR REPLACE, dengan DEFINER = root@localhost dan
 *   SQL SECURITY DEFINER ditetapkan eksplisit; view asing tidak pernah
 *   DROP/diganti.
 * - GRANT hanya bila akun belum punya SELECT yang terdeteksi pada view.
 *   Pemeriksaan mencakup tiga level grant: global (mysql.user, host
 *   eksak), database (mysql.db, host eksak atau '%'), dan tabel
 *   (mysql.tables_priv). BATASAN: host pattern lain dan privilege yang
 *   diperoleh melalui MySQL roles tidak diperiksa oleh metode ini (untuk
 *   akun divisi saat ini tidak relevan; lihat docblock method). Bila
 *   SELECT sudah terdeteksi (delta sebelumnya atau privilege lebih luas),
 *   GRANT tidak dijalankan dan delta tidak dicatat.
 * - Preflight hak DEFINER: bila koneksi migration bukan root@localhost,
 *   dibutuhkan SUPER atau SET_ANY_DEFINER untuk membuat view ber-DEFINER
 *   root; jika tidak ada, migration tidak dijalankan.
 * - Delta grant selalu berpasangan dengan delta view bernama dan akun
 *   sama; pasangan yang hilang => registri ditolak.
 * - down() memvalidasi struktur pra_m3b dan delta secara ketat (allowlist
 *   view, akun, pasangan view-akun, privilege hanya SELECT, fingerprint
 *   dan aspek_id wajib untuk setiap delta view); bila gagal, rollback
 *   berhenti SEBELUM REVOKE/DROP apa pun. Delta duplikat berisi berbeda
 *   juga ditolak (registri ambigu).
 * - down() mencabut hanya grant delta yang masih ada dan tidak tersedia
 *   pada pra-M3b, serta DROP hanya view delta yang definisinya masih
 *   identik dengan fingerprint pencatatan. View yang berubah manual tidak
 *   dihapus; rollback dihentikan untuk pemeriksaan manual.
 *
 * Semua nilai yang diinterpolasi berasal murni dari konstanta migration
 * (tanpa input pengguna). GRANT/REVOKE/CREATE/DROP via DB::unprepared().
 *
 * MIGRATION INI BELUM DIJALANKAN pada saat diperbaiki.
 */
return new class extends Migration
{
    private const DATABASE = 'msbd_project';

    /**
     * DEFINER yang diharapkan untuk seluruh view M3b; diverifikasi
     * eksplisit saat view lama diterima kembali (up/down).
     */
    private const DEFINER_HARAPAN = 'root@localhost';

    /**
     * Rencana M3b: [view, aspek_id, akun, host].
     */
    private const RENCANA = [
        ['v_jawaban_sarpras', 4, 'u_sarpras', 'localhost'],
        ['v_jawaban_kesiswaan', 5, 'u_kesiswaan', 'localhost'],
        ['v_jawaban_kurikulum', 7, 'u_kurikulum', 'localhost'],
    ];

    /**
     * Allowlist nama view rencana (urutan harus sama dengan RENCANA);
     * dipakai untuk validasi registri agar tidak ada nama bebas.
     */
    private const NAMA_VIEW_RENCANA = [
        'v_jawaban_sarpras',
        'v_jawaban_kesiswaan',
        'v_jawaban_kurikulum',
    ];

    public function up(): void
    {
        $this->pastikanKoneksiAman();
        $this->pastikanHakDefiner();
        $this->pastikanAkunAda();

        // Snapshot pra-M3b wajib valid sebelum apa pun dijalankan.
        $praM3b = $this->praM3bTervalidasi();

        // 1) View pra-eksisting (sudah ada sebelum M3b) => tolak total.
        foreach ($praM3b['view_sudah_ada'] as $nama) {
            throw new RuntimeException(
                "View '{$nama}' sudah ada SEBELUM M3b (tercatat di pra_m3b.view_sudah_ada); "
                .'migration ini tidak boleh menimpanya. Periksa manual.'
            );
        }

        $registri = $this->bacaRegistri();

        // Seluruh delta lama divalidasi dengan aturan allowlist yang sama
        // SEBELUM ada view diproses; status registri menentukan boleh atau
        // tidaknya migration dilanjutkan.
        $delta = $this->deltaAwalTervalidasi($registri);

        foreach (self::RENCANA as [$view, $aspekId, $user, $host]) {
            $akun = "{$user}@{$host}";

            // ---------- VIEW ----------
            if ($this->viewAda($view)) {
                // Hanya diterima sebagai sisa eksekusi sebagian bila ada
                // bukti delta buatan migration ini DAN definisi masih
                // identik dengan fingerprint yang dicatat saat CREATE.
                $entri = $this->deltaView($delta, $view, $akun);

                if ($entri === null) {
                    throw new RuntimeException(
                        "View '{$view}' ada tetapi TIDAK ada bukti delta bahwa view itu "
                        .'dibuat migration M3b. Migration dihentikan; periksa manual.'
                    );
                }

                $fingerprintTercatat = $entri['fingerprint'] ?? null;

                if (!is_string($fingerprintTercatat) || $fingerprintTercatat === '') {
                    throw new RuntimeException(
                        "Delta view '{$view}' tidak memiliki fingerprint lengkap; "
                        .'migration dihentikan; periksa manual.'
                    );
                }

                $fingerprintKini = $this->fingerprintView($view);

                if ($fingerprintKini === null || $fingerprintKini !== $fingerprintTercatat) {
                    throw new RuntimeException(
                        "Isi atau konfigurasi view '{$view}' berubah sejak dibuat M3b "
                        .'(view_definition/definer/security/check_option/is_updatable). '
                        .'Migration dihentikan; periksa manual.'
                    );
                }

                if (!$this->fingerprintSesuaiKonfigurasiM3b($fingerprintKini)) {
                    throw new RuntimeException(
                        "Konfigurasi view '{$view}' tidak sesuai M3b "
                        .'(harus DEFINER '.self::DEFINER_HARAPAN.' dan SQL SECURITY DEFINER). '
                        .'Migration dihentikan; periksa manual.'
                    );
                }

                // Sisa eksekusi sebagian yang sah: lewati CREATE.
            } else {
                DB::unprepared(sprintf(
                    'CREATE DEFINER = `root`@`localhost` '
                    .'SQL SECURITY DEFINER VIEW `%s`.`%s` AS '
                    .'SELECT j.jawaban_id, j.partisipasi_id, j.pertanyaan_id, j.survei_id, '
                    .'j.skor, pa.kategori_id, pa.jenis_responden_eksternal '
                    .'FROM `%s`.`jawaban` AS j '
                    .'INNER JOIN `%s`.`pertanyaan` AS p '
                    .'ON p.pertanyaan_id = j.pertanyaan_id AND p.aspek_id = %d '
                    .'INNER JOIN `%s`.`partisipasi` AS pa '
                    .'ON pa.partisipasi_id = j.partisipasi_id',
                    self::DATABASE,
                    $view,
                    self::DATABASE,
                    self::DATABASE,
                    $aspekId,
                    self::DATABASE
                ));

                $fingerprint = $this->fingerprintView($view);

                if ($fingerprint === null) {
                    throw new RuntimeException(
                        "View '{$view}' tidak terbaca di information_schema setelah CREATE; "
                        .'migration dihentikan.'
                    );
                }

                // Validasi konfigurasi WAJIB sebelum delta atau progres
                // dicatat: definer harus root@localhost dan SQL SECURITY
                // harus DEFINER. Gagal => berhenti; tidak ada delta, tidak
                // ada pencatatan progres, dan tidak ada GRANT.
                if (!$this->fingerprintSesuaiKonfigurasiM3b($fingerprint)) {
                    throw new RuntimeException(
                        "View '{$view}' terbaca tetapi konfigurasinya tidak sesuai M3b "
                        .'(harus DEFINER '.self::DEFINER_HARAPAN.' dan SQL SECURITY DEFINER). '
                        .'Migration dihentikan; tidak ada delta dan tidak ada GRANT.'
                    );
                }

                // Catat delta + fingerprint SEGERA setelah CREATE berhasil
                // dan konfigurasi terverifikasi (DDL tidak bisa dibungkus
                // transaksi).
                $delta[] = [
                    'tipe' => 'view',
                    'nama' => $view,
                    'aspek_id' => $aspekId,
                    'akun' => $akun,
                    'fingerprint' => $fingerprint,
                ];

                $this->tulisProgres($registri, $delta);
            }

            // ---------- GRANT ----------
            if ($this->punyaSelectEfektif($user, $host, $view)) {
                // SELECT sudah tersedia (delta eksekusi sebelumnya atau
                // privilege lebih luas): JANGAN GRANT ulang, JANGAN catat
                // delta baru. Rollback tidak akan mencabutnya.
                continue;
            }

            DB::unprepared(sprintf(
                'GRANT SELECT ON `%s`.`%s` TO \'%s\'@\'%s\'',
                self::DATABASE,
                $view,
                $user,
                $host
            ));

            if (!$this->punyaSelectView($user, $host, $view)) {
                throw new RuntimeException(
                    "GRANT SELECT pada '{$view}' untuk '{$akun}' tidak terverifikasi di "
                    .'mysql.tables_priv setelah dieksekusi; migration dihentikan.'
                );
            }

            // Catat delta SEGERA setelah GRANT terverifikasi berhasil.
            $delta[] = [
                'tipe' => 'grant',
                'nama' => $view,
                'priv' => ['Select'],
                'akun' => $akun,
            ];

            $this->tulisProgres($registri, $delta);
        }

        $this->catatHasil($registri, $delta);
    }

    public function down(): void
    {
        $this->pastikanKoneksiAman();

        // Validasi ketat status, snapshot, dan delta; gagal => berhenti
        // SEBELUM REVOKE/DROP apa pun.
        $praM3b = $this->praM3bTervalidasi();

        $m3b = $this->bacaRegistri()['m3b'] ?? null;

        if (!is_array($m3b) || ($m3b['status'] ?? null) !== 'dijalankan') {
            throw new RuntimeException(
                'Rollback M3b dibatalkan: registri m3b tidak valid '
                .'(status harus "dijalankan").'
            );
        }

        $deltaMentah = $m3b['delta_ditambahkan'] ?? null;

        if (!is_array($deltaMentah)) {
            throw new RuntimeException(
                'Rollback M3b dibatalkan: delta_ditambahkan hilang atau bukan array.'
            );
        }

        $delta = $this->validasiDelta($deltaMentah);

        // Pra-pemeriksaan: seluruh view delta yang masih ada harus punya
        // bukti fingerprint LENGKAP (isi + konfigurasi) yang masih identik
        // dengan hasil CREATE M3b. Bila hilang, kosong, atau berbeda,
        // rollback dihentikan total sebelum REVOKE/DROP pertama.
        foreach ($delta as $item) {
            if ($item['tipe'] !== 'view' || !$this->viewAda($item['nama'])) {
                continue;
            }

            $fingerprintTercatat = $item['fingerprint'] ?? null;

            if (!is_string($fingerprintTercatat) || $fingerprintTercatat === '') {
                throw new RuntimeException(
                    "View '{$item['nama']}' tidak memiliki bukti fingerprint kepemilikan "
                    .'M3b yang lengkap. Rollback dihentikan SEBELUM REVOKE/DROP apa pun; '
                    .'view TIDAK dihapus.'
                );
            }

            $fingerprintKini = $this->fingerprintView($item['nama']);

            if ($fingerprintKini === null || $fingerprintKini !== $fingerprintTercatat) {
                throw new RuntimeException(
                    "Isi atau konfigurasi view '{$item['nama']}' berubah sejak dibuat M3b "
                    .'(view_definition/definer/security/check_option/is_updatable). '
                    .'Rollback dihentikan SEBELUM REVOKE/DROP apa pun; periksa manual.'
                );
            }

            if (!$this->fingerprintSesuaiKonfigurasiM3b($fingerprintKini)) {
                throw new RuntimeException(
                    "Konfigurasi view '{$item['nama']}' tidak sesuai M3b "
                    .'(harus DEFINER '.self::DEFINER_HARAPAN.' dan SQL SECURITY DEFINER). '
                    .'Rollback dihentikan SEBELUM REVOKE/DROP apa pun; periksa manual.'
                );
            }
        }

        // 1) Cabut hanya grant delta yang masih ada dan BUKAN privilege
        //    pra-M3b. Grant yang sudah dicabut manual: lewati.
        foreach ($delta as $item) {
            if ($item['tipe'] !== 'grant') {
                continue;
            }

            [$user, $host] = explode('@', $item['akun'], 2);

            if (!$this->punyaSelectView($user, $host, $item['nama'])) {
                continue;
            }

            $pra = $praM3b['akun'][$item['akun']]['tabel_priv'] ?? [];

            if (in_array('Select', $pra[$item['nama']] ?? [], true)) {
                // Sudah tersedia sebelum M3b: jangan pernah dicabut.
                continue;
            }

            DB::unprepared(sprintf(
                'REVOKE SELECT ON `%s`.`%s` FROM \'%s\'@\'%s\'',
                self::DATABASE,
                $item['nama'],
                $user,
                $host
            ));
        }

        // 2) Hapus hanya view delta yang masih ada (definisi sudah
        //    terverifikasi identik pada pra-pemeriksaan).
        foreach ($delta as $item) {
            if ($item['tipe'] !== 'view' || !$this->viewAda($item['nama'])) {
                continue;
            }

            DB::unprepared(sprintf(
                'DROP VIEW `%s`.`%s`',
                self::DATABASE,
                $item['nama']
            ));
        }

        $this->tandaiRollback();
    }

    private function pastikanKoneksiAman(): void
    {
        if (DB::connection()->getDatabaseName() !== self::DATABASE) {
            throw new RuntimeException(
                'M3b hanya boleh dijalankan pada database '.self::DATABASE.', bukan pada database pengujian.'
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
        foreach (self::RENCANA as [, , $user, $host]) {
            $ada = (bool) DB::table('mysql.user')
                ->where('User', $user)
                ->where('Host', $host)
                ->exists();

            if (!$ada) {
                throw new RuntimeException(
                    "Akun MySQL '{$user}'@'{$host}' tidak ditemukan; M3b tidak dijalankan."
                );
            }
        }
    }

    /**
     * Preflight hak membuat view dengan DEFINER root@localhost (MySQL 8.4).
     * Definer = akun koneksi sendiri tidak butuh privilege khusus; definer
     * akun lain membutuhkan SUPER (statis) atau SET_ANY_DEFINER (dinamis),
     * dan akun definer wajib ada. Gagal => M3b tidak dijalankan.
     */
    private function pastikanHakDefiner(): void
    {
        $userKini = (string) (DB::select('SELECT CURRENT_USER() AS user_kini')[0]->user_kini ?? '');

        if ($userKini === '') {
            throw new RuntimeException(
                'CURRENT_USER() tidak dapat dibaca; M3b tidak dijalankan.'
            );
        }

        // Akun definer wajib ada dalam kondisi apa pun.
        if (!(bool) DB::table('mysql.user')
            ->where('User', 'root')
            ->where('Host', 'localhost')
            ->exists()
        ) {
            throw new RuntimeException(
                'Akun DEFINER '.self::DEFINER_HARAPAN.' tidak ditemukan; M3b tidak dijalankan.'
            );
        }

        if ($userKini === self::DEFINER_HARAPAN) {
            // Definer = akun koneksi sendiri; tidak butuh privilege tambahan.
            return;
        }

        $pemisah = strrpos($userKini, '@');
        $user = substr($userKini, 0, $pemisah);
        $host = substr($userKini, $pemisah + 1);

        $punyaSuper = (bool) DB::table('mysql.user')
            ->where('User', $user)
            ->where('Host', $host)
            ->where('Super_priv', 'Y')
            ->exists();

        $punyaSetAnyDefiner = (bool) DB::table('mysql.global_grants')
            ->where('User', $user)
            ->where('Host', $host)
            ->where('Priv', 'SET_ANY_DEFINER')
            ->exists();

        if (!$punyaSuper && !$punyaSetAnyDefiner) {
            throw new RuntimeException(
                "Koneksi migration '{$userKini}' tidak memiliki SUPER/SET_ANY_DEFINER "
                .'yang diperlukan untuk membuat view dengan DEFINER '
                .self::DEFINER_HARAPAN.'; M3b tidak dijalankan.'
            );
        }
    }

    private function viewAda(string $view): bool
    {
        return (bool) DB::table('information_schema.VIEWS')
            ->where('TABLE_SCHEMA', self::DATABASE)
            ->where('TABLE_NAME', $view)
            ->exists();
    }

    /**
     * Fingerprint LENGKAP view: seluruh atribut identitas dan konfigurasi
     * dari information_schema.VIEWS (VIEW_DEFINITION, DEFINER,
     * SECURITY_TYPE, CHECK_OPTION, IS_UPDATABLE), diserialisasi sebagai
     * JSON deterministik agar konsisten dibaca ulang. Bukan hanya isi
     * query, sehingga perubahan SQL SECURITY INVOKER atau DEFINER juga
     * terdeteksi.
     */
    private function fingerprintView(string $view): ?string
    {
        $v = DB::table('information_schema.VIEWS')
            ->where('TABLE_SCHEMA', self::DATABASE)
            ->where('TABLE_NAME', $view)
            ->first([
                'VIEW_DEFINITION',
                'DEFINER',
                'SECURITY_TYPE',
                'CHECK_OPTION',
                'IS_UPDATABLE',
            ]);

        if ($v === null
            || !is_string($v->VIEW_DEFINITION)
            || $v->VIEW_DEFINITION === ''
        ) {
            return null;
        }

        $atribut = [
            'view_definition' => $v->VIEW_DEFINITION,
            'definer' => (string) $v->DEFINER,
            'security_type' => (string) $v->SECURITY_TYPE,
            'check_option' => (string) $v->CHECK_OPTION,
            'is_updatable' => (string) $v->IS_UPDATABLE,
        ];

        return (string) json_encode(
            $atribut,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
    }

    /**
     * Konfigurasi keamanan harapan M3b dari fingerprint: DEFINER
     * root@localhost dan SQL SECURITY DEFINER.
     */
    private function fingerprintSesuaiKonfigurasiM3b(string $fingerprint): bool
    {
        $atribut = json_decode($fingerprint, true);

        if (!is_array($atribut)) {
            return false;
        }

        return ($atribut['definer'] ?? null) === self::DEFINER_HARAPAN
            && ($atribut['security_type'] ?? null) === 'DEFINER';
    }

    /**
     * Mendeteksi SELECT yang sudah tersedia pada view dari tiga level
     * grant: global (mysql.user, host eksak), database (mysql.db, host
     * eksak atau '%'), dan tabel (mysql.tables_priv).
     *
     * BATASAN (disengaja, agar tidak mengklaim lebih dari yang diperiksa):
     * - Host pattern lain (mis. '192.168.%', 'myhost.example.com') tidak
     *   diperiksa; hanya host eksak akun dan '%'.
     * - Privilege yang diperoleh melalui MySQL roles (GRANT role TO user,
     *   default role) tidak diperiksa.
     * - Karena itu metode ini BUKAN setara penuh dengan SHOW GRANTS.
     *   Untuk akun divisi saat ini (host 'localhost', tanpa role, tanpa
     *   SELECT db-level) cakupan ini memadai; konsekuensi batasan hanya
     *   bahwa GRANT bisa dijalankan ulang bila ada sumber privilege yang
     *   tidak terdeteksi — tidak pernah sebaliknya (privilege tidak
     *   pernah salah dicabut karena rollback hanya menyasar delta
     *   tables_priv yang tercatat).
     */
    private function punyaSelectEfektif(string $user, string $host, string $view): bool
    {
        if ($this->punyaSelectView($user, $host, $view)) {
            return true;
        }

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

    private function punyaSelectView(string $user, string $host, string $view): bool
    {
        return (bool) DB::table('mysql.tables_priv')
            ->where('Db', self::DATABASE)
            ->where('User', $user)
            ->where('Host', $host)
            ->where('Table_name', $view)
            ->whereRaw("FIND_IN_SET('Select', Table_priv)")
            ->exists();
    }

    private function deltaView(array $delta, string $view, string $akun): ?array
    {
        foreach ($delta as $item) {
            if (is_array($item)
                && ($item['tipe'] ?? null) === 'view'
                && ($item['nama'] ?? null) === $view
                && ($item['akun'] ?? null) === $akun
            ) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Validasi struktur snapshot pra_m3b (untuk up dan down). Gagal =>
     * exception; tidak ada operasi database yang dijalankan.
     */
    private function praM3bTervalidasi(): array
    {
        $pra = $this->bacaRegistri()['pra_m3b'] ?? null;

        if (!is_array($pra)) {
            throw new RuntimeException(
                'Snapshot pra_m3b tidak ditemukan atau bukan objek di '
                .'database/registry-privilege-akun.json. M3b tidak dijalankan.'
            );
        }

        foreach (['view_rencana', 'view_sudah_ada', 'akun'] as $kunci) {
            if (!isset($pra[$kunci]) || !is_array($pra[$kunci])) {
                throw new RuntimeException(
                    "Snapshot pra_m3b tidak valid: kunci '{$kunci}' hilang atau bukan array."
                );
            }
        }

        if ($pra['view_rencana'] !== self::NAMA_VIEW_RENCANA) {
            throw new RuntimeException(
                'Snapshot pra_m3b.view_rencana tidak sama dengan rencana M3b yang disetujui.'
            );
        }

        foreach ($pra['view_sudah_ada'] as $nama) {
            if (!is_string($nama) || $nama === '') {
                throw new RuntimeException('pra_m3b.view_sudah_ada berisi entri tidak valid.');
            }
        }

        foreach (self::RENCANA as [, , $user, $host]) {
            $kunci = "{$user}@{$host}";
            $akun = $pra['akun'][$kunci] ?? null;

            if (!is_array($akun)
                || !isset($akun['tabel_priv'])
                || !is_array($akun['tabel_priv'])
            ) {
                throw new RuntimeException(
                    "Snapshot pra_m3b tidak memiliki tabel_priv untuk akun '{$kunci}'."
                );
            }

            foreach ($akun['tabel_priv'] as $tabel => $privs) {
                if (!is_string($tabel) || $tabel === '' || !is_array($privs)) {
                    throw new RuntimeException(
                        "Entri snapshot pra_m3b untuk '{$kunci}' tidak valid."
                    );
                }

                foreach ($privs as $priv) {
                    if (!is_string($priv) || $priv === '') {
                        throw new RuntimeException(
                            "Privilege snapshot pra_m3b untuk '{$kunci}.{$tabel}' tidak valid."
                        );
                    }
                }
            }
        }

        return $pra;
    }

    /**
     * Delta awal untuk up(): status registri menentukan boleh atau tidaknya
     * migration dilanjutkan. belum_dijalankan => delta wajib null, mulai
     * kosong. berjalan / dijalankan => delta wajib ada dan lolos validasi
     * allowlist penuh. Selain itu => migration tidak boleh berjalan.
     */
    private function deltaAwalTervalidasi(array $registri): array
    {
        $m3b = $registri['m3b'] ?? null;

        if (!is_array($m3b)) {
            throw new RuntimeException(
                'Kunci m3b tidak ditemukan di registri; M3b tidak dijalankan.'
            );
        }

        $status = $m3b['status'] ?? null;
        $deltaMentah = array_key_exists('delta_ditambahkan', $m3b)
            ? $m3b['delta_ditambahkan']
            : null;

        if ($status === 'belum_dijalankan') {
            if ($deltaMentah !== null) {
                throw new RuntimeException(
                    'Registri m3b berstatus belum_dijalankan tetapi delta tidak null; '
                    .'registri tidak konsisten. M3b tidak dijalankan.'
                );
            }

            return [];
        }

        if ($status === 'berjalan' || $status === 'dijalankan') {
            if (!is_array($deltaMentah)) {
                throw new RuntimeException(
                    "Registri m3b berstatus '{$status}' tetapi delta hilang atau bukan "
                    .'array. M3b tidak dijalankan.'
                );
            }

            // Seluruh delta tercatat wajib lolos validasi allowlist penuh.
            return $this->validasiDelta($deltaMentah);
        }

        throw new RuntimeException(
            "Status m3b '{$status}' tidak dapat dilanjutkan oleh migration "
            .'(harus belum_dijalankan, berjalan, atau dijalankan).'
        );
    }

    /**
     * Validasi allowlist ketat untuk seluruh entri delta M3b (dipakai up(),
     * down(), dan pencatatan). Setiap delta view wajib punya fingerprint
     * string tidak kosong dan aspek_id integer yang tepat sesuai pasangan
     * view di RENCANA; setiap delta grant wajib tepat ['Select']; pasangan
     * view-akun wajib sesuai RENCANA. Entri duplikat berisi berbeda => tolak
     * (registri ambigu, tidak dipilih diam-diam). Gagal => exception;
     * pemanggil berhenti sebelum operasi database apa pun.
     */
    private function validasiDelta(array $delta): array
    {
        $pasangan = [];
        $akunValid = [];

        foreach (self::RENCANA as [$view, $aspekId, $user, $host]) {
            $pasangan[$view] = ['akun' => "{$user}@{$host}", 'aspek_id' => $aspekId];
            $akunValid[] = "{$user}@{$host}";
        }

        $hasil = [];

        foreach ($delta as $item) {
            if (!is_array($item)) {
                throw new RuntimeException('Delta m3b berisi entri bukan objek.');
            }

            $tipe = $item['tipe'] ?? null;

            if (!in_array($tipe, ['view', 'grant'], true)) {
                throw new RuntimeException(
                    'Delta m3b berisi tipe tidak valid (hanya view/grant diizinkan).'
                );
            }

            $nama = $item['nama'] ?? null;

            if (!is_string($nama) || !isset($pasangan[$nama])) {
                throw new RuntimeException(
                    "Delta m3b berisi nama view di luar allowlist M3b ("
                    .var_export($nama, true).').'
                );
            }

            $akun = $item['akun'] ?? null;

            if (!is_string($akun) || !in_array($akun, $akunValid, true)) {
                throw new RuntimeException(
                    "Delta m3b berisi akun di luar allowlist M3b ("
                    .var_export($akun, true).').'
                );
            }

            if ($akun !== $pasangan[$nama]['akun']) {
                throw new RuntimeException(
                    "Delta m3b memasangkan view '{$nama}' dengan akun yang tidak "
                    ."sesuai rencana ('{$akun}')."
                );
            }

            if ($tipe === 'view') {
                if (!isset($item['fingerprint'])
                    || !is_string($item['fingerprint'])
                    || $item['fingerprint'] === ''
                ) {
                    throw new RuntimeException(
                        "Delta view '{$nama}' tidak memiliki fingerprint yang valid; "
                        .'kepemilikan M3b tidak terbukti.'
                    );
                }

                if (!isset($item['aspek_id'])
                    || !is_int($item['aspek_id'])
                    || $item['aspek_id'] !== $pasangan[$nama]['aspek_id']
                ) {
                    throw new RuntimeException(
                        "Delta view '{$nama}' memiliki aspek_id yang tidak sesuai "
                        .'rencana M3b.'
                    );
                }
            }

            if ($tipe === 'grant' && ($item['priv'] ?? null) !== ['Select']) {
                throw new RuntimeException(
                    "Delta grant untuk '{$nama}' bukan tepat SELECT."
                );
            }

            $kunci = "{$tipe}|{$nama}|{$akun}";

            if (isset($hasil[$kunci])) {
                if ($hasil[$kunci] !== $item) {
                    throw new RuntimeException(
                        "Delta m3b memuat dua entri '{$kunci}' dengan isi berbeda; "
                        .'registri ambigu dan tidak dapat dilanjutkan.'
                    );
                }

                continue;
            }

            $hasil[$kunci] = $item;
        }

        // Relasi delta: setiap entri grant wajib punya entri view dengan
        // nama dan akun yang sama (up() selalu mencatat view sebelum
        // grant-nya, termasuk saat berhenti di tengah proses). Tanpa ini,
        // registri tidak konsisten dan ditolak sebelum operasi database.
        foreach ($hasil as $item) {
            if ($item['tipe'] === 'grant'
                && !isset($hasil["view|{$item['nama']}|{$item['akun']}"])
            ) {
                throw new RuntimeException(
                    "Delta grant untuk '{$item['nama']}' ({$item['akun']}) tidak memiliki "
                    .'delta view pendamping; registri tidak konsisten.'
                );
            }
        }

        return array_values($hasil);
    }

    /**
     * Tulis progres delta ke registri SETELAH setiap operasi berhasil,
     * tanpa mengubah kunci lain. Delta di-dedup agar eksekusi ulang tidak
     * menggandakan entri.
     */
    private function tulisProgres(array $registri, array $delta): void
    {
        $registri['m3b'] = [
            'status' => 'berjalan',
            'delta_ditambahkan' => $this->dedupDelta($delta),
        ];

        $this->tulisRegistri($registri);
    }

    private function catatHasil(array $registri, array $delta): void
    {
        $praSaatEksekusi = [];
        foreach (self::RENCANA as [, , $user, $host]) {
            $praSaatEksekusi["{$user}@{$host}"] = [
                'tabel_priv' => $this->tabelPrivSaatIni($user, $host),
            ];
        }

        $registri['m3b'] = [
            'status' => 'dijalankan',
            'delta_ditambahkan' => $this->dedupDelta($delta),
            'dijalankan_pada' => date('c'),
            'pra_grants_saat_eksekusi' => $praSaatEksekusi,
        ];

        $this->tulisRegistri($registri);
    }

    /**
     * Dedup delta sebelum ditulis: lewat validasi yang sama dengan
     * pembacaan, sehingga entri duplikat berisi berbeda tidak pernah
     * ditulis diam-diam.
     */
    private function dedupDelta(array $delta): array
    {
        return $this->validasiDelta($delta);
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
            $hasil[$b->Table_name] = array_values(array_filter(explode(',', (string) $b->Table_priv)));
        }

        return $hasil;
    }

    private function tandaiRollback(): void
    {
        $registri = $this->bacaRegistri();
        $registri['m3b']['status'] = 'di_rollback';
        $registri['m3b']['delta_ditambahkan'] = null;
        $registri['m3b']['rollback_pada'] = date('c');

        $this->tulisRegistri($registri);
    }

    private function bacaRegistri(): array
    {
        $path = database_path('registry-privilege-akun.json');

        if (!is_file($path)) {
            throw new RuntimeException(
                'Registri database/registry-privilege-akun.json tidak ditemukan; '
                .'M3b tidak boleh berjalan tanpa catatan snapshot/delta.'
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

    private function tulisRegistri(array $registri): void
    {
        file_put_contents(
            database_path('registry-privilege-akun.json'),
            json_encode($registri, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n"
        );
    }
};
