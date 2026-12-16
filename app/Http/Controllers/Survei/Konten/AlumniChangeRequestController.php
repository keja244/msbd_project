<?php

namespace App\Http\Controllers\Survei\Konten;

use App\Http\Controllers\Controller;
use App\Models\AlumniChangeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AlumniChangeRequestController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'pending');
        if (! in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
            $status = 'pending';
        }

        $counts = [
            'pending' => AlumniChangeRequest::where('status', 'pending')->count(),
            'approved' => AlumniChangeRequest::where('status', 'approved')->count(),
            'rejected' => AlumniChangeRequest::where('status', 'rejected')->count(),
            'all' => AlumniChangeRequest::count(),
        ];

        $items = AlumniChangeRequest::query()
            ->with(['reviewer:user_id,role_id,nama_lengkap,username', 'reviewer.role:role_id,nama_role'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('survei.dashboard.konten.alumni-perubahan', [
            'items' => $items,
            'statusFilter' => $status,
            'counts' => $counts,
        ]);
    }

    public function approve(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:1000'],
        ]);

        $reviewerId = session('survei.user_id');
        $alreadyProcessed = false;
        $namaAlumni = '';

        DB::transaction(function () use ($id, $reviewerId, $data, &$alreadyProcessed, &$namaAlumni): void {
            $req = AlumniChangeRequest::query()
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            $namaAlumni = $req->nama_alumni;

            if ($req->status !== 'pending') {
                $alreadyProcessed = true;

                return;
            }

            $baru = $req->data_baru ?? [];
            $now = now();

            if (($req->jenis_pengajuan ?? 'perubahan') === 'baru') {
                $nisn = filled($req->nisn) ? trim((string) $req->nisn) : ('ALM'.$now->format('ymdHis').random_int(10, 99));
                $nis = filled($req->nis) ? trim((string) $req->nis) : null;
                $tahunLulus = (int) ($baru['tahun_lulus'] ?? date('Y'));
                $tahunMasuk = max(1980, $tahunLulus - 3);

                $existingSiswa = DB::table('siswa')
                    ->when($req->nisn, fn ($q) => $q->where('nisn', $req->nisn))
                    ->when(! $req->nisn && $nis, fn ($q) => $q->where('nis', $nis))
                    ->first();

                if ($existingSiswa) {
                    $siswaId = $existingSiswa->siswa_id;
                    DB::table('siswa')->where('siswa_id', $siswaId)->update([
                        'status' => 'Alumni',
                        'updated_at' => $now,
                    ]);
                } else {
                    $siswaId = DB::table('siswa')->insertGetId([
                        'nisn' => mb_substr($nisn, 0, 20),
                        'nis' => $nis ? mb_substr($nis, 0, 30) : null,
                        'nama_lengkap' => mb_substr((string) $req->nama_alumni, 0, 100),
                        'kelas' => 'Alumni',
                        'jenis_kelamin' => in_array($baru['jenis_kelamin'] ?? 'L', ['L', 'P'], true) ? $baru['jenis_kelamin'] : 'L',
                        'tahun_masuk' => $tahunMasuk,
                        'angkatan' => $tahunMasuk,
                        'status' => 'Alumni',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                $existingAlumni = DB::table('alumni')->where('siswa_id', $siswaId)->first();
                if ($existingAlumni) {
                    $alumniId = $existingAlumni->alumni_id;
                    DB::table('alumni')->where('alumni_id', $alumniId)->update([
                        'tahun_lulus' => $tahunLulus,
                        'perguruan_tinggi' => $baru['perguruan_tinggi'] ?? null,
                        'jenjang_lanjutan' => $baru['jenjang_lanjutan'] ?? null,
                        'jurusan_lanjutan' => $baru['jurusan_lanjutan'] ?? null,
                        'jalur_masuk' => $baru['jalur_masuk'] ?? null,
                        'pekerjaan_saat_ini' => $baru['pekerjaan_saat_ini'] ?? null,
                        'deleted_at' => null,
                        'updated_at' => $now,
                    ]);
                } else {
                    $alumniId = DB::table('alumni')->insertGetId([
                        'siswa_id' => $siswaId,
                        'tahun_lulus' => $tahunLulus,
                        'perguruan_tinggi' => $baru['perguruan_tinggi'] ?? null,
                        'jenjang_lanjutan' => $baru['jenjang_lanjutan'] ?? null,
                        'jurusan_lanjutan' => $baru['jurusan_lanjutan'] ?? null,
                        'jalur_masuk' => $baru['jalur_masuk'] ?? null,
                        'pekerjaan_saat_ini' => $baru['pekerjaan_saat_ini'] ?? null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                $req->alumni_id = $alumniId;
            } else {
                DB::table('alumni')
                    ->where('alumni_id', $req->alumni_id)
                    ->whereNull('deleted_at')
                    ->update([
                        'tahun_lulus' => $baru['tahun_lulus'] ?? null,
                        'perguruan_tinggi' => $baru['perguruan_tinggi'] ?? null,
                        'jenjang_lanjutan' => $baru['jenjang_lanjutan'] ?? null,
                        'jurusan_lanjutan' => $baru['jurusan_lanjutan'] ?? null,
                        'jalur_masuk' => $baru['jalur_masuk'] ?? null,
                        'pekerjaan_saat_ini' => $baru['pekerjaan_saat_ini'] ?? null,
                        'updated_at' => $now,
                    ]);
            }

            $req->status = 'approved';
            $req->reviewed_by = is_numeric($reviewerId) ? (int) $reviewerId : null;
            $req->reviewed_at = $now;
            $req->catatan_admin = $data['catatan_admin'] ?? null;
            $req->save();
        });

        if ($alreadyProcessed) {
            return redirect()->back()->with('error', 'Pengajuan ini sudah diproses sebelumnya oleh pengelola lain (anti double-input).');
        }

        return redirect()->route('survei.dashboard.konten.alumni-perubahan.index')
            ->with('success', 'Pengajuan data untuk '.$namaAlumni.' disetujui dan tabel alumni telah diperbarui.');
    }

    public function reject(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'catatan_admin' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $reviewerId = session('survei.user_id');
        $alreadyProcessed = false;
        $namaAlumni = '';

        DB::transaction(function () use ($id, $reviewerId, $data, &$alreadyProcessed, &$namaAlumni): void {
            $req = AlumniChangeRequest::query()
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            $namaAlumni = $req->nama_alumni;

            if ($req->status !== 'pending') {
                $alreadyProcessed = true;

                return;
            }

            $req->update([
                'status' => 'rejected',
                'reviewed_by' => is_numeric($reviewerId) ? (int) $reviewerId : null,
                'reviewed_at' => now(),
                'catatan_admin' => trim((string) $data['catatan_admin']),
            ]);
        });

        if ($alreadyProcessed) {
            return redirect()->back()->with('error', 'Pengajuan ini sudah diproses sebelumnya oleh pengelola lain.');
        }

        return redirect()->route('survei.dashboard.konten.alumni-perubahan.index')
            ->with('success', 'Pengajuan data untuk '.$namaAlumni.' telah ditolak.');
    }
}
