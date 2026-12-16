<?php

namespace App\Http\Controllers;

use App\Models\AlumniChangeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AlumniController extends Controller
{
    public function index()
    {
        $perTahun = [];

        if (Schema::hasTable('alumni') && Schema::hasTable('siswa')) {
            $rows = DB::table('alumni as al')
                ->join('siswa as s', 's.siswa_id', '=', 'al.siswa_id')
                ->whereNull('al.deleted_at')
                ->whereNull('s.deleted_at')
                ->select(
                    'al.alumni_id',
                    'al.tahun_lulus',
                    'al.perguruan_tinggi',
                    'al.jenjang_lanjutan',
                    'al.jurusan_lanjutan',
                    'al.jalur_masuk',
                    'al.pekerjaan_saat_ini',
                    's.nama_lengkap',
                    's.nis'
                )
                ->orderByDesc('al.tahun_lulus')
                ->orderBy('s.nama_lengkap')
                ->get();

            foreach ($rows as $row) {
                $tahun = (int) ($row->tahun_lulus ?? date('Y'));
                $perTahun[$tahun][] = [
                    'alumni_id' => (int) $row->alumni_id,
                    'nama' => (string) $row->nama_lengkap,
                    'nis' => (string) ($row->nis ?? '-'),
                    'tahun' => $tahun,
                    'perguruan_tinggi' => (string) ($row->perguruan_tinggi ?? ''),
                    'jenjang_lanjutan' => (string) ($row->jenjang_lanjutan ?? ''),
                    'jurusan_lanjutan' => (string) ($row->jurusan_lanjutan ?? ''),
                    'jalur_masuk' => (string) ($row->jalur_masuk ?? ''),
                    'pekerjaan_saat_ini' => (string) ($row->pekerjaan_saat_ini ?? ''),
                ];
            }
        }

        return view('direktori.alumni', compact('perTahun'));
    }

    public function ajukanPerubahan(Request $request): RedirectResponse
    {
        $jenis = (string) $request->input('jenis_pengajuan', 'perubahan');
        if (! in_array($jenis, ['perubahan', 'baru'], true)) {
            $jenis = 'perubahan';
        }

        if ($jenis === 'baru') {
            $data = $request->validate([
                'jenis_pengajuan' => ['required', 'in:baru'],
                'nama_alumni' => ['required', 'string', 'max:100'],
                'nis' => ['nullable', 'string', 'max:30'],
                'nisn' => ['nullable', 'string', 'max:20'],
                'jenis_kelamin' => ['required', 'in:L,P'],
                'tahun_lulus' => ['required', 'integer', 'min:1980', 'max:2100'],
                'perguruan_tinggi' => ['nullable', 'string', 'max:150'],
                'jenjang_lanjutan' => ['nullable', 'string', 'max:100'],
                'jurusan_lanjutan' => ['nullable', 'string', 'max:100'],
                'jalur_masuk' => ['nullable', 'string', 'max:100'],
                'pekerjaan_saat_ini' => ['nullable', 'string', 'max:100'],
                'alasan' => ['required', 'string', 'min:5', 'max:1000'],
            ]);

            $dataBaru = [
                'nama_alumni' => trim((string) $data['nama_alumni']),
                'nis' => filled($data['nis'] ?? null) ? trim((string) $data['nis']) : null,
                'nisn' => filled($data['nisn'] ?? null) ? trim((string) $data['nisn']) : null,
                'jenis_kelamin' => $data['jenis_kelamin'],
                'tahun_lulus' => (int) $data['tahun_lulus'],
                'perguruan_tinggi' => filled($data['perguruan_tinggi'] ?? null) ? trim((string) $data['perguruan_tinggi']) : null,
                'jenjang_lanjutan' => filled($data['jenjang_lanjutan'] ?? null) ? trim((string) $data['jenjang_lanjutan']) : null,
                'jurusan_lanjutan' => filled($data['jurusan_lanjutan'] ?? null) ? trim((string) $data['jurusan_lanjutan']) : null,
                'jalur_masuk' => filled($data['jalur_masuk'] ?? null) ? trim((string) $data['jalur_masuk']) : null,
                'pekerjaan_saat_ini' => filled($data['pekerjaan_saat_ini'] ?? null) ? trim((string) $data['pekerjaan_saat_ini']) : null,
            ];

            AlumniChangeRequest::create([
                'jenis_pengajuan' => 'baru',
                'alumni_id' => null,
                'nis' => $dataBaru['nis'],
                'nisn' => $dataBaru['nisn'],
                'nama_alumni' => $dataBaru['nama_alumni'],
                'data_lama' => [],
                'data_baru' => $dataBaru,
                'alasan' => trim((string) $data['alasan']),
                'status' => 'pending',
            ]);

            return redirect()->route('alumni')
                ->with('success', 'Pengajuan penambahan data alumni baru atas nama '.$dataBaru['nama_alumni'].' telah dikirim dan menunggu persetujuan pengelola.');
        }

        $data = $request->validate([
            'alumni_id' => ['required', 'integer', 'exists:alumni,alumni_id'],
            'tahun_lulus' => ['required', 'integer', 'min:1980', 'max:2100'],
            'perguruan_tinggi' => ['nullable', 'string', 'max:150'],
            'jenjang_lanjutan' => ['nullable', 'string', 'max:100'],
            'jurusan_lanjutan' => ['nullable', 'string', 'max:100'],
            'jalur_masuk' => ['nullable', 'string', 'max:100'],
            'pekerjaan_saat_ini' => ['nullable', 'string', 'max:100'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $alumni = DB::table('alumni as al')
            ->join('siswa as s', 's.siswa_id', '=', 'al.siswa_id')
            ->where('al.alumni_id', $data['alumni_id'])
            ->whereNull('al.deleted_at')
            ->whereNull('s.deleted_at')
            ->select(
                'al.alumni_id',
                'al.tahun_lulus',
                'al.perguruan_tinggi',
                'al.jenjang_lanjutan',
                'al.jurusan_lanjutan',
                'al.jalur_masuk',
                'al.pekerjaan_saat_ini',
                's.nama_lengkap',
                's.nis'
            )
            ->first();

        abort_if(! $alumni, 404);

        $dataLama = [
            'tahun_lulus' => $alumni->tahun_lulus ? (int) $alumni->tahun_lulus : null,
            'perguruan_tinggi' => $alumni->perguruan_tinggi,
            'jenjang_lanjutan' => $alumni->jenjang_lanjutan,
            'jurusan_lanjutan' => $alumni->jurusan_lanjutan,
            'jalur_masuk' => $alumni->jalur_masuk,
            'pekerjaan_saat_ini' => $alumni->pekerjaan_saat_ini,
        ];

        $dataBaru = [
            'tahun_lulus' => (int) $data['tahun_lulus'],
            'perguruan_tinggi' => filled($data['perguruan_tinggi'] ?? null) ? trim((string) $data['perguruan_tinggi']) : null,
            'jenjang_lanjutan' => filled($data['jenjang_lanjutan'] ?? null) ? trim((string) $data['jenjang_lanjutan']) : null,
            'jurusan_lanjutan' => filled($data['jurusan_lanjutan'] ?? null) ? trim((string) $data['jurusan_lanjutan']) : null,
            'jalur_masuk' => filled($data['jalur_masuk'] ?? null) ? trim((string) $data['jalur_masuk']) : null,
            'pekerjaan_saat_ini' => filled($data['pekerjaan_saat_ini'] ?? null) ? trim((string) $data['pekerjaan_saat_ini']) : null,
        ];

        AlumniChangeRequest::create([
            'jenis_pengajuan' => 'perubahan',
            'alumni_id' => (int) $alumni->alumni_id,
            'nis' => $alumni->nis,
            'nama_alumni' => (string) $alumni->nama_lengkap,
            'data_lama' => $dataLama,
            'data_baru' => $dataBaru,
            'alasan' => trim((string) $data['alasan']),
            'status' => 'pending',
        ]);

        return redirect()->route('alumni')
            ->with('success', 'Pengajuan perubahan data atas nama '.$alumni->nama_lengkap.' telah dikirim dan menunggu persetujuan pengelola.');
    }
}
