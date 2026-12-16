<?php

namespace App\Http\Controllers;

use App\Models\KelulusanSiswa;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PublikKelulusanController extends Controller
{
    public function index(): View
    {
        [$konten, $jadwalAktif, $waktuBuka, $sudahDibuka] = $this->statusJadwal();

        return view('spmb.kelulusan', [
            'konten' => $konten,
            'jadwalAktif' => $jadwalAktif,
            'waktuBuka' => $waktuBuka,
            'sudahDibuka' => $sudahDibuka,
            'hasil' => null,
            'sudahDicek' => false,
            'inputNama' => '',
            'inputNisn' => '',
        ]);
    }

    public function cek(Request $request): View
    {
        [$konten, $jadwalAktif, $waktuBuka, $sudahDibuka] = $this->statusJadwal();

        if (! $jadwalAktif || ! $waktuBuka || ! $sudahDibuka) {
            return view('spmb.kelulusan', [
                'konten' => $konten,
                'jadwalAktif' => $jadwalAktif,
                'waktuBuka' => $waktuBuka,
                'sudahDibuka' => $sudahDibuka,
                'hasil' => null,
                'sudahDicek' => false,
                'inputNama' => '',
                'inputNisn' => '',
            ]);
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'nisn' => ['required', 'string', 'max:20'],
        ]);

        $namaInput = trim($data['nama']);
        $nisnInput = trim($data['nisn']);

        $siswa = KelulusanSiswa::query()
            ->where('nisn', $nisnInput)
            ->whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower($namaInput)])
            ->first();

        return view('spmb.kelulusan', [
            'konten' => $konten,
            'jadwalAktif' => $jadwalAktif,
            'waktuBuka' => $waktuBuka,
            'sudahDibuka' => $sudahDibuka,
            'hasil' => $siswa,
            'sudahDicek' => true,
            'inputNama' => $namaInput,
            'inputNisn' => $nisnInput,
        ]);
    }

    public function exportPdf(Request $request)
    {
        [$konten, $jadwalAktif, $waktuBuka, $sudahDibuka] = $this->statusJadwal();
        abort_unless($jadwalAktif && $waktuBuka && $sudahDibuka, 403, 'Pengumuman kelulusan belum dibuka.');

        $nisn = trim((string) $request->query('nisn', ''));
        $nama = trim((string) $request->query('nama', ''));

        $siswa = KelulusanSiswa::query()
            ->where('nisn', $nisn)
            ->whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower($nama)])
            ->where('status_lulus', 'Lulus')
            ->firstOrFail();

        $pdf = Pdf::loadView('spmb.kelulusan-pdf', [
            'siswa' => $siswa,
            'konten' => $konten,
            'tanggalCetak' => Carbon::now('Asia/Jakarta')->translatedFormat('d F Y'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('surat-kelulusan-'.$siswa->nisn.'.pdf');
    }

    private function statusJadwal(): array
    {
        $konten = Schema::hasTable('halaman_konten')
            ? DB::table('halaman_konten')->where('kunci', 'pengumuman_siswa')->first()
            : null;

        $meta = ($konten && $konten->metadata) ? json_decode($konten->metadata, true) : [];
        $jadwalAktif = (bool) ($meta['jadwal_aktif'] ?? false);
        $waktuStr = $meta['waktu_pengumuman'] ?? null;

        if (! $jadwalAktif || empty($waktuStr)) {
            return [$konten, false, null, false];
        }

        $waktuBuka = Carbon::parse($waktuStr, 'Asia/Jakarta');
        $sudahDibuka = now('Asia/Jakarta')->greaterThanOrEqualTo($waktuBuka);

        return [$konten, true, $waktuBuka, $sudahDibuka];
    }
}
