<?php

namespace Tests\Feature;

use App\Http\Middleware\RoleDatabaseConnection;
use App\Http\Middleware\SurveiRole;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PeriodeManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(SurveiRole::class);
        $this->withoutMiddleware(RoleDatabaseConnection::class);

        $this->siapkanSkemaIsolasi();
        $this->siapkanDataMaster();
    }

    public function test_form_tambah_periode_menggunakan_radio_button_untuk_kategori_tertentu(): void
    {
        $response = $this->withSession(['survei.role' => 'admin'])
            ->get(route('survei.dashboard.periode.create'));

        $response->assertOk()
            ->assertSee('type="radio"', false)
            ->assertSee('name="kategori_ids[1][]"', false)
            ->assertSee('name="semua_kategori[1]"', false);
    }

    public function test_membuat_periode_dengan_satu_kategori_berhasil(): void
    {
        $response = $this->withSession(['survei.role' => 'admin'])
            ->post(route('survei.dashboard.periode.store'), $this->payloadPeriode([
                'aspek_ids' => [1],
                'kategori_ids' => [1 => [2]],
            ]));

        $response->assertRedirect(route('survei.dashboard.periode.index'))
            ->assertSessionHasNoErrors();

        $surveiId = (int) DB::table('survei')->value('survei_id');
        $this->assertGreaterThan(0, $surveiId);

        $this->assertDatabaseHas('aspek_kategori', [
            'survei_id' => $surveiId,
            'aspek_id' => 1,
            'kategori_id' => 2,
        ]);
    }

    public function test_membuat_periode_dengan_semua_kategori_berhasil(): void
    {
        $response = $this->withSession(['survei.role' => 'admin'])
            ->post(route('survei.dashboard.periode.store'), $this->payloadPeriode([
                'aspek_ids' => [1],
                'semua_kategori' => [1 => '1'],
            ]));

        $response->assertRedirect(route('survei.dashboard.periode.index'))
            ->assertSessionHasNoErrors();

        $surveiId = (int) DB::table('survei')->value('survei_id');
        $row = DB::table('aspek_kategori')
            ->where('survei_id', $surveiId)
            ->where('aspek_id', 1)
            ->first();

        $this->assertNotNull($row);
        $this->assertNull($row->kategori_id);
    }

    public function test_membuat_periode_dengan_lebih_dari_satu_kategori_ditolak_validasi_tanpa_500(): void
    {
        $response = $this->withSession(['survei.role' => 'admin'])
            ->from(route('survei.dashboard.periode.create'))
            ->post(route('survei.dashboard.periode.store'), $this->payloadPeriode([
                'aspek_ids' => [1],
                'kategori_ids' => [1 => [1, 2]],
            ]));

        $response->assertStatus(302)
            ->assertRedirect(route('survei.dashboard.periode.create'))
            ->assertSessionHasErrors('kategori_ids');

        $this->assertDatabaseCount('survei', 0);
        $this->assertDatabaseCount('aspek_kategori', 0);
    }

    public function test_membuat_periode_dengan_semua_kategori_dan_kategori_tertentu_bersamaan_ditolak(): void
    {
        $response = $this->withSession(['survei.role' => 'admin'])
            ->from(route('survei.dashboard.periode.create'))
            ->post(route('survei.dashboard.periode.store'), $this->payloadPeriode([
                'aspek_ids' => [1],
                'semua_kategori' => [1 => '1'],
                'kategori_ids' => [1 => [1]],
            ]));

        $response->assertStatus(302)
            ->assertSessionHasErrors('kategori_ids');

        $this->assertDatabaseCount('survei', 0);
        $this->assertDatabaseCount('aspek_kategori', 0);
    }

    public function test_mengedit_periode_dengan_satu_kategori_berhasil(): void
    {
        $surveiId = $this->buatPeriodeDenganRelasi(null);

        $response = $this->withSession(['survei.role' => 'admin'])
            ->put(route('survei.dashboard.periode.update', $surveiId), $this->payloadPeriode([
                'judul_survei' => 'Periode Diedit',
                'aspek_ids' => [1],
                'kategori_ids' => [1 => [3]],
            ]));

        $response->assertRedirect(route('survei.dashboard.periode.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('survei', [
            'survei_id' => $surveiId,
            'judul_survei' => 'Periode Diedit',
        ]);
        $this->assertDatabaseHas('aspek_kategori', [
            'survei_id' => $surveiId,
            'aspek_id' => 1,
            'kategori_id' => 3,
        ]);
    }

    public function test_mengedit_periode_dengan_lebih_dari_satu_kategori_ditolak_validasi_tanpa_500(): void
    {
        $surveiId = $this->buatPeriodeDenganRelasi(1);

        $response = $this->withSession(['survei.role' => 'admin'])
            ->from(route('survei.dashboard.periode.edit', $surveiId))
            ->put(route('survei.dashboard.periode.update', $surveiId), $this->payloadPeriode([
                'judul_survei' => 'Tidak Boleh Tersimpan',
                'aspek_ids' => [1],
                'kategori_ids' => [1 => [1, 2]],
            ]));

        $response->assertStatus(302)
            ->assertRedirect(route('survei.dashboard.periode.edit', $surveiId))
            ->assertSessionHasErrors('kategori_ids');

        $this->assertDatabaseHas('survei', [
            'survei_id' => $surveiId,
            'judul_survei' => 'Periode Awal',
        ]);
        $this->assertDatabaseHas('aspek_kategori', [
            'survei_id' => $surveiId,
            'aspek_id' => 1,
            'kategori_id' => 1,
        ]);
    }

    private function siapkanSkemaIsolasi(): void
    {
        Schema::create('survei', function (Blueprint $table) {
            $table->increments('survei_id');
            $table->string('judul_survei', 150);
            $table->text('deskripsi')->nullable();
            $table->string('tahun_ajaran', 20);
            $table->integer('semester');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('status', 20);
            $table->string('metode_ikm', 20);
            $table->integer('skala_min');
            $table->integer('skala_max');
            $table->decimal('faktor_konversi', 8, 2);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('aspek', function (Blueprint $table) {
            $table->increments('aspek_id');
            $table->string('nama_aspek', 100);
        });

        Schema::create('kategori_responden', function (Blueprint $table) {
            $table->increments('kategori_id');
            $table->string('nama', 100);
        });

        Schema::create('aspek_kategori', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('aspek_id');
            $table->integer('survei_id');
            $table->integer('kategori_id')->nullable();
            $table->unique(['aspek_id', 'survei_id'], 'uq_aspek_survei');
        });

        Schema::create('pertanyaan', function (Blueprint $table) {
            $table->increments('pertanyaan_id');
            $table->integer('survei_id');
            $table->integer('aspek_id');
            $table->softDeletes();
        });
    }

    private function siapkanDataMaster(): void
    {
        DB::table('aspek')->insert([
            ['aspek_id' => 1, 'nama_aspek' => 'Layanan Sekolah'],
            ['aspek_id' => 4, 'nama_aspek' => 'Sarana Prasarana'],
        ]);

        DB::table('kategori_responden')->insert([
            ['kategori_id' => 1, 'nama' => 'Siswa'],
            ['kategori_id' => 2, 'nama' => 'Guru & Tendik'],
            ['kategori_id' => 3, 'nama' => 'Masyarakat / Orang Tua'],
        ]);
    }

    private function payloadPeriode(array $override = []): array
    {
        return array_merge([
            'judul_survei' => 'Periode Uji Validasi',
            'deskripsi' => 'Deskripsi uji',
            'tahun_ajaran' => '2026/2027',
            'semester' => 1,
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2026-12-31',
            'status' => 'Arsip',
            'metode_ikm' => 'BOTH',
            'skala_min' => 1,
            'skala_max' => 4,
            'faktor_konversi' => 25,
        ], $override);
    }

    private function buatPeriodeDenganRelasi(?int $kategoriId): int
    {
        $surveiId = (int) DB::table('survei')->insertGetId(array_merge(
            $this->payloadPeriode(['judul_survei' => 'Periode Awal']),
            ['created_at' => now(), 'updated_at' => now()]
        ));

        DB::table('aspek_kategori')->insert([
            'survei_id' => $surveiId,
            'aspek_id' => 1,
            'kategori_id' => $kategoriId,
        ]);

        return $surveiId;
    }
}
