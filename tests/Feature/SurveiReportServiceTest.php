<?php

namespace Tests\Feature;

use App\Http\Controllers\Survei\HasilController;
use App\Services\SurveiReportService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SurveiReportServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSkemaIsolasi();
    }

    private function siapkanSkemaIsolasi(): void
    {
        Schema::dropIfExists('jawaban');
        Schema::dropIfExists('pertanyaan');
        Schema::dropIfExists('aspek');
        Schema::dropIfExists('role_aspek');
        Schema::dropIfExists('roles');

        Schema::create('roles', function (Blueprint $table) {
            $table->integer('role_id')->primary();
            $table->string('nama_role');
        });

        Schema::create('role_aspek', function (Blueprint $table) {
            $table->integer('role_id');
            $table->integer('aspek_id');
            $table->primary(['role_id', 'aspek_id']);
        });

        Schema::create('aspek', function (Blueprint $table) {
            $table->integer('aspek_id')->primary();
            $table->string('nama_aspek');
            $table->decimal('bobot', 5, 2)->default(1.00);
            $table->boolean('bersama')->default(true);
        });

        Schema::create('pertanyaan', function (Blueprint $table) {
            $table->integer('pertanyaan_id')->primary();
            $table->integer('survei_id');
            $table->integer('aspek_id');
            $table->text('teks_pertanyaan');
            $table->string('jenis')->default('Skala');
            $table->integer('urutan')->default(1);
            $table->boolean('aktif')->default(true);
            $table->timestamp('deleted_at')->nullable();
        });

        Schema::create('jawaban', function (Blueprint $table) {
            $table->integer('jawaban_id')->primary();
            $table->integer('survei_id');
            $table->integer('partisipasi_id');
            $table->integer('pertanyaan_id');
            $table->tinyInteger('skor')->nullable();
        });

        DB::unprepared(
            'CREATE VIEW v_pertanyaan_sarpras AS
             SELECT * FROM pertanyaan WHERE aspek_id = 4'
        );
        DB::unprepared(
            'CREATE VIEW v_jawaban_sarpras AS
             SELECT j.* FROM jawaban j
             JOIN pertanyaan p ON p.pertanyaan_id = j.pertanyaan_id
             WHERE p.aspek_id = 4'
        );
        DB::unprepared(
            'CREATE VIEW v_pertanyaan_kesiswaan AS
             SELECT * FROM pertanyaan WHERE aspek_id = 5'
        );
        DB::unprepared(
            'CREATE VIEW v_jawaban_kesiswaan AS
             SELECT j.* FROM jawaban j
             JOIN pertanyaan p ON p.pertanyaan_id = j.pertanyaan_id
             WHERE p.aspek_id = 5'
        );
        DB::unprepared(
            'CREATE VIEW v_pertanyaan_kurikulum AS
             SELECT * FROM pertanyaan WHERE aspek_id = 7'
        );
        DB::unprepared(
            'CREATE VIEW v_jawaban_kurikulum AS
             SELECT j.* FROM jawaban j
             JOIN pertanyaan p ON p.pertanyaan_id = j.pertanyaan_id
             WHERE p.aspek_id = 7'
        );

        DB::table('roles')->insert([
            ['role_id' => 1, 'nama_role' => 'Super Admin'],
            ['role_id' => 2, 'nama_role' => 'Humas'],
            ['role_id' => 3, 'nama_role' => 'Sarpras'],
            ['role_id' => 4, 'nama_role' => 'Kesiswaan'],
            ['role_id' => 5, 'nama_role' => 'Kurikulum'],
            ['role_id' => 9, 'nama_role' => 'Kepala Sekolah'],
        ]);

        DB::table('role_aspek')->insert([
            ['role_id' => 1, 'aspek_id' => 1],
            ['role_id' => 1, 'aspek_id' => 4],
            ['role_id' => 1, 'aspek_id' => 5],
            ['role_id' => 1, 'aspek_id' => 7],
            ['role_id' => 2, 'aspek_id' => 1],
            ['role_id' => 2, 'aspek_id' => 4],
            ['role_id' => 2, 'aspek_id' => 5],
            ['role_id' => 2, 'aspek_id' => 7],
            ['role_id' => 3, 'aspek_id' => 4],
            ['role_id' => 4, 'aspek_id' => 5],
            ['role_id' => 5, 'aspek_id' => 7],
        ]);

        DB::table('aspek')->insert([
            [
                'aspek_id' => 4,
                'nama_aspek' => 'Sarana Prasarana',
                'bobot' => 2.00,
                'bersama' => true,
            ],
            [
                'aspek_id' => 5,
                'nama_aspek' => 'Kesiswaan',
                'bobot' => 1.00,
                'bersama' => true,
            ],
            [
                'aspek_id' => 7,
                'nama_aspek' => 'Kurikulum',
                'bobot' => 1.00,
                'bersama' => true,
            ],
        ]);

        DB::table('pertanyaan')->insert([
            [
                'pertanyaan_id' => 101,
                'survei_id' => 10,
                'aspek_id' => 4,
                'teks_pertanyaan' => 'Fasilitas sekolah',
                'jenis' => 'Skala',
                'urutan' => 1,
                'aktif' => true,
                'deleted_at' => null,
            ],
            [
                'pertanyaan_id' => 102,
                'survei_id' => 10,
                'aspek_id' => 4,
                'teks_pertanyaan' => 'Kebersihan sekolah',
                'jenis' => 'Skala',
                'urutan' => 2,
                'aktif' => true,
                'deleted_at' => null,
            ],
            [
                'pertanyaan_id' => 201,
                'survei_id' => 10,
                'aspek_id' => 5,
                'teks_pertanyaan' => 'Layanan kesiswaan',
                'jenis' => 'Skala',
                'urutan' => 1,
                'aktif' => true,
                'deleted_at' => null,
            ],
            [
                'pertanyaan_id' => 301,
                'survei_id' => 10,
                'aspek_id' => 7,
                'teks_pertanyaan' => 'Proses pembelajaran',
                'jenis' => 'Skala',
                'urutan' => 1,
                'aktif' => true,
                'deleted_at' => null,
            ],
        ]);

        DB::table('jawaban')->insert([
            ['jawaban_id' => 1, 'survei_id' => 10, 'partisipasi_id' => 1, 'pertanyaan_id' => 101, 'skor' => 4],
            ['jawaban_id' => 2, 'survei_id' => 10, 'partisipasi_id' => 2, 'pertanyaan_id' => 101, 'skor' => 2],
            ['jawaban_id' => 3, 'survei_id' => 10, 'partisipasi_id' => 1, 'pertanyaan_id' => 102, 'skor' => 3],
            ['jawaban_id' => 4, 'survei_id' => 10, 'partisipasi_id' => 2, 'pertanyaan_id' => 102, 'skor' => 5],
            ['jawaban_id' => 5, 'survei_id' => 10, 'partisipasi_id' => 3, 'pertanyaan_id' => 201, 'skor' => 2],
            ['jawaban_id' => 6, 'survei_id' => 10, 'partisipasi_id' => 4, 'pertanyaan_id' => 301, 'skor' => 4],
        ]);
    }

    public function test_rata_aspek_semua_aspek_sama_dengan_filter_aspek(): void
    {
        $service = app(SurveiReportService::class);

        $hasil = $service->ambilRataAspek(10, null, 'admin');

        $this->assertCount(3, $hasil);
        $this->assertSame(4, (int) $hasil[0]->aspek_id);
        $this->assertSame(3.5, (float) $hasil[0]->rata);
        $this->assertSame(2.0, (float) $hasil[0]->bobot);
        $this->assertSame(5, (int) $hasil[1]->aspek_id);
        $this->assertSame(2.0, (float) $hasil[1]->rata);
        $this->assertSame(7, (int) $hasil[2]->aspek_id);
        $this->assertSame(4.0, (float) $hasil[2]->rata);
    }

    public function test_rata_aspek_filter_tunggal_dan_aspek_kosong(): void
    {
        $service = app(SurveiReportService::class);

        $hasilSarpras = $service->ambilRataAspek(10, [4], 'sarpras');
        $this->assertCount(1, $hasilSarpras);
        $this->assertSame(3.5, (float) $hasilSarpras->first()->rata);

        $hasilKosong = $service->ambilRataAspek(10, [], 'admin');
        $this->assertTrue($hasilKosong->isEmpty());
    }

    public function test_source_sarpras_hanya_mengembalikan_aspek_sarpras(): void
    {
        $service = app(SurveiReportService::class);

        $hasil = $service->ambilRataAspek(
            10,
            [4],
            'sarpras'
        );

        $this->assertCount(1, $hasil);
        $this->assertSame(4, (int) $hasil->first()->aspek_id);
        $this->assertSame(3.5, (float) $hasil->first()->rata);
    }

    public function test_hasilcontroller_meneruskan_ke_service(): void
    {
        session(['survei.role' => 'admin']);
        $controller = app(HasilController::class);
        $hasil = $controller->ambilRataAspek(10, [5]);

        $this->assertCount(1, $hasil);
        $this->assertSame(5, (int) $hasil->first()->aspek_id);
    }

    public function test_sarpras_hanya_memiliki_aspek_4(): void
    {
        session(['survei.role' => 'sarpras']);
        $controller = app(HasilController::class);

        $hasil = $controller->ambilRataAspek(10, [4]);

        $this->assertCount(1, $hasil);
        $this->assertSame(4, (int) $hasil->first()->aspek_id);
    }

    public function test_kesiswaan_hanya_memiliki_aspek_5(): void
    {
        session(['survei.role' => 'kesiswaan']);
        $controller = app(HasilController::class);

        $hasil = $controller->ambilRataAspek(10, [5]);

        $this->assertCount(1, $hasil);
        $this->assertSame(5, (int) $hasil->first()->aspek_id);
    }

    public function test_kepsek_dapat_membaca_semua_aspek(): void
    {
        session(['survei.role' => 'kepsek']);
        $controller = app(HasilController::class);

        $hasil = $controller->ambilRataAspek(10, [4, 5]);

        $this->assertCount(2, $hasil);
    }

    public function test_sarpras_ditolak_meminta_aspek_kesiswaan(): void
    {
        session(['survei.role' => 'sarpras']);
        $controller = app(HasilController::class);

        try {
            $controller->ambilRataAspek(10, [5]);
            $this->fail('Permintaan lintas-scope seharusnya ditolak.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_kesiswaan_hanya_dapat_meminta_aspek_5(): void
    {
        session(['survei.role' => 'kesiswaan']);
        $controller = app(HasilController::class);

        $hasil = $controller->ambilRataAspek(10, [5]);
        $this->assertCount(1, $hasil);

        try {
            $controller->ambilRataAspek(10, [4]);
            $this->fail('Kesiswaan tidak boleh meminta aspek Sarpras.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_kurikulum_hanya_dapat_meminta_aspek_7(): void
    {
        session(['survei.role' => 'kurikulum']);
        $controller = app(HasilController::class);

        $hasil = $controller->ambilRataAspek(10, [7]);
        $this->assertCount(1, $hasil);

        try {
            $controller->ambilRataAspek(10, [5]);
            $this->fail('Kurikulum tidak boleh meminta aspek Kesiswaan.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_super_admin_dan_humas_dapat_membaca_semua_aspek(): void
    {
        foreach (['admin', 'humas'] as $role) {
            session(['survei.role' => $role]);
            $controller = app(HasilController::class);

            $hasil = $controller->ambilRataAspek(10, [4, 5, 7]);

            $this->assertCount(3, $hasil);
        }
    }

    public function test_service_tidak_membaca_session_global(): void
    {
        session(['survei.role' => 'sarpras']);

        $service = app(SurveiReportService::class);
        $hasil = $service->ambilRataAspek(10, [4], 'sarpras');

        $this->assertCount(1, $hasil);
    }

    public function test_role_tidak_dikenal_controller_ditolak(): void
    {
        session(['survei.role' => 'role_tidak_dikenal']);
        $controller = app(HasilController::class);

        try {
            $controller->ambilRataAspek(10);
            $this->fail('Role tidak dikenal seharusnya ditolak.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_resolver_source_controller_menolak_role_tidak_dikenal(): void
    {
        try {
            HasilController::sumberJawabanDivisi('role_tidak_dikenal');
            $this->fail('Resolver sumber jawaban seharusnya menolak role tidak dikenal.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_sarpras_tanpa_parameter_aspek_mengikuti_scope_sarpras(): void
    {
        session(['survei.role' => 'sarpras']);
        $controller = app(HasilController::class);

        $hasil = $controller->ambilRataAspek(10);

        $this->assertCount(1, $hasil);
        $this->assertSame(4, (int) $hasil->first()->aspek_id);
    }

    public function test_rata_pertanyaan_mempertahankan_agregasi_filter_dan_urutan(): void
    {
        DB::table('pertanyaan')->insert([
            [
                'pertanyaan_id' => 103,
                'survei_id' => 10,
                'aspek_id' => 4,
                'teks_pertanyaan' => 'Pertanyaan rata-rata pecahan',
                'jenis' => 'Skala',
                'urutan' => 3,
                'aktif' => true,
                'deleted_at' => null,
            ],
            [
                'pertanyaan_id' => 104,
                'survei_id' => 10,
                'aspek_id' => 4,
                'teks_pertanyaan' => 'Tanpa jawaban',
                'jenis' => 'Skala',
                'urutan' => 4,
                'aktif' => true,
                'deleted_at' => null,
            ],
            [
                'pertanyaan_id' => 105,
                'survei_id' => 10,
                'aspek_id' => 4,
                'teks_pertanyaan' => 'Skor null',
                'jenis' => 'Skala',
                'urutan' => 5,
                'aktif' => true,
                'deleted_at' => null,
            ],
            [
                'pertanyaan_id' => 106,
                'survei_id' => 10,
                'aspek_id' => 4,
                'teks_pertanyaan' => 'Bukan skala',
                'jenis' => 'Pilihan',
                'urutan' => 6,
                'aktif' => true,
                'deleted_at' => null,
            ],
            [
                'pertanyaan_id' => 107,
                'survei_id' => 10,
                'aspek_id' => 4,
                'teks_pertanyaan' => 'Tidak aktif',
                'jenis' => 'Skala',
                'urutan' => 7,
                'aktif' => false,
                'deleted_at' => null,
            ],
            [
                'pertanyaan_id' => 108,
                'survei_id' => 10,
                'aspek_id' => 4,
                'teks_pertanyaan' => 'Terhapus',
                'jenis' => 'Skala',
                'urutan' => 8,
                'aktif' => true,
                'deleted_at' => now(),
            ],
            [
                'pertanyaan_id' => 109,
                'survei_id' => 11,
                'aspek_id' => 4,
                'teks_pertanyaan' => 'Survei lain',
                'jenis' => 'Skala',
                'urutan' => 9,
                'aktif' => true,
                'deleted_at' => null,
            ],
        ]);

        DB::table('jawaban')->insert([
            ['jawaban_id' => 7, 'survei_id' => 10, 'partisipasi_id' => 1, 'pertanyaan_id' => 103, 'skor' => 1],
            ['jawaban_id' => 8, 'survei_id' => 10, 'partisipasi_id' => 2, 'pertanyaan_id' => 103, 'skor' => 2],
            ['jawaban_id' => 9, 'survei_id' => 10, 'partisipasi_id' => 2, 'pertanyaan_id' => 103, 'skor' => 2],
            ['jawaban_id' => 10, 'survei_id' => 10, 'partisipasi_id' => 3, 'pertanyaan_id' => 103, 'skor' => null],
            ['jawaban_id' => 11, 'survei_id' => 11, 'partisipasi_id' => 4, 'pertanyaan_id' => 103, 'skor' => 5],
            ['jawaban_id' => 12, 'survei_id' => 10, 'partisipasi_id' => 1, 'pertanyaan_id' => 105, 'skor' => null],
            ['jawaban_id' => 13, 'survei_id' => 10, 'partisipasi_id' => 1, 'pertanyaan_id' => 106, 'skor' => 5],
            ['jawaban_id' => 14, 'survei_id' => 10, 'partisipasi_id' => 1, 'pertanyaan_id' => 107, 'skor' => 5],
            ['jawaban_id' => 15, 'survei_id' => 10, 'partisipasi_id' => 1, 'pertanyaan_id' => 108, 'skor' => 5],
            ['jawaban_id' => 16, 'survei_id' => 10, 'partisipasi_id' => 4, 'pertanyaan_id' => 109, 'skor' => 5],
        ]);

        $hasil = app(SurveiReportService::class)
            ->ambilRataPertanyaan(10, [4], 'admin');

        $this->assertSame(
            [101, 102, 103, 104, 105],
            $hasil->pluck('pertanyaan_id')->map(fn ($id) => (int) $id)->all()
        );

        $pecahan = $hasil->firstWhere('pertanyaan_id', 103);
        $this->assertSame('Pertanyaan rata-rata pecahan', $pecahan->teks_pertanyaan);
        $this->assertSame(4, (int) $pecahan->aspek_id);
        $this->assertSame('Sarana Prasarana', $pecahan->nama_aspek);
        $this->assertSame(3, (int) $pecahan->urutan);
        $this->assertSame(3, (int) $pecahan->jumlah_jawaban);
        $this->assertSame(2, (int) $pecahan->jumlah_responden);
        $this->assertEqualsWithDelta(5 / 3, (float) $pecahan->rata, 0.0000001);

        $tanpaJawaban = $hasil->firstWhere('pertanyaan_id', 104);
        $this->assertSame(0, (int) $tanpaJawaban->jumlah_jawaban);
        $this->assertSame(0, (int) $tanpaJawaban->jumlah_responden);
        $this->assertNull($tanpaJawaban->rata);

        $skorNull = $hasil->firstWhere('pertanyaan_id', 105);
        $this->assertSame(0, (int) $skorNull->jumlah_jawaban);
        $this->assertNull($skorNull->rata);

        $this->assertSame(
            [103, 104, 105],
            app(SurveiReportService::class)
                ->ambilRataPertanyaan(10, [4], 'admin')
                ->filter(fn ($row) => $row->pertanyaan_id >= 103)
                ->pluck('pertanyaan_id')
                ->map(fn ($id) => (int) $id)
                ->all()
        );
    }

    public function test_rata_pertanyaan_menerapkan_scope_role_dan_menolak_lintas_aspek(): void
    {
        $cases = [
            ['sarpras', 4],
            ['kesiswaan', 5],
            ['kurikulum', 7],
        ];

        foreach ($cases as [$role, $aspekId]) {
            session(['survei.role' => $role]);
            $controller = app(HasilController::class);
            $hasil = $this->panggilRataPertanyaanController($controller, 10);

            $this->assertNotEmpty($hasil);
            $this->assertSame(
                [$aspekId],
                $hasil->pluck('aspek_id')->map(fn ($id) => (int) $id)->unique()->values()->all()
            );
        }

        session(['survei.role' => 'sarpras']);
        $controller = app(HasilController::class);

        try {
            $this->panggilRataPertanyaanController($controller, 10, [5]);
            $this->fail('Permintaan aspek lintas-scope seharusnya ditolak.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_rata_pertanyaan_tiga_role_sekolah_dapat_membaca_semua_aspek(): void
    {
        foreach (['admin', 'humas', 'kepsek'] as $role) {
            session(['survei.role' => $role]);
            $controller = app(HasilController::class);

            $hasil = $this->panggilRataPertanyaanController($controller, 10);

            $this->assertSame(
                [4, 5, 7],
                $hasil->pluck('aspek_id')->map(fn ($id) => (int) $id)->unique()->values()->all()
            );
        }
    }

    public function test_rata_pertanyaan_controller_wrapper_setara_dengan_service(): void
    {
        session(['survei.role' => 'sarpras']);
        $controller = app(HasilController::class);

        $dariController = $this->panggilRataPertanyaanController(
            $controller,
            10
        );
        $dariService = app(SurveiReportService::class)
            ->ambilRataPertanyaan(10, [4], 'sarpras');

        $this->assertSame(
            $dariService->map(fn ($row) => (array) $row)->all(),
            $dariController->map(fn ($row) => (array) $row)->all()
        );
    }

    public function test_rata_pertanyaan_menolak_role_tidak_dikenal_dan_scope_kosong(): void
    {
        session(['survei.role' => 'role_tidak_dikenal']);

        try {
            $this->panggilRataPertanyaanController(
                app(HasilController::class),
                10
            );
            $this->fail('Role tidak dikenal seharusnya ditolak.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        session(['survei.role' => 'sarpras']);
        DB::table('role_aspek')->where('role_id', 3)->delete();

        try {
            $this->panggilRataPertanyaanController(
                app(HasilController::class),
                10
            );
            $this->fail('Scope kosong seharusnya ditolak.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    private function panggilRataPertanyaanController(
        HasilController $controller,
        $surveiId,
        $aspekIdsAkses = null
    ) {
        $method = new \ReflectionMethod(
            HasilController::class,
            'ambilRataPertanyaan'
        );
        $method->setAccessible(true);

        return $method->invoke($controller, $surveiId, $aspekIdsAkses);
    }
}
