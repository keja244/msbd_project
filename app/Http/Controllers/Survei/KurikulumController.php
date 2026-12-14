<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KurikulumController extends Controller
{
    private function aspekKurikulum()
    {
        return DB::table('aspek')
            ->where('nama_aspek', 'like', '%Kurikulum%')
            ->first();
    }

    public function pertanyaanIndex()
    {
        $periode = DB::table('survei')
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->orderByDesc('survei_id')
            ->first();

        $aspek = $this->aspekKurikulum();

        $pertanyaan = ($periode && $aspek)
            ? DB::table('pertanyaan')
                ->where('survei_id', $periode->survei_id)
                ->where('aspek_id', $aspek->aspek_id)
                ->whereNull('deleted_at')
                ->orderBy('urutan')
                ->get()
            : collect();

        return view('survei.dashboard.kurikulum.pertanyaan-index', compact('periode', 'aspek', 'pertanyaan'));
    }

    public function pertanyaanCreate()
    {
        $periode = DB::table('survei')
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->orderByDesc('survei_id')
            ->firstOrFail();

        $aspek = $this->aspekKurikulum();
        abort_if(! $aspek, 404, 'Aspek Kurikulum tidak ditemukan di tabel aspek.');

        $nextUrutan = (int) DB::table('pertanyaan')
            ->where('survei_id', $periode->survei_id)
            ->where('aspek_id', $aspek->aspek_id)
            ->whereNull('deleted_at')
            ->max('urutan') + 1;

        $kategoriList = DB::table('kategori_responden')
            ->orderBy('kategori_id')
            ->get();

        return view('survei.dashboard.kurikulum.pertanyaan-create', compact('periode', 'aspek', 'nextUrutan', 'kategoriList'));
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

        $aspek = $this->aspekKurikulum();
        abort_if(! $aspek, 404, 'Aspek Kurikulum tidak ditemukan di tabel aspek.');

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
            ->route('survei.dashboard.kurikulum.pertanyaan')
            ->with('success', 'Pertanyaan survei Kurikulum (skala 1–4) berhasil disimpan.');
    }

    public function pertanyaanEdit($id)
    {
        $aspek = $this->aspekKurikulum();
        abort_if(! $aspek, 404, 'Aspek Kurikulum tidak ditemukan.');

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

        return view('survei.dashboard.kurikulum.pertanyaan-edit', compact('pertanyaan', 'kategoriList', 'selectedKategori'));
    }

    public function pertanyaanUpdate(Request $request, $id)
    {
        $aspek = $this->aspekKurikulum();
        abort_if(! $aspek, 404, 'Aspek Kurikulum tidak ditemukan.');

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
            ->route('survei.dashboard.kurikulum.pertanyaan')
            ->with('success', 'Pertanyaan survei Kurikulum berhasil diperbarui.');
    }

    public function pertanyaanDestroy($id)
    {
        $aspek = $this->aspekKurikulum();
        abort_if(! $aspek, 404, 'Aspek Kurikulum tidak ditemukan.');

        DB::table('pertanyaan')
            ->where('pertanyaan_id', $id)
            ->where('aspek_id', $aspek->aspek_id)
            ->update([
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('survei.dashboard.kurikulum.pertanyaan')
            ->with('success', 'Pertanyaan survei Kurikulum berhasil dihapus.');
    }
}