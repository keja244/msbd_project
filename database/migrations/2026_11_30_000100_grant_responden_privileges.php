<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * M1 - Privilege responden survei.
 *
 * Menambahkan privilege SELECT minimum untuk akun MySQL responden agar alur
 * pengisian survei (DataSurvei + IsiController) dapat berjalan pada koneksi
 * per-role tanpa membuka data pribadi responden lain:
 *
 * - u_siswa, u_guru_tendik, u_masyarakat: SELECT aspek_kategori
 *   (DataSurvei::pertanyaan() join aspek_kategori).
 * - u_siswa: SELECT kolom (siswa_id, user_id) di siswa
 *   (IsiController: identitas responden sendiri saja).
 * - u_guru_tendik: SELECT kolom (tendik_id, user_id) di guru_tendik.
 * - ketiganya: SELECT kolom (survei_id, siswa_id, guru_tendik_id,
 *   identitas_hash) di partisipasi (cek sudah-mengisi; tanpa nama, no_hp,
 *   ip_address).
 *
 * ATURAN DELTA DAN ROLLBACK:
 * - up() memeriksa privilege awal per akun sebelum memberi apa pun dan hanya
 *   menjalankan GRANT untuk privilege yang BELUM ada (grant pra-eksisting
 *   tidak disentuh dan tidak dihitung sebagai bagian M1).
 * - Delta yang benar-benar ditambahkan dicatat ke
 *   database/registry-privilege-akun.json (m1.delta_ditambahkan).
 * - down() mencabut GABUNGAN privilege yang tercatat pada delta DAN privilege
 *   rencana M1 yang ada saat ini tetapi tidak ada pada snapshot pra_m1 —
 *   sehingga sisa grant dari percobaan up() yang gagal sebelum delta tercatat
 *   ikut tercabut. Privilege yang sudah ada pada snapshot pra_m1 tidak pernah
 *   dicabut. Privilege kolom diperiksa dan dicabut per kolom: satu kolom yang
 *   sudah dicabut manual tidak menghalangi pencabutan kolom lain. Jika
 *   registri atau snapshot pra_m1 tidak tersedia atau tidak
 *   valid, down() menolak berjalan — rollback tidak boleh menebak.
 *
 * MIGRATION INI BELUM DIJALANKAN pada saat dibuat; dijalankan hanya setelah
 * persetujuan pengguna.
 */
