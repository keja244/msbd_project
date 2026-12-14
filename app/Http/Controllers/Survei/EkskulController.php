<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EkskulController extends Controller
{
    private const KATEGORI_EKSKUL = [
        'Keterampilan',
        'Olahraga',
        'Seni & Budaya',
        'Akademik & Agama',
    ];

    public function index(): View
    {
        $ekskulList = DB::table('ekskul_master as em')
            ->leftJoin('guru_tendik as gt', 'gt.tendik_id', '=', 'em.pembina_id')
            ->whereNull('em.deleted_at')
            ->select('em.*', 'gt.nama_lengkap as nama_pembina')
            ->orderBy('em.nama_ekskul')
            ->get();

        $aktivitasList = DB::table('ekskul_aktivitas as ea')
            ->leftJoin('ekskul_master as em', 'em.ekskul_master_id', '=', 'ea.ekskul_master_id')
            ->whereNull('ea.deleted_at')
            ->select('ea.*', 'em.nama_ekskul as nama_master')
            ->orderByDesc('ea.tanggal_kegiatan')
            ->orderByDesc('ea.ekskul_id')
            ->take(10)
            ->get();

        $osis = Schema::hasTable('halaman_konten')
            ? DB::table('halaman_konten')->where('kunci', 'osis')->first()
            : null;

        $totalEkskul = $ekskulList->count();
        $totalAktif = $ekskulList->where('status', 'Aktif')->count();
        $totalAktivitas = DB::table('ekskul_aktivitas')->whereNull('deleted_at')->count();
        $totalPrestasiEkskul = DB::table('prestasi')
            ->whereNull('deleted_at')
            ->whereNotNull('ekskul_id')
            ->count();

        return view('survei.dashboard.kepala-ekskul', [
            'ekskulList' => $ekskulList,
            'aktivitasList' => $aktivitasList,
            'osis' => $osis,
            'totalEkskul' => $totalEkskul,
            'totalAktif' => $totalAktif,
            'totalAktivitas' => $totalAktivitas,
            'totalPrestasiEkskul' => $totalPrestasiEkskul,
            'kategoriList' => self::KATEGORI_EKSKUL,
            'pembinaList' => DB::table('guru_tendik')
                ->whereNull('deleted_at')
                ->orderBy('nama_lengkap')
                ->get(['tendik_id', 'nama_lengkap']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_ekskul' => ['required', 'string', 'max:100'],
            'kategori_ekskul' => ['required', 'string', 'in:'.implode(',', self::KATEGORI_EKSKUL)],
            'visi' => ['nullable', 'string'],
            'misi' => ['nullable', 'string'],
            'deskripsi' => ['nullable', 'string'],
            'jadwal_latihan' => ['nullable', 'string', 'max:120'],
            'lokasi_latihan' => ['nullable', 'string', 'max:120'],
            'pembina_id' => ['nullable', 'integer', 'exists:guru_tendik,tendik_id'],
            'status' => ['required', 'in:Aktif,Nonaktif'],
        ]);

        $slug = $this->uniqueSlug($data['nama_ekskul']);

        DB::table('ekskul_master')->insert([
            'nama_ekskul' => $data['nama_ekskul'],
            'slug' => $slug,
            'kategori_ekskul' => $data['kategori_ekskul'],
            'visi' => $data['visi'] ?? null,
            'misi' => $data['misi'] ?? null,
            'deskripsi' => $data['deskripsi'] ?? null,
            'jadwal_latihan' => $data['jadwal_latihan'] ?? null,
            'lokasi_latihan' => $data['lokasi_latihan'] ?? null,
            'pembina_id' => $data['pembina_id'] ?? null,
            'status' => $data['status'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('survei.dashboard.ekskul.index')
            ->with('success', 'Ekstrakurikuler berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $ekskul = DB::table('ekskul_master')
            ->where('ekskul_master_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $ekskul, 404);

        return view('survei.dashboard.ekskul-edit', [
            'ekskul' => $ekskul,
            'kategoriList' => self::KATEGORI_EKSKUL,
            'pembinaList' => DB::table('guru_tendik')
                ->whereNull('deleted_at')
                ->orderBy('nama_lengkap')
                ->get(['tendik_id', 'nama_lengkap']),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $ekskul = DB::table('ekskul_master')
            ->where('ekskul_master_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $ekskul, 404);

        $data = $request->validate([
            'nama_ekskul' => ['required', 'string', 'max:100'],
            'kategori_ekskul' => ['required', 'string', 'in:'.implode(',', self::KATEGORI_EKSKUL)],
            'visi' => ['nullable', 'string'],
            'misi' => ['nullable', 'string'],
            'deskripsi' => ['nullable', 'string'],
            'jadwal_latihan' => ['nullable', 'string', 'max:120'],
            'lokasi_latihan' => ['nullable', 'string', 'max:120'],
            'pembina_id' => ['nullable', 'integer', 'exists:guru_tendik,tendik_id'],
            'status' => ['required', 'in:Aktif,Nonaktif'],
        ]);

        DB::table('ekskul_master')
            ->where('ekskul_master_id', $id)
            ->update([
                'nama_ekskul' => $data['nama_ekskul'],
                'slug' => $this->uniqueSlug($data['nama_ekskul'], $id),
                'kategori_ekskul' => $data['kategori_ekskul'],
                'visi' => $data['visi'] ?? null,
                'misi' => $data['misi'] ?? null,
                'deskripsi' => $data['deskripsi'] ?? null,
                'jadwal_latihan' => $data['jadwal_latihan'] ?? null,
                'lokasi_latihan' => $data['lokasi_latihan'] ?? null,
                'pembina_id' => $data['pembina_id'] ?? null,
                'status' => $data['status'],
                'updated_at' => now(),
            ]);

        return redirect()->route('survei.dashboard.ekskul.index')
            ->with('success', 'Data ekstrakurikuler berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        DB::table('ekskul_master')
            ->where('ekskul_master_id', $id)
            ->update([
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);

        return redirect()->route('survei.dashboard.ekskul.index')
            ->with('success', 'Ekstrakurikuler berhasil dihapus.');
    }

    public function storeAktivitas(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ekskul_master_id' => ['required', 'integer', 'exists:ekskul_master,ekskul_master_id'],
            'judul_aktivitas' => ['required', 'string', 'max:150'],
            'tanggal_kegiatan' => ['required', 'date'],
            'jadwal' => ['nullable', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        $master = DB::table('ekskul_master')
            ->where('ekskul_master_id', $data['ekskul_master_id'])
            ->first();

        DB::table('ekskul_aktivitas')->insert([
            'ekskul_master_id' => $data['ekskul_master_id'],
            'nama_ekskul' => Str::limit($master->nama_ekskul ?? 'Ekskul', 50, ''),
            'pembina_id' => $master->pembina_id ?? null,
            'judul_aktivitas' => $data['judul_aktivitas'],
            'tanggal_kegiatan' => $data['tanggal_kegiatan'],
            'jadwal' => $data['jadwal'] ?? $master->jadwal_latihan ?? null,
            'deskripsi' => $data['deskripsi'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('survei.dashboard.ekskul.index')
            ->with('success', 'Aktivitas ekstrakurikuler berhasil ditambahkan.');
    }

    public function destroyAktivitas(int $id): RedirectResponse
    {
        DB::table('ekskul_aktivitas')
            ->where('ekskul_id', $id)
            ->update([
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);

        return redirect()->route('survei.dashboard.ekskul.index')
            ->with('success', 'Aktivitas ekstrakurikuler berhasil dihapus.');
    }

    public function updateOsis(Request $request): RedirectResponse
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

        return redirect()->route('survei.dashboard.ekskul.index')
            ->with('success', 'Konten halaman OSIS berhasil diperbarui.');
    }

    private function uniqueSlug(string $nama, ?int $ignoreId = null): string
    {
        $base = Str::slug($nama) ?: 'ekskul';
        $slug = $base;
        $counter = 2;

        while (
            DB::table('ekskul_master')
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('ekskul_master_id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
