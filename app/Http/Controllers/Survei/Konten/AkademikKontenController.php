<?php

namespace App\Http\Controllers\Survei\Konten;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AkademikKontenController extends Controller
{
    public const HALAMAN_KUNCI = [
        'spmb' => 'SPMB',
        'penerimaan_siswa_baru' => 'Penerimaan Siswa Baru',
        'pengumuman_siswa' => 'Pengumuman Siswa & Kelulusan',
        'rencana_pembelajaran' => 'Rencana Pembelajaran',
        'kalender_akademik' => 'Kalender Akademik',
    ];

    public function index(): View
    {
        $halamanMap = DB::table('halaman_konten')
            ->whereIn('kunci', array_keys(self::HALAMAN_KUNCI))
            ->get()
            ->keyBy('kunci');

        $kegiatanList = DB::table('kalender_kegiatan')
            ->whereNull('deleted_at')
            ->orderBy('tanggal_mulai')
            ->get();

        return view('survei.dashboard.konten.akademik', [
            'halamanKunci' => self::HALAMAN_KUNCI,
            'halamanMap' => $halamanMap,
            'kegiatanList' => $kegiatanList,
        ]);
    }

    public function updateHalaman(Request $request, string $kunci): RedirectResponse
    {
        abort_unless(array_key_exists($kunci, self::HALAMAN_KUNCI), 404);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'subjudul' => ['nullable', 'string', 'max:255'],
            'isi' => ['required', 'string'],
        ]);

        DB::table('halaman_konten')->updateOrInsert(
            ['kunci' => $kunci],
            [
                'judul' => $data['judul'],
                'subjudul' => $data['subjudul'] ?? null,
                'isi' => $data['isi'],
                'updated_by' => session('survei.user_id'),
                'updated_at' => now(),
            ]
        );

        return redirect()->route('survei.dashboard.konten.akademik.index')
            ->with('success', 'Konten '.self::HALAMAN_KUNCI[$kunci].' berhasil diperbarui.');
    }

    public function storeKalender(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'kategori' => ['required', Rule::in(['Akademik', 'Ujian', 'Libur', 'Kesiswaan'])],
            'tahun_ajaran' => ['required', 'string', 'max:20'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        DB::table('kalender_kegiatan')->insert([
            'user_id' => session('survei.user_id'),
            'judul' => $data['judul'],
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'] ?? $data['tanggal_mulai'],
            'kategori' => $data['kategori'],
            'tahun_ajaran' => $data['tahun_ajaran'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('survei.dashboard.konten.akademik.index')
            ->with('success', 'Agenda kalender berhasil ditambahkan.');
    }

    public function updateKalender(Request $request, int $id): RedirectResponse
    {
        $item = DB::table('kalender_kegiatan')
            ->where('kegiatan_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $item, 404);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'kategori' => ['required', Rule::in(['Akademik', 'Ujian', 'Libur', 'Kesiswaan'])],
            'tahun_ajaran' => ['required', 'string', 'max:20'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        DB::table('kalender_kegiatan')
            ->where('kegiatan_id', $id)
            ->update([
                'judul' => $data['judul'],
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'] ?? $data['tanggal_mulai'],
                'kategori' => $data['kategori'],
                'tahun_ajaran' => $data['tahun_ajaran'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'updated_at' => now(),
            ]);

        return redirect()->route('survei.dashboard.konten.akademik.index')
            ->with('success', 'Agenda kalender berhasil diperbarui.');
    }

    public function destroyKalender(int $id): RedirectResponse
    {
        DB::table('kalender_kegiatan')
            ->where('kegiatan_id', $id)
            ->update(['deleted_at' => now(), 'updated_at' => now()]);

        return redirect()->route('survei.dashboard.konten.akademik.index')
            ->with('success', 'Agenda kalender berhasil dihapus.');
    }
}
