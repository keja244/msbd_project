<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * M3a - Privilege metadata divisi (Sarpras, Kesiswaan, Kurikulum).
 *
 * Memberikan SELECT pada tiga tabel metadata non-PII agar seluruh rute
 * divisi (dashboard/hasil dan pengelolaan pertanyaan) dapat berjalan pada
 * koneksi per-role:
 *
 * - aspek_kategori : PertanyaanController::validasiAspekSurvei() (baris 50-59)
 *                     dan create() (whereExists, baris 86-93).
 * - roles, role_aspek : PertanyaanController::aspekIdsPengelola() (baris 33-41)
 *                     dan HasilController:1166-1170 (daftar divisi).
 *
 * Lingkup ketat: HANYA SELECT pada ketiga tabel tersebut, hanya untuk
 * u_sarpras@localhost, u_kesiswaan@localhost, u_kurikulum@localhost.
 * Tidak menyentuh pertanyaan, jawaban, partisipasi, pertanyaan_opsi, view,
 * routine, atau kunci registri milik M1/M2/pencabutan EXECUTE.
 *
 * ATURAN DELTA DAN ROLLBACK (pola M1/M2):
 * - up() memeriksa privilege awal per akun dan hanya menjalankan GRANT untuk
 *   privilege yang BELUM ada; grant pra-eksisting tidak disentuh.
 * - Delta yang benar-benar ditambahkan dicatat ke
 *   database/registry-privilege-akun.json (m3.delta_ditambahkan).
 * - down() mencabut GABUNGAN delta tercatat dan selisih kondisi saat ini
 *   terhadap snapshot pra_m3; privilege yang sudah ada pada pra_m3 tidak
 *   pernah dicabut; snapshot tidak valid -> down() menolak berjalan.
 * - Kegagalan sebagian aman: GRANT idempoten, eksekusi ulang hanya melengkapi
 *   yang kurang, dan sisa dari percobaan gagal tetap tertangkap fallback.
 *
 * GRANT/REVOKE bukan prepared statement MySQL 8.4 — memakai DB::unprepared();
 * nilai yang diinterpolasi berasal murni dari konstanta migration.
 *
 * MIGRATION INI BELUM DIJALANKAN pada saat dibuat.
 */
