<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use App\Support\DataSurvei;
use App\Support\TargetRespondenMapper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

class SarprasController extends Controller
{
    // Sumber pertanyaan aspek sarpras. Role sarpras membaca/menulis lewat
    // view aspeknya (SIUD di level database); admin tetap aman memakai view
    // yang sama karena halaman ini memang khusus aspek sarpras.
    private function sumberPertanyaan(): string
    {
        return HasilController::sumberPertanyaanDivisi('sarpras') ?? 'pertanyaan';
    }

    private function periodeAktif(): ?object
    {
        return DataSurvei::surveiAktif()
            ?? DB::table('survei')
                ->where('status', 'Aktif')
                ->whereNull('deleted_at')
                ->orderByDesc('survei_id')
                ->first();
    }

    // Menyimpan foto fasilitas ke public/uploads/sarpras agar langsung bisa
    // diakses lewat asset() tanpa perlu symlink storage.
    private function simpanFoto($file): string
    {
        $dir = public_path('uploads/sarpras');

        if (!File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $nama = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
        $file->move($dir, $nama);

        return 'uploads/sarpras/' . $nama;
    }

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
            $fotoPath = $this->simpanFoto($request->file('foto'));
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
        $fasilitas = DB::table('sarana_prasarana')
            ->where('sarpras_id', $id)
            ->whereNull('deleted_at')
            ->firstOrFail();

        return view('survei.dashboard.sarpras.fasilitas-edit', compact('fasilitas'));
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
            if ($fotoPath && str_starts_with($fotoPath, 'uploads/') && File::exists(public_path($fotoPath))) {
                File::delete(public_path($fotoPath));
            }
            $fotoPath = $this->simpanFoto($request->file('foto'));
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
        $periode = $this->periodeAktif();

        $pertanyaan = $periode
            ? DB::table($this->sumberPertanyaan())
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
        $periode = $this->periodeAktif();

        if (! $periode) {
            return redirect()
                ->route('survei.dashboard.sarpras.pertanyaan')
                ->with('error', 'Belum ada periode survei aktif untuk menambahkan pertanyaan.');
        }

        $nextUrutan = (int) DB::table($this->sumberPertanyaan())
            ->where('survei_id', $periode->survei_id)
            ->where('aspek_id', 4)
            ->whereNull('deleted_at')
            ->max('urutan') + 1;

        $opsiTargetResponden = TargetRespondenMapper::opsiGrup();
        $targetRespondenTerpilih = ['siswa', 'guru_tendik', 'orang_tua_masyarakat'];

        return view('survei.dashboard.sarpras.pertanyaan-create', compact(
            'periode',
            'nextUrutan',
            'opsiTargetResponden',
            'targetRespondenTerpilih'
        ));
    }

    public function pertanyaanStore(Request $request)
    {
        $validated = $request->validate([
            'teks_pertanyaan' => 'required|string|max:500',
            'jenis' => 'required|in:Skala,Pilihan,Esai',
            'urutan' => 'required|integer|min:1',
            'target_responden' => ['required', 'array', 'min:1'],
            'target_responden.*' => [
                'required',
                'string',
                'distinct',
                Rule::in(array_keys(TargetRespondenMapper::GRUP)),
            ],
        ]);

        $periode = $this->periodeAktif();

        if (! $periode) {
            return redirect()
                ->route('survei.dashboard.sarpras.pertanyaan')
                ->with('error', 'Belum ada periode survei aktif untuk menyimpan pertanyaan.');
        }

        $targetInputs = $validated['target_responden'];

        DB::transaction(function () use ($periode, $validated, $targetInputs) {
            $pertanyaanId = (int) DB::table($this->sumberPertanyaan())->insertGetId([
                'survei_id' => $periode->survei_id,
                'aspek_id' => 4,
                'teks_pertanyaan' => $validated['teks_pertanyaan'],
                'jenis' => $validated['jenis'],
                'urutan' => $validated['urutan'],
                'inti' => 0,
                'aktif' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            TargetRespondenMapper::sinkronkanUntukPertanyaan($pertanyaanId, $targetInputs);
        });

        return redirect()
            ->route('survei.dashboard.sarpras.pertanyaan')
            ->with('success', 'Pertanyaan survei baru (skala 1–4) berhasil disimpan.');
    }

    public function pertanyaanEdit($id)
    {
        $pertanyaan = DB::table($this->sumberPertanyaan())
            ->where('pertanyaan_id', $id)
            ->where('aspek_id', 4)
            ->whereNull('deleted_at')
            ->firstOrFail();

        $opsiTargetResponden = TargetRespondenMapper::opsiGrup();
        $targetRespondenTerpilih = TargetRespondenMapper::grupUntukPertanyaan((int) $pertanyaan->pertanyaan_id);
        if ($targetRespondenTerpilih === []) {
            $targetRespondenTerpilih = ['siswa', 'guru_tendik', 'orang_tua_masyarakat'];
        }

        return view('survei.dashboard.sarpras.pertanyaan-edit', compact(
            'pertanyaan',
            'opsiTargetResponden',
            'targetRespondenTerpilih'
        ));
    }

    public function pertanyaanUpdate(Request $request, $id)
    {
        $validated = $request->validate([
            'teks_pertanyaan' => 'required|string|max:500',
            'jenis' => 'required|in:Skala,Pilihan,Esai',
            'urutan' => 'required|integer|min:1',
            'aktif' => 'nullable|boolean',
            'inti' => 'nullable|boolean',
            'target_responden' => ['required', 'array', 'min:1'],
            'target_responden.*' => [
                'required',
                'string',
                'distinct',
                Rule::in(array_keys(TargetRespondenMapper::GRUP)),
            ],
        ]);

        $targetInputs = $validated['target_responden'];

        DB::transaction(function () use ($id, $validated, $request, $targetInputs) {
            DB::table($this->sumberPertanyaan())
                ->where('pertanyaan_id', $id)
                ->where('aspek_id', 4)
                ->update([
                    'teks_pertanyaan' => $validated['teks_pertanyaan'],
                    'jenis' => $validated['jenis'],
                    'urutan' => $validated['urutan'],
                    'aktif' => $request->boolean('aktif') ? 1 : 0,
                    'inti' => $request->boolean('inti') ? 1 : 0,
                    'updated_at' => now(),
                ]);

            TargetRespondenMapper::sinkronkanUntukPertanyaan((int) $id, $targetInputs);
        });

        return redirect()
            ->route('survei.dashboard.sarpras.pertanyaan')
            ->with('success', 'Pertanyaan survei berhasil diperbarui.');
    }

    public function pertanyaanDestroy($id)
    {
        DB::table($this->sumberPertanyaan())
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