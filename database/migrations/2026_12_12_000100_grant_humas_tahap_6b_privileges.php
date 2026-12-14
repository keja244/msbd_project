<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * BUG-DB1 Tahap 6B-1 - Melengkapi tiga privilege minimum yang kurang untuk
 * u_humas@localhost sesuai hasil audit READ-ONLY:
 *
 * 1. INSERT, UPDATE, DELETE pada msbd_project.pertanyaan_opsi
 *    (PertanyaanController: pengelolaan opsi Pilihan / BUG-C2).
 * 2. DELETE pada msbd_project.aspek_kategori
 *    (PeriodeController::perbaruiRelasi(): melepas aspek tak terpakai).
 * 3. SELECT (opsi_id) pada msbd_project.jawaban
 *    (PertanyaanController::opsiTerpakaiIds() & pertanyaanPunyaJawabanOpsi();
 *     kolom non-PII, tetap tanpa akses ke isian atau kolom PII).
 *
 * Tidak menyentuh u_superadmin, akun lain, maupun kunci registry lama.
 * Snapshot pra_humas_6b dan delta humas_6b dicatat di
 * database/registry-privilege-akun.json.
 *
 * MIGRATION INI BELUM DIJALANKAN pada saat dibuat; dijalankan hanya setelah
 * persetujuan pengguna.
 */
