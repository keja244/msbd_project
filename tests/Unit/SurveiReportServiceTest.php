<?php

namespace Tests\Unit;

use App\Services\SurveiReportService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SurveiReportServiceTest extends TestCase
{
    public function test_ikm_menggunakan_bobot_dan_mengecualikan_aspek_null(): void
    {
        $service = new SurveiReportService();

        $hasil = [
            ['rata' => 4.0, 'bobot' => 2.0],
            ['rata' => 2.0, 'bobot' => 1.0],
            ['rata' => null, 'bobot' => 10.0],
        ];

        $this->assertSame(10.0 / 3.0, $service->hitungIkmDariHasil($hasil));
    }

    public function test_ikm_menerima_objek_dari_ambil_rata_aspek(): void
    {
        $service = new SurveiReportService();

        $hasil = (object) [
            'rata' => 3.5,
            'bobot' => 2.0,
        ];

        $this->assertSame(3.5, $service->hitungIkmDariHasil([$hasil]));
    }

    public function test_ikm_null_bila_semua_aspek_tidak_memiliki_nilai(): void
    {
        $service = new SurveiReportService();

        $hasil = [
            ['rata' => null, 'bobot' => 1.0],
            ['rata' => null, 'bobot' => 2.0],
        ];

        $this->assertNull($service->hitungIkmDariHasil($hasil));
    }

    public function test_resolver_mengembalikan_pasangan_view_yang_konsisten(): void
    {
        $service = new SurveiReportService();

        $this->assertSame([
            'jawaban' => 'v_jawaban_sarpras',
            'pertanyaan' => 'v_pertanyaan_sarpras',
        ], $service->resolverSumber('sarpras'));

        $this->assertSame([
            'jawaban' => 'v_jawaban_kesiswaan',
            'pertanyaan' => 'v_pertanyaan_kesiswaan',
        ], $service->resolverSumber('kesiswaan'));

        $this->assertSame([
            'jawaban' => 'jawaban',
            'pertanyaan' => 'pertanyaan',
        ], $service->resolverSumber('kepsek'));

        $sarpras = $service->resolverSumber('sarpras');
        $this->assertNotSame('v_jawaban_kesiswaan', $sarpras['jawaban']);
        $this->assertNotSame('v_pertanyaan_kesiswaan', $sarpras['pertanyaan']);
    }

    public function test_role_tidak_dikenal_ditolak(): void
    {
        $service = new SurveiReportService();

        $this->expectException(InvalidArgumentException::class);
        $service->resolverSumber('role_tidak_dikenal');
    }
}
