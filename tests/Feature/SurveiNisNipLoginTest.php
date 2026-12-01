<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SurveiNisNipLoginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.mysql_auth' => config('database.connections.sqlite')]);
        DB::purge('mysql_auth');

        $this->siapkanSkemaMinimal();
        $this->isiDataAwal();
    }

    private function siapkanSkemaMinimal(): void
    {
        $schema = Schema::connection('mysql_auth');

        $schema->dropIfExists('guru_tendik');
        $schema->dropIfExists('siswa');
        $schema->dropIfExists('users');
        $schema->dropIfExists('roles');

        $schema->create('roles', function (Blueprint $table) {
            $table->integer('role_id', true);
            $table->string('nama_role', 50);
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        $schema->create('users', function (Blueprint $table) {
            $table->integer('user_id', true);
            $table->integer('role_id');
            $table->string('username', 50)->unique();
            $table->string('password', 255);
            $table->string('email', 100)->unique();
            $table->string('status', 20)->default('Aktif');
            $table->string('nama_lengkap', 100)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('siswa', function (Blueprint $table) {
            $table->integer('siswa_id', true);
            $table->integer('user_id')->nullable()->unique();
            $table->string('nisn', 20)->unique();
            $table->string('nis', 30)->nullable()->unique();
            $table->string('nama_lengkap', 100);
            $table->string('kelas', 20);
            $table->string('jenis_kelamin', 1);
            $table->integer('tahun_masuk');
            $table->string('status', 20)->default('Aktif');
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('guru_tendik', function (Blueprint $table) {
            $table->integer('tendik_id', true);
            $table->integer('user_id')->nullable()->unique();
            $table->string('nip', 30)->unique();
            $table->string('nama_lengkap', 100);
            $table->string('jenis_kelamin', 1);
            $table->string('jabatan', 50);
            $table->string('bidang_studi', 50)->nullable();
            $table->string('no_telepon', 20)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    private function isiDataAwal(): void
    {
        $db = DB::connection('mysql_auth');

        $db->table('roles')->insert([
            ['role_id' => 7, 'nama_role' => 'Guru dan Tendik', 'deskripsi' => 'Guru & Tendik'],
            ['role_id' => 8, 'nama_role' => 'Siswa', 'deskripsi' => 'Siswa'],
        ]);

        $password = Hash::make('password1234');

        $db->table('users')->insert([
            [
                'user_id' => 7,
                'role_id' => 7,
                'username' => 'guru_tendik',
                'password' => $password,
                'email' => 'guru@sekolah.sch.id',
                'status' => 'Aktif',
                'nama_lengkap' => 'Dra. Rosmawati Siregar, M.Pd.',
            ],
            [
                'user_id' => 8,
                'role_id' => 8,
                'username' => 'siswa',
                'password' => $password,
                'email' => 'siswa@sekolah.sch.id',
                'status' => 'Aktif',
                'nama_lengkap' => 'Aditya Pratama Nasution',
            ],
        ]);

        $db->table('siswa')->insert([
            [
                'siswa_id' => 1,
                'user_id' => 8,
                'nisn' => '0098123401',
                'nis' => '2026-0001',
                'nama_lengkap' => 'Aditya Pratama Nasution',
                'kelas' => 'X-1',
                'jenis_kelamin' => 'L',
                'tahun_masuk' => 2026,
                'status' => 'Aktif',
            ],
            [
                'siswa_id' => 2,
                'user_id' => null,
                'nisn' => '0098123402',
                'nis' => '2026-0002',
                'nama_lengkap' => 'Siti Nurhaliza Lubis',
                'kelas' => 'X-2',
                'jenis_kelamin' => 'P',
                'tahun_masuk' => 2026,
                'status' => 'Aktif',
            ],
            [
                'siswa_id' => 12,
                'user_id' => null,
                'nisn' => '0065456701',
                'nis' => '2020-0001',
                'nama_lengkap' => 'Putri Ayu Wulandari',
                'kelas' => 'XII-1',
                'jenis_kelamin' => 'P',
                'tahun_masuk' => 2020,
                'status' => 'Alumni',
            ],
        ]);

        $db->table('guru_tendik')->insert([
            [
                'tendik_id' => 1,
                'user_id' => 7,
                'nip' => '197508122000122001',
                'nama_lengkap' => 'Dra. Rosmawati Siregar, M.Pd.',
                'jenis_kelamin' => 'P',
                'jabatan' => 'Kepala Sekolah',
                'bidang_studi' => 'Bahasa Indonesia',
                'no_telepon' => '081265001001',
            ],
            [
                'tendik_id' => 5,
                'user_id' => null,
                'nip' => '198205252008012011',
                'nama_lengkap' => 'Sri Wahyuni, S.Pd.',
                'jenis_kelamin' => 'P',
                'jabatan' => 'Guru Mata Pelajaran',
                'bidang_studi' => 'Biologi',
                'no_telepon' => '081265001005',
            ],
            [
                'tendik_id' => 10,
                'user_id' => null,
                'nip' => '199002182015031002',
                'nama_lengkap' => 'Ruli Tampubolon, A.Md.',
                'jenis_kelamin' => 'L',
                'jabatan' => 'Staf Tata Usaha',
                'bidang_studi' => null,
                'no_telepon' => '081265001010',
            ],
        ]);
    }

    public function test_siswa_sudah_punya_akun_bisa_login_pakai_nis_dan_nisn(): void
    {
        $response = $this->post(route('survei.masuk.proses'), [
            'username' => '2026-0001',
            'password' => 'password1234',
        ]);

        $response->assertRedirect(route('survei.isi'));
        $this->assertSame('siswa', session('survei.role'));
        $this->assertSame(8, session('survei.user_id'));

        $responseNisn = $this->post(route('survei.masuk.proses'), [
            'username' => '0098123401',
            'password' => 'password1234',
        ]);

        $responseNisn->assertRedirect(route('survei.isi'));
        $this->assertSame('siswa', session('survei.role'));
    }

    public function test_siswa_tanpa_user_id_otomatis_buat_akun_saat_login_pakai_nis(): void
    {
        $gagal = $this->post(route('survei.masuk.proses'), [
            'username' => '2026-0002',
            'password' => 'password-salah',
        ]);
        $gagal->assertSessionHasErrors('username');

        $berhasil = $this->post(route('survei.masuk.proses'), [
            'username' => '2026-0002',
            'password' => '2026-0002',
        ]);

        $berhasil->assertRedirect(route('survei.isi'));
        $this->assertSame('siswa', session('survei.role'));
        $this->assertSame('Siti Nurhaliza Lubis', session('survei.nama'));

        $siswa = DB::connection('mysql_auth')->table('siswa')->where('siswa_id', 2)->first();
        $this->assertNotNull($siswa->user_id);
        $this->assertSame($siswa->user_id, session('survei.user_id'));

        $loginUlangSalah = $this->post(route('survei.masuk.proses'), [
            'username' => '2026-0002',
            'password' => 'salah',
        ]);
        $loginUlangSalah->assertSessionHasErrors('username');
    }

    public function test_alumni_tidak_bisa_login_memakai_nis(): void
    {
        $response = $this->post(route('survei.masuk.proses'), [
            'username' => '2020-0001',
            'password' => '2020-0001',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertNull(session('survei.role'));
    }

    public function test_guru_dan_tendik_bisa_login_pakai_nip(): void
    {
        // Tendik yang sudah tertaut user_id = 7
        $tendikExisting = $this->post(route('survei.masuk.proses'), [
            'username' => '197508122000122001',
            'password' => 'password1234',
        ]);
        $tendikExisting->assertRedirect(route('survei.isi'));
        $this->assertSame('tendik', session('survei.role'));
        $this->assertSame(7, session('survei.user_id'));

        // Guru yang belum punya user_id (otomatis buat akun)
        $guruBaru = $this->post(route('survei.masuk.proses'), [
            'username' => '198205252008012011',
            'password' => '198205252008012011',
        ]);
        $guruBaru->assertRedirect(route('survei.isi'));
        $this->assertSame('guru', session('survei.role'));
        $this->assertSame('Sri Wahyuni, S.Pd.', session('survei.nama'));

        $guruRow = DB::connection('mysql_auth')->table('guru_tendik')->where('tendik_id', 5)->first();
        $this->assertNotNull($guruRow->user_id);

        // Tendik (Staf Tata Usaha) yang belum punya user_id (otomatis buat akun)
        $tendikBaru = $this->post(route('survei.masuk.proses'), [
            'username' => '199002182015031002',
            'password' => '199002182015031002',
        ]);
        $tendikBaru->assertRedirect(route('survei.isi'));
        $this->assertSame('tendik', session('survei.role'));
        $this->assertSame('Ruli Tampubolon, A.Md.', session('survei.nama'));

        $tendikRow = DB::connection('mysql_auth')->table('guru_tendik')->where('tendik_id', 10)->first();
        $this->assertNotNull($tendikRow->user_id);
    }

    public function test_nip_password_salah_ditolak(): void
    {
        $response = $this->post(route('survei.masuk.proses'), [
            'username' => '198205252008012011',
            'password' => 'salah-sekali',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertNull(session('survei.user_id'));
    }
}
