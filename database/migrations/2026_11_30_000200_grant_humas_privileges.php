<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * M2 - Privilege Humas.
 *
 * Grant yang disetujui untuk u_humas@localhost sesuai kebijakan
 * agregat-only (tanpa identitas responden):
 *
 * Tabel biasa (level tabel, data bisnis):
 * - pertanyaan: INSERT, UPDATE (soft delete, tanpa DELETE fisik).
 * - target_partisipasi: SELECT, INSERT, UPDATE (updateOrInsert TargetController).
 * - roles, role_aspek: SELECT (HasilController::ambilAspekAkses dan
 *   daftar divisi).
 *
 * Tabel PII (privilege kolom, hanya kolom yang dirujuk query aplikasi):
 * - jawaban: (jawaban_id, partisipasi_id, pertanyaan_id, survei_id, skor).
 *   Tanpa isian dan opsi_id.
 * - partisipasi: (partisipasi_id, survei_id, kategori_id,
 *   jenis_responden_eksternal, tanggal_isi). Tanpa nama_responden, no_hp,
 *   identitas_hash, ip_address, saran.
 *
 * ATURAN DELTA DAN ROLLBACK (mengikuti pola M1):
 * - up() memeriksa privilege awal per akun dan hanya menjalankan GRANT untuk
 *   privilege yang BELUM ada; grant pra-eksisting tidak disentuh.
 * - Delta yang benar-benar ditambahkan dicatat ke
 *   database/registry-privilege-akun.json (m2.delta_ditambahkan).
 * - down() mencabut GABUNGAN delta tercatat dan selisih kondisi saat ini
 *   terhadap snapshot pra_m2; privilege/kolom yang sudah ada pada pra_m2
 *   tidak pernah dicabut; privilege kolom diperiksa dan dicabut per kolom;
 *   jika snapshot tidak valid, down() menolak berjalan.
 *
 * Tidak menyentuh: guru_tendik, berita, berita_foto, EXECUTE routine,
 * migration M1, dan bagian registri milik M1.
 *
 * MIGRATION INI BELUM DIJALANKAN pada saat dibuat.
 */
