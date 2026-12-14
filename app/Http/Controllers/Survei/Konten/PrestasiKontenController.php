<?php

namespace App\Http\Controllers\Survei\Konten;

use App\Http\Controllers\Controller;
use App\Support\PrestasiStatistik;
use App\Support\UploadGambar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PrestasiKontenController extends Controller
{
    private const TINGKAT = ['Kabupaten', 'Provinsi', 'Nasional', 'Internasional'];

    public function index(): View
    {
        $items = DB::table('prestasi as pr')
            ->leftJoin('ekskul_master as em', 'em.ekskul_master_id', '=', 'pr.ekskul_id')
            ->whereNull('pr.deleted_at')
            ->select('pr.*', 'em.nama_ekskul')
            ->orderByDesc('pr.tahun')
            ->orderByDesc('pr.prestasi_id')
            ->paginate(12);

        return view('survei.dashboard.konten.prestasi', [
            'mode' => 'index',
            'items' => $items,
            'ringkasan' => PrestasiStatistik::ringkasan(),
            'statistikTahunan' => PrestasiStatistik::perTahun(),
            'tingkatList' => self::TINGKAT,
        ]);
    }

    public function create(): View
    {
        return view('survei.dashboard.konten.prestasi', [
            'mode' => 'create',
            'tingkatList' => self::TINGKAT,
            'ekskulList' => DB::table('ekskul_master')
                ->whereNull('deleted_at')
                ->orderBy('nama_ekskul')
                ->get(['ekskul_master_id', 'nama_ekskul']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_kejuaraan' => ['required', 'string', 'max:150'],
            'tingkat' => ['required', 'in:'.implode(',', self::TINGKAT)],
            'juara' => ['required', 'string', 'max:50'],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'penyelenggara' => ['nullable', 'string', 'max:100'],
            'ekskul_id' => ['nullable', 'integer', 'exists:ekskul_master,ekskul_master_id'],
            'nama_kegiatan' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'foto_url' => ['nullable', 'string', 'max:255'],
        ]);

        $payload = [
            'nama_kejuaraan' => $data['nama_kejuaraan'],
            'tingkat' => $data['tingkat'],
            'juara' => $data['juara'],
            'tahun' => $data['tahun'],
            'penyelenggara' => $data['penyelenggara'] ?? null,
            'ekskul_id' => $data['ekskul_id'] ?? null,
            'nama_kegiatan' => $data['nama_kegiatan'] ?? null,
            'keterangan' => $data['keterangan'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('prestasi', 'foto')) {
            $payload['foto'] = UploadGambar::simpan($request, 'prestasi', 'foto', 'foto_url', null);
        }

        DB::table('prestasi')->insert($payload);

        return redirect()->route('survei.dashboard.konten.prestasi.index')
            ->with('success', 'Data prestasi berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $item = DB::table('prestasi')
            ->where('prestasi_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $item, 404);

        return view('survei.dashboard.konten.prestasi', [
            'mode' => 'edit',
            'item' => $item,
            'tingkatList' => self::TINGKAT,
            'ekskulList' => DB::table('ekskul_master')
                ->whereNull('deleted_at')
                ->orderBy('nama_ekskul')
                ->get(['ekskul_master_id', 'nama_ekskul']),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $item = DB::table('prestasi')
            ->where('prestasi_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $item, 404);

        $data = $request->validate([
            'nama_kejuaraan' => ['required', 'string', 'max:150'],
            'tingkat' => ['required', 'in:'.implode(',', self::TINGKAT)],
            'juara' => ['required', 'string', 'max:50'],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'penyelenggara' => ['nullable', 'string', 'max:100'],
            'ekskul_id' => ['nullable', 'integer', 'exists:ekskul_master,ekskul_master_id'],
            'nama_kegiatan' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'foto_url' => ['nullable', 'string', 'max:255'],
        ]);

        $payload = [
            'nama_kejuaraan' => $data['nama_kejuaraan'],
            'tingkat' => $data['tingkat'],
            'juara' => $data['juara'],
            'tahun' => $data['tahun'],
            'penyelenggara' => $data['penyelenggara'] ?? null,
            'ekskul_id' => $data['ekskul_id'] ?? null,
            'nama_kegiatan' => $data['nama_kegiatan'] ?? null,
            'keterangan' => $data['keterangan'] ?? null,
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('prestasi', 'foto')) {
            $payload['foto'] = UploadGambar::simpan($request, 'prestasi', 'foto', 'foto_url', $item->foto ?? null);
        }

        DB::table('prestasi')
            ->where('prestasi_id', $id)
            ->update($payload);

        return redirect()->route('survei.dashboard.konten.prestasi.index')
            ->with('success', 'Data prestasi berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        DB::table('prestasi')
            ->where('prestasi_id', $id)
            ->update(['deleted_at' => now(), 'updated_at' => now()]);

        return redirect()->route('survei.dashboard.konten.prestasi.index')
            ->with('success', 'Data prestasi berhasil dihapus.');
    }
}
