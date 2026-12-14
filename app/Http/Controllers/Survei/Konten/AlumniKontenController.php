<?php

namespace App\Http\Controllers\Survei\Konten;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AlumniKontenController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $tahunLulus = $request->query('tahun_lulus');

        $tahunList = DB::table('alumni')
            ->whereNull('deleted_at')
            ->whereNotNull('tahun_lulus')
            ->distinct()
            ->orderByDesc('tahun_lulus')
            ->pluck('tahun_lulus');

        $items = DB::table('alumni as al')
            ->join('siswa as s', 's.siswa_id', '=', 'al.siswa_id')
            ->whereNull('al.deleted_at')
            ->when(is_numeric($tahunLulus), fn ($q) => $q->where('al.tahun_lulus', (int) $tahunLulus))
            ->when($cari !== '', function ($q) use ($cari): void {
                $like = '%'.addcslashes($cari, '%_\\').'%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('s.nama_lengkap', 'like', $like)
                        ->orWhere('s.nisn', 'like', $like)
                        ->orWhere('s.nis', 'like', $like)
                        ->orWhere('al.perguruan_tinggi', 'like', $like)
                        ->orWhere('al.pekerjaan_saat_ini', 'like', $like);
                });
            })
            ->select('al.*', 's.nama_lengkap', 's.nisn', 's.nis')
            ->orderByDesc('al.tahun_lulus')
            ->orderBy('s.nama_lengkap')
            ->paginate(15)
            ->withQueryString();

        return view('survei.dashboard.konten.alumni', [
            'mode' => 'index',
            'items' => $items,
            'tahunList' => $tahunList,
            'cari' => $cari,
            'tahunLulus' => $tahunLulus,
        ]);
    }

    public function create(): View
    {
        $siswaList = DB::table('siswa')
            ->whereNull('deleted_at')
            ->whereNotExists(function ($q): void {
                $q->selectRaw('1')
                    ->from('alumni')
                    ->whereColumn('alumni.siswa_id', 'siswa.siswa_id')
                    ->whereNull('alumni.deleted_at');
            })
            ->orderBy('nama_lengkap')
            ->get(['siswa_id', 'nisn', 'nama_lengkap', 'kelas']);

        return view('survei.dashboard.konten.alumni', [
            'mode' => 'create',
            'siswaList' => $siswaList,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'siswa_id' => [
                'required',
                'integer',
                'exists:siswa,siswa_id',
                Rule::unique('alumni', 'siswa_id'),
            ],
            'tahun_lulus' => ['required', 'integer', 'min:1990', 'max:2100'],
            'perguruan_tinggi' => ['nullable', 'string', 'max:150'],
            'jenjang_lanjutan' => ['nullable', 'string', 'max:100'],
            'jurusan_lanjutan' => ['nullable', 'string', 'max:100'],
            'jalur_masuk' => ['nullable', 'string', 'max:100'],
            'pekerjaan_saat_ini' => ['nullable', 'string', 'max:100'],
        ]);

        DB::table('alumni')->insert([
            'siswa_id' => $data['siswa_id'],
            'tahun_lulus' => $data['tahun_lulus'],
            'perguruan_tinggi' => $data['perguruan_tinggi'] ?? null,
            'jenjang_lanjutan' => $data['jenjang_lanjutan'] ?? null,
            'jurusan_lanjutan' => $data['jurusan_lanjutan'] ?? null,
            'jalur_masuk' => $data['jalur_masuk'] ?? null,
            'pekerjaan_saat_ini' => $data['pekerjaan_saat_ini'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('survei.dashboard.konten.alumni.index')
            ->with('success', 'Data alumni berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $item = DB::table('alumni as al')
            ->join('siswa as s', 's.siswa_id', '=', 'al.siswa_id')
            ->where('al.alumni_id', $id)
            ->whereNull('al.deleted_at')
            ->select('al.*', 's.nama_lengkap', 's.nisn')
            ->first();

        abort_if(! $item, 404);

        return view('survei.dashboard.konten.alumni', [
            'mode' => 'edit',
            'item' => $item,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $item = DB::table('alumni')
            ->where('alumni_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $item, 404);

        $data = $request->validate([
            'tahun_lulus' => ['required', 'integer', 'min:1990', 'max:2100'],
            'perguruan_tinggi' => ['nullable', 'string', 'max:150'],
            'jenjang_lanjutan' => ['nullable', 'string', 'max:100'],
            'jurusan_lanjutan' => ['nullable', 'string', 'max:100'],
            'jalur_masuk' => ['nullable', 'string', 'max:100'],
            'pekerjaan_saat_ini' => ['nullable', 'string', 'max:100'],
        ]);

        DB::table('alumni')
            ->where('alumni_id', $id)
            ->update([
                'tahun_lulus' => $data['tahun_lulus'],
                'perguruan_tinggi' => $data['perguruan_tinggi'] ?? null,
                'jenjang_lanjutan' => $data['jenjang_lanjutan'] ?? null,
                'jurusan_lanjutan' => $data['jurusan_lanjutan'] ?? null,
                'jalur_masuk' => $data['jalur_masuk'] ?? null,
                'pekerjaan_saat_ini' => $data['pekerjaan_saat_ini'] ?? null,
                'updated_at' => now(),
            ]);

        return redirect()->route('survei.dashboard.konten.alumni.index')
            ->with('success', 'Data alumni berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        DB::table('alumni')
            ->where('alumni_id', $id)
            ->update(['deleted_at' => now(), 'updated_at' => now()]);

        return redirect()->route('survei.dashboard.konten.alumni.index')
            ->with('success', 'Data alumni berhasil dihapus.');
    }
}