return new class extends Migration
{
    private const DATABASE = 'msbd_project';

    /**
     * Rencana privilege M1: [tabel, kolom (null = level tabel), daftar akun].
     */
    private array $rencana = [
        ['aspek_kategori', null, [
            ['u_siswa', 'localhost'],
            ['u_guru_tendik', 'localhost'],
            ['u_masyarakat', 'localhost'],
        ]],
        ['siswa', ['siswa_id', 'user_id'], [
            ['u_siswa', 'localhost'],
        ]],
        ['guru_tendik', ['tendik_id', 'user_id'], [
            ['u_guru_tendik', 'localhost'],
        ]],
        ['partisipasi', ['survei_id', 'siswa_id', 'guru_tendik_id', 'identitas_hash'], [
            ['u_siswa', 'localhost'],
            ['u_guru_tendik', 'localhost'],
            ['u_masyarakat', 'localhost'],
        ]],
    ];

    public function up(): void
    {
        $this->pastikanKoneksiAman();

        $pra = $this->snapshotSaatIni();
        $delta = [];

        foreach ($this->rencana as [$tabel, $kolom, $daftarAkun]) {
            foreach ($daftarAkun as [$user, $host]) {
                $kurang = $this->kolomYangKurang($user, $host, $tabel, $kolom);

                if ($kurang === []) {
                    // Grant sudah ada sebelum M1: jangan disentuh, jangan dicatat.
                    continue;
                }

                if ($kolom === null) {
                    // GRANT/REVOKE tidak didukung sebagai prepared statement
                    // MySQL 8.4 — wajib DB::unprepared(). Nilai yang
                    // diinterpolasi berasal murni dari $rencana (konstanta
                    // migration), bukan input pengguna.
                    DB::unprepared(
                        "GRANT SELECT ON `".self::DATABASE."`.`{$tabel}` TO '{$user}'@'{$host}'"
                    );
                } else {
                    $daftarKolom = implode(', ', array_map(fn ($k) => "`{$k}`", $kurang));
                    DB::unprepared(
                        "GRANT SELECT ({$daftarKolom}) ON `".self::DATABASE."`.`{$tabel}` TO '{$user}'@'{$host}'"
                    );
                }

                $delta[] = [
                    'tabel' => $tabel,
                    'kolom' => $kurang,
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
                // Level tabel: cabut hanya jika grant masih ada; grant yang
                // sudah dicabut manual tidak boleh menggagalkan rollback.
                if (!$this->punyaSelectTabel($user, $host, $item['tabel'])) {
                    continue;
                }

                DB::unprepared(
                    "REVOKE SELECT ON `".self::DATABASE."`.`{$item['tabel']}` FROM '{$user}'@'{$host}'"
                );

                continue;
            }

            // Level kolom: periksa keberadaan setiap kolom secara individual
            // dan cabut hanya kolom yang privilege-nya masih ada — satu kolom
            // yang sudah dicabut manual tidak boleh menyelamatkan kolom lain.
            $masihAda = array_values(array_filter(
                $item['kolom'],
                fn ($k) => $this->punyaSelectKolom($user, $host, $item['tabel'], $k)
            ));

            if ($masihAda === []) {
                continue;
            }

            $daftarKolom = implode(', ', array_map(fn ($k) => "`{$k}`", $masihAda));
            DB::unprepared(
                "REVOKE SELECT ({$daftarKolom}) ON `".self::DATABASE."`.`{$item['tabel']}` FROM '{$user}'@'{$host}'"
            );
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
                'M1 hanya boleh dijalankan pada database '.self::DATABASE.', bukan pada database pengujian.'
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

    /**
     * Kembalikan daftar kolom (atau ['*'] untuk privilege level tabel) yang
     * belum dimiliki akun. Daftar kosong berarti grant sudah ada sebelum M1.
     */
    private function kolomYangKurang(string $user, string $host, string $tabel, ?array $kolom): array
    {
        if ($kolom === null) {
            return $this->punyaSelectTabel($user, $host, $tabel) ? [] : ['*'];
        }

        return array_values(array_filter(
            $kolom,
            fn ($k) => !$this->punyaSelectKolom($user, $host, $tabel, $k)
        ));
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

    private function punyaSelectKolom(string $user, string $host, string $tabel, string $kolom): bool
    {
        return (bool) DB::table('mysql.columns_priv')
            ->where('Db', self::DATABASE)
            ->where('User', $user)
            ->where('Host', $host)
            ->where('Table_name', $tabel)
            ->where('Column_name', $kolom)
            ->whereRaw("FIND_IN_SET('Select', Column_priv)")
            ->exists();
    }

    /**
     * Snapshot kondisi grant saat up() dieksekusi, disimpan di registri
     * sebagai bukti kondisi pra-M1 pada saat menjalankan.
     */
    private function snapshotSaatIni(): array
    {
        $pra = [];
        foreach ($this->daftarAkunUnik() as [$user, $host]) {
            $pra["{$user}@{$host}"] = [
                'tabel_select' => $this->tabelSelectTersedia($user, $host),
                'kolom_select' => $this->kolomSelectTersedia($user, $host),
            ];
        }

        return $pra;
    }

    private function daftarAkunUnik(): array
    {
        $akun = [];
        foreach ($this->rencana as [, , $daftarAkun]) {
            foreach ($daftarAkun as $a) {
                $kunci = "{$a[0]}@{$a[1]}";
                $akun[$kunci] ??= $a;
            }
        }

        return array_values($akun);
    }

    private function tabelSelectTersedia(string $user, string $host): array
    {
        return DB::table('mysql.tables_priv')
            ->where('Db', self::DATABASE)
            ->where('User', $user)
            ->where('Host', $host)
            ->whereRaw("FIND_IN_SET('Select', Table_priv)")
            ->orderBy('Table_name')
            ->pluck('Table_name')
            ->all();
    }

    private function kolomSelectTersedia(string $user, string $host): array
    {
        $baris = DB::table('mysql.columns_priv')
            ->where('Db', self::DATABASE)
            ->where('User', $user)
            ->where('Host', $host)
            ->whereRaw("FIND_IN_SET('Select', Column_priv)")
            ->orderBy('Table_name')
            ->orderBy('Column_name')
            ->get(['Table_name', 'Column_name']);

        $hasil = [];
        foreach ($baris as $b) {
            $hasil[$b->Table_name][] = $b->Column_name;
        }

        return $hasil;
    }

    /**
     * Catat delta yang benar-benar ditambahkan ke registri privilege.
     */
    private function catatHasil(array $delta, array $praSaatEksekusi): void
    {
        $registri = $this->bacaRegistri();

        $registri['m1'] = [
            'status' => $delta === [] ? 'tidak_ada_perubahan' : 'dijalankan',
            'delta_ditambahkan' => $delta,
            'dijalankan_pada' => date('c'),
            'pra_grants_saat_eksekusi' => $praSaatEksekusi,
        ];

        $this->tulisRegistri($registri);
    }

    /**
     * Sumber rollback: GABUNGAN delta tercatat dan perbandingan kondisi saat
     * ini dengan snapshot pra_m1.
     *
     * Alasan union: jika up() gagal di tengah jalan (mis. setelah GRANT
     * pertama/kedua), grant yang sudah terlanjur diberikan tidak masuk delta
     * yang tercatat pada eksekusi ulang, tetapi tetap terlihat sebagai
     * selisih terhadap snapshot pra_m1. Privilege yang sudah ada pada
     * snapshot pra_m1 tidak pernah masuk daftar pencabutan.
     */
    private function bacaDeltaUntukRollback(): array
    {
        $registri = $this->bacaRegistri();

        // Snapshot pra-M1 wajib ada dan valid: tanpa itu rollback tidak dapat
        // membedakan grant M1 dari grant yang sudah ada sebelumnya.
        $praM1 = $registri['pra_m1']['akun'] ?? null;
        if (!is_array($praM1) || $praM1 === []) {
            throw new RuntimeException(
                'Rollback M1 dibatalkan: snapshot pra_m1 tidak tersedia atau tidak valid '
                .'di database/registry-privilege-akun.json. Privilege tidak dicabut '
                .'untuk menghindari menghapus grant yang sudah ada sebelum M1.'
            );
        }

        // Sumber 1: delta yang dicatat migration saat up() sukses penuh.
        $deltaTercatat = $registri['m1']['delta_ditambahkan'] ?? null;
        $daftar = is_array($deltaTercatat) ? $deltaTercatat : [];

        // Sumber 2: grant rencana M1 yang ada sekarang TAPI tidak ada pada
        // snapshot pra-M1.
        foreach ($this->rencana as [$tabel, $kolom, $daftarAkun]) {
            foreach ($daftarAkun as [$user, $host]) {
                $kunci = "{$user}@{$host}";
                $pra = $praM1[$kunci] ?? ['tabel_select' => [], 'kolom_select' => []];

                if ($kolom === null) {
                    if ($this->punyaSelectTabel($user, $host, $tabel)
                        && !in_array($tabel, $pra['tabel_select'] ?? [], true)
                    ) {
                        $daftar[] = ['tabel' => $tabel, 'kolom' => null, 'akun' => $kunci];
                    }

                    continue;
                }

                $praKolom = $pra['kolom_select'][$tabel] ?? [];
                $tambahan = array_values(array_filter(
                    $kolom,
                    fn ($k) => $this->punyaSelectKolom($user, $host, $tabel, $k)
                        && !in_array($k, $praKolom, true)
                ));

                if ($tambahan !== []) {
                    $daftar[] = ['tabel' => $tabel, 'kolom' => $tambahan, 'akun' => $kunci];
                }
            }
        }

        return $this->satukanDelta($daftar, $praM1);
    }

    /**
     * Satukan entri delta yang duplikat per pasangan (tabel, akun):
     * privilege level tabel mengalahkan level kolom, daftar kolom digabung,
     * dan kolom yang sudah ada pada snapshot pra-M1 disaring keluar.
     */
    private function satukanDelta(array $daftar, array $praM1): array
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

                continue;
            }

            $hasil[$kunci]['kolom'] = array_values(array_unique(
                array_merge($hasil[$kunci]['kolom'], $item['kolom'])
            ));
        }

        // Pertahanan ganda: kolom/tabel yang sudah ada sebelum M1 tidak ikut
        // dicabut, sekalipun muncul dalam delta tercatat.
        foreach ($hasil as $kunci => $item) {
            $pra = $praM1[$item['akun']] ?? ['tabel_select' => [], 'kolom_select' => []];

            if ($item['kolom'] === null) {
                if (in_array($item['tabel'], $pra['tabel_select'] ?? [], true)) {
                    unset($hasil[$kunci]);
                }

                continue;
            }

            $praKolom = $pra['kolom_select'][$item['tabel']] ?? [];
            $item['kolom'] = $praKolom === []
                ? $item['kolom']
                : array_values(array_diff($item['kolom'], $praKolom));

            if ($item['kolom'] === []) {
                unset($hasil[$kunci]);

                continue;
            }

            $hasil[$kunci] = $item;
        }

        return array_values($hasil);
    }

    private function tandaiRollback(): void
    {
        $registri = $this->bacaRegistri();
        $registri['m1']['status'] = 'di_rollback';
        $registri['m1']['delta_ditambahkan'] = null;
        $registri['m1']['rollback_pada'] = date('c');

        $this->tulisRegistri($registri);
    }

    private function bacaRegistri(): array
    {
        $path = database_path('registry-privilege-akun.json');

        if (!is_file($path)) {
            return ['keterangan' => null, 'pra_m1' => [], 'm1' => []];
        }

        $isi = json_decode((string) file_get_contents($path), true);

        return is_array($isi) ? $isi : ['keterangan' => null, 'pra_m1' => [], 'm1' => []];
    }

    private function tulisRegistri(array $registri): void
    {
        file_put_contents(
            database_path('registry-privilege-akun.json'),
            json_encode($registri, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n"
        );
    }
};
