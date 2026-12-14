<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * BUG-C3 - Privilege minimum untuk tabel target_responden dan
 * pertanyaan_target_responden.
 *
 * Hanya memberikan hak akses minimum sesuai kebutuhan query aplikasi:
 * - u_humas@localhost:
 *   - SELECT pada target_responden (PertanyaanController: create, edit, validasi)
 *   - SELECT, INSERT, DELETE pada pertanyaan_target_responden (sync pivot)
 * - u_siswa@localhost, u_guru_tendik@localhost, u_masyarakat@localhost:
 *   - SELECT pada target_responden dan pertanyaan_target_responden
 *     (DataSurvei::pertanyaan() untuk filter target responden)
 *
 * Tidak memberikan GRANT kepada u_sarpras, u_kesiswaan, u_kurikulum, maupun
 * u_ekskul karena tidak ada query divisi/ekskul yang membutuhkan kedua tabel.
 *
 * ATURAN SNAPSHOT, DELTA, DAN ROLLBACK (mengikuti pola M1/M2/R1):
 * - Memeriksa keamanan koneksi (DB msbd_project + akses mysql.*), keberadaan
 *   seluruh 4 akun di mysql.user, dan keberadaan kedua tabel di
 *   information_schema.TABLES SEBELUM GRANT pertama.
 * - Snapshot pra_target_responden ditulis sekali sebelum GRANT pertama dan
 *   tidak pernah ditimpa.
 * - Delta yang benar-benar ditambahkan dicatat pada kunci target_responden di
 *   database/registry-privilege-akun.json (tidak menyentuh kunci lama).
 * - down() hanya mencabut delta yang tercatat ditambahkan oleh migration ini
 *   dan bukan privilege pra-eksisting.
 */