return new class extends Migration
{
    private const DATABASE = 'msbd_project';

    /**
     * Rencana privilege M3a: [tabel, daftar akun]; privilege tunggal SELECT.
     */
    private const TABEL_RENCANA = ['aspek_kategori', 'roles', 'role_aspek'];

    private const AKUN = [
        ['u_sarpras', 'localhost'],
        ['u_kesiswaan', 'localhost'],
        ['u_kurikulum', 'localhost'],
    ];

    public function up(): void
    {
        $this->pastikanKoneksiAman();
        $this->pastikanAkunAda();

        $pra = $this->snapshotSaatIni();
        $delta = [];

        foreach (self::TABEL_RENCANA as $tabel) {
            foreach (self::AKUN as [$user, $host]) {
                if ($this->punyaSelectTabel($user, $host, $tabel)) {
                    continue; // sudah ada sebelum M3a: jangan disentuh.
                }

                DB::unprepared(sprintf(
                    'GRANT SELECT ON `%s`.`%s` TO \'%s\'@\'%s\'',
                    self::DATABASE,
                    $tabel,
                    $user,
                    $host
                ));

                $delta[] = [
                    'tabel' => $tabel,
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

            // Cabut hanya bila grant masih ada; yang sudah dicabut manual
            // tidak boleh menggagalkan rollback.
            if (!$this->punyaSelectTabel($user, $host, $item['tabel'])) {
                continue;
            }

            DB::unprepared(sprintf(
                'REVOKE SELECT ON `%s`.`%s` FROM \'%s\'@\'%s\'',
                self::DATABASE,
                $item['tabel'],
                $user,
                $host
            ));
        }

        $this->tandaiRollback();
    }

    /**
     * Migration menyentuh tabel grant mysql.*, sehingga hanya boleh berjalan
     * pada database utama dengan koneksi ber-privilege (mysql_auth / root).
     */
    private function pastikanKoneksiAman(): void
    {
        if (DB::connection()->getDatabaseName() !== self::DATABASE) {
            throw new RuntimeException(
                'M3a hanya boleh dijalankan pada database '.self::DATABASE.', bukan pada database pengujian.'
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

    /** Ketiga akun harus tersedia tepat pada host localhost. */
    private function pastikanAkunAda(): void
    {
        foreach (self::AKUN as [$user, $host]) {
            $ada = (bool) DB::table('mysql.user')
                ->where('User', $user)
                ->where('Host', $host)
                ->exists();

            if (!$ada) {
                throw new RuntimeException(
                    "Akun MySQL '{$user}'@'{$host}' tidak ditemukan; M3a tidak dijalankan."
                );
            }
        }
    }

    private function punyaSelectTabel(string $user, string $host, string $tabel): bool
    {
        return (bool) DB::table('mysql.tables_priv')
            ->where('Db', self::DATABASE)
            ->where('User', $user)
            ->where('Host', $host)
            ->where('Table_name', $tabel)
            ->whereRaw("FIND_IN_SET('Select', Table_priv)")
            ->exists();
    }

    /**
     * Snapshot kondisi grant ketiga akun saat up() dieksekusi, disimpan di
     * registri sebagai bukti kondisi pra-M3a pada saat menjalankan.
     */
    private function snapshotSaatIni(): array
    {
        $pra = [];
        foreach (self::AKUN as [$user, $host]) {
            $pra["{$user}@{$host}"] = [
                'tabel_priv' => $this->tabelPrivSaatIni($user, $host),
            ];
        }

        return $pra;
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

    private function catatHasil(array $delta, array $praSaatEksekusi): void
    {
        $registri = $this->bacaRegistri();

        $registri['m3'] = [
            'status' => $delta === [] ? 'tidak_ada_perubahan' : 'dijalankan',
            'delta_ditambahkan' => $delta,
            'dijalankan_pada' => date('c'),
            'pra_grants_saat_eksekusi' => $praSaatEksekusi,
        ];

        $this->tulisRegistri($registri);
    }

    /**
     * Rollback M3a: GABUNGAN delta tercatat dan selisih kondisi saat ini
     * terhadap snapshot pra_m3 (menangkap sisa GRANT dari percobaan up()
     * yang gagal). Privilege yang sudah ada pada pra_m3 tidak pernah
     * dicabut; snapshot tidak valid -> rollback ditolak.
     */
    private function bacaDeltaUntukRollback(): array
    {
        $registri = $this->bacaRegistri();

        $praM3 = $registri['pra_m3']['akun'] ?? null;
        if (!is_array($praM3) || $praM3 === []) {
            throw new RuntimeException(
                'Rollback M3a dibatalkan: snapshot pra_m3 tidak tersedia atau tidak valid '
                .'di database/registry-privilege-akun.json. Privilege tidak dicabut '
                .'untuk menghindari menghapus grant yang sudah ada sebelum M3a.'
            );
        }

        $deltaTercatat = $registri['m3']['delta_ditambahkan'] ?? null;
        $daftar = is_array($deltaTercatat) ? $deltaTercatat : [];

        foreach (self::TABEL_RENCANA as $tabel) {
            foreach (self::AKUN as [$user, $host]) {
                $kunci = "{$user}@{$host}";
                $praPriv = $praM3[$kunci]['tabel_priv'][$tabel] ?? [];

                if ($this->punyaSelectTabel($user, $host, $tabel)
                    && !in_array('Select', $praPriv, true)
                ) {
                    $daftar[] = [
                        'tabel' => $tabel,
                        'priv' => ['Select'],
                        'akun' => $kunci,
                    ];
                }
            }
        }

        // Dedup: entri yang sama dari delta tercatat dan fallback.
        $hasil = [];
        foreach ($daftar as $item) {
            $hasil["{$item['tabel']}|{$item['akun']}"] = $item;
        }

        // Pertahanan ganda: buang entri yang sudah ada pada pra_m3.
        foreach ($hasil as $kunci => $item) {
            $praPriv = $praM3[$item['akun']]['tabel_priv'][$item['tabel']] ?? [];
            if (in_array('Select', $praPriv, true)) {
                unset($hasil[$kunci]);
            }
        }

        return array_values($hasil);
    }

    private function tandaiRollback(): void
    {
        $registri = $this->bacaRegistri();
        $registri['m3']['status'] = 'di_rollback';
        $registri['m3']['delta_ditambahkan'] = null;
        $registri['m3']['rollback_pada'] = date('c');

        $this->tulisRegistri($registri);
    }

    private function bacaRegistri(): array
    {
        $path = database_path('registry-privilege-akun.json');

        if (!is_file($path)) {
            throw new RuntimeException(
                'Registri database/registry-privilege-akun.json tidak ditemukan; '
                .'rollback M3a tidak boleh berjalan tanpa catatan.'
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
