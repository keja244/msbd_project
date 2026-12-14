<?php

namespace Tests\Feature;

use App\Http\Middleware\SurveiRole;
use App\Support\PrestasiStatistik;
use App\Support\TargetRespondenMapper;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PengelolaDanKontenRbacTest extends TestCase
{
    public function test_mapping_role_ekstrakulikuler_menghasilkan_kepala_ekskul(): void
    {
        $this->assertSame('kepala_ekskul', SurveiRole::roleDariNamaRole('Ekstrakulikuler'));
        $this->assertSame('kepala_ekskul', SurveiRole::roleDariNamaRole('Kepala Ekskul'));
        $this->assertSame('kepsek', SurveiRole::roleDariNamaRole('Kepala Sekolah'));
    }

    public function test_route_konten_memiliki_middleware_rbac_yang_tepat(): void
    {
        $berita = Route::getRoutes()->getByName('survei.dashboard.konten.berita.index');
        $this->assertContains(SurveiRole::class.':admin,humas', $berita->gatherMiddleware());

        $prestasi = Route::getRoutes()->getByName('survei.dashboard.konten.prestasi.index');
        $this->assertContains(SurveiRole::class.':kesiswaan,admin,humas', $prestasi->gatherMiddleware());

        $akademik = Route::getRoutes()->getByName('survei.dashboard.konten.akademik.index');
        $this->assertContains(SurveiRole::class.':kurikulum,admin,humas', $akademik->gatherMiddleware());

        $ekskul = Route::getRoutes()->getByName('survei.dashboard.ekskul.index');
        $this->assertContains(SurveiRole::class.':kepala_ekskul,admin,humas', $ekskul->gatherMiddleware());
    }

    public function test_sidebar_kepala_ekskul_hanya_menampilkan_menu_ekskul_dan_osis(): void
    {
        session([
            'survei.role' => 'kepala_ekskul',
            'survei.nama' => 'Kepala Ekskul Uji',
        ]);

        $html = view('survei.layout.partials.sidebar')->render();

        $this->assertStringContainsString(route('survei.dashboard.ekskul.index'), $html);
        $this->assertStringNotContainsString(route('survei.dashboard.konten.berita.index'), $html);
        $this->assertStringNotContainsString(route('survei.dashboard.konten.prestasi.index'), $html);
        $this->assertStringNotContainsString(route('survei.dashboard.konten.akademik.index'), $html);
    }

    public function test_persistensi_dan_expiry_sesi_pengelola(): void
    {
        $request = Request::create('/pengelola/masuk', 'GET');
        $session = $this->app['session']->driver();
        $session->start();
        $request->setLaravelSession($session);

        $now = now()->timestamp;
        $session->put([
            'survei.role' => 'humas',
            'survei.auth_at' => $now - 60,
            'survei.last_activity' => $now - 60,
        ]);
        $this->assertFalse(SurveiRole::sesiPengelolaKedaluwarsa($request));

        // Idle lebih dari 30 menit -> kedaluwarsa
        $session->put('survei.last_activity', $now - SurveiRole::IDLE_TIMEOUT_SECONDS - 5);
        $this->assertTrue(SurveiRole::sesiPengelolaKedaluwarsa($request));

        // Aktif baru-baru ini, namun login awal > 8 jam -> absolute timeout
        $session->put([
            'survei.last_activity' => $now - 10,
            'survei.auth_at' => $now - SurveiRole::ABSOLUTE_TIMEOUT_SECONDS - 5,
        ]);
        $this->assertTrue(SurveiRole::sesiPengelolaKedaluwarsa($request));
    }

    public function test_target_responden_mapper_memetakan_tiga_grup_ke_tabel_target(): void
    {
        Schema::create('target_responden', function (Blueprint $table) {
            $table->integer('target_responden_id', true);
            $table->string('kode', 50)->unique();
            $table->string('nama', 100);
            $table->timestamps();
        });

        DB::table('target_responden')->insert([
            ['target_responden_id' => 1, 'kode' => 'siswa', 'nama' => 'Siswa'],
            ['target_responden_id' => 2, 'kode' => 'guru', 'nama' => 'Guru'],
            ['target_responden_id' => 3, 'kode' => 'tendik', 'nama' => 'Tenaga Kependidikan'],
            ['target_responden_id' => 4, 'kode' => 'orang_tua_wali', 'nama' => 'Orang Tua/Wali'],
            ['target_responden_id' => 5, 'kode' => 'masyarakat', 'nama' => 'Masyarakat'],
        ]);

        $ids = TargetRespondenMapper::resolveTargetIds(['siswa', 'guru_tendik']);
        sort($ids);

        $this->assertSame([1, 2, 3], $ids);
        $this->assertSame(['siswa', 'guru_tendik'], TargetRespondenMapper::grupDariTargetIds($ids));
    }

    public function test_prestasi_statistik_menangani_tabel_kosong_dan_data_terisi(): void
    {
        Schema::create('prestasi', function (Blueprint $table) {
            $table->integer('prestasi_id', true);
            $table->string('nama_kejuaraan', 150);
            $table->string('tingkat', 30);
            $table->string('juara', 50);
            $table->integer('tahun');
            $table->integer('ekskul_id')->nullable();
            $table->softDeletes();
        });

        $kosong = PrestasiStatistik::ringkasan();
        $this->assertSame(0, $kosong->total_prestasi);
        $this->assertSame(0, $kosong->total_nasional);

        DB::table('prestasi')->insert([
            [
                'nama_kejuaraan' => 'OSN Matematika',
                'tingkat' => 'Nasional',
                'juara' => 'Juara 1',
                'tahun' => 2026,
                'ekskul_id' => null,
            ],
            [
                'nama_kejuaraan' => 'Basket Pelajar',
                'tingkat' => 'Provinsi',
                'juara' => 'Juara 2',
                'tahun' => 2026,
                'ekskul_id' => 4,
            ],
        ]);

        $terisi = PrestasiStatistik::ringkasan();
        $this->assertSame(2, $terisi->total_prestasi);
        $this->assertSame(1, $terisi->total_nasional);
        $this->assertSame(1, $terisi->total_provinsi);
        $this->assertSame(1, $terisi->total_prestasi_ekskul);
        $this->assertSame(1, $terisi->total_prestasi_akademik);

        $rekap2026 = PrestasiStatistik::rekapTahun(2026);
        $this->assertSame(2, $rekap2026->total_prestasi);
        $this->assertSame(125, $rekap2026->total_poin);
    }

    public function test_route_buat_akun_massal_hanya_untuk_superadmin(): void
    {
        $route = Route::getRoutes()->getByName('survei.dashboard.akun.massal');
        $this->assertNotNull($route);
        $this->assertContains(SurveiRole::class.':admin', $route->gatherMiddleware());
    }
}
