<?php

namespace Tests\Feature;

use App\Services\SurveiReportSnapshotService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SurveiReportPreviewTest extends TestCase
{
    private string $tempSqlitePath = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempSqlitePath = sys_get_temp_dir()
            .DIRECTORY_SEPARATOR
            .'survei_report_preview_'.uniqid('', true).'.sqlite';
        touch($this->tempSqlitePath);

        $sqliteMemory = config('database.connections.sqlite');
        $sqliteFile = array_merge($sqliteMemory, [
            'database' => $this->tempSqlitePath,
        ]);

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => $sqliteFile,
            'database.connections.mysql_auth' => $sqliteMemory,
            'database.connections.mysql_super_admin' => $sqliteFile,
            'database.connections.mysql_humas' => $sqliteFile,
            'database.connections.mysql_kepsek' => $sqliteFile,
            'database.connections.mysql_sarpras' => $sqliteFile,
            'cache.default' => 'database',
            'cache.stores.database.connection' => 'mysql_auth',
            'cache.stores.database.table' => 'cache',
        ]);

        foreach (['sqlite', 'mysql_auth', 'mysql_super_admin', 'mysql_humas', 'mysql_kepsek', 'mysql_sarpras'] as $connection) {
            DB::purge($connection);
        }

        $this->siapkanSkemaAutentikasi();
        $this->siapkanDataAutentikasi();
        $this->siapkanSkemaLaporan('sqlite');
        $this->siapkanDataLaporan('sqlite');
    }

    protected function tearDown(): void
    {
        foreach (['sqlite', 'mysql_super_admin', 'mysql_humas', 'mysql_kepsek', 'mysql_sarpras'] as $connection) {
            DB::purge($connection);
        }

        if ($this->tempSqlitePath !== '' && is_file($this->tempSqlitePath)) {
            @unlink($this->tempSqlitePath);
        }

        parent::tearDown();
    }

    public function test_filter_preview_dapat_diakses_pengelola_dan_role_lain_ditolak(): void
    {
        $this->withSession($this->sesi('kepsek'))
            ->get(route('survei.dashboard.laporan.preview'))
            ->assertOk()
            ->assertSee('Pratinjau')
            ->assertSee('Aspek laporan');

        $this->withSession($this->sesi('siswa'))
            ->get(route('survei.dashboard.laporan.preview'))
            ->assertForbidden();
    }

    public function test_filter_preview_divisi_hanya_menampilkan_aspek_dalam_scope(): void
    {
        $this->withSession($this->sesi('sarpras'))
            ->get(route('survei.dashboard.laporan.preview'))
            ->assertOk()
            ->assertSee('Sarana dan Prasarana')
            ->assertDontSee('Kesiswaan')
            ->assertDontSee('Kurikulum');
    }

    public function test_preview_dibuat_dari_snapshot_dan_menampilkan_laporan_sementara(): void
    {
        $response = $this->withSession($this->sesi('admin'))
            ->post(route('survei.dashboard.laporan.preview.store'), [
                'survei_id' => 10,
                'aspek_ids' => [4, 5, 7],
            ]);

        $response->assertRedirect();
        $snapshotUrl = $response->headers->get('Location');
        $this->assertIsString($snapshotUrl);
        $this->assertMatchesRegularExpression(
            '/\/survei\/dashboard\/laporan\/preview\/[a-f0-9]{64}$/',
            (string) parse_url($snapshotUrl, PHP_URL_PATH)
        );

        $this->withSession($this->sesi('admin'))
            ->get($snapshotUrl)
            ->assertOk()
            ->assertSee('LAPORAN SEMENTARA')
            ->assertSee('berlaku selama 15 menit')
            ->assertSee('Ringkasan utama')
            ->assertSee('Hasil per aspek')
            ->assertSee('Hasil per pertanyaan')
            ->assertSee('Tren antarperiode')
            ->assertSee('Perbandingan kategori responden')
            ->assertSee('Ranking dan prioritas aspek')
            ->assertSee('Rekomendasi')
            ->assertSee('Metodologi')
            ->assertDontSee('PRIVATE_RESPONDENT')
            ->assertDontSee('PRIVATE_FREE_TEXT');
    }

    public function test_preview_laporan_selesai_menampilkan_label_final(): void
    {
        $response = $this->withSession($this->sesi('humas'))
            ->post(route('survei.dashboard.laporan.preview.store'), [
                'survei_id' => 9,
                'aspek_ids' => [4, 5, 7],
            ]);

        $response->assertRedirect();
        $this->withSession($this->sesi('humas'))
            ->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('LAPORAN FINAL')
            ->assertDontSee('LAPORAN SEMENTARA');
    }

    public function test_pdf_export_menghasilkan_pdf_a4_dari_snapshot_dengan_label_yang_benar(): void
    {
        foreach ([
            [10, 'admin', 1, 'LAPORAN SEMENTARA'],
            [9, 'humas', 2, 'LAPORAN FINAL'],
        ] as [$surveyId, $role, $ownerId, $label]) {
            $previewResponse = $this->withSession($this->sesi($role))
                ->post(route('survei.dashboard.laporan.preview.store'), [
                    'survei_id' => $surveyId,
                    'aspek_ids' => [4, 5, 7],
                ]);
            $previewResponse->assertRedirect();
            $token = basename((string) parse_url(
                (string) $previewResponse->headers->get('Location'),
                PHP_URL_PATH
            ));

            $previewResponse = $this->withSession($this->sesi($role))
                ->get(route('survei.dashboard.laporan.preview.snapshot', [
                    'token' => $token,
                ]));
            $previewResponse->assertOk()->assertSee($label);

            $payload = app(SurveiReportSnapshotService::class)->ambilSnapshot(
                $token,
                $ownerId,
                $role
            );
            $html = view('survei.pengelola.laporan.pdf', [
                'payload' => $payload,
                'printedAt' => '01-01-2027 12:00:00',
            ])->render();

            foreach ([
                'Ringkasan utama',
                'IKM',
                'Hasil per aspek',
                'Hasil per pertanyaan',
                'Tren antarperiode',
                'Perbandingan kategori responden',
                'Ranking dan prioritas aspek',
                'Rekomendasi',
                'Metodologi',
                $label,
                '01-01-2027 12:00:00',
            ] as $expectedText) {
                $this->assertStringContainsString($expectedText, $html);
            }
            foreach ([
                'PRIVATE_RESPONDENT',
                'PRIVATE_PHONE',
                'PRIVATE_HASH',
                'PRIVATE_IP',
                'PRIVATE_SUGGESTION',
                'PRIVATE_FREE_TEXT',
            ] as $privateValue) {
                $this->assertStringNotContainsString($privateValue, $html);
            }

            $pdfResponse = $this->withSession($this->sesi($role))
                ->get(route('survei.dashboard.laporan.preview.pdf', [
                    'token' => $token,
                ]));
            $pdfResponse->assertOk()
                ->assertHeader('content-type', 'application/pdf')
                ->assertHeader('x-content-type-options', 'nosniff');
            $this->assertStringContainsString(
                'no-store',
                strtolower((string) $pdfResponse->headers->get('cache-control'))
            );
            $contentDisposition = (string) $pdfResponse->headers->get(
                'content-disposition'
            );
            $this->assertMatchesRegularExpression(
                '/filename="?laporan-survey-'.$surveyId.'-\d{8}-\d{6}\.pdf"?/',
                $contentDisposition
            );
            $this->assertStringNotContainsString($token, $contentDisposition);

            $pdf = $pdfResponse->getContent();
            $this->assertIsString($pdf);
            $this->assertStringStartsWith('%PDF-', $pdf);
            $this->assertStringContainsString('%%EOF', substr($pdf, -64));
            $this->assertGreaterThan(1000, strlen($pdf));
            $this->assertMatchesRegularExpression(
                '/\/MediaBox\s+\[\s*0\.000\s+0\.000\s+841\.890\s+595\.280\s*\]/',
                $pdf
            );
            $this->assertDoesNotMatchRegularExpression(
                '/PRIVATE_(?:RESPONDENT|PHONE|HASH|IP|SUGGESTION|FREE_TEXT)/',
                $pdf
            );
        }
    }

    public function test_pdf_route_menolak_token_tidak_valid_pemilik_lain_dan_role_berubah(): void
    {
        $this->withSession($this->sesi('admin'))
            ->get(route('survei.dashboard.laporan.preview.pdf', [
                'token' => str_repeat('a', 64),
            ]))
            ->assertStatus(410);

        $previewResponse = $this->withSession($this->sesi('admin'))
            ->post(route('survei.dashboard.laporan.preview.store'), [
                'survei_id' => 10,
                'aspek_ids' => [4, 5, 7],
            ]);
        $token = basename((string) parse_url(
            (string) $previewResponse->headers->get('Location'),
            PHP_URL_PATH
        ));

        $this->withSession($this->sesi('admin-lain'))
            ->get(route('survei.dashboard.laporan.preview.pdf', [
                'token' => $token,
            ]))
            ->assertForbidden();

        DB::connection('mysql_auth')
            ->table('users')
            ->where('user_id', 1)
            ->update(['role_id' => 2]);

        $this->withSession([
            'survei.user_id' => 1,
            'survei.role' => 'humas',
            'survei.nama' => 'Test Operator',
        ])->get(route('survei.dashboard.laporan.preview.pdf', [
            'token' => $token,
        ]))->assertForbidden();
    }

    public function test_snapshot_kedaluwarsa_menampilkan_halaman_410_yang_sama(): void
    {
        $token = $this->buatTokenSnapshot();
        $metadataKey = $this->snapshotCacheKey($token, 'metadata');
        $metadata = Cache::store('database')->get($metadataKey);
        $this->assertIsArray($metadata);
        $metadata['expires_at'] = Carbon::now()->subSecond()->toIso8601String();
        Cache::store('database')->put($metadataKey, $metadata, 900);

        $this->assertHalamanSnapshotKedaluwarsa($token);
    }

    public function test_metadata_snapshot_yang_hilang_menampilkan_halaman_410_yang_sama(): void
    {
        $token = $this->buatTokenSnapshot();
        Cache::store('database')->forget(
            $this->snapshotCacheKey($token, 'metadata')
        );

        $this->assertHalamanSnapshotKedaluwarsa($token);
    }

    public function test_payload_snapshot_yang_hilang_menampilkan_halaman_410_yang_sama(): void
    {
        $token = $this->buatTokenSnapshot();
        Cache::store('database')->forget(
            $this->snapshotCacheKey($token, 'payload')
        );

        $this->assertHalamanSnapshotKedaluwarsa($token);
    }

    public function test_snapshot_yang_tidak_ditemukan_menampilkan_halaman_410_yang_sama(): void
    {
        $this->assertHalamanSnapshotKedaluwarsa(str_repeat('a', 64));
    }

    public function test_snapshot_preview_dibatasi_ke_pemilik_aslinya(): void
    {
        $response = $this->withSession($this->sesi('admin'))
            ->post(route('survei.dashboard.laporan.preview.store'), [
                'survei_id' => 10,
                'aspek_ids' => [4, 5, 7],
            ]);

        $snapshotUrl = $response->headers->get('Location');

        $this->withSession($this->sesi('admin-lain'))
            ->get($snapshotUrl)
            ->assertForbidden();
    }

    public function test_role_divisi_ditolak_meminta_aspek_di_luar_scope(): void
    {
        $this->withSession($this->sesi('sarpras'))
            ->post(route('survei.dashboard.laporan.preview.store'), [
                'survei_id' => 10,
                'aspek_ids' => [5],
            ])
            ->assertForbidden();
    }

    public function test_role_divisi_dapat_membuat_snapshot_preview_dalam_scope(): void
    {
        $response = $this->withSession($this->sesi('sarpras'))
            ->post(route('survei.dashboard.laporan.preview.store'), [
                'survei_id' => 10,
                'aspek_ids' => [4],
            ]);

        $response->assertRedirect();
        $this->assertMatchesRegularExpression(
            '/\/survei\/dashboard\/laporan\/preview\/[a-f0-9]{64}$/',
            (string) parse_url(
                (string) $response->headers->get('Location'),
                PHP_URL_PATH
            )
        );
    }

    public function test_preview_tidak_merender_aspek_yang_terkena_suppression(): void
    {
        DB::table('jawaban')
            ->where('survei_id', 10)
            ->where('pertanyaan_id', 1041)
            ->whereIn('partisipasi_id', [1001, 1002])
            ->delete();

        $response = $this->withSession($this->sesi('admin'))
            ->post(route('survei.dashboard.laporan.preview.store'), [
                'survei_id' => 10,
                'aspek_ids' => [4, 5, 7],
            ]);

        $this->withSession($this->sesi('admin'))
            ->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('Data disembunyikan')
            ->assertDontSee('Question 10-4-1')
            ->assertDontSee('PRIVATE_RESPONDENT')
            ->assertDontSee('PRIVATE_FREE_TEXT');
    }

    private function siapkanSkemaAutentikasi(): void
    {
        $schema = Schema::connection('mysql_auth');
        $schema->create('roles', function (Blueprint $table) {
            $table->integer('role_id')->primary();
            $table->string('nama_role');
        });
        $schema->create('users', function (Blueprint $table) {
            $table->integer('user_id')->primary();
            $table->integer('role_id');
            $table->string('status');
            $table->timestamp('deleted_at')->nullable();
        });
        $schema->create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value');
            $table->integer('expiration')->index();
        });
    }

    private function siapkanDataAutentikasi(): void
    {
        $roles = [
            [1, 'Super Admin'],
            [2, 'Humas'],
            [3, 'Kepala Sekolah'],
            [4, 'Sarpras'],
            [5, 'Kesiswaan'],
            [6, 'Kurikulum'],
            [7, 'Siswa'],
        ];
        DB::connection('mysql_auth')->table('roles')->insert(
            array_map(
                fn ($role) => ['role_id' => $role[0], 'nama_role' => $role[1]],
                $roles
            )
        );

        $users = [];
        foreach ([1, 2, 3, 4, 5, 6, 7] as $id) {
            $users[] = [
                'user_id' => $id,
                'role_id' => $id,
                'status' => 'Aktif',
                'deleted_at' => null,
            ];
        }
        $users[] = [
            'user_id' => 8,
            'role_id' => 1,
            'status' => 'Aktif',
            'deleted_at' => null,
        ];
        DB::connection('mysql_auth')->table('users')->insert($users);
    }

    private function siapkanSkemaLaporan(string $connection): void
    {
        $schema = Schema::connection($connection);
        $schema->create('survei', function (Blueprint $table) {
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
        $schema->create('aspek', function (Blueprint $table) {
            $table->integer('aspek_id')->primary();
            $table->string('nama_aspek');
            $table->decimal('bobot', 5, 2);
            $table->boolean('bersama')->default(true);
        });
        $schema->create('roles', function (Blueprint $table) {
            $table->integer('role_id')->primary();
            $table->string('nama_role');
        });
        $schema->create('role_aspek', function (Blueprint $table) {
            $table->integer('role_id');
            $table->integer('aspek_id');
        });
        $schema->create('kategori_responden', function (Blueprint $table) {
            $table->integer('kategori_id')->primary();
            $table->string('nama');
        });
        $schema->create('pertanyaan', function (Blueprint $table) {
            $table->integer('pertanyaan_id')->primary();
            $table->integer('survei_id');
            $table->integer('aspek_id');
            $table->text('teks_pertanyaan');
            $table->string('jenis');
            $table->integer('urutan');
            $table->boolean('aktif');
            $table->timestamp('deleted_at')->nullable();
        });
        $schema->create('partisipasi', function (Blueprint $table) {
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
        $schema->create('jawaban', function (Blueprint $table) {
            $table->integer('jawaban_id')->primary();
            $table->integer('survei_id');
            $table->integer('partisipasi_id');
            $table->integer('pertanyaan_id');
            $table->integer('kategori_id');
            $table->integer('skor')->nullable();
            $table->text('isian')->nullable();
        });

        $db = DB::connection($connection);
        foreach ([['sarpras', 4], ['kesiswaan', 5], ['kurikulum', 7]] as [$role, $aspectId]) {
            $db->statement(
                "CREATE VIEW v_pertanyaan_{$role} AS SELECT * FROM pertanyaan WHERE aspek_id = {$aspectId}"
            );
            $db->statement(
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

    private function siapkanDataLaporan(string $connection): void
    {
        $db = DB::connection($connection);
        $db->table('survei')->insert([
            $this->survei(9, '2026-10-01', 'Selesai'),
            $this->survei(10, '2026-12-01', 'Aktif'),
        ]);
        $db->table('aspek')->insert([
            ['aspek_id' => 4, 'nama_aspek' => 'Sarana dan Prasarana', 'bobot' => 2, 'bersama' => true],
            ['aspek_id' => 5, 'nama_aspek' => 'Kesiswaan', 'bobot' => 1, 'bersama' => true],
            ['aspek_id' => 7, 'nama_aspek' => 'Kurikulum', 'bobot' => 1, 'bersama' => true],
        ]);
        $db->table('roles')->insert([
            ['role_id' => 1, 'nama_role' => 'Super Admin'],
            ['role_id' => 2, 'nama_role' => 'Humas'],
            ['role_id' => 3, 'nama_role' => 'Kepala Sekolah'],
            ['role_id' => 4, 'nama_role' => 'Sarpras'],
            ['role_id' => 5, 'nama_role' => 'Kesiswaan'],
            ['role_id' => 6, 'nama_role' => 'Kurikulum'],
            ['role_id' => 7, 'nama_role' => 'Siswa'],
        ]);
        $db->table('role_aspek')->insert([
            ['role_id' => 4, 'aspek_id' => 4],
            ['role_id' => 5, 'aspek_id' => 5],
            ['role_id' => 6, 'aspek_id' => 7],
        ]);
        $db->table('kategori_responden')->insert([
            ['kategori_id' => 1, 'nama' => 'Siswa'],
        ]);

        foreach ([9, 10] as $surveyId) {
            $participants = [];
            $answers = [];

            foreach (range(1, 6) as $person) {
                $participantId = ($surveyId * 100) + $person;
                $participants[] = [
                    'partisipasi_id' => $participantId,
                    'survei_id' => $surveyId,
                    'kategori_id' => 1,
                    'jenis_responden_eksternal' => null,
                    'nama_responden' => 'PRIVATE_RESPONDENT_'.$participantId,
                    'no_hp' => 'PRIVATE_PHONE',
                    'identitas_hash' => 'PRIVATE_HASH',
                    'ip_address' => 'PRIVATE_IP',
                    'saran' => 'PRIVATE_SUGGESTION',
                ];

                foreach ([4, 5, 7] as $aspectId) {
                    foreach ([1, 2] as $order) {
                        $questionId = ($surveyId * 100) + ($aspectId * 10) + $order;
                        $answers[] = [
                            'jawaban_id' => ($surveyId * 1000)
                                + ($person * 10)
                                + ($aspectId * 2)
                                + $order,
                            'survei_id' => $surveyId,
                            'partisipasi_id' => $participantId,
                            'pertanyaan_id' => $questionId,
                            'kategori_id' => 1,
                            'skor' => $order === 1 ? 4 : 3,
                            'isian' => 'PRIVATE_FREE_TEXT',
                        ];
                    }
                }
            }

            $db->table('partisipasi')->insert($participants);
            $db->table('jawaban')->insert($answers);
        }

        $questions = [];
        foreach ([9, 10] as $surveyId) {
            foreach ([4, 5, 7] as $aspectId) {
                foreach ([1, 2] as $order) {
                    $questions[] = [
                        'pertanyaan_id' => ($surveyId * 100) + ($aspectId * 10) + $order,
                        'survei_id' => $surveyId,
                        'aspek_id' => $aspectId,
                        'teks_pertanyaan' => "Question {$surveyId}-{$aspectId}-{$order}",
                        'jenis' => 'Skala',
                        'urutan' => $order,
                        'aktif' => true,
                        'deleted_at' => null,
                    ];
                }
            }
        }
        $db->table('pertanyaan')->insert($questions);
    }

    private function survei(int $id, string $tanggal, string $status): array
    {
        return [
            'survei_id' => $id,
            'judul_survei' => "Survey {$id}",
            'tahun_ajaran' => '2026/2027',
            'semester' => $id === 9 ? 1 : 2,
            'tanggal_mulai' => $tanggal,
            'tanggal_selesai' => $tanggal,
            'status' => $status,
            'deleted_at' => null,
            'metode_ikm' => 'BOTH',
            'skala_min' => 1,
            'skala_max' => 4,
            'faktor_konversi' => 25,
        ];
    }

    private function sesi(string $role): array
    {
        $userIds = [
            'admin' => 1,
            'humas' => 2,
            'kepsek' => 3,
            'sarpras' => 4,
            'kesiswaan' => 5,
            'kurikulum' => 6,
            'siswa' => 7,
            'admin-lain' => 8,
        ];

        return [
            'survei.user_id' => $userIds[$role],
            'survei.role' => $role === 'admin-lain' ? 'admin' : $role,
            'survei.nama' => 'Test Operator',
        ];
    }

    private function buatTokenSnapshot(): string
    {
        $response = $this->withSession($this->sesi('admin'))
            ->post(route('survei.dashboard.laporan.preview.store'), [
                'survei_id' => 10,
                'aspek_ids' => [4, 5, 7],
            ]);
        $response->assertRedirect();

        return basename((string) parse_url(
            (string) $response->headers->get('Location'),
            PHP_URL_PATH
        ));
    }

    private function snapshotCacheKey(string $token, string $part): string
    {
        return 'survei-report:snapshot:'.hash('sha256', $token).':'.$part;
    }

    private function assertHalamanSnapshotKedaluwarsa(string $token): void
    {
        foreach ([
            'survei.dashboard.laporan.preview.snapshot',
            'survei.dashboard.laporan.preview.pdf',
        ] as $routeName) {
            $this->withSession($this->sesi('admin'))
                ->get(route($routeName, ['token' => $token]))
                ->assertStatus(410)
                ->assertSee('Pratinjau tidak tersedia lagi')
                ->assertSee('Pratinjau berlaku selama 15 menit')
                ->assertSee('Kembali ke Generator Laporan')
                ->assertSee(
                    'href="'.route('survei.dashboard.laporan.preview').'"',
                    false
                )
                ->assertDontSee($token)
                ->assertDontSee('HttpException')
                ->assertDontSee('SurveiReportSnapshotService')
                ->assertDontSee('Stack trace');
        }
    }
}