return new class extends Migration
{
    private const DATABASE = 'msbd_project';

    /**
     * Rencana privilege M2:
     * [tabel, kolom (null = level tabel), daftar privilege SET-name, akun].
     */
    private array $rencana = [
        ['pertanyaan', null, ['Insert', 'Update'], [
            ['u_humas', 'localhost'],
        ]],
        ['target_partisipasi', null, ['Select', 'Insert', 'Update'], [
            ['u_humas', 'localhost'],
        ]],
        ['roles', null, ['Select'], [
            ['u_humas', 'localhost'],
        ]],
        ['role_aspek', null, ['Select'], [
            ['u_humas', 'localhost'],
        ]],
        ['jawaban', ['jawaban_id', 'partisipasi_id', 'pertanyaan_id', 'survei_id', 'skor'], ['Select'], [
            ['u_humas', 'localhost'],
        ]],
        ['partisipasi', ['partisipasi_id', 'survei_id', 'kategori_id', 'jenis_responden_eksternal', 'tanggal_isi'], ['Select'], [
            ['u_humas', 'localhost'],
        ]],
    ];

    public function up(): void
    {
        $this->pastikanKoneksiAman();

        $pra = $this->snapshotSaatIni();
        $delta = [];

        foreach ($this->rencana as [$tabel, $kolom, $privs, $daftarAkun]) {
            foreach ($daftarAkun as [$user, $host]) {
                if ($kolom === null) {
                    $kurang = $this->privTabelYangKurang($user, $host, $tabel, $privs);

                    if ($kurang === []) {
                        continue; // sudah ada sebelum M2: jangan disentuh.
                    }

                    // GRANT/REVOKE tidak didukung prepared statement MySQL 8.4,
                    // wajib DB::unprepared(). Nilai dari $rencana, bukan input.
                    DB::unprepared(sprintf(
                        'GRANT %s ON `%s`.`%s` TO \'%s\'@\'%s\'',
                        implode(', ', array_map('strtoupper', $kurang)),
                        self::DATABASE,
                        $tabel,
                        $user,
                        $host
                    ));

                    $delta[] = [
                        'tabel' => $tabel,
                        'kolom' => null,
                        'priv' => $kurang,
                        'akun' => "{$user}@{$host}",
                    ];

                    continue;
                }

                // Level kolom; M2 hanya memberi Select pada kolom.
                $kurangKolom = array_values(array_filter(
                    $kolom,
                    fn ($k) => !$this->punyaPrivKolom($user, $host, $tabel, $k, 'Select')
                ));

                if ($kurangKolom === []) {
                    continue;
                }

                $daftarKolom = implode(', ', array_map(fn ($k) => "`{$k}`", $kurangKolom));
                DB::unprepared(sprintf(
                    'GRANT SELECT (%s) ON `%s`.`%s` TO \'%s\'@\'%s\'',
                    $daftarKolom,
                    self::DATABASE,
                    $tabel,
                    $user,
                    $host
                ));

                $delta[] = [
                    'tabel' => $tabel,
                    'kolom' => $kurangKolom,
                    'priv' => ['Select'],
                    'akun' => "{$user}@{$host}",
                ];
            }
        }

        $this->catatHasil($delta, $pra);
    }

    public function down(): void
    {
        $this->pastikanKoneksiAman();

        $delta = $this->bacaDeltaUntukRollback();

        foreach ($delta as $item) {
            [$user, $host] = explode('@', $item['akun'], 2);

            if ($item['kolom'] === null || $item['kolom'] === []) {
                // Level tabel: hanya privilege yang masih ada yang dicabut.
                $masihAda = array_values(array_filter(
                    $item['priv'],
                    fn ($p) => $this->punyaPrivTabel($user, $host, $item['tabel'], $p)
                ));

                if ($masihAda === []) {
                    continue;
                }

                DB::unprepared(sprintf(
                    'REVOKE %s ON `%s`.`%s` FROM \'%s\'@\'%s\'',
                    implode(', ', array_map('strtoupper', $masihAda)),
                    self::DATABASE,
                    $item['tabel'],
                    $user,
                    $host
                ));

                continue;
            }

            // Level kolom: per kolom, hanya kolom yang masih punya privilege.
            $masihAda = array_values(array_filter(
                $item['kolom'],
                fn ($k) => $this->punyaPrivKolom($user, $host, $item['tabel'], $k, 'Select')
            ));

            if ($masihAda === []) {
                continue;
            }

            $daftarKolom = implode(', ', array_map(fn ($k) => "`{$k}`", $masihAda));
            DB::unprepared(sprintf(
                'REVOKE SELECT (%s) ON `%s`.`%s` FROM \'%s\'@\'%s\'',
                $daftarKolom,
                self::DATABASE,
                $item['tabel'],
                $user,
                $host
            ));
        }

        $this->tandaiRollback();
    }

    private function pastikanKoneksiAman(): void
    {
        if (DB::connection()->getDatabaseName() !== self::DATABASE) {
            throw new RuntimeException(
                'M2 hanya boleh dijalankan pada database '.self::DATABASE.', bukan pada database pengujian.'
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

    /** Daftar privilege tabel (SET-name) yang belum dimiliki akun. */
    private function privTabelYangKurang(string $user, string $host, string $tabel, array $privs): array
    {
        return array_values(array_filter(
            $privs,
            fn ($p) => !$this->punyaPrivTabel($user, $host, $tabel, $p)
        ));
    }

    private function punyaPrivTabel(string $user, string $host, string $tabel, string $priv): bool
    {
        return (bool) DB::table('mysql.tables_priv')
            ->where('Db', self::DATABASE)
            ->where('User', $user)
            ->where('Host', $host)
            ->where('Table_name', $tabel)
            ->whereRaw("FIND_IN_SET(?, Table_priv)", [$priv])
            ->exists();
    }

    private function punyaPrivKolom(string $user, string $host, string $tabel, string $kolom, string $priv): bool
    {
        return (bool) DB::table('mysql.columns_priv')
            ->where('Db', self::DATABASE)
            ->where('User', $user)
            ->where('Host', $host)
            ->where('Table_name', $tabel)
            ->where('Column_name', $kolom)
            ->whereRaw("FIND_IN_SET(?, Column_priv)", [$priv])
            ->exists();
    }

    private function snapshotSaatIni(): array
    {
        $pra = [];
        foreach ($this->daftarAkunUnik() as [$user, $host]) {
            $pra["{$user}@{$host}"] = [
                'tabel_priv' => $this->tabelPrivSaatIni($user, $host),
                'kolom_priv' => $this->kolomPrivSaatIni($user, $host),
            ];
        }

        return $pra;
    }

    private function daftarAkunUnik(): array
    {
        $akun = [];
        foreach ($this->rencana as [, , , $daftarAkun]) {
            foreach ($daftarAkun as $a) {
                $kunci = "{$a[0]}@{$a[1]}";
                $akun[$kunci] ??= $a;
            }
        }

        return array_values($akun);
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

    private function kolomPrivSaatIni(string $user, string $host): array
    {
        $hasil = [];
        $baris = DB::table('mysql.columns_priv')
            ->where('Db', self::DATABASE)
            ->where('User', $user)
            ->where('Host', $host)
            ->orderBy('Table_name')
            ->orderBy('Column_name')
            ->get(['Table_name', 'Column_name', 'Column_priv']);

        foreach ($baris as $b) {
            $hasil[$b->Table_name][$b->Column_name] =
                array_values(array_filter(explode(',', (string) $b->Column_priv)));
        }

        return $hasil;
    }

    private function catatHasil(array $delta, array $praSaatEksekusi): void
    {
        $registri = $this->bacaRegistri();

        $registri['m2'] = [
            'status' => $delta === [] ? 'tidak_ada_perubahan' : 'dijalankan',
            'delta_ditambahkan' => $delta,
            'dijalankan_pada' => date('c'),
            'pra_grants_saat_eksekusi' => $praSaatEksekusi,
        ];

        $this->tulisRegistri($registri);
    }

    /**
     * Rollback M2: GABUNGAN delta tercatat dan selisih kondisi saat ini
     * terhadap snapshot pra_m2 (menangkap sisa GRANT dari percobaan up()
     * yang gagal). Privilege yang sudah ada pada pra_m2 tidak pernah
     * dicabut; snapshot tidak valid -> rollback ditolak.
     */
    private function bacaDeltaUntukRollback(): array
    {
        $registri = $this->bacaRegistri();

        $praM2 = $registri['pra_m2']['akun'] ?? null;
        if (!is_array($praM2) || $praM2 === []) {
            throw new RuntimeException(
                'Rollback M2 dibatalkan: snapshot pra_m2 tidak tersedia atau tidak valid '
                .'di database/registry-privilege-akun.json. Privilege tidak dicabut '
                .'untuk menghindari menghapus grant yang sudah ada sebelum M2.'
            );
        }

        $deltaTercatat = $registri['m2']['delta_ditambahkan'] ?? null;
        $daftar = is_array($deltaTercatat) ? $deltaTercatat : [];

        foreach ($this->rencana as [$tabel, $kolom, $privs, $daftarAkun]) {
            foreach ($daftarAkun as [$user, $host]) {
                $kunci = "{$user}@{$host}";
                $pra = $praM2[$kunci] ?? ['tabel_priv' => [], 'kolom_priv' => []];

                if ($kolom === null) {
                    $praPriv = $pra['tabel_priv'][$tabel] ?? [];
                    $masihAda = array_values(array_filter(
                        $privs,
                        fn ($p) => $this->punyaPrivTabel($user, $host, $tabel, $p)
                            && !in_array($p, $praPriv, true)
                    ));

                    if ($masihAda !== []) {
                        $daftar[] = [
                            'tabel' => $tabel,
                            'kolom' => null,
                            'priv' => $masihAda,
                            'akun' => $kunci,
                        ];
                    }

                    continue;
                }

                $praKolom = $pra['kolom_priv'][$tabel] ?? [];
                $masihAda = array_values(array_filter(
                    $kolom,
                    fn ($k) => $this->punyaPrivKolom($user, $host, $tabel, $k, 'Select')
                        && !in_array('Select', $praKolom[$k] ?? [], true)
                ));

                if ($masihAda !== []) {
                    $daftar[] = [
                        'tabel' => $tabel,
                        'kolom' => $masihAda,
                        'priv' => ['Select'],
                        'akun' => $kunci,
                    ];
                }
            }
        }

        return $this->satukanDelta($daftar, $praM2);
    }

    /**
     * Satukan entri delta duplikat per pasangan (tabel, akun): level tabel
     * mengalahkan level kolom, privilege dan kolom digabung unik, dan yang
     * sudah ada pada pra_m2 disaring keluar (pertahanan ganda).
     */
    private function satukanDelta(array $daftar, array $praM2): array
    {
        $hasil = [];

        foreach ($daftar as $item) {
            $kunci = "{$item['tabel']}|{$item['akun']}";

            if (!isset($hasil[$kunci])) {
                $hasil[$kunci] = $item;

                continue;
            }

            if ($hasil[$kunci]['kolom'] === null || $hasil[$kunci]['kolom'] === []) {
                continue; // level tabel sudah menang.
            }

            if ($item['kolom'] === null || $item['kolom'] === []) {
                $hasil[$kunci]['kolom'] = null;
                $hasil[$kunci]['priv'] = array_values(array_unique(
                    array_merge($hasil[$kunci]['priv'], $item['priv'])
                ));

                continue;
            }

            $hasil[$kunci]['kolom'] = array_values(array_unique(
                array_merge($hasil[$kunci]['kolom'], $item['kolom'])
            ));
        }

        foreach ($hasil as $kunci => $item) {
            $pra = $praM2[$item['akun']] ?? ['tabel_priv' => [], 'kolom_priv' => []];

            if ($item['kolom'] === null) {
                $praPriv = $pra['tabel_priv'][$item['tabel']] ?? [];
                $item['priv'] = array_values(array_diff($item['priv'], $praPriv));

                if ($item['priv'] === []) {
                    unset($hasil[$kunci]);

                    continue;
                }

                $hasil[$kunci] = $item;

                continue;
            }

            $praKolom = $pra['kolom_priv'][$item['tabel']] ?? [];
            $masihAda = array_values(array_filter(
                $item['kolom'],
                fn ($k) => !in_array('Select', $praKolom[$k] ?? [], true)
            ));

            if ($masihAda === []) {
                unset($hasil[$kunci]);

                continue;
            }

            $item['kolom'] = $masihAda;
            $hasil[$kunci] = $item;
        }

        return array_values($hasil);
    }

    private function tandaiRollback(): void
    {
        $registri = $this->bacaRegistri();
        $registri['m2']['status'] = 'di_rollback';
        $registri['m2']['delta_ditambahkan'] = null;
        $registri['m2']['rollback_pada'] = date('c');

        $this->tulisRegistri($registri);
    }

    private function bacaRegistri(): array
    {
        $path = database_path('registry-privilege-akun.json');

        if (!is_file($path)) {
            throw new RuntimeException(
                'Registri database/registry-privilege-akun.json tidak ditemukan; '
                .'rollback M2 tidak boleh berjalan tanpa catatan.'
            );
        }

        $isi = json_decode((string) file_get_contents($path), true);

        return is_array($isi) ? $isi : [];
    }

    private function tulisRegistri(array $registri): void
    {
        file_put_contents(
            database_path('registry-privilege-akun.json'),
            json_encode($registri, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n"
        );
    }
};
