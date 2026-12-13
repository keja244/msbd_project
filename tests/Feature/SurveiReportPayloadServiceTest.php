<?php

namespace Tests\Feature;

use App\Services\SurveiReportPayloadService;
use App\Services\SurveiReportSnapshotService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SurveiReportPayloadServiceTest extends TestCase
{
    private string $cacheStore;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cacheStore = (string) config('cache.default');
        config([
            'cache.default' => 'database',
            'cache.stores.database.connection' => config('database.default'),
            'cache.stores.database.table' => 'cache',
        ]);

        $this->siapkanSkema();
        $this->siapkanData();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        $this->hapusSkema();
        config(['cache.default' => $this->cacheStore]);

        parent::tearDown();
    }

    public function test_status_aktif_dan_selesai_menghasilkan_tipe_laporan_yang_tepat(): void
    {
        $service = app(SurveiReportPayloadService::class);
        $sementara = $service->buatPayload(10, 'admin');

        $this->assertSame('temporary', $sementara['report']['type']);
        $this->assertSame('LAPORAN SEMENTARA', $sementara['report']['label']);
        $this->assertTrue($sementara['report']['data_may_change']);
        $this->assertNotEmpty($sementara['report']['data_as_of']);

        DB::table('survei')->where('survei_id', 10)->update(['status' => 'Selesai']);
        $final = $service->buatPayload(10, 'admin');

        $this->assertSame('final', $final['report']['type']);
        $this->assertSame('LAPORAN FINAL', $final['report']['label']);
        $this->assertFalse($final['report']['data_may_change']);
    }

    public function test_status_lain_dan_survei_soft_deleted_ditolak(): void
    {
        $service = app(SurveiReportPayloadService::class);

        try {
            $service->buatPayload(12, 'admin');
            $this->fail('Status Arsip seharusnya ditolak.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        DB::table('survei')->where('survei_id', 10)->update([
            'deleted_at' => now(),
        ]);

        try {
            $service->buatPayload(10, 'admin');
            $this->fail('Survei soft-deleted seharusnya ditolak.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_metrik_partisipasi_responden_dan_jawaban_dibedakan(): void
    {
        $payload = app(SurveiReportPayloadService::class)->buatPayload(
            10,
            'admin'
        );

        $this->assertSame(8, $payload['summary']['participations']['value']);
        $this->assertSame(6, $payload['summary']['scored_respondents']['value']);
        $this->assertSame(36, $payload['summary']['scored_answers']['value']);
        $this->assertSame(6, $payload['summary']['active_questions']['value']);
        $this->assertTrue($payload['summary']['participations']['available']);
        $this->assertSame(4.0, $payload['questions'][0]['average']);
        $this->assertSame(6, $payload['questions'][0]['respondents']);
        $this->assertSame(6, $payload['questions'][0]['answers']);
    }

    public function test_ikm_berbobot_dan_label_cakupan_aspek_terpilih_dipertahankan(): void
    {
        $service = app(SurveiReportPayloadService::class);
        $semuaAspek = $service->buatPayload(10, 'admin');
        $aspekTerpilih = $service->buatPayload(10, 'admin', [4]);

        $this->assertEqualsWithDelta(3.0, $semuaAspek['summary']['ikm']['value'], 0.00001);
        $this->assertEqualsWithDelta(3.0, $aspekTerpilih['summary']['ikm']['value'], 0.00001);
        $this->assertSame('aspek terpilih', $aspekTerpilih['summary']['ikm']['scope']);
        $this->assertCount(1, $aspekTerpilih['aspects']);
        $this->assertSame(12, $aspekTerpilih['aspects'][0]['answers']);
        $this->assertSame(6, $aspekTerpilih['aspects'][0]['respondents']);
    }

    public function test_periode_pembanding_adalah_selesai_terdekat_sebelum_tanggal_laporan(): void
    {
        $payload = app(SurveiReportPayloadService::class)->buatPayload(10, 'admin');

        $this->assertSame(9, $payload['summary']['comparison']['period']['survey_id']);
        $this->assertSame(
            [9, 10],
            array_column($payload['trends']['periods'], 'survey_id')
        );
        $this->assertNotContains(
            11,
            array_column($payload['trends']['periods'], 'survey_id')
        );
        $this->assertNotContains(
            12,
            array_column($payload['trends']['periods'], 'survey_id')
        );
    }

    public function test_role_mendapat_scope_server_side_yang_sesuai(): void
    {
        $service = app(SurveiReportPayloadService::class);

        foreach (['admin', 'humas', 'kepsek'] as $role) {
            $this->assertSame([4, 5, 7], $service->resolveAspekAkses($role));
        }

        $this->assertSame([4], $service->resolveAspekAkses('sarpras'));
        $this->assertSame([5], $service->resolveAspekAkses('kesiswaan'));
        $this->assertSame([7], $service->resolveAspekAkses('kurikulum'));

        $this->assertSame(
            [4],
            array_column(
                app(SurveiReportPayloadService::class)
                    ->buatPayload(10, 'sarpras')['filters']['aspects'],
                'id'
            )
        );

        try {
            $service->resolveAspekAkses('siswa');
            $this->fail('Role tanpa akses pengelola harus ditolak.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        try {
            $service->buatPayload(10, 'sarpras', [5]);
            $this->fail('Permintaan aspek di luar scope harus ditolak.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_role_divisi_tidak_mendapat_total_partisipasi_lintas_scope(): void
    {
        $payload = app(SurveiReportPayloadService::class)->buatPayload(
            10,
            'sarpras'
        );

        $this->assertNull($payload['summary']['participations']['value']);
        $this->assertFalse($payload['summary']['participations']['available']);
        $this->assertSame(
            'not_available_under_division_privileges',
            $payload['summary']['participations']['reason']
        );
        $this->assertSame(6, $payload['summary']['scored_respondents']['value']);
    }

    public function test_kelompok_kecil_menyebabkan_suppression_komplementer(): void
    {
        DB::table('jawaban')
            ->where('survei_id', 10)
            ->whereIn('pertanyaan_id', [1071])
            ->whereIn('partisipasi_id', [1005, 1006])
            ->delete();

        $payload = app(SurveiReportPayloadService::class)->buatPayload(10, 'admin');
        $aspect = collect($payload['aspects'])
            ->firstWhere('aspect_id', 7);

        $this->assertTrue($aspect['suppressed']);
        $this->assertNull($aspect['average']);
        $this->assertNull($aspect['respondents']);
        $this->assertNull($aspect['answers']);
        $this->assertSame([], array_values(array_filter(
            $payload['questions'],
            fn ($question) => $question['aspect_id'] === 7
        )));
        $this->assertNull($payload['summary']['ikm']['value']);
        $this->assertNull($payload['summary']['scored_answers']['value']);
        $this->assertTrue($payload['trends']['suppressed']);
        $this->assertSame([], $payload['trends']['periods']);
        $this->assertSame([], $payload['ranking']['aspects']);
        $this->assertSame([], $payload['recommendations']);
    }

    public function test_kategori_kecil_menyembunyikan_seluruh_matriks_dan_totalnya(): void
    {
        for ($participant = 10; $participant <= 13; $participant++) {
            $partisipasiId = 1000 + $participant;
            DB::table('partisipasi')->insert([
                'partisipasi_id' => $partisipasiId,
                'survei_id' => 10,
                'kategori_id' => 2,
                'nama_responden' => 'PRIVATE_CATEGORY_PERSON',
                'no_hp' => '08123456789',
                'identitas_hash' => 'private-hash',
                'ip_address' => '192.0.2.1',
                'saran' => 'PRIVATE_SUGGESTION',
            ]);

            foreach ([4, 5, 7] as $aspectId) {
                foreach ([1, 2] as $questionOrder) {
                    $questionId = 1000 + ($aspectId * 10) + $questionOrder;
                    DB::table('jawaban')->insert([
                        'jawaban_id' => 2000 + ($participant * 10)
                            + ($aspectId * 2) + $questionOrder,
                        'survei_id' => 10,
                        'partisipasi_id' => $partisipasiId,
                        'pertanyaan_id' => $questionId,
                        'kategori_id' => 2,
                        'skor' => 3,
                        'isian' => 'PRIVATE_FREE_TEXT',
                    ]);
                }
            }
        }

        $categories = app(SurveiReportPayloadService::class)
            ->buatPayload(10, 'admin')['categories'];

        $this->assertTrue($categories['suppressed']);
        $this->assertTrue($categories['complementary_suppression']);
        $this->assertSame([], $categories['groups']);
        $this->assertSame([], $categories['matrix']);
    }

    public function test_payload_tidak_memuat_pii_atau_teks_bebas(): void
    {
        $json = json_encode(
            app(SurveiReportPayloadService::class)->buatPayload(10, 'admin'),
            JSON_THROW_ON_ERROR
        );

        foreach ([
            'PRIVATE_RESPONDENT',
            'PRIVATE_HASH',
            'PRIVATE_IP',
            'PRIVATE_SUGGESTION',
            'PRIVATE_FREE_TEXT',
            'nama_responden',
            'identitas_hash',
            'ip_address',
            'no_hp',
            'saran',
            'isian',
            'user_id',
        ] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $json);
        }
    }

    public function test_snapshot_terikat_pemilik_dan_mengembalikan_payload_yang_sama(): void
    {
        $service = app(SurveiReportSnapshotService::class);
        $snapshot = $service->buatSnapshot(10, 55, 'admin');
        $token = $snapshot['token'];

        $this->assertSame(64, strlen($token));
        $this->assertSame(
            $snapshot['payload'],
            $service->ambilSnapshot($token, 55, 'admin')
        );

        try {
            $service->ambilSnapshot($token, 56, 'admin');
            $this->fail('Snapshot tidak boleh dibaca pengguna lain.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_snapshot_kedaluwarsa_ditolak(): void
    {
        Carbon::setTestNow(now());
        $service = app(SurveiReportSnapshotService::class);
        $token = $service->buatSnapshot(10, 55, 'admin')['token'];

        Carbon::setTestNow(now()->addSeconds(SurveiReportSnapshotService::TTL_SECONDS + 1));

        try {
            $service->ambilSnapshot($token, 55, 'admin');
            $this->fail('Snapshot kedaluwarsa harus ditolak.');
        } catch (HttpException $exception) {
            $this->assertSame(410, $exception->getStatusCode());
        }
    }

    public function test_snapshot_menolak_perubahan_role_scope_dan_status_survei(): void
    {
        $snapshotService = app(SurveiReportSnapshotService::class);

        $adminToken = $snapshotService->buatSnapshot(10, 55, 'admin')['token'];

        try {
            $snapshotService->ambilSnapshot($adminToken, 55, 'humas');
            $this->fail('Perubahan role harus menolak snapshot.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $sarprasToken = $snapshotService
            ->buatSnapshot(10, 55, 'sarpras')['token'];
        DB::table('role_aspek')->where('role_id', 3)->delete();
        DB::table('role_aspek')->insert([
            'role_id' => 3,
            'aspek_id' => 5,
        ]);

        try {
            $snapshotService->ambilSnapshot($sarprasToken, 55, 'sarpras');
            $this->fail('Perubahan scope harus menolak snapshot.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        DB::table('role_aspek')->where('role_id', 3)->delete();
        DB::table('role_aspek')->insert([
            'role_id' => 3,
            'aspek_id' => 4,
        ]);

        $statusToken = $snapshotService
            ->buatSnapshot(10, 55, 'admin')['token'];
        DB::table('survei')->where('survei_id', 10)->update([
            'status' => 'Selesai',
        ]);

        try {
            $snapshotService->ambilSnapshot($statusToken, 55, 'admin');
            $this->fail('Perubahan status survei harus menolak snapshot.');
        } catch (HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }
    }

    public function test_snapshot_menolak_cache_array_dan_membangun_payload_server_side(): void
    {
        $snapshotService = app(SurveiReportSnapshotService::class);

        config(['cache.default' => 'array']);
        try {
            $snapshotService->buatSnapshot(10, 55, 'admin');
            $this->fail('Cache array tidak boleh dipakai untuk snapshot.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('persisten', $exception->getMessage());
        }

        config(['cache.default' => 'database']);
        $snapshot = $snapshotService->buatSnapshot(10, 55, 'admin');
        $json = json_encode($snapshot['payload'], JSON_THROW_ON_ERROR);

        $this->assertStringNotContainsString('user_id', $json);
        $this->assertStringNotContainsString('PRIVATE_RESPONDENT', $json);
    }

    private function siapkanSkema(): void
    {
        foreach ([
            'v_jawaban_sarpras',
            'v_jawaban_kesiswaan',
            'v_jawaban_kurikulum',
            'v_pertanyaan_sarpras',
            'v_pertanyaan_kesiswaan',
            'v_pertanyaan_kurikulum',
        ] as $view) {
            DB::statement("DROP VIEW IF EXISTS {$view}");
        }

        foreach ([
            'cache',
            'jawaban',
            'partisipasi',
            'pertanyaan',
            'kategori_responden',
            'role_aspek',
            'roles',
            'aspek',
            'survei',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('survei', function (Blueprint $table) {
            $table->integer('survei_id')->primary();
            $table->string('judul_survei');
            $table->string('tahun_ajaran');
            $table->integer('semester');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('status');
            $table->timestamp('deleted_at')->nullable();
            $table->string('metode_ikm')->default('BOTH');
            $table->integer('skala_min')->default(1);
            $table->integer('skala_max')->default(4);
            $table->decimal('faktor_konversi', 6, 2)->default(25);
        });

        Schema::create('aspek', function (Blueprint $table) {
            $table->integer('aspek_id')->primary();
            $table->string('nama_aspek');
            $table->decimal('bobot', 5, 2);
            $table->boolean('bersama')->default(true);
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->integer('role_id')->primary();
            $table->string('nama_role');
        });

        Schema::create('role_aspek', function (Blueprint $table) {
            $table->integer('role_id');
            $table->integer('aspek_id');
        });

        Schema::create('kategori_responden', function (Blueprint $table) {
            $table->integer('kategori_id')->primary();
            $table->string('nama');
        });

        Schema::create('pertanyaan', function (Blueprint $table) {
            $table->integer('pertanyaan_id')->primary();
            $table->integer('survei_id');
            $table->integer('aspek_id');
            $table->text('teks_pertanyaan');
            $table->string('jenis');
            $table->integer('urutan');
            $table->boolean('aktif');
            $table->timestamp('deleted_at')->nullable();
        });

        Schema::create('partisipasi', function (Blueprint $table) {
            $table->integer('partisipasi_id')->primary();
            $table->integer('survei_id');
            $table->integer('kategori_id');
            $table->string('jenis_responden_eksternal')->nullable();
            $table->string('nama_responden')->nullable();
            $table->string('no_hp')->nullable();
            $table->string('identitas_hash')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('saran')->nullable();
        });

        Schema::create('jawaban', function (Blueprint $table) {
            $table->integer('jawaban_id')->primary();
            $table->integer('survei_id');
            $table->integer('partisipasi_id');
            $table->integer('pertanyaan_id');
            $table->integer('kategori_id');
            $table->integer('skor')->nullable();
            $table->text('isian')->nullable();
        });

        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value');
            $table->integer('expiration')->index();
        });

        foreach ([['sarpras', 4], ['kesiswaan', 5], ['kurikulum', 7]] as [$role, $aspectId]) {
            DB::statement(
                "CREATE VIEW v_pertanyaan_{$role} AS SELECT * FROM pertanyaan WHERE aspek_id = {$aspectId}"
            );
            DB::statement(
                "CREATE VIEW v_jawaban_{$role} AS
                 SELECT j.jawaban_id, j.partisipasi_id, j.pertanyaan_id, j.survei_id,
                        j.skor, pa.kategori_id, pa.jenis_responden_eksternal
                 FROM jawaban j
                 JOIN pertanyaan p ON p.pertanyaan_id = j.pertanyaan_id
                 JOIN partisipasi pa ON pa.partisipasi_id = j.partisipasi_id
                 WHERE p.aspek_id = {$aspectId}"
            );
        }
    }

    private function siapkanData(): void
    {
        DB::table('survei')->insert([
            $this->survey(9, '2026-10-01', 'Selesai'),
            $this->survey(10, '2026-12-01', 'Aktif'),
            $this->survey(11, '2027-01-01', 'Selesai'),
            $this->survey(12, '2026-11-01', 'Arsip'),
        ]);

        DB::table('aspek')->insert([
            ['aspek_id' => 4, 'nama_aspek' => 'Sarpras', 'bobot' => 2, 'bersama' => true],
            ['aspek_id' => 5, 'nama_aspek' => 'Kesiswaan', 'bobot' => 1, 'bersama' => true],
            ['aspek_id' => 7, 'nama_aspek' => 'Kurikulum', 'bobot' => 1, 'bersama' => true],
        ]);

        DB::table('roles')->insert([
            ['role_id' => 1, 'nama_role' => 'Super Admin'],
            ['role_id' => 2, 'nama_role' => 'Humas'],
            ['role_id' => 3, 'nama_role' => 'Sarpras'],
            ['role_id' => 4, 'nama_role' => 'Kesiswaan'],
            ['role_id' => 5, 'nama_role' => 'Kurikulum'],
            ['role_id' => 9, 'nama_role' => 'Kepala Sekolah'],
        ]);

        $roleAspects = [];
        foreach ([1, 2] as $roleId) {
            foreach ([4, 5, 7] as $aspectId) {
                $roleAspects[] = ['role_id' => $roleId, 'aspek_id' => $aspectId];
            }
        }
        foreach ([[3, 4], [4, 5], [5, 7]] as [$roleId, $aspectId]) {
            $roleAspects[] = ['role_id' => $roleId, 'aspek_id' => $aspectId];
        }
        DB::table('role_aspek')->insert($roleAspects);

        DB::table('kategori_responden')->insert([
            ['kategori_id' => 1, 'nama' => 'Siswa'],
            ['kategori_id' => 2, 'nama' => 'Guru'],
            ['kategori_id' => 3, 'nama' => 'Eksternal'],
        ]);

        $questionIds = [];
        foreach ([9, 10] as $surveyId) {
            foreach ([4, 5, 7] as $aspectId) {
                foreach ([1, 2] as $order) {
                    $questionId = $this->questionId($surveyId, $aspectId, $order);
                    $questionIds[$surveyId][$aspectId][$order] = $questionId;
                    DB::table('pertanyaan')->insert([
                        'pertanyaan_id' => $questionId,
                        'survei_id' => $surveyId,
                        'aspek_id' => $aspectId,
                        'teks_pertanyaan' => "Question {$surveyId}-{$aspectId}-{$order}",
                        'jenis' => 'Skala',
                        'urutan' => $order,
                        'aktif' => true,
                        'deleted_at' => null,
                    ]);
                }
            }
        }

        $participants = [];
        $answers = [];
        foreach ([9, 10] as $surveyId) {
            $participantIndexes = $surveyId === 10
                ? range(1, 8)
                : range(1, 6);

            foreach ($participantIndexes as $index) {
                $participantId = $surveyId * 100 + $index;
                $participants[] = [
                    'partisipasi_id' => $participantId,
                    'survei_id' => $surveyId,
                    'kategori_id' => 1,
                    'nama_responden' => 'PRIVATE_RESPONDENT_'.$participantId,
                    'no_hp' => 'PRIVATE_PHONE',
                    'identitas_hash' => 'PRIVATE_HASH',
                    'ip_address' => 'PRIVATE_IP',
                    'saran' => 'PRIVATE_SUGGESTION',
                ];

                if ($surveyId === 10 && $index > 6) {
                    continue;
                }

                foreach ([4, 5, 7] as $aspectId) {
                    foreach ([1, 2] as $order) {
                        $answers[] = [
                            'jawaban_id' => count($answers) + 1,
                            'survei_id' => $surveyId,
                            'partisipasi_id' => $participantId,
                            'pertanyaan_id' => $questionIds[$surveyId][$aspectId][$order],
                            'kategori_id' => 1,
                            'skor' => $surveyId === 10
                                ? ($order === 1 ? 4 : 2)
                                : 2,
                            'isian' => 'PRIVATE_FREE_TEXT',
                        ];
                    }
                }
            }
        }

        $answers[] = [
            'jawaban_id' => count($answers) + 1,
            'survei_id' => 10,
            'partisipasi_id' => 1007,
            'pertanyaan_id' => $questionIds[10][4][1],
            'kategori_id' => 1,
            'skor' => null,
            'isian' => 'PRIVATE_FREE_TEXT',
        ];

        DB::table('partisipasi')->insert($participants);
        DB::table('jawaban')->insert($answers);
    }

    private function survey(int $id, string $startDate, string $status): array
    {
        return [
            'survei_id' => $id,
            'judul_survei' => "Survey {$id}",
            'tahun_ajaran' => '2026/2027',
            'semester' => 1,
            'tanggal_mulai' => $startDate,
            'tanggal_selesai' => $startDate,
            'status' => $status,
            'deleted_at' => null,
            'metode_ikm' => 'BOTH',
            'skala_min' => 1,
            'skala_max' => 4,
            'faktor_konversi' => 25,
        ];
    }

    private function questionId(int $surveyId, int $aspectId, int $order): int
    {
        return ($surveyId * 100) + ($aspectId * 10) + $order;
    }

    private function hapusSkema(): void
    {
        foreach ([
            'v_jawaban_sarpras',
            'v_jawaban_kesiswaan',
            'v_jawaban_kurikulum',
            'v_pertanyaan_sarpras',
            'v_pertanyaan_kesiswaan',
            'v_pertanyaan_kurikulum',
        ] as $view) {
            DB::statement("DROP VIEW IF EXISTS {$view}");
        }

        foreach ([
            'cache',
            'jawaban',
            'partisipasi',
            'pertanyaan',
            'kategori_responden',
            'role_aspek',
            'roles',
            'aspek',
            'survei',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
}