return new class extends Migration
{
    private const DATABASE = 'msbd_project';

    private const USER = 'u_humas';

    private const HOST = 'localhost';

    private const KEY_PRA = 'pra_humas_6b';

    private const KEY_STATE = 'humas_6b';

    /**
     * Rencana privilege: [tabel, kolom (null = level tabel), daftar SET-name].
     */
    private const RENCANA = [
        ['pertanyaan_opsi', null, ['Insert', 'Update', 'Delete']],
        ['aspek_kategori', null, ['Delete']],
        ['jawaban', ['opsi_id'], ['Select']],
    ];

    public function up(): void
    {
        $this->pastikanKoneksiAman();
        $this->pastikanAkunDanObjekAda();

        $registri = $this->bacaRegistri();

        if (! array_key_exists(self::KEY_PRA, $registri)) {
            $registri[self::KEY_PRA] = [
                'dicatat_pada' => date('c'),
                'akun' => [
                    $this->kunciAkun() => $this->snapshotSaatIni(),
                ],
            ];
            $this->tulisRegistri($registri);
        }

        $pra = $registri[self::KEY_PRA]['akun'][$this->kunciAkun()] ?? null;
        if (! is_array($pra)) {
            throw new RuntimeException(
                'Snapshot '.self::KEY_PRA.' tidak valid di database/registry-privilege-akun.json.'
            );
        }

        $delta = [];

        foreach (self::RENCANA as [$tabel, $kolom, $privs]) {
            if ($kolom === null) {
                $kurang = array_values(array_filter(
                    $privs,
                    fn ($p) => ! $this->punyaPrivTabel($tabel, $p)
                ));

                if ($kurang === []) {
                    continue;
                }

                // GRANT/REVOKE tidak didukung prepared statement MySQL 8.4;
                // seluruh nilai berasal dari konstanta kelas.
                DB::unprepared(sprintf(
                    'GRANT %s ON `%s`.`%s` TO \'%s\'@\'%s\'',
                    implode(', ', array_map('strtoupper', $kurang)),
                    self::DATABASE,
                    $tabel,
                    self::USER,
                    self::HOST
                ));

                foreach ($kurang as $p) {
                    if (! $this->punyaPrivTabel($tabel, $p)) {
                        throw new RuntimeException(
                            "Verifikasi GRANT {$p} pada '{$tabel}' untuk '".$this->kunciAkun()."' gagal."
                        );
                    }
                }

                $delta[] = [
                    'tabel' => $tabel,
                    'kolom' => null,
                    'priv' => $kurang,
                    'akun' => $this->kunciAkun(),
                ];

                continue;
            }

            $kurangKolom = array_values(array_filter(
                $kolom,
                fn ($k) => ! $this->punyaPrivKolom($tabel, $k, 'Select')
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
                self::USER,
                self::HOST
            ));

            foreach ($kurangKolom as $k) {
                if (! $this->punyaPrivKolom($tabel, $k, 'Select')) {
                    throw new RuntimeException(
                        "Verifikasi GRANT SELECT ({$k}) pada '{$tabel}' untuk '".$this->kunciAkun()."' gagal."
                    );
                }
            }

            $delta[] = [
                'tabel' => $tabel,
                'kolom' => $kurangKolom,
                'priv' => ['Select'],
                'akun' => $this->kunciAkun(),
            ];
        }

        $registri = $this->bacaRegistri();
        $registri[self::KEY_STATE] = [
            'status' => $delta === [] ? 'tidak_ada_perubahan' : 'dijalankan',
            'delta_ditambahkan' => $delta,
            'dijalankan_pada' => date('c'),
        ];
        $this->tulisRegistri($registri);
    }

    public function down(): void
    {
        $this->pastikanKoneksiAman();

        $registri = $this->bacaRegistri();
        $pra = $registri[self::KEY_PRA]['akun'][$this->kunciAkun()] ?? null;
        $state = $registri[self::KEY_STATE] ?? null;

        if (! is_array($pra) || ! is_array($state)) {
            throw new RuntimeException(
                'Rollback dibatalkan: snapshot '.self::KEY_PRA.' atau state '.self::KEY_STATE.' tidak valid.'
            );
        }

        $delta = $state['delta_ditambahkan'] ?? [];
        if (! is_array($delta)) {
            throw new RuntimeException('Rollback dibatalkan: delta_ditambahkan tidak valid.');
        }

        foreach ($delta as $item) {
            $tabel = $item['tabel'];

            if (($item['kolom'] ?? null) === null || $item['kolom'] === []) {
                $praPriv = $pra['tabel_priv'][$tabel] ?? [];
                $cabut = array_values(array_filter(
                    $item['priv'],
                    fn ($p) => ! in_array($p, $praPriv, true) && $this->punyaPrivTabel($tabel, $p)
                ));

                if ($cabut === []) {
                    continue;
                }

                DB::unprepared(sprintf(
                    'REVOKE %s ON `%s`.`%s` FROM \'%s\'@\'%s\'',
                    implode(', ', array_map('strtoupper', $cabut)),
                    self::DATABASE,
                    $tabel,
                    self::USER,
                    self::HOST
                ));

                continue;
            }

            $praKolom = $pra['kolom_priv'][$tabel] ?? [];
            $cabutKolom = array_values(array_filter(
                $item['kolom'],
                fn ($k) => ! in_array('Select', $praKolom[$k] ?? [], true)
                    && $this->punyaPrivKolom($tabel, $k, 'Select')
            ));

            if ($cabutKolom === []) {
                continue;
            }

            $daftarKolom = implode(', ', array_map(fn ($k) => "`{$k}`", $cabutKolom));
            DB::unprepared(sprintf(
                'REVOKE SELECT (%s) ON `%s`.`%s` FROM \'%s\'@\'%s\'',
                $daftarKolom,
                self::DATABASE,
                $tabel,
                self::USER,
                self::HOST
            ));
        }

        $registri[self::KEY_STATE]['status'] = 'di_rollback';
        $registri[self::KEY_STATE]['delta_ditambahkan'] = [];
        $registri[self::KEY_STATE]['rollback_pada'] = date('c');
        $this->tulisRegistri($registri);
    }

    private function kunciAkun(): string
    {
        return self::USER.'@'.self::HOST;
    }

    private function pastikanKoneksiAman(): void
    {
        if (DB::connection()->getDatabaseName() !== self::DATABASE) {
            throw new RuntimeException(
                'Migration GRANT Humas 6B hanya boleh dijalankan pada database '.self::DATABASE.'.'
            );
        }

        try {
            DB::table('mysql.db')->limit(1)->get();
        } catch (Throwable $e) {
            throw new RuntimeException(
                'Koneksi aktif tidak memiliki akses ke tabel grant mysql.*. '
                .'Jalankan melalui koneksi pengelola privilege.'
            );
        }
    }

    private function pastikanAkunDanObjekAda(): void
    {
        $akunAda = (bool) DB::table('mysql.user')
            ->where('User', self::USER)
            ->where('Host', self::HOST)
            ->exists();

        if (! $akunAda) {
            throw new RuntimeException("Akun MySQL '".$this->kunciAkun()."' tidak ditemukan.");
        }

        foreach (['pertanyaan_opsi', 'aspek_kategori', 'jawaban'] as $tabel) {
            $ada = (bool) DB::table('information_schema.TABLES')
                ->where('TABLE_SCHEMA', self::DATABASE)
                ->where('TABLE_NAME', $tabel)
                ->exists();

            if (! $ada) {
                throw new RuntimeException("Tabel '".self::DATABASE.".{$tabel}' tidak ditemukan.");
            }
        }

        $kolomAda = (bool) DB::table('information_schema.COLUMNS')
            ->where('TABLE_SCHEMA', self::DATABASE)
            ->where('TABLE_NAME', 'jawaban')
            ->where('COLUMN_NAME', 'opsi_id')
            ->exists();

        if (! $kolomAda) {
            throw new RuntimeException("Kolom 'jawaban.opsi_id' tidak ditemukan.");
        }
    }

    private function punyaPrivTabel(string $tabel, string $priv): bool
    {
        return (bool) DB::table('mysql.tables_priv')
            ->where('Db', self::DATABASE)
            ->where('User', self::USER)
            ->where('Host', self::HOST)
            ->where('Table_name', $tabel)
            ->whereRaw('FIND_IN_SET(?, Table_priv)', [$priv])
            ->exists();
    }

    private function punyaPrivKolom(string $tabel, string $kolom, string $priv): bool
    {
        return (bool) DB::table('mysql.columns_priv')
            ->where('Db', self::DATABASE)
            ->where('User', self::USER)
            ->where('Host', self::HOST)
            ->where('Table_name', $tabel)
            ->where('Column_name', $kolom)
            ->whereRaw('FIND_IN_SET(?, Column_priv)', [$priv])
            ->exists();
    }

    private function snapshotSaatIni(): array
    {
        $tabelPriv = [];
        foreach (DB::table('mysql.tables_priv')
            ->where('Db', self::DATABASE)
            ->where('User', self::USER)
            ->where('Host', self::HOST)
            ->orderBy('Table_name')
            ->get(['Table_name', 'Table_priv']) as $b) {
            $tabelPriv[$b->Table_name] = array_values(array_filter(explode(',', (string) $b->Table_priv)));
        }

        $kolomPriv = [];
        foreach (DB::table('mysql.columns_priv')
            ->where('Db', self::DATABASE)
            ->where('User', self::USER)
            ->where('Host', self::HOST)
            ->orderBy('Table_name')
            ->orderBy('Column_name')
            ->get(['Table_name', 'Column_name', 'Column_priv']) as $b) {
            $kolomPriv[$b->Table_name][$b->Column_name] =
                array_values(array_filter(explode(',', (string) $b->Column_priv)));
        }

        return [
            'tabel_priv' => $tabelPriv,
            'kolom_priv' => $kolomPriv,
        ];
    }

    private function bacaRegistri(): array
    {
        $path = database_path('registry-privilege-akun.json');

        if (! is_file($path)) {
            throw new RuntimeException('Registri database/registry-privilege-akun.json tidak ditemukan.');
        }

        $isi = json_decode((string) file_get_contents($path), true);

        return is_array($isi) ? $isi : [];
    }

    private function tulisRegistri(array $registri): void
    {
        file_put_contents(
            database_path('registry-privilege-akun.json'),
            json_encode($registri, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n"
        );
    }
};
