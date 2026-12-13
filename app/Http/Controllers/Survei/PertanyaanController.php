<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use App\Models\Pertanyaan;
use App\Models\TargetResponden;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PertanyaanController extends Controller
{
    private function bolehAturTargetResponden(): bool
    {
        return in_array(session('survei.role'), ['admin', 'humas'], true);
    }

    private function targetRespondenFallback(int $aspekId, int $surveiId): array
    {
        $aspekKategori = DB::table('aspek_kategori')
            ->where('aspek_id', $aspekId)
            ->where('survei_id', $surveiId)
            ->first(['kategori_id']);

        if (!$aspekKategori) {
            return [];
        }

        $kodeTarget = match ($aspekKategori->kategori_id === null
            ? null
            : (int) $aspekKategori->kategori_id) {
            null => ['siswa', 'guru', 'tendik', 'orang_tua_wali', 'masyarakat'],
            1 => ['siswa'],
            2 => ['guru', 'tendik'],
            3 => ['orang_tua_wali', 'masyarakat'],
            default => [],
        };

        return TargetResponden::query()
            ->whereIn('kode', $kodeTarget)
            ->orderBy('target_responden_id')
            ->pluck('target_responden_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function validasiTargetResponden(): array
    {
        return [
            'target_responden' => ['required', 'array', 'min:1'],
            'target_responden.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('target_responden', 'target_responden_id'),
            ],
        ];
    }

    private function sinkronkanTargetResponden(
        Pertanyaan $pertanyaan,
        array $targetIds
    ): void {
        $targets = TargetResponden::query()
            ->whereKey($targetIds)
            ->get();

        if ($targets->count() !== count($targetIds)) {
            throw ValidationException::withMessages([
                'target_responden' => 'Pilihan target responden tidak valid.',
            ]);
        }

        $pertanyaan->targetResponden()->sync($targets);
    }

    // Mengambil aspek yang boleh dikelola berdasarkan role.
    private function aspekIdsPengelola(): array
    {
        $role = session('survei.role');

        // Super Admin dan Humas memiliki akses ke semua aspek.
        if (in_array($role, ['admin', 'humas'], true)) {
            return DB::table('aspek')
                ->pluck('aspek_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $namaRole = [
            'kurikulum' => 'Kurikulum',
            'kesiswaan' => 'Kesiswaan',
        ][$role] ?? null;

        abort_if(!$namaRole, 403);

        return DB::table('role_aspek as ra')
            ->join('roles as r', 'r.role_id', '=', 'ra.role_id')
            ->where('r.nama_role', $namaRole)
            ->pluck('ra.aspek_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    // Sumber tabel pertanyaan sesuai role: tiga role divisi membaca dan
    // menulis melalui view aspeknya (SIUD di level database, kolom identik
    // dengan tabel dasar); role lain tetap tabel dasar pertanyaan.
    // Pemetaan eksplisit dari role session, bukan input pengguna; validasi
    // aspek tetap berdasar role_aspek, bukan CHECK OPTION view.
    private function sumberPertanyaan(): string
    {
        return HasilController::sumberPertanyaanDivisi() ?? 'pertanyaan';
    }

    // Memastikan aspek terdaftar pada periode survei.
    private function validasiAspekSurvei(int $aspekId, int $surveiId): void
    {
        abort_unless(
            in_array($aspekId, $this->aspekIdsPengelola(), true),
            403,
            'Anda tidak memiliki akses untuk mengelola aspek ini.'
        );

        $terdaftar = DB::table('aspek_kategori')
            ->where('aspek_id', $aspekId)
            ->where('survei_id', $surveiId)
            ->exists();

        abort_unless(
            $terdaftar,
            422,
            'Aspek tersebut belum terdaftar pada periode survei yang dipilih.'
        );
    }

    public function index()
    {
        $aspekIds = $this->aspekIdsPengelola();

        $pertanyaan = DB::table($this->sumberPertanyaan() . ' as p')
            ->join('survei as s', 's.survei_id', '=', 'p.survei_id')
            ->join('aspek as a', 'a.aspek_id', '=', 'p.aspek_id')
            ->whereIn('p.aspek_id', $aspekIds)
            ->whereNull('p.deleted_at')
            ->whereNull('s.deleted_at')
            ->select('p.*', 's.judul_survei', 'a.nama_aspek')
            ->orderByDesc('p.survei_id')
            ->orderBy('p.urutan')
            ->paginate(15);

        return view('survei.pengelola.pertanyaan', [
            'mode' => 'index',
            'pertanyaan' => $pertanyaan,
        ]);
    }

    public function create()
    {
        $aspekIds = $this->aspekIdsPengelola();

        $survei = DB::table('survei')
            ->whereNull('deleted_at')
            ->whereExists(function ($query) use ($aspekIds) {
                $query->selectRaw('1')
                    ->from('aspek_kategori as ak')
                    ->whereColumn('ak.survei_id', 'survei.survei_id')
                    ->whereIn('ak.aspek_id', $aspekIds);
            })
            ->orderByDesc('survei_id')
            ->get();

        $aspek = DB::table('aspek')
            ->whereIn('aspek_id', $aspekIds)
            ->orderBy('nama_aspek')
            ->get();

        return view('survei.pengelola.pertanyaan', [
            'mode' => 'create',
            'survei' => $survei,
            'aspek' => $aspek,
            'bolehAturTargetResponden' => $this->bolehAturTargetResponden(),
            'targetResponden' => $this->bolehAturTargetResponden()
                ? TargetResponden::query()->orderBy('target_responden_id')->get()
                : collect(),
            'targetRespondenTerpilih' => [],
        ]);
    }

    public function store(Request $request)
    {
        $bolehAturTargetResponden = $this->bolehAturTargetResponden();

        abort_if(
            !$bolehAturTargetResponden && $request->exists('target_responden'),
            403,
            'Anda tidak memiliki akses untuk mengatur target responden.'
        );

        $rules = [
            'survei_id' => 'required|exists:survei,survei_id',
            'aspek_id' => 'required|exists:aspek,aspek_id',
            'teks_pertanyaan' => 'required|string',
            'jenis' => 'required|in:Skala,Pilihan,Esai',
            'urutan' => 'required|integer|min:1',
        ];

        if ($bolehAturTargetResponden) {
            $rules = array_merge($rules, $this->validasiTargetResponden());
        }

        $data = $request->validate($rules);

        $this->validasiAspekSurvei(
            (int) $data['aspek_id'],
            (int) $data['survei_id']
        );

        $targetIds = $bolehAturTargetResponden
            ? array_map('intval', $data['target_responden'])
            : [];
        unset($data['target_responden']);

        $data['inti'] = $request->boolean('inti');
        $data['aktif'] = $request->boolean('aktif');

        if ($bolehAturTargetResponden) {
            DB::transaction(function () use ($data, $targetIds) {
                $pertanyaan = Pertanyaan::create($data);
                $this->sinkronkanTargetResponden($pertanyaan, $targetIds);
            });
        } else {
            $data['created_at'] = now();
            $data['updated_at'] = now();

            DB::table($this->sumberPertanyaan())->insert($data);
        }

        return redirect()
            ->route('survei.dashboard.pertanyaan.index')
            ->with('success', 'Pertanyaan berhasil ditambahkan.');
    }

    public function edit(string $id)
    {
        $bolehAturTargetResponden = $this->bolehAturTargetResponden();
        $aspekIds = $this->aspekIdsPengelola();

        $queryPertanyaan = $bolehAturTargetResponden
            ? Pertanyaan::query()
            : DB::table($this->sumberPertanyaan());

        $pertanyaanData = $queryPertanyaan
            ->where('pertanyaan_id', $id)
            ->whereIn('aspek_id', $aspekIds)
            ->whereNull('deleted_at')
            ->first();

        abort_if(!$pertanyaanData, 404);

        $survei = DB::table('survei')
            ->whereNull('deleted_at')
            ->whereExists(function ($query) use ($aspekIds) {
                $query->selectRaw('1')
                    ->from('aspek_kategori as ak')
                    ->whereColumn('ak.survei_id', 'survei.survei_id')
                    ->whereIn('ak.aspek_id', $aspekIds);
            })
            ->orderByDesc('survei_id')
            ->get();

        $aspek = DB::table('aspek')
            ->whereIn('aspek_id', $aspekIds)
            ->orderBy('nama_aspek')
            ->get();

        $targetResponden = $bolehAturTargetResponden
            ? TargetResponden::query()->orderBy('target_responden_id')->get()
            : collect();
        $targetRespondenTerpilih = [];

        if ($bolehAturTargetResponden) {
            $targetRespondenTerpilih = $pertanyaanData->targetResponden()
                ->pluck('target_responden.target_responden_id')
                ->map(fn ($targetId) => (int) $targetId)
                ->all();

            if ($targetRespondenTerpilih === []) {
                $targetRespondenTerpilih = $this->targetRespondenFallback(
                    (int) $pertanyaanData->aspek_id,
                    (int) $pertanyaanData->survei_id
                );
            }
        }

        return view('survei.pengelola.pertanyaan', [
            'mode' => 'edit',
            'pertanyaanData' => $pertanyaanData,
            'survei' => $survei,
            'aspek' => $aspek,
            'bolehAturTargetResponden' => $bolehAturTargetResponden,
            'targetResponden' => $targetResponden,
            'targetRespondenTerpilih' => $targetRespondenTerpilih,
        ]);
    }

    public function update(Request $request, string $id)
    {
        $bolehAturTargetResponden = $this->bolehAturTargetResponden();

        abort_if(
            !$bolehAturTargetResponden && $request->exists('target_responden'),
            403,
            'Anda tidak memiliki akses untuk mengatur target responden.'
        );

        $aspekIds = $this->aspekIdsPengelola();

        $queryPertanyaan = $bolehAturTargetResponden
            ? Pertanyaan::query()
            : DB::table($this->sumberPertanyaan());

        $pertanyaanData = $queryPertanyaan
            ->where('pertanyaan_id', $id)
            ->whereIn('aspek_id', $aspekIds)
            ->whereNull('deleted_at')
            ->first();

        abort_if(!$pertanyaanData, 404);

        $rules = [
            'survei_id' => 'required|exists:survei,survei_id',
            'aspek_id' => 'required|exists:aspek,aspek_id',
            'teks_pertanyaan' => 'required|string',
            'jenis' => 'required|in:Skala,Pilihan,Esai',
            'urutan' => 'required|integer|min:1',
        ];

        if ($bolehAturTargetResponden) {
            $rules = array_merge($rules, $this->validasiTargetResponden());
        }

        $data = $request->validate($rules);

        $this->validasiAspekSurvei(
            (int) $data['aspek_id'],
            (int) $data['survei_id']
        );

        $targetIds = $bolehAturTargetResponden
            ? array_map('intval', $data['target_responden'])
            : [];
        unset($data['target_responden']);

        $data['inti'] = $request->boolean('inti');
        $data['aktif'] = $request->boolean('aktif');

        if ($bolehAturTargetResponden) {
            DB::transaction(function () use ($pertanyaanData, $data, $targetIds) {
                $pertanyaanData->fill($data)->save();
                $this->sinkronkanTargetResponden($pertanyaanData, $targetIds);
            });
        } else {
            $data['updated_at'] = now();

            DB::table($this->sumberPertanyaan())
                ->where('pertanyaan_id', $id)
                ->update($data);
        }

        return redirect()
            ->route('survei.dashboard.pertanyaan.index')
            ->with('success', 'Pertanyaan berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        $aspekIds = $this->aspekIdsPengelola();

        $pertanyaan = DB::table($this->sumberPertanyaan())
            ->where('pertanyaan_id', $id)
            ->whereIn('aspek_id', $aspekIds)
            ->whereNull('deleted_at')
            ->first();

        abort_if(!$pertanyaan, 404);

        DB::table($this->sumberPertanyaan())
            ->where('pertanyaan_id', $id)
            ->update([
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('survei.dashboard.pertanyaan.index')
            ->with('success', 'Pertanyaan berhasil dihapus.');
    }
}
