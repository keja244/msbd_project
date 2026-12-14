<?php

namespace Tests\Feature;

use App\Http\Middleware\RoleDatabaseConnection;
use App\Http\Middleware\SurveiRole;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PertanyaanTargetManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(SurveiRole::class);
        $this->withoutMiddleware(RoleDatabaseConnection::class);

        $this->siapkanSkemaIsolasi();
        $this->siapkanDataMaster();
    }

    public function test_form_tambah_menampilkan_lima_target_untuk_superadmin_dan_humas(): void
    {
        foreach (['admin', 'humas'] as $role) {
            $response = $this->withSession(['survei.role' => $role])
                ->get(route('survei.dashboard.pertanyaan.create'));

            $response->assertOk()
                ->assertSee('Siswa')
                ->assertSee('Guru')
                ->assertSee('Tenaga Kependidikan')
                ->assertSee('Orang Tua/Wali')
                ->assertSee('Masyarakat')
                ->assertSee('name="target_responden[]"', false);
        }
    }

    public function test_form_edit_pertanyaan_lama_menampilkan_fallback_tanpa_menyimpan_target(): void
    {
        DB::table('aspek_kategori')
            ->where('aspek_id', 1)
            ->where('survei_id', 1)
            ->update(['kategori_id' => 2]);

        $pertanyaanId = $this->buatPertanyaan();

        $response = $this->withSession(['survei.role' => 'admin'])
            ->get(route('survei.dashboard.pertanyaan.edit', $pertanyaanId));

        $response->assertOk();
        $html = $response->getContent();

        $this->assertMatchesRegularExpression(
            '/<input type="checkbox"\s+name="target_responden\[\]"\s+value="2"\s+checked/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<input type="checkbox"\s+name="target_responden\[\]"\s+value="3"\s+checked/s',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<input type="checkbox"\s+name="target_responden\[\]"\s+value="1"\s+checked/s',
            $html
        );
        $this->assertDatabaseCount('pertanyaan_target_responden', 0);
    }

    public function test_target_kosong_id_tidak_valid_dan_duplikat_ditolak(): void
    {
        $payloads = [
            [[], 'target_responden'],
            [[999], 'target_responden.0'],
            [[1, 1], 'target_responden.1'],
        ];

        foreach ($payloads as [$targets, $errorKey]) {
            $response = $this->withSession(['survei.role' => 'admin'])
                ->post(
                    route('survei.dashboard.pertanyaan.store'),
                    $this->payloadPertanyaan($targets)
                );

            $response->assertSessionHasErrors($errorKey);
        }

        $this->assertDatabaseCount('pertanyaan', 0);
        $this->assertDatabaseCount('pertanyaan_target_responden', 0);
    }

    public function test_superadmin_dapat_menyimpan_beberapa_target_sekaligus(): void
    {
        $response = $this->withSession(['survei.role' => 'admin'])
            ->post(
                route('survei.dashboard.pertanyaan.store'),
                $this->payloadPertanyaan([1, 3, 5])
            );

        $response->assertRedirect(route('survei.dashboard.pertanyaan.index', [
            'survei_id' => 1,
            'aspek_id' => 1,
        ]));
        $pertanyaanId = (int) DB::table('pertanyaan')->value('pertanyaan_id');

        $this->assertSame(
            [1, 3, 5],
            DB::table('pertanyaan_target_responden')
                ->where('pertanyaan_id', $pertanyaanId)
                ->orderBy('target_responden_id')
                ->pluck('target_responden_id')
                ->map(fn ($id) => (int) $id)
                ->all()
        );
    }

    public function test_edit_mengganti_relasi_target_dalam_satu_penyimpanan(): void
    {
        $pertanyaanId = $this->buatPertanyaan();
        DB::table('pertanyaan_target_responden')->insert([
            ['pertanyaan_id' => $pertanyaanId, 'target_responden_id' => 1],
            ['pertanyaan_id' => $pertanyaanId, 'target_responden_id' => 2],
        ]);

        $response = $this->withSession(['survei.role' => 'humas'])
            ->put(
                route('survei.dashboard.pertanyaan.update', $pertanyaanId),
                $this->payloadPertanyaan([4, 5])
            );

        $response->assertRedirect(route('survei.dashboard.pertanyaan.index', [
            'survei_id' => 1,
            'aspek_id' => 1,
        ]));
        $this->assertSame(
            [4, 5],
            DB::table('pertanyaan_target_responden')
                ->where('pertanyaan_id', $pertanyaanId)
                ->orderBy('target_responden_id')
                ->pluck('target_responden_id')
                ->map(fn ($id) => (int) $id)
                ->all()
        );
    }

    public function test_role_divisi_ditolak_mengirim_target_saat_tambah_maupun_edit(): void
    {
        $this->withSession(['survei.role' => 'kesiswaan'])
            ->post(
                route('survei.dashboard.pertanyaan.store'),
                $this->payloadPertanyaan([1])
            )
            ->assertForbidden();

        $this->withSession(['survei.role' => 'kurikulum'])
            ->put(
                route('survei.dashboard.pertanyaan.update', 99),
                $this->payloadPertanyaan([2])
            )
            ->assertForbidden();

        $this->assertDatabaseCount('pertanyaan', 0);
        $this->assertDatabaseCount('pertanyaan_target_responden', 0);
    }

    private function siapkanSkemaIsolasi(): void
    {
        Schema::create('survei', function (Blueprint $table) {
            $table->increments('survei_id');
            $table->string('judul_survei');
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
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->boolean('inti')->default(false);
            $table->boolean('aktif')->default(true);
            $table->softDeletes();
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
    }

    private function siapkanDataMaster(): void
    {
        DB::table('survei')->insert([
            'survei_id' => 1,
            'judul_survei' => 'Survei uji',
        ]);
        DB::table('aspek')->insert([
            'aspek_id' => 1,
            'nama_aspek' => 'Layanan',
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
            DB::table('target_responden')->insert([
                'kode' => $kode,
                'nama' => $nama,
            ]);
        }
    }

    private function payloadPertanyaan(array $targetIds): array
    {
        return [
            'survei_id' => 1,
            'aspek_id' => 1,
            'teks_pertanyaan' => 'Pertanyaan uji',
            'jenis' => 'Skala',
            'urutan' => 1,
            'target_responden' => $targetIds,
        ];
    }

    private function buatPertanyaan(): int
    {
        return (int) DB::table('pertanyaan')->insertGetId([
            'survei_id' => 1,
            'aspek_id' => 1,
            'teks_pertanyaan' => 'Pertanyaan lama',
            'jenis' => 'Skala',
            'urutan' => 1,
        ]);
    }
}
