<?php

namespace Tests\Feature;

use App\Http\Middleware\RoleDatabaseConnection;
use App\Http\Middleware\SurveiRole;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PertanyaanOpsiManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(SurveiRole::class);
        $this->withoutMiddleware(RoleDatabaseConnection::class);

        $this->siapkanSkemaIsolasi();
        $this->siapkanDataMaster();
    }

    public function test_membuat_pertanyaan_pilihan_dengan_dua_opsi_berhasil(): void
    {
        $response = $this->withSession(['survei.role' => 'admin'])
            ->post(route('survei.dashboard.pertanyaan.store'), $this->payloadPilihan([
                ['teks_opsi' => 'Sangat Memadai', 'urutan' => 1],
                ['teks_opsi' => 'Cukup Memadai', 'urutan' => 2],
            ]));

        $response->assertRedirect(route('survei.dashboard.pertanyaan.index', [
            'survei_id' => 1,
            'aspek_id' => 1,
        ]))->assertSessionHasNoErrors();

        $pertanyaanId = (int) DB::table('pertanyaan')->value('pertanyaan_id');
        $this->assertGreaterThan(0, $pertanyaanId);
        $this->assertDatabaseCount('pertanyaan_opsi', 2);
        $this->assertDatabaseHas('pertanyaan_opsi', [
            'pertanyaan_id' => $pertanyaanId,
            'teks_opsi' => 'Sangat Memadai',
            'urutan' => 1,
        ]);
        $this->assertDatabaseHas('pertanyaan_opsi', [
            'pertanyaan_id' => $pertanyaanId,
            'teks_opsi' => 'Cukup Memadai',
            'urutan' => 2,
        ]);
    }

    public function test_menolak_pertanyaan_pilihan_tanpa_opsi_dan_dengan_satu_opsi_tanpa_500(): void
    {
        foreach ([[], [['teks_opsi' => 'Hanya Satu', 'urutan' => 1]]] as $opsi) {
            $response = $this->withSession(['survei.role' => 'admin'])
                ->from(route('survei.dashboard.pertanyaan.create'))
                ->post(route('survei.dashboard.pertanyaan.store'), $this->payloadPilihan($opsi));

            $response->assertStatus(302)
                ->assertSessionHasErrors('opsi');
        }

        $this->assertDatabaseCount('pertanyaan', 0);
        $this->assertDatabaseCount('pertanyaan_opsi', 0);
    }

    public function test_menolak_teks_opsi_kosong_duplikat_case_insensitive_dan_urutan_duplikat(): void
    {
        // Teks kosong
        $this->withSession(['survei.role' => 'admin'])
            ->post(route('survei.dashboard.pertanyaan.store'), $this->payloadPilihan([
                ['teks_opsi' => '   ', 'urutan' => 1],
                ['teks_opsi' => 'Valid', 'urutan' => 2],
            ]))
            ->assertStatus(302)
            ->assertSessionHasErrors('opsi.0.teks_opsi');

        // Teks duplikat tanpa membedakan kapitalisasi
        $this->withSession(['survei.role' => 'admin'])
            ->post(route('survei.dashboard.pertanyaan.store'), $this->payloadPilihan([
                ['teks_opsi' => 'Ya, Sangat Baik', 'urutan' => 1],
                ['teks_opsi' => 'ya, sangat baik', 'urutan' => 2],
            ]))
            ->assertStatus(302)
            ->assertSessionHasErrors('opsi.1.teks_opsi');

        // Urutan duplikat
        $this->withSession(['survei.role' => 'admin'])
            ->post(route('survei.dashboard.pertanyaan.store'), $this->payloadPilihan([
                ['teks_opsi' => 'Opsi A', 'urutan' => 1],
                ['teks_opsi' => 'Opsi B', 'urutan' => 1],
            ]))
            ->assertStatus(302)
            ->assertSessionHasErrors('opsi.1.urutan');

        $this->assertDatabaseCount('pertanyaan', 0);
    }

    public function test_pertanyaan_skala_dan_esai_menolak_input_opsi(): void
    {
        foreach (['Skala', 'Esai'] as $jenis) {
            $payload = $this->payloadPilihan([
                ['teks_opsi' => 'Tidak Boleh', 'urutan' => 1],
                ['teks_opsi' => 'Masuk', 'urutan' => 2],
            ]);
            $payload['jenis'] = $jenis;

            $this->withSession(['survei.role' => 'admin'])
                ->post(route('survei.dashboard.pertanyaan.store'), $payload)
                ->assertStatus(302)
                ->assertSessionHasErrors('opsi');
        }

        $this->assertDatabaseCount('pertanyaan', 0);
    }

    public function test_edit_menambah_mengubah_teks_menukar_urutan_dan_menghapus_opsi_belum_dipakai(): void
    {
        [$pertanyaanId, $opsi1, $opsi2] = $this->buatPertanyaanPilihanDenganDuaOpsi();
        $opsi3 = (int) DB::table('pertanyaan_opsi')->insertGetId([
            'pertanyaan_id' => $pertanyaanId,
            'teks_opsi' => 'Opsi Akan Dihapus',
            'urutan' => 3,
        ]);

        // Tukar urutan opsi1 (1 -> 2) & opsi2 (2 -> 1), ubah teks opsi1 tanpa ganti opsi_id,
        // hapus opsi3 (belum dipakai), dan tambah opsi baru.
        $response = $this->withSession(['survei.role' => 'humas'])
            ->put(route('survei.dashboard.pertanyaan.update', $pertanyaanId), $this->payloadPilihan([
                ['opsi_id' => $opsi1, 'teks_opsi' => 'Opsi Satu Diubah', 'urutan' => 2],
                ['opsi_id' => $opsi2, 'teks_opsi' => 'Opsi Dua', 'urutan' => 1],
                ['opsi_id' => '', 'teks_opsi' => 'Opsi Baru Ditambah', 'urutan' => 3],
            ]));

        $response->assertRedirect(route('survei.dashboard.pertanyaan.index', [
            'survei_id' => 1,
            'aspek_id' => 1,
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pertanyaan_opsi', [
            'opsi_id' => $opsi1,
            'pertanyaan_id' => $pertanyaanId,
            'teks_opsi' => 'Opsi Satu Diubah',
            'urutan' => 2,
        ]);
        $this->assertDatabaseHas('pertanyaan_opsi', [
            'opsi_id' => $opsi2,
            'pertanyaan_id' => $pertanyaanId,
            'teks_opsi' => 'Opsi Dua',
            'urutan' => 1,
        ]);
        $this->assertDatabaseHas('pertanyaan_opsi', [
            'pertanyaan_id' => $pertanyaanId,
            'teks_opsi' => 'Opsi Baru Ditambah',
            'urutan' => 3,
        ]);
        $this->assertDatabaseMissing('pertanyaan_opsi', ['opsi_id' => $opsi3]);
    }

    public function test_edit_menandai_opsi_terpakai_menolak_hapus_opsi_terpakai_dan_menolak_ubah_jenis(): void
    {
        [$pertanyaanId, $opsi1, $opsi2] = $this->buatPertanyaanPilihanDenganDuaOpsi();
        $this->buatJawabanUntukOpsi($pertanyaanId, $opsi1);

        // Halaman edit menandai opsi1 sebagai "Sudah dipakai jawaban"
        $this->withSession(['survei.role' => 'admin'])
            ->get(route('survei.dashboard.pertanyaan.edit', $pertanyaanId))
            ->assertOk()
            ->assertSee('Sudah dipakai jawaban')
            ->assertSee('Opsi Satu')
            ->assertSee('Opsi Dua');

        // Coba hapus opsi1 yang sudah dipakai jawaban -> ditolak validasi, tidak 500
        $this->withSession(['survei.role' => 'admin'])
            ->from(route('survei.dashboard.pertanyaan.edit', $pertanyaanId))
            ->put(route('survei.dashboard.pertanyaan.update', $pertanyaanId), $this->payloadPilihan([
                ['opsi_id' => $opsi2, 'teks_opsi' => 'Opsi Dua', 'urutan' => 1],
                ['opsi_id' => '', 'teks_opsi' => 'Opsi Pengganti', 'urutan' => 2],
            ]))
            ->assertStatus(302)
            ->assertSessionHasErrors('opsi');

        $this->assertDatabaseHas('pertanyaan_opsi', ['opsi_id' => $opsi1]);

        // Coba ubah jenis dari Pilihan ke Skala padahal sudah ada jawaban -> ditolak validasi, tidak 500
        $payloadSkala = $this->payloadPilihan([]);
        $payloadSkala['jenis'] = 'Skala';
        unset($payloadSkala['opsi']);

        $this->withSession(['survei.role' => 'admin'])
            ->from(route('survei.dashboard.pertanyaan.edit', $pertanyaanId))
            ->put(route('survei.dashboard.pertanyaan.update', $pertanyaanId), $payloadSkala)
            ->assertStatus(302)
            ->assertSessionHasErrors('jenis');

        $this->assertDatabaseHas('pertanyaan', [
            'pertanyaan_id' => $pertanyaanId,
            'jenis' => 'Pilihan',
        ]);
    }

    public function test_pertanyaan_pilihan_baru_tampil_di_responden_dan_tersimpan_dengan_opsi_id_sesuai(): void
    {
        // Admin membuat pertanyaan Pilihan baru dengan 2 opsi untuk target Siswa.
        $this->withSession(['survei.role' => 'admin'])
            ->post(route('survei.dashboard.pertanyaan.store'), $this->payloadPilihan([
                ['teks_opsi' => 'Pilihan Pertama', 'urutan' => 1],
                ['teks_opsi' => 'Pilihan Kedua', 'urutan' => 2],
            ]))
            ->assertSessionHasNoErrors();

        $pertanyaanId = (int) DB::table('pertanyaan')->value('pertanyaan_id');
        $opsiKeduaId = (int) DB::table('pertanyaan_opsi')
            ->where('pertanyaan_id', $pertanyaanId)
            ->where('teks_opsi', 'Pilihan Kedua')
            ->value('opsi_id');

        // Responden Siswa membuka halaman isi -> melihat kedua opsi.
        $this->withSession([
            'survei.role' => 'siswa',
            'survei.user_id' => 10,
            'survei.nama' => 'Siswa Uji',
        ])->get(route('survei.isi', ['bagian' => 'layanan']))
            ->assertOk()
            ->assertSee('Pilihan Pertama')
            ->assertSee('Pilihan Kedua');

        // Simpan draft & kirim survei dengan opsiKeduaId.
        $this->withSession([
            'survei.role' => 'siswa',
            'survei.user_id' => 10,
            'survei.nama' => 'Siswa Uji',
            'survei.jawaban' => [
                'survei_id' => 1,
                'jawaban' => [],
                'opsi' => [$pertanyaanId => $opsiKeduaId],
                'esai' => [],
                'isian' => '',
            ],
        ])->post(route('survei.isi.simpan'), [
            'survei_id' => 1,
        ])->assertRedirect(route('survei.selesai'));

        $this->assertDatabaseHas('jawaban', [
            'survei_id' => 1,
            'pertanyaan_id' => $pertanyaanId,
            'opsi_id' => $opsiKeduaId,
            'skor' => null,
        ]);
    }

    private function siapkanSkemaIsolasi(): void
    {
        Schema::create('survei', function (Blueprint $table) {
            $table->increments('survei_id');
            $table->string('judul_survei');
            $table->string('tahun_ajaran')->default('2026/2027');
            $table->integer('semester')->default(1);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('status')->default('Aktif');
            $table->integer('skala_min')->default(1);
            $table->integer('skala_max')->default(4);
            $table->decimal('faktor_konversi', 8, 2)->default(25);
            $table->softDeletes();
        });

        Schema::create('aspek', function (Blueprint $table) {
            $table->increments('aspek_id');
            $table->string('nama_aspek');
        });

        Schema::create('aspek_kategori', function (Blueprint $table) {
            $table->integer('aspek_id');
            $table->integer('survei_id');
            $table->integer('kategori_id')->nullable();
        });

        Schema::create('pertanyaan', function (Blueprint $table) {
            $table->increments('pertanyaan_id');
            $table->integer('survei_id');
            $table->integer('aspek_id');
            $table->text('teks_pertanyaan');
            $table->string('jenis');
            $table->integer('urutan');
            $table->boolean('inti')->default(false);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pertanyaan_opsi', function (Blueprint $table) {
            $table->increments('opsi_id');
            $table->integer('pertanyaan_id');
            $table->string('teks_opsi', 255);
            $table->integer('urutan')->default(1);
            $table->unique(['pertanyaan_id', 'teks_opsi'], 'uq_pertanyaan_teks_opsi');
            $table->unique(['pertanyaan_id', 'urutan'], 'uq_pertanyaan_urutan_opsi');
        });

        Schema::create('target_responden', function (Blueprint $table) {
            $table->increments('target_responden_id');
            $table->string('kode')->unique();
            $table->string('nama');
            $table->timestamps();
        });

        Schema::create('pertanyaan_target_responden', function (Blueprint $table) {
            $table->integer('pertanyaan_id');
            $table->integer('target_responden_id');
            $table->unique(['pertanyaan_id', 'target_responden_id']);
        });

        Schema::create('siswa', function (Blueprint $table) {
            $table->increments('siswa_id');
            $table->integer('user_id')->nullable();
            $table->string('status')->default('Aktif');
            $table->softDeletes();
        });

        Schema::create('partisipasi', function (Blueprint $table) {
            $table->increments('partisipasi_id');
            $table->integer('survei_id');
            $table->integer('kategori_id');
            $table->string('responden_tipe');
            $table->integer('siswa_id')->nullable();
            $table->integer('guru_tendik_id')->nullable();
            $table->string('identitas_hash', 64)->nullable();
            $table->string('jenis_responden_eksternal')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('saran')->nullable();
            $table->timestamp('tanggal_isi')->nullable();
        });

        Schema::create('jawaban', function (Blueprint $table) {
            $table->increments('jawaban_id');
            $table->integer('partisipasi_id');
            $table->integer('survei_id');
            $table->integer('pertanyaan_id');
            $table->integer('kategori_id');
            $table->integer('skor')->nullable();
            $table->integer('opsi_id')->nullable();
            $table->text('isian')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    private function siapkanDataMaster(): void
    {
        DB::table('survei')->insert([
            'survei_id' => 1,
            'judul_survei' => 'Survei Uji Opsi',
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
            'status' => 'Aktif',
        ]);

        DB::table('aspek')->insert([
            ['aspek_id' => 1, 'nama_aspek' => 'Layanan Sekolah'],
        ]);

        DB::table('aspek_kategori')->insert([
            'aspek_id' => 1,
            'survei_id' => 1,
            'kategori_id' => null,
        ]);

        foreach ([
            ['siswa', 'Siswa'],
            ['guru', 'Guru'],
            ['tendik', 'Tenaga Kependidikan'],
            ['orang_tua_wali', 'Orang Tua/Wali'],
            ['masyarakat', 'Masyarakat'],
        ] as [$kode, $nama]) {
            DB::table('target_responden')->insert(['kode' => $kode, 'nama' => $nama]);
        }

        DB::table('siswa')->insert([
            'siswa_id' => 1,
            'user_id' => 10,
            'status' => 'Aktif',
        ]);
    }

    private function payloadPilihan(array $opsi): array
    {
        return [
            'survei_id' => 1,
            'aspek_id' => 1,
            'teks_pertanyaan' => 'Bagaimana layanan perpustakaan sekolah?',
            'jenis' => 'Pilihan',
            'urutan' => 1,
            'aktif' => '1',
            'target_responden' => [1],
            'opsi' => $opsi,
        ];
    }

    private function buatPertanyaanPilihanDenganDuaOpsi(): array
    {
        $pertanyaanId = (int) DB::table('pertanyaan')->insertGetId([
            'survei_id' => 1,
            'aspek_id' => 1,
            'teks_pertanyaan' => 'Pertanyaan Pilihan Lama',
            'jenis' => 'Pilihan',
            'urutan' => 1,
            'aktif' => 1,
            'inti' => 0,
        ]);

        DB::table('pertanyaan_target_responden')->insert([
            'pertanyaan_id' => $pertanyaanId,
            'target_responden_id' => 1,
        ]);

        $opsi1 = (int) DB::table('pertanyaan_opsi')->insertGetId([
            'pertanyaan_id' => $pertanyaanId,
            'teks_opsi' => 'Opsi Satu',
            'urutan' => 1,
        ]);
        $opsi2 = (int) DB::table('pertanyaan_opsi')->insertGetId([
            'pertanyaan_id' => $pertanyaanId,
            'teks_opsi' => 'Opsi Dua',
            'urutan' => 2,
        ]);

        return [$pertanyaanId, $opsi1, $opsi2];
    }

    private function buatJawabanUntukOpsi(int $pertanyaanId, int $opsiId): void
    {
        $partisipasiId = (int) DB::table('partisipasi')->insertGetId([
            'survei_id' => 1,
            'kategori_id' => 1,
            'responden_tipe' => 'SISWA',
            'siswa_id' => 1,
            'tanggal_isi' => now(),
        ]);

        DB::table('jawaban')->insert([
            'partisipasi_id' => $partisipasiId,
            'survei_id' => 1,
            'pertanyaan_id' => $pertanyaanId,
            'kategori_id' => 1,
            'opsi_id' => $opsiId,
        ]);
    }
}