return new class extends Migration
{
    private const DATABASE = 'msbd_project';

    private const KEY_PRA = 'pra_target_responden';

    private const KEY_STATE = 'target_responden';

    /**
     * Rencana privilege: [tabel, daftar privilege SET-name, daftar akun].
     */
    private const RENCANA = [
        ['target_responden', ['Select'], [
            ['u_humas', 'localhost'],
            ['u_siswa', 'localhost'],
            ['u_guru_tendik', 'localhost'],
            ['u_masyarakat', 'localhost'],
        ]],
        ['pertanyaan_target_responden', ['Select', 'Insert', 'Delete'], [
            ['u_humas', 'localhost'],
        ]],
        ['pertanyaan_target_responden', ['Select'], [
            ['u_siswa', 'localhost'],
            ['u_guru_tendik', 'localhost'],
            ['u_masyarakat', 'localhost'],
        ]],
    ];

    public function up(): void
    {
        $this->pastikanKoneksiAman();
        $this->pastikanAkunAda();
        $this->pastikanTabelAda();

        $registri = $this->bacaRegistri();

        if (! array_key_exists(self::KEY_PRA, $registri)) {
            $registri[self::KEY_PRA] = [
                'dicatat_pada' => date('c'),
                'tabel' => ['target_responden', 'pertanyaan_target_responden'],
                'akun' => $this->snapshotSaatIni(),
            ];
            $this->tulisRegistri($registri);
        }

        $pra = $registri[self::KEY_PRA]['akun'] ?? null;
        if (! is_array($pra) || $pra === []) {
            throw new RuntimeException(
                'Snapshot '.self::KEY_PRA.' tidak valid di database/registry-privilege-akun.json.'
            );
        }

        $delta = [];

        foreach (self::RENCANA as [$tabel, $privs, $daftarAkun]) {
            foreach ($daftarAkun as [$user, $host]) {
                $kurang = $this->privTabelYangKurang($user, $host, $tabel, $privs);

                if ($kurang === []) {
                    continue;
                }

                // GRANT/REVOKE tidak didukung prepared statement MySQL 8.4;
                // seluruh nilai berasal dari konstanta RENCANA, bukan input user.
                DB::unprepared(sprintf(
                    'GRANT %s ON `%s`.`%s` TO \'%s\'@\'%s\'',
                    implode(', ', array_map('strtoupper', $kurang)),
                    self::DATABASE,
                    $tabel,
                    $user,
                    $host
                ));

                foreach ($kurang as $p) {
                    if (! $this->punyaPrivTabel($user, $host, $tabel, $p)) {
                        throw new RuntimeException(
                            "Verifikasi GRANT {$p} pada '{$tabel}' untuk '{$user}@{$host}' gagal di mysql.tables_priv."
                        );
                    }
                }

                $delta[] = [
                    'tabel' => $tabel,
                    'priv' => $kurang,
                    'akun' => "{$user}@{$host}",
                ];
            }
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
        $pra = $registri[self::KEY_PRA]['akun'] ?? null;
        $state = $registri[self::KEY_STATE] ?? null;

        if (! is_array($pra) || $pra === [] || ! is_array($state)) {
            throw new RuntimeException(
                'Rollback dibatalkan: snapshot '.self::KEY_PRA.' atau state '.self::KEY_STATE.' tidak valid di registry.'
            );
        }

        $delta = $state['delta_ditambahkan'] ?? [];
        if (! is_array($delta)) {
            throw new RuntimeException('Rollback dibatalkan: delta_ditambahkan tidak valid.');
        }

        foreach ($delta as $item) {
            [$user, $host] = explode('@', $item['akun'], 2);
            $tabel = $item['tabel'];
            $praPriv = $pra[$item['akun']]['tabel_priv'][$tabel] ?? [];

            $cabut = array_values(array_filter(
                $item['priv'],
                fn ($p) => ! in_array($p, $praPriv, true)
                    && $this->punyaPrivTabel($user, $host, $tabel, $p)
            ));

            if ($cabut === []) {
                continue;
            }

            DB::unprepared(sprintf(
                'REVOKE %s ON `%s`.`%s` FROM \'%s\'@\'%s\'',
                implode(', ', array_map('strtoupper', $cabut)),
                self::DATABASE,
                $tabel,
                $user,
                $host
            ));
        }

        $registri[self::KEY_STATE]['status'] = 'di_rollback';
        $registri[self::KEY_STATE]['delta_ditambahkan'] = [];
        $registri[self::KEY_STATE]['rollback_pada'] = date('c');
        $this->tulisRegistri($registri);
    }

    private function pastikanKoneksiAman(): void
    {
        if (DB::connection()->getDatabaseName() !== self::DATABASE) {
            throw new RuntimeException(
                'Migration GRANT target_responden hanya boleh dijalankan pada database '.self::DATABASE.'.'
            );
        }

        try {
            DB::table('mysql.db')->limit(1)->get();
        } catch (Throwable $e) {
            throw new RuntimeException(
                'Koneksi aktif tidak memiliki akses ke tabel grant mysql.*. '
                .'Jalankan melalui koneksi pengelola privilege (mysql_auth).'
            );
        }
    }

    private function pastikanAkunAda(): void
    {
        foreach ($this->daftarAkunUnik() as [$user, $host]) {
            $ada = (bool) DB::table('mysql.user')
                ->where('User', $user)
                ->where('Host', $host)
                ->exists();

            if (! $ada) {
                throw new RuntimeException(
                    "Akun MySQL '{$user}'@'{$host}' tidak ditemukan; migration dibatalkan sebelum GRANT pertama."
                );
            }
        }
    }

    private function pastikanTabelAda(): void
    {
        foreach (['target_responden', 'pertanyaan_target_responden'] as $tabel) {
            $ada = (bool) DB::table('information_schema.TABLES')
                ->where('TABLE_SCHEMA', self::DATABASE)
                ->where('TABLE_NAME', $tabel)
                ->exists();

            if (! $ada) {
                throw new RuntimeException(
                    "Tabel '".self::DATABASE.".{$tabel}' tidak ditemukan; migration dibatalkan."
                );
            }
        }
    }

    private function daftarAkunUnik(): array
    {
        $akun = [];
        foreach (self::RENCANA as [, , $daftarAkun]) {
            foreach ($daftarAkun as $a) {
                $akun["{$a[0]}@{$a[1]}"] ??= $a;
            }
        }

        return array_values($akun);
    }

    private function privTabelYangKurang(string $user, string $host, string $tabel, array $privs): array
    {
        return array_values(array_filter(
            $privs,
            fn ($p) => ! $this->punyaPrivTabel($user, $host, $tabel, $p)
        ));
    }

    private function punyaPrivTabel(string $user, string $host, string $tabel, string $priv): bool
    {
        return (bool) DB::table('mysql.tables_priv')
            ->where('Db', self::DATABASE)
            ->where('User', $user)
            ->where('Host', $host)
            ->where('Table_name', $tabel)
            ->whereRaw('FIND_IN_SET(?, Table_priv)', [$priv])
            ->exists();
    }

    private function snapshotSaatIni(): array
    {
        $pra = [];
        foreach ($this->daftarAkunUnik() as [$user, $host]) {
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

    private function bacaRegistri(): array
    {
        $path = database_path('registry-privilege-akun.json');

        if (! is_file($path)) {
            throw new RuntimeException(
                'Registri database/registry-privilege-akun.json tidak ditemukan.'
            );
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
