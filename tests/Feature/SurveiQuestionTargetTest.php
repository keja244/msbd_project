<?php

namespace Tests\Feature;

use App\Http\Middleware\RoleDatabaseConnection;
use App\Http\Middleware\SurveiRole;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SurveiQuestionTargetTest extends TestCase
{
    private array $targetIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(SurveiRole::class);
        $this->withoutMiddleware(RoleDatabaseConnection::class);
        $this->siapkanSkemaIsolasi();
        $this->siapkanDataMaster();
    }

    public function test_setiap_responden_hanya_melihat_dan_mengirim_targetnya(): void
    {
        $pertanyaanPerTarget = $this->buatPertanyaanEksplisit();
        $pertanyaanGanda = $this->buatPertanyaan(
            'Target ganda siswa dan guru',
            1
        );
        DB::table('pertanyaan_target_responden')->insert([
            [
                'pertanyaan_id' => $pertanyaanGanda,
                'target_responden_id' => $this->targetIds['siswa'],
            ],
            [
                'pertanyaan_id' => $pertanyaanGanda,
                'target_responden_id' => $this->targetIds['guru'],
            ],
        ]);

        $responden = [
            'siswa' => ['siswa'],
            'guru' => ['guru'],
            'tendik' => ['tendik'],
            'orang_tua' => ['orang_tua_wali'],
            'masyarakat' => ['masyarakat'],
        ];

        foreach ($responden as $nama => $targetKode) {
            $session = $this->sessionResponden($nama);
            $idDiizinkan = array_map(
                fn ($kode) => $pertanyaanPerTarget[$kode],
                $targetKode
            );
            if (in_array($nama, ['siswa', 'guru'], true)) {
                $idDiizinkan[] = $pertanyaanGanda;
            }

            $response = $this->withSession($session)
                ->get(route('survei.isi'));
            $response->assertOk();
            $html = $response->getContent();

            foreach ($pertanyaanPerTarget as $kode => $pertanyaanId) {
                $teks = 'Target '.$kode;
                if (in_array($kode, $targetKode, true)) {
                    $response->assertSee($teks);
                } else {
                    $response->assertDontSee($teks);
                }
            }

            if (in_array($nama, ['siswa', 'guru'], true)) {
                $response->assertSee('Target ganda siswa dan guru');
            } else {
                $response->assertDontSee('Target ganda siswa dan guru');
            }

            $payloadJawaban = array_fill_keys($idDiizinkan, 4);
            $this->withSession($session)
                ->post(route('survei.isi.simpan'), [
                    'survei_id' => 1,
                    'kategori' => 'masyarakat',
                    'kategori_id' => 3,
                    'jenis_responden_eksternal' => 'Masyarakat',
                    'jawaban' => $payloadJawaban,
                ])
                ->assertRedirect(route('survei.selesai'));

            $partisipasi = DB::table('partisipasi')
                ->orderByDesc('partisipasi_id')
                ->first();
            $partisipasiId = $partisipasi->partisipasi_id;
            $kategoriDiharapkan = match ($nama) {
                'siswa' => 1,
                'guru', 'tendik' => 2,
                default => 3,
            };
            $this->assertSame($kategoriDiharapkan, (int) $partisipasi->kategori_id);
            $jenisEksternalDiharapkan = match ($nama) {
                'orang_tua' => 'Orang Tua/Wali',
                'masyarakat' => 'Masyarakat',
                default => null,
            };
            $this->assertSame(
                $jenisEksternalDiharapkan,
                $partisipasi->jenis_responden_eksternal
            );

            $jawabanTersimpan = DB::table('jawaban')
                ->where('partisipasi_id', $partisipasiId)
                ->orderBy('pertanyaan_id')
                ->pluck('pertanyaan_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            sort($idDiizinkan);
            $this->assertSame($idDiizinkan, $jawabanTersimpan);
        }
    }

    public function test_pertanyaan_lama_mengikuti_fallback_kategori_aspek(): void
    {
        $pertanyaanLegacy = [
            1 => $this->buatPertanyaan('Legacy semua', 1),
            2 => $this->buatPertanyaan('Legacy siswa', 4),
            3 => $this->buatPertanyaan('Legacy guru dan tendik', 7),
            4 => $this->buatPertanyaan('Legacy eksternal', 5),
        ];

        $kasus = [
            'siswa' => ['Legacy semua', 'Legacy siswa'],
            'guru' => ['Legacy semua', 'Legacy guru dan tendik'],
            'tendik' => ['Legacy semua', 'Legacy guru dan tendik'],
            'orang_tua' => ['Legacy semua', 'Legacy eksternal'],
            'masyarakat' => ['Legacy semua', 'Legacy eksternal'],
        ];

        foreach ($kasus as $nama => $teksDiizinkan) {
            $html = '';
            foreach (['layanan', 'sarpras', 'kurikulum', 'kesiswaan'] as $bagian) {
                $response = $this->withSession($this->sessionResponden($nama))
                    ->get(route('survei.isi', ['bagian' => $bagian]));
                $response->assertOk();
                $html .= $response->getContent();
            }

            foreach ($teksDiizinkan as $teks) {
                $this->assertStringContainsString($teks, $html);
            }
            foreach (array_diff(
                ['Legacy semua', 'Legacy siswa', 'Legacy guru dan tendik', 'Legacy eksternal'],
                $teksDiizinkan
            ) as $teksTidakDiizinkan) {
                $this->assertStringNotContainsString($teksTidakDiizinkan, $html);
            }
        }

        $this->assertCount(4, $pertanyaanLegacy);
        $this->assertDatabaseCount('pertanyaan_target_responden', 0);
    }

    public function test_form_membagi_pertanyaan_per_bagian_dan_status_hanya_berubah_setelah_draf_disimpan(): void
    {
        $pertanyaan = $this->buatPertanyaanSemuaBagian();
        $pertanyaanLayananKedua = $this->buatPertanyaan('Pertanyaan layanan kedua', 1);
        DB::table('pertanyaan_target_responden')->insert([
            'pertanyaan_id' => $pertanyaanLayananKedua,
            'target_responden_id' => $this->targetIds['siswa'],
        ]);
        $pertanyaanGuru = $this->buatPertanyaan('Kurikulum khusus guru', 7);
        DB::table('pertanyaan_target_responden')->insert([
            'pertanyaan_id' => $pertanyaanGuru,
            'target_responden_id' => $this->targetIds['guru'],
        ]);
        $session = $this->sessionResponden('siswa');

        $response = $this->withSession($session)->get(route('survei.isi'));
        $response->assertOk()
            ->assertSee('Pertanyaan layanan')
            ->assertSee('Pertanyaan layanan kedua')
            ->assertDontSee('Pertanyaan sarpras')
            ->assertDontSee('Pertanyaan kurikulum')
            ->assertDontSee('Pertanyaan kesiswaan');
        $this->assertSame(
            0,
            substr_count($response->getContent(), 'data-section-status="complete"')
        );
        $this->assertSame(
            4,
            substr_count($response->getContent(), 'data-section-status="incomplete"')
        );

        $this->post(route('survei.isi.draft'), [
            'survei_id' => 1,
            'bagian' => 'layanan',
            'bagian_tujuan' => 'sarpras',
            'jawaban' => [$pertanyaan['layanan'] => 4],
        ])->assertRedirect(route('survei.isi', ['bagian' => 'sarpras']));

        $this->assertSame(
            4,
            session('survei.jawaban.jawaban.'.$pertanyaan['layanan'])
        );

        $response = $this->get(route('survei.isi', ['bagian' => 'sarpras']));
        $response->assertOk()
            ->assertSee('Pertanyaan sarpras')
            ->assertDontSee('Pertanyaan kurikulum');
        $this->assertSame(
            0,
            substr_count($response->getContent(), 'data-section-status="complete"')
        );
        $this->assertSame(
            4,
            substr_count($response->getContent(), 'data-section-status="incomplete"')
        );

        $this->get(route('survei.isi', ['bagian' => 'layanan']))
            ->assertOk()
            ->assertSee('Pertanyaan layanan kedua');
        $this->post(route('survei.isi.draft'), [
            'survei_id' => 1,
            'bagian' => 'layanan',
            'bagian_tujuan' => 'sarpras',
            'jawaban' => [$pertanyaanLayananKedua => 3],
        ])->assertRedirect(route('survei.isi', ['bagian' => 'sarpras']));

        $response = $this->get(route('survei.isi', ['bagian' => 'sarpras']));
        $this->assertSame(
            1,
            substr_count($response->getContent(), 'data-section-status="complete"')
        );
        $this->assertSame(
            4,
            session('survei.jawaban.jawaban.'.$pertanyaan['layanan'])
        );
        $this->assertSame(
            3,
            session('survei.jawaban.jawaban.'.$pertanyaanLayananKedua)
        );

        $response = $this->get(route('survei.isi', ['bagian' => 'kurikulum']));
        $response->assertOk()->assertDontSee('Kurikulum khusus guru');
        $this->assertSame(
            1,
            substr_count($response->getContent(), 'data-section-status="complete"')
        );
    }

    public function test_pengiriman_ditolak_sampai_semua_bagian_wajib_lengkap(): void
    {
        $pertanyaan = $this->buatPertanyaanSemuaBagian();

        $this->withSession($this->sessionResponden('siswa'))
            ->post(route('survei.isi.simpan'), [
                'survei_id' => 1,
                'jawaban' => [$pertanyaan['layanan'] => 4],
            ])
            ->assertRedirect(route('survei.isi', ['bagian' => 'sarpras']))
            ->assertSessionHasErrors('survei');

        $this->assertDatabaseCount('partisipasi', 0);
        $this->assertDatabaseCount('jawaban', 0);
    }

    public function test_draf_menyimpan_semua_bagian_dan_review_dapat_dikirim(): void
    {
        $pertanyaan = $this->buatPertanyaanSemuaBagian();
        DB::table('pertanyaan')->where('pertanyaan_id', $pertanyaan['sarpras'])
            ->update(['jenis' => 'Pilihan']);
        $opsiId = (int) DB::table('pertanyaan_opsi')->insertGetId([
            'pertanyaan_id' => $pertanyaan['sarpras'],
            'teks_opsi' => 'Sangat memadai',
            'urutan' => 1,
        ]);

        $this->withSession($this->sessionResponden('siswa'));
        $bagian = ['layanan', 'sarpras', 'kurikulum', 'kesiswaan'];

        foreach ($bagian as $index => $bagianKey) {
            $tujuan = $bagian[$index + 1] ?? 'review';
            $jawaban = $bagianKey === 'sarpras'
                ? ['opsi' => [$pertanyaan[$bagianKey] => $opsiId]]
                : ['jawaban' => [$pertanyaan[$bagianKey] => 4]];

            if ($bagianKey === 'kesiswaan') {
                $jawaban['isian'] = 'Masukan sekolah';
            }

            $this->post(route('survei.isi.draft'), array_merge([
                'survei_id' => 1,
                'bagian' => $bagianKey,
                'bagian_tujuan' => $tujuan,
            ], $jawaban))
                ->assertRedirect(
                    $tujuan === 'review'
                        ? route('survei.isi.review')
                        : route('survei.isi', ['bagian' => $tujuan])
                );
        }

        $this->assertSame(
            4,
            session('survei.jawaban.jawaban.'.$pertanyaan['layanan'])
        );
        $this->assertSame(
            $opsiId,
            session('survei.jawaban.opsi.'.$pertanyaan['sarpras'])
        );

        $this->get(route('survei.isi.review'))
            ->assertOk()
            ->assertSee('Pertanyaan layanan')
            ->assertSee('Pertanyaan sarpras')
            ->assertSee('Pertanyaan kurikulum')
            ->assertSee('Pertanyaan kesiswaan')
            ->assertSee('Sangat memadai')
            ->assertSee('Masukan sekolah');

        $this->post(route('survei.isi.simpan'), ['survei_id' => 1])
            ->assertRedirect(route('survei.selesai'));

        $this->assertDatabaseCount('partisipasi', 1);
        $this->assertDatabaseCount('jawaban', 4);
        $this->assertDatabaseHas('partisipasi', ['saran' => 'Masukan sekolah']);
    }

    public function test_draf_menolak_pertanyaan_di_divisi_lain(): void
    {
        $pertanyaan = $this->buatPertanyaanSemuaBagian();

        $this->from(route('survei.isi', ['bagian' => 'layanan']))
            ->withSession($this->sessionResponden('siswa'))
            ->post(route('survei.isi.draft'), [
                'survei_id' => 1,
                'bagian' => 'layanan',
                'bagian_tujuan' => 'review',
                'jawaban' => [$pertanyaan['sarpras'] => 4],
            ])
            ->assertSessionHasErrors('survei');

        $this->assertDatabaseCount('partisipasi', 0);
        $this->assertDatabaseCount('jawaban', 0);
    }

    public function test_request_yang_menyertakan_id_pertanyaan_di_luar_target_ditolak(): void
    {
        $pertanyaanPerTarget = $this->buatPertanyaanEksplisit();

        $response = $this->from(route('survei.isi'))
            ->withSession($this->sessionResponden('siswa'))
            ->post(route('survei.isi.simpan'), [
                'survei_id' => 1,
                'jawaban' => [
                    $pertanyaanPerTarget['siswa'] => 4,
                    $pertanyaanPerTarget['guru'] => 3,
                ],
            ]);

        $response->assertSessionHasErrors('survei');
        $this->assertDatabaseCount('partisipasi', 0);
        $this->assertDatabaseCount('jawaban', 0);
    }

    public function test_tamu_tidak_mendapat_target_jika_tipe_eksternalnya_tidak_valid(): void
    {
        $this->buatPertanyaanEksplisit();

        $response = $this->withSession([
            'survei.role' => 'tamu',
            'survei.kategori' => 3,
            'survei.jenis_responden_eksternal' => 'Tidak dikenal',
            'survei.responden.selesai' => false,
        ])->get(route('survei.isi'));

        $response->assertOk()
            ->assertDontSee('Target orang_tua_wali')
            ->assertDontSee('Target masyarakat');
    }

    private function siapkanSkemaIsolasi(): void
    {
        Schema::create('survei', function (Blueprint $table) {
            $table->increments('survei_id');
            $table->string('judul_survei');
            $table->string('status');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->integer('skala_min');
            $table->integer('skala_max');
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

        Schema::create('pertanyaan_opsi', function (Blueprint $table) {
            $table->increments('opsi_id');
            $table->integer('pertanyaan_id');
            $table->string('teks_opsi');
            $table->integer('urutan');
        });

        Schema::create('partisipasi', function (Blueprint $table) {
            $table->increments('partisipasi_id');
            $table->integer('survei_id');
            $table->integer('kategori_id');
            $table->integer('siswa_id')->nullable();
            $table->integer('guru_tendik_id')->nullable();
            $table->string('identitas_hash', 64)->nullable();
            $table->string('responden_tipe');
            $table->string('jenis_responden_eksternal')->nullable();
            $table->string('nama_responden')->nullable();
            $table->string('no_hp')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('saran')->nullable();
        });

        Schema::create('jawaban', function (Blueprint $table) {
            $table->increments('jawaban_id');
            $table->integer('survei_id');
            $table->integer('partisipasi_id');
            $table->integer('pertanyaan_id');
            $table->integer('kategori_id');
            $table->integer('opsi_id')->nullable();
            $table->integer('skor')->nullable();
            $table->text('isian')->nullable();
        });

        Schema::create('siswa', function (Blueprint $table) {
            $table->increments('siswa_id');
            $table->integer('user_id');
            $table->softDeletes();
        });

        Schema::create('guru_tendik', function (Blueprint $table) {
            $table->increments('tendik_id');
            $table->integer('user_id');
            $table->string('bidang_studi')->nullable();
            $table->softDeletes();
        });
    }

    private function siapkanDataMaster(): void
    {
        DB::table('survei')->insert([
            'survei_id' => 1,
            'judul_survei' => 'Survei uji',
            'status' => 'Aktif',
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
            'skala_min' => 1,
            'skala_max' => 4,
        ]);

        foreach ([
            1 => ['Layanan', null],
            4 => ['Sarana Prasarana', 1],
            7 => ['Kurikulum', 2],
            5 => ['Kesiswaan', 3],
        ] as $aspekId => [$namaAspek, $kategoriId]) {
            DB::table('aspek')->insert([
                'aspek_id' => $aspekId,
                'nama_aspek' => $namaAspek,
            ]);
            DB::table('aspek_kategori')->insert([
                'aspek_id' => $aspekId,
                'survei_id' => 1,
                'kategori_id' => $kategoriId,
            ]);
        }

        foreach ([
            'siswa',
            'guru',
            'tendik',
            'orang_tua_wali',
            'masyarakat',
        ] as $kode) {
            $this->targetIds[$kode] = (int) DB::table('target_responden')->insertGetId([
                'kode' => $kode,
                'nama' => $kode,
            ]);
        }

        DB::table('siswa')->insert([
            'siswa_id' => 1,
            'user_id' => 101,
        ]);

        DB::table('guru_tendik')->insert([
            [
                'tendik_id' => 1,
                'user_id' => 201,
                'bidang_studi' => 'Matematika',
            ],
            [
                'tendik_id' => 2,
                'user_id' => 202,
                'bidang_studi' => null,
            ],
        ]);
    }

    private function buatPertanyaanEksplisit(): array
    {
        $pertanyaan = [];

        foreach (array_keys($this->targetIds) as $kode) {
            $pertanyaanId = $this->buatPertanyaan('Target '.$kode, 1);
            $pertanyaan[$kode] = $pertanyaanId;

            DB::table('pertanyaan_target_responden')->insert([
                'pertanyaan_id' => $pertanyaanId,
                'target_responden_id' => $this->targetIds[$kode],
            ]);
        }

        return $pertanyaan;
    }

    private function buatPertanyaanSemuaBagian(): array
    {
        $pertanyaan = [];

        foreach ([
            'layanan' => 1,
            'sarpras' => 4,
            'kurikulum' => 7,
            'kesiswaan' => 5,
        ] as $bagian => $aspekId) {
            $pertanyaanId = $this->buatPertanyaan('Pertanyaan '.$bagian, $aspekId);
            $pertanyaan[$bagian] = $pertanyaanId;

            DB::table('pertanyaan_target_responden')->insert([
                'pertanyaan_id' => $pertanyaanId,
                'target_responden_id' => $this->targetIds['siswa'],
            ]);
        }

        return $pertanyaan;
    }

    private function buatPertanyaan(string $teks, int $aspekId): int
    {
        return (int) DB::table('pertanyaan')->insertGetId([
            'survei_id' => 1,
            'aspek_id' => $aspekId,
            'teks_pertanyaan' => $teks,
            'jenis' => 'Skala',
            'urutan' => 1,
        ]);
    }

    private function sessionResponden(string $nama): array
    {
        $userIds = [
            'siswa' => 101,
            'guru' => 201,
            'tendik' => 202,
        ];

        if ($nama === 'orang_tua') {
            return [
                'survei.role' => 'tamu',
                'survei.kategori' => 3,
                'survei.jenis_responden_eksternal' => 'Orang Tua/Wali',
                'survei.nama' => 'Orang tua uji',
                'survei.kontak' => '081234567801',
                'survei.responden.selesai' => false,
            ];
        }

        if ($nama === 'masyarakat') {
            return [
                'survei.role' => 'tamu',
                'survei.kategori' => 3,
                'survei.jenis_responden_eksternal' => 'Masyarakat',
                'survei.nama' => 'Masyarakat uji',
                'survei.kontak' => '081234567802',
                'survei.responden.selesai' => false,
            ];
        }

        return [
            'survei.role' => $nama,
            'survei.user_id' => $userIds[$nama],
            'survei.responden.selesai' => false,
        ];
    }
}
