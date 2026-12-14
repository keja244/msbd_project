<?php

namespace App\Http\Controllers\Survei\Konten;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SiswaKontenController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $angkatan = $request->query('angkatan');
        $status = (string) $request->query('status', '');

        $angkatanList = DB::table('siswa')
            ->whereNull('deleted_at')
            ->whereNotNull('angkatan')
            ->distinct()
            ->orderByDesc('angkatan')
            ->pluck('angkatan');

        $items = DB::table('siswa')
            ->whereNull('deleted_at')
            ->when(is_numeric($angkatan), fn ($q) => $q->where('angkatan', (int) $angkatan))
            ->when(in_array($status, ['Aktif', 'Lulus', 'Pindah', 'Keluar', 'Alumni'], true), fn ($q) => $q->where('status', $status))
            ->when($cari !== '', function ($q) use ($cari): void {
                $like = '%'.addcslashes($cari, '%_\\').'%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('nama_lengkap', 'like', $like)
                        ->orWhere('nis', 'like', $like)
                        ->orWhere('nisn', 'like', $like)
                        ->orWhere('kelas', 'like', $like);
                });
            })
            ->orderBy('kelas')
            ->orderBy('nama_lengkap')
            ->paginate(15)
            ->withQueryString();

        return view('survei.dashboard.konten.siswa', [
            'mode' => 'index',
            'items' => $items,
            'angkatanList' => $angkatanList,
            'cari' => $cari,
            'angkatan' => $angkatan,
            'statusFilter' => $status,
        ]);
    }

    public function create(): View
    {
        return view('survei.dashboard.konten.siswa', [
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nisn' => ['required', 'string', 'max:20', Rule::unique('siswa', 'nisn')],
            'nis' => ['nullable', 'string', 'max:30', Rule::unique('siswa', 'nis')],
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'kelas' => ['required', 'string', 'max:20'],
            'tahun_masuk' => ['required', 'integer', 'min:2000', 'max:2100'],
            'status' => ['required', 'in:Aktif,Lulus,Pindah,Keluar,Alumni'],
            'jenis_kelamin' => ['required', 'in:L,P'],
        ]);

        DB::table('siswa')->insert([
            'nisn' => $data['nisn'],
            'nis' => $data['nis'] ?: null,
            'nama_lengkap' => $data['nama_lengkap'],
            'kelas' => $data['kelas'],
            'tahun_masuk' => $data['tahun_masuk'],
            'status' => $data['status'],
            'jenis_kelamin' => $data['jenis_kelamin'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('survei.dashboard.konten.siswa.index')
            ->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $item = DB::table('siswa')
            ->where('siswa_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $item, 404);

        return view('survei.dashboard.konten.siswa', [
            'mode' => 'edit',
            'item' => $item,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $item = DB::table('siswa')
            ->where('siswa_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $item, 404);

        $data = $request->validate([
            'nisn' => ['required', 'string', 'max:20', Rule::unique('siswa', 'nisn')->ignore($id, 'siswa_id')],
            'nis' => ['nullable', 'string', 'max:30', Rule::unique('siswa', 'nis')->ignore($id, 'siswa_id')],
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'kelas' => ['required', 'string', 'max:20'],
            'tahun_masuk' => ['required', 'integer', 'min:2000', 'max:2100'],
            'status' => ['required', 'in:Aktif,Lulus,Pindah,Keluar,Alumni'],
            'jenis_kelamin' => ['required', 'in:L,P'],
        ]);

        DB::table('siswa')
            ->where('siswa_id', $id)
            ->update([
                'nisn' => $data['nisn'],
                'nis' => $data['nis'] ?: null,
                'nama_lengkap' => $data['nama_lengkap'],
                'kelas' => $data['kelas'],
                'tahun_masuk' => $data['tahun_masuk'],
                'status' => $data['status'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'updated_at' => now(),
            ]);

        return redirect()->route('survei.dashboard.konten.siswa.index')
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        DB::table('siswa')
            ->where('siswa_id', $id)
            ->update(['deleted_at' => now(), 'updated_at' => now()]);

        return redirect()->route('survei.dashboard.konten.siswa.index')
            ->with('success', 'Data siswa berhasil dihapus.');
    }

    /**
     * Mutasi massal siswa aktif 1 angkatan menjadi alumni dalam satu transaksi DB.
     */
    public function mutasiAlumniMassal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'angkatan' => ['required', 'integer', 'min:1990', 'max:2100'],
            'tahun_lulus' => ['nullable', 'integer', 'min:1990', 'max:2100'],
        ]);

        $angkatan = (int) $data['angkatan'];
        $tahunLulus = (int) ($data['tahun_lulus'] ?? date('Y'));
        $terproses = 0;

        DB::transaction(function () use ($angkatan, $tahunLulus, &$terproses): void {
            $now = now();

            $siswaList = DB::table('siswa')
                ->whereNull('deleted_at')
                ->where('status', 'Aktif')
                ->where('angkatan', $angkatan)
                ->get(['siswa_id']);

            if ($siswaList->isEmpty()) {
                return;
            }

            $ids = $siswaList->pluck('siswa_id')->all();

            DB::table('siswa')
                ->whereIn('siswa_id', $ids)
                ->update([
                    'status' => 'Alumni',
                    'updated_at' => $now,
                ]);

            foreach ($ids as $siswaId) {
                DB::table('alumni')->updateOrInsert(
                    ['siswa_id' => $siswaId],
                    [
                        'tahun_lulus' => $tahunLulus,
                        'updated_at' => $now,
                        'deleted_at' => null,
                    ]
                );
            }

            $terproses = count($ids);
        });

        if ($terproses === 0) {
            return redirect()->route('survei.dashboard.konten.siswa.index')
                ->with('error', "Tidak ditemukan siswa berstatus Aktif pada angkatan {$angkatan}.");
        }

        return redirect()->route('survei.dashboard.konten.siswa.index')
            ->with('success', "Berhasil memutasi {$terproses} siswa aktif angkatan {$angkatan} menjadi Alumni (lulus {$tahunLulus}).");
    }
}
