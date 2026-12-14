<?php

namespace Tests\Feature;

use App\Http\Middleware\RoleDatabaseConnection;
use App\Http\Middleware\SurveiRole;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class RoleDatabaseConnectionTest extends TestCase
{
    public function test_pemetaan_koneksi_untuk_seluruh_10_role_tahap_6b(): void
    {
        $awal = app('db')->getDefaultConnection();

        $ekspektasi = [
            'admin' => 'mysql_super_admin',
            'humas' => 'mysql_humas',
            'kepsek' => 'mysql_kepsek',
            'sarpras' => 'mysql_sarpras',
            'kesiswaan' => 'mysql_kesiswaan',
            'kurikulum' => 'mysql_kurikulum',
            'siswa' => 'mysql_siswa',
            'guru' => 'mysql_guru',
            'tendik' => 'mysql_guru',
            'tamu' => 'mysql_guest',
        ];

        $middleware = new RoleDatabaseConnection();

        foreach ($ekspektasi as $role => $koneksiHarapan) {
            $request = Request::create('/uji-koneksi', 'GET');
            $request->setLaravelSession($this->app['session.store']);
            $request->session()->put('survei.role', $role);

            $koneksiSaatRequest = null;

            $response = $middleware->handle($request, function () use (&$koneksiSaatRequest) {
                $koneksiSaatRequest = app('db')->getDefaultConnection();

                return new Response('ok');
            });

            $this->assertSame(200, $response->getStatusCode());
            $this->assertSame(
                $koneksiHarapan,
                $koneksiSaatRequest,
                "Role '{$role}' seharusnya memakai koneksi '{$koneksiHarapan}'."
            );
            $this->assertSame(
                $awal,
                app('db')->getDefaultConnection(),
                "Koneksi default harus pulih ke '{$awal}' setelah request role '{$role}' selesai."
            );
        }
    }

    public function test_koneksi_default_dipulihkan_ke_koneksi_sebelumnya_saat_terjadi_exception(): void
    {
        $db = app('db');
        $koneksiAsli = $db->getDefaultConnection();

        // Set koneksi kustom non-mysql_auth untuk membuktikan pemulihan tidak hardcoded.
        $db->setDefaultConnection('sqlite');

        $middleware = new RoleDatabaseConnection();
        $request = Request::create('/uji-exception', 'GET');
        $request->setLaravelSession($this->app['session.store']);
        $request->session()->put('survei.role', 'siswa');

        $koneksiDiDalam = null;

        try {
            $middleware->handle($request, function () use (&$koneksiDiDalam) {
                $koneksiDiDalam = app('db')->getDefaultConnection();

                throw new RuntimeException('Simulasi kegagalan controller');
            });
            $this->fail('Seharusnya exception diteruskan.');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulasi kegagalan controller', $e->getMessage());
        } finally {
            $koneksiSetelah = $db->getDefaultConnection();
            $db->setDefaultConnection($koneksiAsli);
        }

        $this->assertSame('mysql_siswa', $koneksiDiDalam);
        $this->assertSame('sqlite', $koneksiSetelah);
    }

    public function test_urutan_middleware_survei_role_selalu_sebelum_role_database_connection(): void
    {
        $routeWajibBerurutan = [
            'survei.isi',
            'survei.isi.draft',
            'survei.isi.review',
            'survei.isi.simpan',
            'survei.selesai',
            'survei.dashboard.index',
            'survei.dashboard.hasil',
            'survei.dashboard.hasil.perbandingan',
            'survei.dashboard.hasil.kategori',
            'survei.dashboard.hasil.ranking',
            'survei.dashboard.partisipasi',
            'survei.dashboard.laporan.preview',
            'survei.dashboard.periode.index',
            'survei.dashboard.periode.store',
            'survei.dashboard.target',
            'survei.dashboard.target.simpan',
            'survei.dashboard.aspek.index',
            'survei.dashboard.akun.index',
            'survei.dashboard.pertanyaan.index',
            'survei.dashboard.sarpras.index',
            'survei.dashboard.sarpras.pertanyaan',
        ];

        foreach ($routeWajibBerurutan as $namaRoute) {
            $route = Route::getRoutes()->getByName($namaRoute);
            $this->assertNotNull($route, "Route {$namaRoute} tidak ditemukan.");

            $middleware = $route->gatherMiddleware();
            $idxRole = null;
            $idxDb = null;

            foreach ($middleware as $idx => $mw) {
                if (is_string($mw) && str_starts_with($mw, SurveiRole::class)) {
                    $idxRole = $idx;
                }
                if ($mw === RoleDatabaseConnection::class) {
                    $idxDb = $idx;
                }
            }

            $this->assertNotNull($idxRole, "SurveiRole harus terpasang pada {$namaRoute}.");
            $this->assertNotNull($idxDb, "RoleDatabaseConnection harus terpasang pada {$namaRoute}.");
            $this->assertLessThan(
                $idxDb,
                $idxRole,
                "SurveiRole harus berjalan sebelum RoleDatabaseConnection pada {$namaRoute}."
            );
        }

        // Route publik & autentikasi tidak boleh memakai RoleDatabaseConnection.
        foreach (['survei.welcome', 'survei.masuk.proses', 'survei.tamu.proses', 'survei.keluar'] as $publik) {
            $route = Route::getRoutes()->getByName($publik);
            $this->assertNotNull($route);
            $this->assertNotContains(
                RoleDatabaseConnection::class,
                $route->gatherMiddleware(),
                "Route publik/auth {$publik} tidak boleh memakai RoleDatabaseConnection."
            );
        }
    }

    public function test_survei_role_tetap_memvalidasi_identitas_menggunakan_koneksi_mysql_auth(): void
    {
        $query = Mockery::mock();
        $query->shouldReceive('join')->once()->with('roles', 'roles.role_id', '=', 'users.role_id')->andReturnSelf();
        $query->shouldReceive('where')->once()->with('users.user_id', 9)->andReturnSelf();
        $query->shouldReceive('where')->once()->with('users.status', 'Aktif')->andReturnSelf();
        $query->shouldReceive('whereNull')->once()->with('users.deleted_at')->andReturnSelf();
        $query->shouldReceive('select')->once()->with('users.user_id', 'roles.nama_role')->andReturnSelf();
        $query->shouldReceive('first')->once()->andReturn((object) [
            'user_id' => 9,
            'nama_role' => 'Kepala Sekolah',
        ]);

        $authConn = Mockery::mock();
        $authConn->shouldReceive('table')->once()->with('users')->andReturn($query);

        DB::shouldReceive('connection')->once()->with('mysql_auth')->andReturn($authConn);

        $request = Request::create('/survei/dashboard', 'GET');
        $request->setLaravelSession($this->app['session.store']);
        $request->session()->put([
            'survei.user_id' => 9,
            'survei.role' => 'kepsek',
        ]);

        $middleware = new SurveiRole();
        $response = $middleware->handle($request, fn () => new Response('allowed'), 'admin', 'kepsek', 'humas');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('allowed', $response->getContent());
    }

    public function test_guest_ditolak_403_pada_dashboard_dan_kepsek_tetap_read_only_terhadap_route_tulis(): void
    {
        // Guest tidak boleh mengakses dashboard pengelola.
        $this->withSession([
            'survei.role' => 'tamu',
            'survei.nama' => 'Tamu Uji',
        ])->get(route('survei.dashboard.index'))
            ->assertForbidden();

        // Kepsek ditolak pada seluruh route manajemen/tulis (periode, pertanyaan, akun, aspek).
        $routeTerlarangKepsek = [
            'survei.dashboard.periode.index',
            'survei.dashboard.pertanyaan.index',
            'survei.dashboard.akun.index',
            'survei.dashboard.aspek.index',
            'survei.dashboard.target',
        ];

        foreach ($routeTerlarangKepsek as $namaRoute) {
            $route = Route::getRoutes()->getByName($namaRoute);
            $this->assertNotNull($route);
            $middleware = implode('|', $route->gatherMiddleware());
            $this->assertStringNotContainsString(
                'kepsek',
                $middleware,
                "Role kepsek tidak boleh diizinkan mengakses {$namaRoute}."
            );
        }

        // Humas tetap dibatasi: diizinkan periode & target, tetapi tidak aspek/akun/fasilitas sarpras.
        foreach (['survei.dashboard.periode.index', 'survei.dashboard.target'] as $diizinkanHumas) {
            $middleware = implode('|', Route::getRoutes()->getByName($diizinkanHumas)->gatherMiddleware());
            $this->assertStringContainsString('humas', $middleware);
            $this->assertStringContainsString('admin', $middleware);
        }

        foreach (['survei.dashboard.aspek.index', 'survei.dashboard.akun.index', 'survei.dashboard.sarpras.index'] as $terlarangHumas) {
            $middleware = implode('|', Route::getRoutes()->getByName($terlarangHumas)->gatherMiddleware());
            $this->assertStringNotContainsString('humas', $middleware);
            $this->assertStringContainsString('admin', $middleware);
        }
    }
}
