<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tahap target partisipasi:
 * Mendukung empat kelompok target terpisah pada tabel target_partisipasi:
 * Siswa (kategori 1), Guru dan Tenaga Kependidikan (kategori 2),
 * Orang Tua/Wali dan Masyarakat (kategori 3, dibedakan lewat
 * jenis_responden_eksternal pada partisipasi).
 *
 * - Kolom jenis_responden_eksternal (enum, NULL untuk kelompok internal).
 * - Kolom generated kunci_kelompok = COALESCE(jenis_responden_eksternal, '')
 *   sebab di MySQL baris dengan NULL tidak saling melarang pada unique key,
 *   sehingga kelompok internal (kategori 1 dan 2) butuh pengganti ''.
 * - UNIQUE diganti menjadi (survei_id, kategori_id, kunci_kelompok).
 *
 * Tabel masih kosong saat migration ini ditulis, sehingga perubahan ini
 * tidak menyentuh data. Rollback hanya membalik perubahan struktur.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Idempoten: lewati bila struktur baru sudah ada.
        $kolomAda = ! empty(DB::select(
            "SELECT 1 FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = 'target_partisipasi'
               AND column_name = 'kunci_kelompok'
             LIMIT 1"
        ));

        if ($kolomAda) {
            return;
        }

        // Satu pernyataan ALTER agar atomik dan cepat (MySQL 8.4).
        // Kolom generated boleh merujuk kolom yang ditambahkan lebih dulu
        // dalam pernyataan ALTER yang sama.
        DB::statement(<<<SQL
            ALTER TABLE `target_partisipasi`
                ADD COLUMN `jenis_responden_eksternal`
                    ENUM('Orang Tua/Wali','Masyarakat')
                    NULL AFTER `kategori_id`,
                ADD COLUMN `kunci_kelompok` VARCHAR(20)
                    GENERATED ALWAYS AS (COALESCE(`jenis_responden_eksternal`, '')) STORED
                    AFTER `kategori_id`,
                DROP INDEX `uq_target_partisipasi_survei_kategori`,
                ADD UNIQUE KEY `uq_target_partisipasi_kelompok`
                    (`survei_id`, `kategori_id`, `kunci_kelompok`)
            SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Idempoten: lewati bila struktur baru sudah tidak ada.
        $kolomAda = ! empty(DB::select(
            "SELECT 1 FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = 'target_partisipasi'
               AND column_name = 'kunci_kelompok'
             LIMIT 1"
        ));

        if (! $kolomAda) {
            return;
        }

        // UNIQUE lama (survei_id, kategori_id) tidak dapat menerima dua baris
        // target eksternal (Orang Tua/Wali dan Masyarakat) untuk survei yang
        // sama. Rollback dihentikan; data tidak dihapus/digabung otomatis.
        $duplikat = DB::select(
            "SELECT `survei_id`, `kategori_id`, COUNT(*) AS `jumlah`
             FROM `target_partisipasi`
             GROUP BY `survei_id`, `kategori_id`
             HAVING COUNT(*) > 1
             ORDER BY `survei_id`, `kategori_id`"
        );

        if (! empty($duplikat)) {
            $pasangan = collect($duplikat)
                ->map(fn ($d) => "survei_id={$d->survei_id}, kategori_id={$d->kategori_id} ({$d->jumlah} baris)")
                ->implode('; ');

            throw new RuntimeException(
                'Rollback migration 000042 dihentikan: UNIQUE lama (survei_id, kategori_id) '
                . 'tidak dapat menerima target kelompok eksternal yang terpisah untuk survei yang sama. '
                . 'Tangani target kelompok eksternal terlebih dahulu (misalnya dengan menyatukan '
                . 'atau menghapus target Orang Tua/Wali/Masyarakat tersebut secara manual) sebelum rollback. '
                . 'Pasangan bermasalah: ' . $pasangan . '.'
            );
        }

        DB::statement(<<<SQL
            ALTER TABLE `target_partisipasi`
                DROP INDEX `uq_target_partisipasi_kelompok`,
                ADD UNIQUE KEY `uq_target_partisipasi_survei_kategori`
                    (`survei_id`, `kategori_id`),
                DROP COLUMN `kunci_kelompok`,
                DROP COLUMN `jenis_responden_eksternal`
            SQL);
    }
};
