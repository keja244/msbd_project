<?php

namespace Tests\Feature;

use App\Http\Middleware\RoleDatabaseConnection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SurveiGuestSessionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(RoleDatabaseConnection::class);

        $this->siapkanSkemaIsolasi();
        $this->siapkanSurveiAktif();
    }

    public function test_login_guest_tanpa_logout_membersihkan_identitas_status_dan_draft_sebelumnya(): void
    {
        // Mulai sesi dengan data akun sebelumnya + flag selesai + draft + key non-survei.
        $this->withSession([
            'survei.user_id' => 1,
            'survei.username' => 'superadmin',
            'survei.nama' => 'Super Admin',
            'survei.role' => 'admin',
            'survei.responden.selesai' => true,
            'survei.jawaban' => ['survei_id' => 1, 'jawaban' => [10 => 4]],
            'non_survei_key' => 'tetap_ada',
        ]);

        $sessionIdSebelum = session()->getId();

        $response = $this->post(route('survei.tamu.proses'), [
            'kategori' => 'orang_tua',
            'nama' => 'Orang Tua Baru',
            'kontak' => '081234567890',
        ]);

        $response->assertRedirect(route('survei.isi'));

        // Session ID wajib diregenerasi.
        $this->assertNotSame($sessionIdSebelum, session()->getId());

        // Identitas Guest baru tersimpan dengan benar.
        $this->assertSame('tamu', session('survei.role'));
        $this->assertSame(3, session('survei.kategori'));
        $this->assertSame('Orang Tua/Wali', session('survei.jenis_responden_eksternal'));
        $this->assertSame('Orang Tua Baru', session('survei.nama'));
        $this->assertSame('081234567890', session('survei.kontak'));

        // Data akun/responden sebelumnya wajib dibersihkan.
        $this->assertNull(session('survei.user_id'));
        $this->assertNull(session('survei.username'));
        $this->assertNull(session('survei.responden.selesai'));
        $this->assertNull(session('survei.jawaban'));

        // Session lain di luar modul survei tidak ikut terhapus.
        $this->assertSame('tetap_ada', session('non_survei_key'));
    }

    public function test_guest_baru_dapat_mengisi_survei_meskipun_guest_sebelumnya_sudah_selesai(): void
    {
        // Guest A sudah selesai di browser yang sama tanpa logout.
        $this->withSession([
            'survei.role' => 'tamu',
            'survei.kategori' => 3,
            'survei.jenis_responden_eksternal' => 'Masyarakat',
            'survei.nama' => 'Guest A',
            'survei.kontak' => '081111111111',
            'survei.responden.selesai' => true,
            'survei.jawaban' => ['survei_id' => 1, 'jawaban' => [1 => 4]],
        ]);

        $this->post(route('survei.tamu.proses'), [
            'kategori' => 'masyarakat',
            'nama' => 'Guest B',
            'kontak' => '082222222222',
        ])->assertRedirect(route('survei.isi'));

        // Guest B harus dapat membuka halaman isi (tidak dilempar ke /survei/terima-kasih).
        $this->get(route('survei.isi'))
            ->assertOk()
            ->assertSee('Pertanyaan Layanan Uji');
    }

    public function test_logout_membersihkan_seluruh_key_survei_dan_merotasi_csrf_token(): void
    {
        $this->withSession([
            'survei.user_id' => 99,
            'survei.username' => 'dummy',
            'survei.nama' => 'Guest Uji',
            'survei.kontak' => '081234567890',
            'survei.role' => 'tamu',
            'survei.kategori' => 3,
            'survei.jenis_responden_eksternal' => 'Orang Tua/Wali',
            'survei.responden.selesai' => true,
            'survei.jawaban' => ['survei_id' => 1],
            'non_survei_key' => 'tetap_aman',
        ]);

        $tokenSebelum = session()->token();
        $sessionIdSebelum = session()->getId();

        $response = $this->post(route('survei.keluar'));

        $response->assertRedirect(route('survei.welcome'));

        $this->assertNotSame($sessionIdSebelum, session()->getId());
        $this->assertNotSame($tokenSebelum, session()->token());

        foreach ([
            'survei.user_id',
            'survei.username',
            'survei.nama',
            'survei.kontak',
            'survei.role',
            'survei.kategori',
            'survei.jenis_responden_eksternal',
            'survei.responden.selesai',
            'survei.jawaban',
        ] as $key) {
            $this->assertNull(session($key), "Key {$key} seharusnya sudah dihapus saat logout.");
        }

        // Key non-survei tetap aman karena logout tidak memakai invalidate().
        $this->assertSame('tetap_aman', session('non_survei_key'));

        // Setelah logout, akses ke halaman isi survei diarahkan ke welcome.
        $this->get(route('survei.isi'))
            ->assertRedirect(route('survei.welcome'));
    }

    public function test_guest_mendapat_403_saat_mengakses_dashboard_pengelola(): void
    {
        $this->post(route('survei.tamu.proses'), [
            'kategori' => 'orang_tua',
            'nama' => 'Guest Uji Akses',
            'kontak' => '081234567899',
        ])->assertRedirect(route('survei.isi'));

        $this->get(route('survei.dashboard.index'))
            ->assertForbidden();
    }

    private function siapkanSkemaIsolasi(): void
    {
        Schema::create('survei', function (Blueprint $table) {
            $table->increments('survei_id');
            $table->string('judul_survei');
            $table->string('tahun_ajaran')->default('2026/2027');
            $table->integer('semester')->default(1);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('status');
            $table->integer('skala_min')->default(1);
            $table->integer('skala_max')->default(4);
            $table->decimal('faktor_konversi', 8, 2)->default(25);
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
            $table->boolean('inti')->default(false);
            $table->boolean('aktif')->default(true);
            $table->softDeletes();
        });

        Schema::create('pertanyaan_opsi', function (Blueprint $table) {
            $table->increments('opsi_id');
            $table->integer('pertanyaan_id');
            $table->string('teks_opsi');
            $table->integer('urutan');
        });

        Schema::create('target_responden', function (Blueprint $table) {
            $table->increments('target_responden_id');
            $table->string('kode')->unique();
            $table->string('nama');
        });

        Schema::create('pertanyaan_target_responden', function (Blueprint $table) {
            $table->integer('pertanyaan_id');
            $table->integer('target_responden_id');
        });
    }

    private function siapkanSurveiAktif(): void
    {
        DB::table('survei')->insert([
            'survei_id' => 1,
            'judul_survei' => 'Survei Aktif Uji Guest',
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
            'status' => 'Aktif',
        ]);

        DB::table('aspek')->insert([
            ['aspek_id' => 1, 'nama_aspek' => 'Layanan Sekolah'],
            ['aspek_id' => 4, 'nama_aspek' => 'Sarana Prasarana'],
            ['aspek_id' => 5, 'nama_aspek' => 'Kesiswaan'],
            ['aspek_id' => 7, 'nama_aspek' => 'Kurikulum'],
        ]);

        foreach ([1, 4, 5, 7] as $aspekId) {
            DB::table('aspek_kategori')->insert([
                'aspek_id' => $aspekId,
                'survei_id' => 1,
                'kategori_id' => null,
            ]);
        }

        DB::table('pertanyaan')->insert([
            'pertanyaan_id' => 1,
            'survei_id' => 1,
            'aspek_id' => 1,
            'teks_pertanyaan' => 'Pertanyaan Layanan Uji',
            'jenis' => 'Skala',
            'urutan' => 1,
            'aktif' => 1,
            'inti' => 0,
        ]);
    }
}
