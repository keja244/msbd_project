<?php

namespace App\Support;

use App\Models\TargetResponden;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TargetRespondenMapper
{
    /**
     * Tiga kelompok target responden utama yang wajib dipilih saat
     * membuat/mengedit pertanyaan survei.
     *
     * @var array<string, array{label: string, kodes: array<int, string>}>
     */
    public const GRUP = [
        'siswa' => [
            'label' => 'Siswa',
            'kodes' => ['siswa'],
        ],
        'guru_tendik' => [
            'label' => 'Guru & Tendik',
            'kodes' => ['guru', 'tendik'],
        ],
        'orang_tua_masyarakat' => [
            'label' => 'Orang Tua / Wali & Masyarakat',
            'kodes' => ['orang_tua_wali', 'masyarakat'],
        ],
    ];

    /**
     * Daftar opsi untuk ditampilkan pada form UI.
     *
     * @return array<string, string>
     */
    public static function opsiGrup(): array
    {
        return array_map(fn (array $item): string => $item['label'], self::GRUP);
    }

    /**
     * Koneksi aman untuk tabel target_responden & pertanyaan_target_responden
     * saat request sedang memakai koneksi divisi terbatas.
     */
    private static function db(): \Illuminate\Database\ConnectionInterface
    {
        $default = config('database.default');

        if (in_array($default, ['mysql_sarpras', 'mysql_kesiswaan', 'mysql_kurikulum'], true)) {
            return DB::connection('mysql_auth');
        }

        return DB::connection();
    }

    /**
     * Mengubah input `target_responden[]` (berisi kode grup seperti 'siswa',
     * 'guru_tendik', 'orang_tua_masyarakat' atau ID numerik legacy) menjadi
     * array `target_responden_id` yang valid di tabel `target_responden`.
     *
     * @param  array<int, int|string>  $inputs
     * @return array<int, int>
     */
    public static function resolveTargetIds(array $inputs): array
    {
        $kodes = [];
        $numericIds = [];

        foreach ($inputs as $val) {
            $str = trim((string) $val);
            if ($str === '') {
                continue;
            }

            if (isset(self::GRUP[$str])) {
                foreach (self::GRUP[$str]['kodes'] as $kode) {
                    $kodes[] = $kode;
                }
            } elseif (ctype_digit($str)) {
                $numericIds[] = (int) $str;
            } else {
                throw ValidationException::withMessages([
                    'target_responden' => 'Pilihan target responden tidak valid.',
                ]);
            }
        }

        $resolvedIds = [];
        $conn = self::db();

        if ($kodes !== []) {
            $kodes = array_values(array_unique($kodes));
            $mapKodeId = $conn->table('target_responden')
                ->whereIn('kode', $kodes)
                ->pluck('target_responden_id', 'kode')
                ->all();

            foreach ($kodes as $kode) {
                if (isset($mapKodeId[$kode])) {
                    $resolvedIds[] = (int) $mapKodeId[$kode];
                }
            }
        }

        if ($numericIds !== []) {
            $existingNumeric = $conn->table('target_responden')
                ->whereIn('target_responden_id', array_values(array_unique($numericIds)))
                ->pluck('target_responden_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (count($existingNumeric) !== count(array_unique($numericIds))) {
                throw ValidationException::withMessages([
                    'target_responden' => 'Pilihan target responden tidak valid.',
                ]);
            }

            $resolvedIds = array_merge($resolvedIds, $existingNumeric);
        }

        $resolvedIds = array_values(array_unique($resolvedIds));

        if ($resolvedIds === []) {
            throw ValidationException::withMessages([
                'target_responden' => 'Pilih minimal satu target responden.',
            ]);
        }

        return $resolvedIds;
    }

    /**
     * Mengonversi daftar `target_responden_id` dari database menjadi daftar
     * kode grup ('siswa', 'guru_tendik', 'orang_tua_masyarakat') untuk form edit.
     *
     * @param  array<int, int>  $targetIds
     * @return array<int, string>
     */
    public static function grupDariTargetIds(array $targetIds): array
    {
        if ($targetIds === []) {
            return [];
        }

        $kodes = self::db()->table('target_responden')
            ->whereIn('target_responden_id', $targetIds)
            ->pluck('kode')
            ->all();

        $terpilih = [];
        foreach (self::GRUP as $grupKey => $info) {
            if (array_intersect($info['kodes'], $kodes) !== []) {
                $terpilih[] = $grupKey;
            }
        }

        return $terpilih;
    }

    /**
     * Mengambil daftar kode grup terpilih untuk satu pertanyaan.
     *
     * @return array<int, string>
     */
    public static function grupUntukPertanyaan(int $pertanyaanId): array
    {
        $ids = self::db()->table('pertanyaan_target_responden')
            ->where('pertanyaan_id', $pertanyaanId)
            ->pluck('target_responden_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return self::grupDariTargetIds($ids);
    }

    /**
     * Menyinkronkan target responden untuk sebuah pertanyaan berdasarkan ID pertanyaan.
     *
     * @param  array<int, int|string>  $inputs
     */
    public static function sinkronkanUntukPertanyaan(int $pertanyaanId, array $inputs): void
    {
        $targetIds = self::resolveTargetIds($inputs);
        $conn = self::db();

        $conn->table('pertanyaan_target_responden')
            ->where('pertanyaan_id', $pertanyaanId)
            ->delete();

        $rows = array_map(fn (int $targetId): array => [
            'pertanyaan_id' => $pertanyaanId,
            'target_responden_id' => $targetId,
        ], $targetIds);

        $conn->table('pertanyaan_target_responden')->insert($rows);
    }
}
