<?php

namespace Tests\Feature;

use App\Http\Middleware\RoleDatabaseConnection;
use App\Http\Middleware\SurveiRole;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PertanyaanPeriodeFilterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(SurveiRole::class);
        $this->withoutMiddleware(RoleDatabaseConnection::class);

        $this->siapkanSkemaIsolasi();
        $this->siapkanDataDasar();
    }

    public function test_default_memilih_periode_aktif_sedang_berlangsung_bukan_aktif_masa_depan(): void
    {
        $response = $this->withSession(['survei.role' => 'admin'])
            ->get(route('survei.dashboard.pertanyaan.index'));

        $response->assertOk()
            ->assertSee('Pertanyaan Berlangsung 130')
            ->assertDontSee('Pertanyaan Masa Depan')
            ->assertDontSee('Pertanyaan Arsip Lama')
            ->assertSee('TA 2026/2027')
            ->assertSee('Ganjil');
    }

    public function test_default_fallback_ke_aktif_terbaru_lalu_semua_jika_tidak_ada_aktif(): void
    {
        // Ubah periode berlangsung (id=3) menjadi Selesai sehingga tersisa Aktif masa depan (id=27).
        DB::table('survei')->where('survei_id', 3)->update(['status' => 'Selesai']);

        $this->withSession(['survei.role' => 'admin'])
            ->get(route('survei.dashboard.pertanyaan.index'))
            ->assertOk()
            ->assertSee('Pertanyaan Masa Depan')
            ->assertDontSee('Pertanyaan Berlangsung 130');

        // Ubah periode id=27 menjadi Arsip sehingga tidak ada periode Aktif sama sekali.
        DB::table('survei')->where('survei_id', 27)->update(['status' => 'Arsip']);

        $this->withSession(['survei.role' => 'admin'])
            ->get(route('survei.dashboard.pertanyaan.index'))
            ->assertOk()
            ->assertSee('Pertanyaan Berlangsung 130')
            ->assertSee('Pertanyaan Masa Depan')
            ->assertSee('Pertanyaan Arsip Lama');
    }

    public function test_memilih_periode_tertentu_dan_semua_periode(): void
    {
        $this->withSession(['survei.role' => 'humas'])
            ->get(route('survei.dashboard.pertanyaan.index', ['survei_id' => 20]))
            ->assertOk()
            ->assertSee('Pertanyaan Arsip Lama')
            ->assertDontSee('Pertanyaan Berlangsung 130');

        $this->withSession(['survei.role' => 'humas'])
            ->get(route('survei.dashboard.pertanyaan.index', ['survei_id' => 'semua']))
            ->assertOk()
            ->assertSee('Pertanyaan Berlangsung 130')
            ->assertSee('Pertanyaan Masa Depan')
            ->assertSee('Pertanyaan Arsip Lama');
    }

    public function test_parameter_periode_tidak_valid_atau_soft_deleted_fallback_ke_default(): void
    {
        foreach (['abc', '99999', '99', '-1'] as $invalidParam) {
            $this->withSession(['survei.role' => 'admin'])
                ->get(route('survei.dashboard.pertanyaan.index', ['survei_id' => $invalidParam]))
                ->assertOk()
                ->assertSee('Pertanyaan Berlangsung 130')
                ->assertDontSee('Pertanyaan Soft Deleted');
        }
    }

    public function test_pagination_mempertahankan_filter_periode(): void
    {
        // Tambah 16 pertanyaan di periode id=20 (total 17) agar memicu halaman 2.
        for ($i = 2; $i <= 17; $i++) {
            DB::table('pertanyaan')->insert([
                'survei_id' => 20,
                'aspek_id' => 4,
                'teks_pertanyaan' => "Pertanyaan Paginasi #{$i}",
                'jenis' => 'Skala',
                'urutan' => $i,
                'aktif' => 1,
                'inti' => 0,
            ]);
        }

        $page1 = $this->withSession(['survei.role' => 'admin'])
            ->get(route('survei.dashboard.pertanyaan.index', ['survei_id' => 20]));

        $page1->assertOk()
            ->assertSee('survei_id=20', false)
            ->assertSee('page=2', false)
            ->assertDontSee('Pertanyaan Berlangsung 130');

        $page2 = $this->withSession(['survei.role' => 'admin'])
            ->get(route('survei.dashboard.pertanyaan.index', ['survei_id' => 20, 'page' => 2]));

        $page2->assertOk()
            ->assertSee('Pertanyaan Paginasi #17')
            ->assertDontSee('Pertanyaan Berlangsung 130');
    }

    public function test_kesiswaan_dan_kurikulum_tetap_terbatasi_aspek_masing_masing(): void
    {
        DB::table('pertanyaan')->insert([
            [
                'survei_id' => 3,
                'aspek_id' => 5,
                'teks_pertanyaan' => 'Pertanyaan Khusus Kesiswaan',
                'jenis' => 'Skala',
                'urutan' => 2,
                'aktif' => 1,
                'inti' => 0,
            ],
            [
                'survei_id' => 3,
                'aspek_id' => 7,
                'teks_pertanyaan' => 'Pertanyaan Khusus Kurikulum',
                'jenis' => 'Skala',
                'urutan' => 3,
                'aktif' => 1,
                'inti' => 0,
            ],
        ]);

        // View SQLite untuk mensimulasikan v_pertanyaan_kesiswaan & v_pertanyaan_kurikulum.
        DB::statement('CREATE VIEW v_pertanyaan_kesiswaan AS SELECT * FROM pertanyaan WHERE aspek_id = 5');
        DB::statement('CREATE VIEW v_pertanyaan_kurikulum AS SELECT * FROM pertanyaan WHERE aspek_id = 7');

        $this->withSession(['survei.role' => 'kesiswaan'])
            ->get(route('survei.dashboard.pertanyaan.index', ['survei_id' => 'semua']))
            ->assertOk()
            ->assertSee('Pertanyaan Khusus Kesiswaan')
            ->assertDontSee('Pertanyaan Khusus Kurikulum')
            ->assertDontSee('Pertanyaan Berlangsung 130');

        $this->withSession(['survei.role' => 'kurikulum'])
            ->get(route('survei.dashboard.pertanyaan.index', ['survei_id' => 'semua']))
            ->assertOk()
            ->assertSee('Pertanyaan Khusus Kurikulum')
            ->assertDontSee('Pertanyaan Khusus Kesiswaan')
            ->assertDontSee('Pertanyaan Berlangsung 130');
    }

    public function test_filter_aspek_dan_kombinasi_filter_periode_aspek(): void
    {
        DB::table('pertanyaan')->insert([
            [
                'survei_id' => 3,
                'aspek_id' => 5,
                'teks_pertanyaan' => 'Pertanyaan Kesiswaan Periode 3',
                'jenis' => 'Skala',
                'urutan' => 2,
                'aktif' => 1,
                'inti' => 0,
            ],
            [
                'survei_id' => 20,
                'aspek_id' => 5,
                'teks_pertanyaan' => 'Pertanyaan Kesiswaan Periode 20',
                'jenis' => 'Skala',
                'urutan' => 2,
                'aktif' => 1,
                'inti' => 0,
            ],
        ]);

        // Admin & Humas dapat memfilter aspek tertentu pada periode tertentu secara bersamaan.
        foreach (['admin', 'humas'] as $role) {
            $this->withSession(['survei.role' => $role])
                ->get(route('survei.dashboard.pertanyaan.index', [
                    'survei_id' => 3,
                    'aspek_id' => 5,
                ]))
                ->assertOk()
                ->assertSee('Pertanyaan Kesiswaan Periode 3')
                ->assertDontSee('Pertanyaan Berlangsung 130')
                ->assertDontSee('Pertanyaan Kesiswaan Periode 20')
                ->assertSee('Sarana Prasarana')
                ->assertSee('Kesiswaan')
                ->assertSee('Kurikulum');
        }

        // Semua Periode + Aspek 5 menampilkan Kesiswaan dari periode 3 dan 20, tanpa aspek 4.
        $this->withSession(['survei.role' => 'admin'])
            ->get(route('survei.dashboard.pertanyaan.index', [
                'survei_id' => 'semua',
                'aspek_id' => 5,
            ]))
            ->assertOk()
            ->assertSee('Pertanyaan Kesiswaan Periode 3')
            ->assertSee('Pertanyaan Kesiswaan Periode 20')
            ->assertDontSee('Pertanyaan Berlangsung 130')
            ->assertDontSee('Pertanyaan Arsip Lama');
    }

    public function test_parameter_aspek_tidak_valid_atau_di_luar_hak_akses_role_divisi_aman(): void
    {
        DB::table('pertanyaan')->insert([
            [
                'survei_id' => 3,
                'aspek_id' => 5,
                'teks_pertanyaan' => 'Pertanyaan Khusus Kesiswaan',
                'jenis' => 'Skala',
                'urutan' => 2,
                'aktif' => 1,
                'inti' => 0,
            ],
        ]);

        DB::statement('CREATE VIEW v_pertanyaan_kesiswaan AS SELECT * FROM pertanyaan WHERE aspek_id = 5');

        // Parameter invalid pada admin -> fallback aman ke Semua Aspek tanpa 500.
        foreach (['abc', '99999', '-1'] as $invalidAspek) {
            $this->withSession(['survei.role' => 'admin'])
                ->get(route('survei.dashboard.pertanyaan.index', [
                    'survei_id' => 3,
                    'aspek_id' => $invalidAspek,
                ]))
                ->assertOk()
                ->assertSee('Pertanyaan Berlangsung 130')
                ->assertSee('Pertanyaan Khusus Kesiswaan');
        }

        // Kesiswaan mencoba memfilter aspek_id=4 (Sarpras) -> tetap hanya melihat aspek 5.
        $this->withSession(['survei.role' => 'kesiswaan'])
            ->get(route('survei.dashboard.pertanyaan.index', [
                'survei_id' => 3,
                'aspek_id' => 4,
            ]))
            ->assertOk()
            ->assertSee('Pertanyaan Khusus Kesiswaan')
            ->assertDontSee('Pertanyaan Berlangsung 130');
    }

    public function test_pagination_mempertahankan_kedua_parameter_filter_periode_dan_aspek(): void
    {
        for ($i = 2; $i <= 17; $i++) {
            DB::table('pertanyaan')->insert([
                'survei_id' => 20,
                'aspek_id' => 4,
                'teks_pertanyaan' => "Pertanyaan Kombinasi #{$i}",
                'jenis' => 'Skala',
                'urutan' => $i,
                'aktif' => 1,
                'inti' => 0,
            ]);
        }

        $page1 = $this->withSession(['survei.role' => 'admin'])
            ->get(route('survei.dashboard.pertanyaan.index', [
                'survei_id' => 20,
                'aspek_id' => 4,
            ]));

        $page1->assertOk()
            ->assertSee('survei_id=20', false)
            ->assertSee('aspek_id=4', false)
            ->assertSee('page=2', false);

        $page2 = $this->withSession(['survei.role' => 'admin'])
            ->get(route('survei.dashboard.pertanyaan.index', [
                'survei_id' => 20,
                'aspek_id' => 4,
                'page' => 2,
            ]));

        $page2->assertOk()
            ->assertSee('Pertanyaan Kombinasi #17')
            ->assertDontSee('Pertanyaan Berlangsung 130');
    }

    public function test_redirect_setelah_destroy_mempertahankan_hidden_input_filter(): void
    {
        $pertanyaanId = (int) DB::table('pertanyaan')
            ->where('teks_pertanyaan', 'Pertanyaan Berlangsung 130')
            ->value('pertanyaan_id');

        $response = $this->withSession(['survei.role' => 'admin'])
            ->delete(route('survei.dashboard.pertanyaan.destroy', $pertanyaanId), [
                'survei_id' => '3',
                'aspek_id' => '4',
            ]);

        $response->assertRedirect(route('survei.dashboard.pertanyaan.index', [
            'survei_id' => '3',
            'aspek_id' => '4',
        ]));
    }

    private function siapkanSkemaIsolasi(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->increments('role_id');
            $table->string('nama_role');
        });

        Schema::create('role_aspek', function (Blueprint $table) {
            $table->integer('role_id');
            $table->integer('aspek_id');
        });

        Schema::create('survei', function (Blueprint $table) {
            $table->increments('survei_id');
            $table->string('judul_survei');
            $table->string('tahun_ajaran');
            $table->integer('semester');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('status');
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
    }

    private function siapkanDataDasar(): void
    {
        DB::table('roles')->insert([
            ['role_id' => 4, 'nama_role' => 'Kesiswaan'],
            ['role_id' => 5, 'nama_role' => 'Kurikulum'],
        ]);

        DB::table('aspek')->insert([
            ['aspek_id' => 4, 'nama_aspek' => 'Sarana Prasarana'],
            ['aspek_id' => 5, 'nama_aspek' => 'Kesiswaan'],
            ['aspek_id' => 7, 'nama_aspek' => 'Kurikulum'],
        ]);

        DB::table('role_aspek')->insert([
            ['role_id' => 4, 'aspek_id' => 5],
            ['role_id' => 5, 'aspek_id' => 7],
        ]);

        $hariIni = now()->toDateString();
        $kemarin = now()->subDays(5)->toDateString();
        $besok = now()->addDays(5)->toDateString();
        $masaDepanMulai = now()->addDays(30)->toDateString();
        $masaDepanSelesai = now()->addDays(40)->toDateString();

        DB::table('survei')->insert([
            [
                'survei_id' => 3,
                'judul_survei' => 'Survei Ganjil 2026/2027',
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'tanggal_mulai' => $kemarin,
                'tanggal_selesai' => $besok,
                'status' => 'Aktif',
                'deleted_at' => null,
            ],
            [
                'survei_id' => 27,
                'judul_survei' => 'Survei Genap Masa Depan',
                'tahun_ajaran' => '2026/2027',
                'semester' => 2,
                'tanggal_mulai' => $masaDepanMulai,
                'tanggal_selesai' => $masaDepanSelesai,
                'status' => 'Aktif',
                'deleted_at' => null,
            ],
            [
                'survei_id' => 20,
                'judul_survei' => 'Survei Arsip Lama',
                'tahun_ajaran' => '2022/2023',
                'semester' => 2,
                'tanggal_mulai' => '2023-02-01',
                'tanggal_selesai' => '2023-03-01',
                'status' => 'Arsip',
                'deleted_at' => null,
            ],
            [
                'survei_id' => 99,
                'judul_survei' => 'Survei Terhapus',
                'tahun_ajaran' => '2021/2022',
                'semester' => 1,
                'tanggal_mulai' => $hariIni,
                'tanggal_selesai' => $besok,
                'status' => 'Aktif',
                'deleted_at' => now(),
            ],
        ]);

        foreach ([3, 27, 20] as $sid) {
            foreach ([4, 5, 7] as $aid) {
                DB::table('aspek_kategori')->insert([
                    'aspek_id' => $aid,
                    'survei_id' => $sid,
                    'kategori_id' => null,
                ]);
            }
        }

        DB::table('pertanyaan')->insert([
            [
                'survei_id' => 3,
                'aspek_id' => 4,
                'teks_pertanyaan' => 'Pertanyaan Berlangsung 130',
                'jenis' => 'Skala',
                'urutan' => 130,
                'aktif' => 1,
                'inti' => 0,
            ],
            [
                'survei_id' => 27,
                'aspek_id' => 4,
                'teks_pertanyaan' => 'Pertanyaan Masa Depan',
                'jenis' => 'Skala',
                'urutan' => 1,
                'aktif' => 1,
                'inti' => 0,
            ],
            [
                'survei_id' => 20,
                'aspek_id' => 4,
                'teks_pertanyaan' => 'Pertanyaan Arsip Lama',
                'jenis' => 'Skala',
                'urutan' => 1,
                'aktif' => 1,
                'inti' => 0,
            ],
            [
                'survei_id' => 99,
                'aspek_id' => 4,
                'teks_pertanyaan' => 'Pertanyaan Soft Deleted',
                'jenis' => 'Skala',
                'urutan' => 1,
                'aktif' => 1,
                'inti' => 0,
            ],
        ]);
    }
}
