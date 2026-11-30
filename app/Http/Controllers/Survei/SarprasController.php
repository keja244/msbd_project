<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SarprasController extends Controller
{
    // =========================================================================
    // MANAJEMEN FASILITAS (sarana_prasarana)
    // =========================================================================

    public function index()
    {
        $fasilitas = DB::table('sarana_prasarana')
            ->whereNull('deleted_at')
            ->orderBy('sarpras_id')
            ->get();

        $totalFasilitas = $fasilitas->count();
        $totalBaik = $fasilitas->where('kondisi', 'Baik')->count();
        $totalRusakRingan = $fasilitas->where('kondisi', 'Rusak Ringan')->count();
        $totalRusakBerat = $fasilitas->where('kondisi', 'Rusak Berat')->count();

        return view('survei.dashboard.sarpras.fasilitas-index', compact(
            'fasilitas',
            'totalFasilitas',
            'totalBaik',
            'totalRusakRingan',
            'totalRusakBerat'
        ));
    }

    public function create()
    {
        return view('survei.dashboard.sarpras.fasilitas-create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_fasilitas' => 'required|string|max:150',
            'kategori'       => 'required|string|max:100',
            'kondisi'        => 'required|in:Baik,Rusak Ringan,Rusak Berat',
            'jumlah'         => 'required|integer|min:1',
            'foto'           => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'keterangan'     => 'nullable|string|max:255',
            'deskripsi'      => 'nullable|string',
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store('sarpras', 'public');
        }

        DB::table('sarana_prasarana')->insert([
            'user_id'        => session('survei.user_id'),
            'nama_fasilitas' => $validated['nama_fasilitas'],
            'kategori'       => $validated['kategori'],
            'kondisi'        => $validated['kondisi'],
            'jumlah'         => $validated['jumlah'],
            'foto'           => $fotoPath,
            'keterangan'     => $validated['keterangan'] ?? null,
            'deskripsi'      => $validated['deskripsi'] ?? null,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        return redirect()
            ->route('survei.dashboard.sarpras.index')
            ->with('success', 'Data sarana & prasarana berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $item = DB::table('sarana_prasarana')
            ->where('sarpras_id', $id)
            ->whereNull('deleted_at')
            ->firstOrFail();

        return view('survei.dashboard.sarpras.fasilitas-edit', compact('item'));
    }

    public function update(Request $request, $id)
    {
        $item = DB::table('sarana_prasarana')
            ->where('sarpras_id', $id)
            ->whereNull('deleted_at')
            ->firstOrFail();

        $validated = $request->validate([
            'nama_fasilitas' => 'required|string|max:150',
            'kategori'       => 'required|string|max:100',
            'kondisi'        => 'required|in:Baik,Rusak Ringan,Rusak Berat',
            'jumlah'         => 'required|integer|min:1',
            'foto'           => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'keterangan'     => 'nullable|string|max:255',
            'deskripsi'      => 'nullable|string',
        ]);

        $fotoPath = $item->foto;
        if ($request->hasFile('foto')) {
            if ($fotoPath && Storage::disk('public')->exists($fotoPath)) {
                Storage::disk('public')->delete($fotoPath);
            }
            $fotoPath = $request->file('foto')->store('sarpras', 'public');
        }

        DB::table('sarana_prasarana')
            ->where('sarpras_id', $id)
            ->update([
                'nama_fasilitas' => $validated['nama_fasilitas'],
                'kategori'       => $validated['kategori'],
                'kondisi'        => $validated['kondisi'],
                'jumlah'         => $validated['jumlah'],
                'foto'           => $fotoPath,
                'keterangan'     => $validated['keterangan'] ?? null,
                'deskripsi'      => $validated['deskripsi'] ?? null,
                'updated_at'     => now(),
            ]);

        return redirect()
            ->route('survei.dashboard.sarpras.index')
            ->with('success', 'Data sarana & prasarana berhasil diperbarui.');
    }

    public function destroy($id)
    {
        DB::table('sarana_prasarana')
            ->where('sarpras_id', $id)
            ->update([
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('survei.dashboard.sarpras.index')
            ->with('success', 'Data sarana & prasarana berhasil dihapus.');
    }

    // =========================================================================
    // MANAJEMEN PERTANYAAN SURVEI ASPEK SARPRAS (aspek_id = 4, Skala 1 - 4)
    // =========================================================================

    public function pertanyaanIndex()
    {
        $periode = DB::table('survei')
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->orderByDesc('survei_id')
            ->first();

        $pertanyaan = $periode
            ? DB::table('pertanyaan')
                ->where('survei_id', $periode->survei_id)
                ->where('aspek_id', 4)
                ->whereNull('deleted_at')
                ->orderBy('urutan')
                ->get()
            : collect();

        return view('survei.dashboard.sarpras.pertanyaan-index', compact('periode', 'pertanyaan'));
    }

    public function pertanyaanCreate()
    {
        $periode = DB::table('survei')
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->orderByDesc('survei_id')
            ->firstOrFail();

        $nextUrutan = (int) DB::table('pertanyaan')
            ->where('survei_id', $periode->survei_id)
            ->where('aspek_id', 4)
            ->whereNull('deleted_at')
            ->max('urutan') + 1;

        $kategoriList = DB::table('kategori_responden')
            ->orderBy('kategori_id')
            ->get();

        return view('survei.dashboard.sarpras.pertanyaan-create', compact('periode', 'nextUrutan', 'kategoriList'));
    }

    public function pertanyaanStore(Request $request)
    {
        $validated = $request->validate([
            'teks_pertanyaan' => 'required|string|max:500',
            'jenis'           => 'required|in:Skala,Isian',
            'urutan'          => 'required|integer|min:1',
            'kategori_id'     => 'required|array|min:1',
            'kategori_id.*'   => 'integer|exists:kategori_responden,kategori_id',
        ]);

        $periode = DB::table('survei')
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->orderByDesc('survei_id')
            ->firstOrFail();

        DB::transaction(function () use ($validated, $periode) {
            $pertanyaanId = DB::table('pertanyaan')->insertGetId([
                'survei_id'       => $periode->survei_id,
                'aspek_id'        => 4,
                'teks_pertanyaan' => $validated['teks_pertanyaan'],
                'jenis'           => $validated['jenis'],
                'urutan'          => $validated['urutan'],
                'aktif'           => 1,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            $pivotRows = collect($validated['kategori_id'])->unique()->map(fn ($katId) => [
                'pertanyaan_id' => $pertanyaanId,
                'kategori_id'   => $katId,
            ])->all();

            DB::table('pertanyaan_kategori')->insert($pivotRows);
        });

        return redirect()
            ->route('survei.dashboard.sarpras.pertanyaan')
            ->with('success', 'Pertanyaan survei baru (skala 1–4) berhasil disimpan.');
    }

    public function pertanyaanEdit($id)
    {
        $pertanyaan = DB::table('pertanyaan')
            ->where('pertanyaan_id', $id)
            ->where('aspek_id', 4)
            ->whereNull('deleted_at')
            ->firstOrFail();

        $kategoriList = DB::table('kategori_responden')
            ->orderBy('kategori_id')
            ->get();

        $selectedKategori = DB::table('pertanyaan_kategori')
            ->where('pertanyaan_id', $id)
            ->pluck('kategori_id')
            ->all();

        return view('survei.dashboard.sarpras.pertanyaan-edit', compact('pertanyaan', 'kategoriList', 'selectedKategori'));
    }

    public function pertanyaanUpdate(Request $request, $id)
    {
        $validated = $request->validate([
            'teks_pertanyaan' => 'required|string|max:500',
            'jenis'           => 'required|in:Skala,Isian',
            'urutan'          => 'required|integer|min:1',
            'aktif'           => 'nullable|boolean',
            'kategori_id'     => 'required|array|min:1',
            'kategori_id.*'   => 'integer|exists:kategori_responden,kategori_id',
        ]);

        DB::transaction(function () use ($validated, $request, $id) {
            DB::table('pertanyaan')
                ->where('pertanyaan_id', $id)
                ->where('aspek_id', 4)
                ->update([
                    'teks_pertanyaan' => $validated['teks_pertanyaan'],
                    'jenis'           => $validated['jenis'],
                    'urutan'          => $validated['urutan'],
                    'aktif'           => $request->boolean('aktif', true) ? 1 : 0,
                    'updated_at'      => now(),
                ]);

            DB::table('pertanyaan_kategori')->where('pertanyaan_id', $id)->delete();

            $pivotRows = collect($validated['kategori_id'])->unique()->map(fn ($katId) => [
                'pertanyaan_id' => $id,
                'kategori_id'   => $katId,
            ])->all();

            DB::table('pertanyaan_kategori')->insert($pivotRows);
        });

        return redirect()
            ->route('survei.dashboard.sarpras.pertanyaan')
            ->with('success', 'Pertanyaan survei berhasil diperbarui.');
    }

    public function pertanyaanDestroy($id)
    {
        DB::table('pertanyaan')
            ->where('pertanyaan_id', $id)
            ->where('aspek_id', 4)
            ->update([
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('survei.dashboard.sarpras.pertanyaan')
            ->with('success', 'Pertanyaan survei berhasil dihapus.');
    }
}