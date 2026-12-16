<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use App\Support\UploadGambar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class OsisController extends Controller
{
    public function index(): View
    {
        $items = Schema::hasTable('osis_items')
            ? DB::table('osis_items')
                ->whereNull('deleted_at')
                ->orderBy('kategori')
                ->orderByDesc('created_at')
                ->get()
            : collect();

        $osis = Schema::hasTable('halaman_konten')
            ? DB::table('halaman_konten')->where('kunci', 'osis')->first()
            : null;

        $totalPengurus = $items->where('kategori', 'pengurus')->count();
        $totalKegiatan = $items->where('kategori', 'kegiatan')->count();
        $totalAktif = $items->where('status', 'Aktif')->count();

        return view('survei.dashboard.osis.index', [
            'items' => $items,
            'osis' => $osis,
            'totalItems' => $items->count(),
            'totalPengurus' => $totalPengurus,
            'totalKegiatan' => $totalKegiatan,
            'totalAktif' => $totalAktif,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'in:pengurus,kegiatan'],
            'jabatan_divisi' => ['nullable', 'string', 'max:100'],
            'periode' => ['nullable', 'string', 'max:40'],
            'tanggal_kegiatan' => ['nullable', 'date'],
            'deskripsi' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'foto_url' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:Aktif,Nonaktif'],
        ]);

        $fotoPath = UploadGambar::simpan($request, 'osis', 'foto', 'foto_url', null);

        DB::table('osis_items')->insert([
            'judul' => $data['judul'],
            'kategori' => $data['kategori'],
            'jabatan_divisi' => $data['jabatan_divisi'] ?? null,
            'periode' => $data['periode'] ?? null,
            'tanggal_kegiatan' => $data['tanggal_kegiatan'] ?? null,
            'deskripsi' => $data['deskripsi'] ?? null,
            'foto' => $fotoPath,
            'status' => $data['status'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('survei.dashboard.osis.index')
            ->with('success', 'Data OSIS berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $item = DB::table('osis_items')
            ->where('id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $item, 404);

        return view('survei.dashboard.osis.edit', [
            'item' => $item,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $item = DB::table('osis_items')
            ->where('id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $item, 404);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'in:pengurus,kegiatan'],
            'jabatan_divisi' => ['nullable', 'string', 'max:100'],
            'periode' => ['nullable', 'string', 'max:40'],
            'tanggal_kegiatan' => ['nullable', 'date'],
            'deskripsi' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'foto_url' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:Aktif,Nonaktif'],
        ]);

        $fotoPath = UploadGambar::simpan($request, 'osis', 'foto', 'foto_url', $item->foto ?? null);

        DB::table('osis_items')
            ->where('id', $id)
            ->update([
                'judul' => $data['judul'],
                'kategori' => $data['kategori'],
                'jabatan_divisi' => $data['jabatan_divisi'] ?? null,
                'periode' => $data['periode'] ?? null,
                'tanggal_kegiatan' => $data['tanggal_kegiatan'] ?? null,
                'deskripsi' => $data['deskripsi'] ?? null,
                'foto' => $fotoPath,
                'status' => $data['status'],
                'updated_at' => now(),
            ]);

        return redirect()->route('survei.dashboard.osis.index')
            ->with('success', 'Data OSIS berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        DB::table('osis_items')
            ->where('id', $id)
            ->update([
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);

        return redirect()->route('survei.dashboard.osis.index')
            ->with('success', 'Data OSIS berhasil dihapus.');
    }

    public function updateProfil(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'subjudul' => ['nullable', 'string', 'max:255'],
            'isi' => ['required', 'string'],
            'periode' => ['nullable', 'string', 'max:40'],
            'ketua' => ['nullable', 'string', 'max:120'],
            'visi' => ['nullable', 'string', 'max:500'],
        ]);

        DB::table('halaman_konten')->updateOrInsert(
            ['kunci' => 'osis'],
            [
                'judul' => $data['judul'],
                'subjudul' => $data['subjudul'] ?? null,
                'isi' => $data['isi'],
                'metadata' => json_encode([
                    'periode' => $data['periode'] ?? '',
                    'ketua' => $data['ketua'] ?? '',
                    'visi' => $data['visi'] ?? '',
                ]),
                'updated_by' => session('survei.user_id'),
                'updated_at' => now(),
            ]
        );

        return redirect()->route('survei.dashboard.osis.index')
            ->with('success', 'Profil & informasi halaman OSIS berhasil diperbarui.');
    }
}
