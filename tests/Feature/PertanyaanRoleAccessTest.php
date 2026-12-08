<?php

namespace Tests\Feature;

use App\Http\Controllers\Survei\PertanyaanController;
use App\Http\Middleware\SurveiRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Mockery;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PertanyaanRoleAccessTest extends TestCase
{
    public function test_sidebar_admin_hanya_menampilkan_menu_pertanyaan_umum(): void
    {
        $html = $this->renderSidebar('admin');

        $this->assertMenuRoute($html, 'survei.dashboard.pertanyaan.index');
        $this->assertStringNotContainsString('Pertanyaan Sarpras', $html);
    }

    public function test_sidebar_humas_hanya_menampilkan_menu_pertanyaan_umum(): void
    {
        $html = $this->renderSidebar('humas');

        $this->assertMenuRoute($html, 'survei.dashboard.pertanyaan.index');
        $this->assertStringNotContainsString('Pertanyaan Sarpras', $html);
    }

    public function test_sidebar_sarpras_hanya_menampilkan_menu_pertanyaan_sarpras(): void
    {
        $html = $this->renderSidebar('sarpras');

        $this->assertMenuRoute($html, 'survei.dashboard.sarpras.pertanyaan');
        $this->assertStringNotContainsString(
            'href="'.route('survei.dashboard.pertanyaan.index').'"',
            $html
        );
    }

    public function test_sidebar_kesiswaan_dan_kurikulum_menampilkan_pertanyaan_umum(): void
    {
        foreach (['kesiswaan', 'kurikulum'] as $role) {
            $html = $this->renderSidebar($role);

            $this->assertMenuRoute($html, 'survei.dashboard.pertanyaan.index');
            $this->assertStringNotContainsString('Pertanyaan Sarpras', $html);
        }
    }

    public function test_route_pertanyaan_umum_mengecualikan_sarpras_di_backend(): void
    {
        $route = Route::getRoutes()->getByName('survei.dashboard.pertanyaan.index');

        $this->assertNotNull($route);
        $this->assertContains(
            SurveiRole::class.':admin,humas,kurikulum,kesiswaan',
            $route->gatherMiddleware()
        );
    }

    public function test_route_pertanyaan_sarpras_hanya_mengizinkan_role_sarpras(): void
    {
        $route = Route::getRoutes()->getByName('survei.dashboard.sarpras.pertanyaan');

        $this->assertNotNull($route);
        $middleware = $route->gatherMiddleware();
        $this->assertContains(SurveiRole::class.':sarpras', $middleware);
        $this->assertNotContains(SurveiRole::class.':sarpras,admin', $middleware);
    }

    public function test_admin_dan_humas_mendapatkan_semua_aspek_dari_controller(): void
    {
        $query = Mockery::mock();
        $query->shouldReceive('pluck')
            ->twice()
            ->with('aspek_id')
            ->andReturn(collect([1, 4, 5, 7]));
        DB::shouldReceive('table')->twice()->with('aspek')->andReturn($query);

        foreach (['admin', 'humas'] as $role) {
            session(['survei.role' => $role]);

            $this->assertSame([1, 4, 5, 7], $this->aspekIdsPengelola());
        }
    }

    public function test_kesiswaan_dan_kurikulum_menggunakan_scope_role_aspek(): void
    {
        foreach ([
            'kesiswaan' => ['Kesiswaan', [5]],
            'kurikulum' => ['Kurikulum', [7]],
        ] as $role => [$namaRole, $aspekIds]) {
            $query = Mockery::mock();
            $query->shouldReceive('join')
                ->once()
                ->with('roles as r', 'r.role_id', '=', 'ra.role_id')
                ->andReturnSelf();
            $query->shouldReceive('where')
                ->once()
                ->with('r.nama_role', $namaRole)
                ->andReturnSelf();
            $query->shouldReceive('pluck')
                ->once()
                ->with('ra.aspek_id')
                ->andReturn(collect($aspekIds));
            DB::shouldReceive('table')
                ->once()
                ->with('role_aspek as ra')
                ->andReturn($query);

            session(['survei.role' => $role]);

            $this->assertSame($aspekIds, $this->aspekIdsPengelola());
        }
    }

    public function test_sarpras_ditolak_dari_controller_pertanyaan_umum(): void
    {
        session(['survei.role' => 'sarpras']);

        $this->expectException(HttpException::class);
        $this->aspekIdsPengelola();
    }

    private function renderSidebar(string $role): string
    {
        session([
            'survei.role' => $role,
            'survei.nama' => 'Pengguna Uji',
        ]);

        return view('survei.layout.partials.sidebar')->render();
    }

    private function assertMenuRoute(string $html, string $routeName): void
    {
        $this->assertStringContainsString('href="'.route($routeName).'"', $html);
    }

    private function aspekIdsPengelola(): array
    {
        $method = new \ReflectionMethod(PertanyaanController::class, 'aspekIdsPengelola');
        $method->setAccessible(true);

        return $method->invoke(new PertanyaanController());
    }
}
