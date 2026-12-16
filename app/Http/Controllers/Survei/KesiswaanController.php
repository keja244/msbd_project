<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use App\Support\UploadGambar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KesiswaanController extends Controller
{
    private function aspekKesiswaan()
    {
        return DB::table('aspek')
            ->where('nama_aspek', 'like', '%Kesiswaan%')
            ->first();
    }

    private function daftarEkskul()
    {
        if (! Schema::hasTable('ekskul_aktivitas')) {
            return collect();
        }

        $query = DB::table('ekskul_aktivitas');
        if (Schema::hasColumn('ekskul_aktivitas', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        return $query->orderBy('ekskul_id')->get();
    }

    // =========================================================================
    // MANAJEMEN DATA PRESTASI (tabel: prestasi)
    // =========================================================================

    public function index()
    {
        $query = DB::table('prestasi as pr')
            ->whereNull('pr.deleted_at');

        if (Schema::hasTable('ekskul_aktivitas')) {
            $query->leftJoin('ekskul_aktivitas as ea', 'pr.ekskul_id', '=', 'ea.ekskul_id')
                ->select('pr.*', 'ea.*');
        } else {
            $query->select('pr.*');
        }

        $prestasi = $query
            ->orderByDesc('pr.tahun')
            ->orderByDesc('pr.prestasi_id')
            ->get();

        return view('survei.dashboard.kesiswaan.prestasi-index', compact('prestasi'));
    }

    public function create()
    {
        $ekskulList = $this->daftarEkskul();

        return view('survei.dashboard.kesiswaan.prestasi-create', compact('ekskulList'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_kejuaraan' => 'required|string|max:150',
            'tingkat'        => 'required|in:Kabupaten,Provinsi,Nasional,Internasional',
            'juara'          => 'required|string|max:50',
            'tahun'          => 'required|integer|min:2000|max:2100',
            'penyelenggara'  => 'nullable|string|max:100',
            'ekskul_id'      => 'nullable|integer|exists:ekskul_aktivitas,ekskul_id',
            'nama_kegiatan'  => 'nullable|string|max:150',
            'keterangan'     => 'nullable|string',
            'foto'           => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'foto_url'       => 'nullable|string|max:255',
        ]);

        $payload = [
            'nama_kejuaraan' => $validated['nama_kejuaraan'],
            'tingkat'        => $validated['tingkat'],
            'juara'          => $validated['juara'],
            'tahun'          => $validated['tahun'],
            'penyelenggara'  => $validated['penyelenggara'] ?? null,
            'ekskul_id'      => $validated['ekskul_id'] ?? null,
            'nama_kegiatan'  => $validated['nama_kegiatan'] ?? null,
            'keterangan'     => $validated['keterangan'] ?? null,
            'created_at'     => now(),
            'updated_at'     => now(),
        ];

        if (Schema::hasColumn('prestasi', 'foto')) {
            $payload['foto'] = UploadGambar::simpan($request, 'prestasi', 'foto', 'foto_url', null);
        }

        DB::table('prestasi')->insert($payload);

        return redirect()
            ->route('survei.dashboard.kesiswaan.index')
            ->with('success', 'Data prestasi berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $item = DB::table('prestasi')
            ->where('prestasi_id', $id)
            ->whereNull('deleted_at')
            ->firstOrFail();

        $ekskulList = $this->daftarEkskul();

        return view('survei.dashboard.kesiswaan.prestasi-edit', compact('item', 'ekskulList'));
    }

    public function update(Request $request, $id)
    {
        $item = DB::table('prestasi')
            ->where('prestasi_id', $id)
            ->whereNull('deleted_at')
            ->firstOrFail();

        $validated = $request->validate([
            'nama_kejuaraan' => 'required|string|max:150',
            'tingkat'        => 'required|in:Kabupaten,Provinsi,Nasional,Internasional',
            'juara'          => 'required|string|max:50',
            'tahun'          => 'required|integer|min:2000|max:2100',
            'penyelenggara'  => 'nullable|string|max:100',
            'ekskul_id'      => 'nullable|integer|exists:ekskul_aktivitas,ekskul_id',
            'nama_kegiatan'  => 'nullable|string|max:150',
            'keterangan'     => 'nullable|string',
            'foto'           => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'foto_url'       => 'nullable|string|max:255',
        ]);

        $payload = [
            'nama_kejuaraan' => $validated['nama_kejuaraan'],
            'tingkat'        => $validated['tingkat'],
            'juara'          => $validated['juara'],
            'tahun'          => $validated['tahun'],
            'penyelenggara'  => $validated['penyelenggara'] ?? null,
            'ekskul_id'      => $validated['ekskul_id'] ?? null,
            'nama_kegiatan'  => $validated['nama_kegiatan'] ?? null,
            'keterangan'     => $validated['keterangan'] ?? null,
            'updated_at'     => now(),
        ];

        if (Schema::hasColumn('prestasi', 'foto')) {
            $payload['foto'] = UploadGambar::simpan($request, 'prestasi', 'foto', 'foto_url', $item->foto ?? null);
        }

        DB::table('prestasi')
            ->where('prestasi_id', $id)
            ->update($payload);

        return redirect()
            ->route('survei.dashboard.kesiswaan.index')
            ->with('success', 'Data prestasi berhasil diperbarui.');
    }

    public function destroy($id)
    {
        DB::table('prestasi')
            ->where('prestasi_id', $id)
            ->update([
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('survei.dashboard.kesiswaan.index')
            ->with('success', 'Data prestasi berhasil dihapus.');
    }

    // =========================================================================
    // MANAJEMEN PERTANYAAN SURVEI ASPEK KESISWAAN (Skala 1 - 4)
    // =========================================================================

    public function pertanyaanIndex()
    {
        $periode = DB::table('survei')
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->orderByDesc('survei_id')
            ->first();

        $aspek = $this->aspekKesiswaan();

        $pertanyaan = ($periode && $aspek)
            ? DB::table('pertanyaan')
                ->where('survei_id', $periode->survei_id)
                ->where('aspek_id', $aspek->aspek_id)
                ->whereNull('deleted_at')
                ->orderBy('urutan')
                ->get()
            : collect();

        return view('survei.dashboard.kesiswaan.pertanyaan-index', compact('periode', 'aspek', 'pertanyaan'));
    }

    public function pertanyaanCreate()
    {
        $periode = DB::table('survei')
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->orderByDesc('survei_id')
            ->firstOrFail();

        $aspek = $this->aspekKesiswaan();
        abort_if(! $aspek, 404, 'Aspek Kesiswaan tidak ditemukan di tabel aspek.');

        $nextUrutan = (int) DB::table('pertanyaan')
            ->where('survei_id', $periode->survei_id)
            ->where('aspek_id', $aspek->aspek_id)
            ->whereNull('deleted_at')
            ->max('urutan') + 1;

        $kategoriList = DB::table('kategori_responden')
            ->orderBy('kategori_id')
            ->get();

        return view('survei.dashboard.kesiswaan.pertanyaan-create', compact('periode', 'aspek', 'nextUrutan', 'kategoriList'));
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

        $aspek = $this->aspekKesiswaan();
        abort_if(! $aspek, 404, 'Aspek Kesiswaan tidak ditemukan di tabel aspek.');

        DB::transaction(function () use ($validated, $periode, $aspek) {
            $pertanyaanId = DB::table('pertanyaan')->insertGetId([
                'survei_id'       => $periode->survei_id,
                'aspek_id'        => $aspek->aspek_id,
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
            ->route('survei.dashboard.kesiswaan.pertanyaan')
            ->with('success', 'Pertanyaan survei Kesiswaan (skala 1–4) berhasil disimpan.');
    }

    public function pertanyaanEdit($id)
    {
        $aspek = $this->aspekKesiswaan();
        abort_if(! $aspek, 404, 'Aspek Kesiswaan tidak ditemukan.');

        $pertanyaan = DB::table('pertanyaan')
            ->where('pertanyaan_id', $id)
            ->where('aspek_id', $aspek->aspek_id)
            ->whereNull('deleted_at')
            ->firstOrFail();

        $kategoriList = DB::table('kategori_responden')
            ->orderBy('kategori_id')
            ->get();

        $selectedKategori = DB::table('pertanyaan_kategori')
            ->where('pertanyaan_id', $id)
            ->pluck('kategori_id')
            ->all();

        return view('survei.dashboard.kesiswaan.pertanyaan-edit', compact('pertanyaan', 'kategoriList', 'selectedKategori'));
    }

    public function pertanyaanUpdate(Request $request, $id)
    {
        $aspek = $this->aspekKesiswaan();
        abort_if(! $aspek, 404, 'Aspek Kesiswaan tidak ditemukan.');

        $validated = $request->validate([
            'teks_pertanyaan' => 'required|string|max:500',
            'jenis'           => 'required|in:Skala,Isian',
            'urutan'          => 'required|integer|min:1',
            'aktif'           => 'nullable|boolean',
            'kategori_id'     => 'required|array|min:1',
            'kategori_id.*'   => 'integer|exists:kategori_responden,kategori_id',
        ]);

        DB::transaction(function () use ($validated, $request, $id, $aspek) {
            DB::table('pertanyaan')
                ->where('pertanyaan_id', $id)
                ->where('aspek_id', $aspek->aspek_id)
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
            ->route('survei.dashboard.kesiswaan.pertanyaan')
            ->with('success', 'Pertanyaan survei Kesiswaan berhasil diperbarui.');
    }

    public function pertanyaanDestroy($id)
    {
        $aspek = $this->aspekKesiswaan();
        abort_if(! $aspek, 404, 'Aspek Kesiswaan tidak ditemukan.');

        DB::table('pertanyaan')
            ->where('pertanyaan_id', $id)
            ->where('aspek_id', $aspek->aspek_id)
            ->update([
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('survei.dashboard.kesiswaan.pertanyaan')
            ->with('success', 'Pertanyaan survei Kesiswaan berhasil dihapus.');
    }
}