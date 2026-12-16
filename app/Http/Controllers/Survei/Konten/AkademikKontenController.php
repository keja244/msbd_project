<?php

namespace App\Http\Controllers\Survei\Konten;

use App\Http\Controllers\Controller;
use App\Models\KalenderAkademik;
use App\Models\RencanaPembelajaran;
use App\Support\UploadGambar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AkademikKontenController extends Controller
{
    public const HALAMAN_SNPMB = [
        'spmb' => 'SPMB / PPDB',
        'penerimaan_siswa_baru' => 'Penerimaan Siswa Baru',
    ];

    public function index(): RedirectResponse
    {
        return redirect()->route('survei.dashboard.konten.snpmb.index');
    }

    public function snpmb(): View
    {
        $halamanMap = DB::table('halaman_konten')
            ->whereIn('kunci', array_keys(self::HALAMAN_SNPMB))
            ->get()
            ->keyBy('kunci');

        return view('survei.dashboard.konten.snpmb', [
            'halamanKunci' => self::HALAMAN_SNPMB,
            'halamanMap' => $halamanMap,
        ]);
    }

    public function updateSnpmb(Request $request, string $kunci): RedirectResponse
    {
        abort_unless(array_key_exists($kunci, self::HALAMAN_SNPMB), 404);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'subjudul' => ['nullable', 'string', 'max:255'],
            'isi' => ['required', 'string'],
            'waktu_pengumuman' => ['nullable', 'date'],
        ]);

        $payload = [
            'judul' => $data['judul'],
            'subjudul' => $data['subjudul'] ?? null,
            'isi' => $data['isi'],
            'updated_by' => session('survei.user_id'),
            'updated_at' => now(),
        ];

        if ($kunci === 'pengumuman_siswa' && ! empty($data['waktu_pengumuman'])) {
            $existing = DB::table('halaman_konten')->where('kunci', $kunci)->first();
            $meta = ($existing && $existing->metadata) ? json_decode($existing->metadata, true) : [];
            $meta['waktu_pengumuman'] = str_replace('T', ' ', $data['waktu_pengumuman']);
            $payload['metadata'] = json_encode($meta);
        }

        DB::table('halaman_konten')->updateOrInsert(['kunci' => $kunci], $payload);

        return redirect()->route('survei.dashboard.konten.snpmb.index')
            ->with('success', 'Konten '.self::HALAMAN_SNPMB[$kunci].' berhasil diperbarui.');
    }

    public function rpm(): View
    {
        $halamanRpm = DB::table('halaman_konten')->where('kunci', 'rencana_pembelajaran')->first();
        $rpmList = RencanaPembelajaran::query()
            ->orderBy('tingkat')
            ->orderBy('mata_pelajaran')
            ->get();

        return view('survei.dashboard.konten.rpm', compact('halamanRpm', 'rpmList'));
    }

    public function updateHalamanRpm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'subjudul' => ['nullable', 'string', 'max:255'],
            'isi' => ['required', 'string'],
        ]);

        DB::table('halaman_konten')->updateOrInsert(
            ['kunci' => 'rencana_pembelajaran'],
            [
                'judul' => $data['judul'],
                'subjudul' => $data['subjudul'] ?? null,
                'isi' => $data['isi'],
                'updated_by' => session('survei.user_id'),
                'updated_at' => now(),
            ]
        );

        return redirect()->route('survei.dashboard.konten.rpm.index')
            ->with('success', 'Informasi halaman RPM berhasil diperbarui.');
    }

    public function storeRpm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mata_pelajaran' => ['required', 'string', 'max:100'],
            'tingkat' => ['required', Rule::in(['X', 'XI', 'XII'])],
            'judul' => ['required', 'string', 'max:180'],
            'semester' => ['required', Rule::in(['Ganjil', 'Genap'])],
            'tahun_ajaran' => ['required', 'string', 'max:20'],
            'deskripsi' => ['nullable', 'string'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gambar_url' => ['nullable', 'string', 'max:255'],
            'file_silabus' => ['nullable', 'file', 'mimes:pdf,doc,docx,txt', 'max:5120'],
            'file_rpm' => ['nullable', 'file', 'mimes:pdf,doc,docx,txt', 'max:5120'],
            'status' => ['required', Rule::in(['Draft', 'Published'])],
        ]);

        RencanaPembelajaran::create([
            'user_id' => session('survei.user_id'),
            'mata_pelajaran' => $data['mata_pelajaran'],
            'tingkat' => $data['tingkat'],
            'judul' => $data['judul'],
            'semester' => $data['semester'],
            'tahun_ajaran' => $data['tahun_ajaran'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'gambar' => UploadGambar::simpan($request, 'rpm', 'gambar', 'gambar_url', null),
            'file_silabus' => $this->simpanDokumen($request, 'file_silabus'),
            'file_rpm' => $this->simpanDokumen($request, 'file_rpm'),
            'status' => $data['status'],
        ]);

        return redirect()->route('survei.dashboard.konten.rpm.index')
            ->with('success', 'Perangkat RPM / Silabus berhasil ditambahkan.');
    }

    public function editRpm(int $id): View
    {
        $rpm = RencanaPembelajaran::query()->findOrFail($id);

        return view('survei.dashboard.konten.rpm-edit', compact('rpm'));
    }

    public function updateRpm(Request $request, int $id): RedirectResponse
    {
        $rpm = RencanaPembelajaran::query()->findOrFail($id);

        $data = $request->validate([
            'mata_pelajaran' => ['required', 'string', 'max:100'],
            'tingkat' => ['required', Rule::in(['X', 'XI', 'XII'])],
            'judul' => ['required', 'string', 'max:180'],
            'semester' => ['required', Rule::in(['Ganjil', 'Genap'])],
            'tahun_ajaran' => ['required', 'string', 'max:20'],
            'deskripsi' => ['nullable', 'string'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gambar_url' => ['nullable', 'string', 'max:255'],
            'file_silabus' => ['nullable', 'file', 'mimes:pdf,doc,docx,txt', 'max:5120'],
            'file_rpm' => ['nullable', 'file', 'mimes:pdf,doc,docx,txt', 'max:5120'],
            'status' => ['required', Rule::in(['Draft', 'Published'])],
        ]);

        $gambarLama = $rpm->gambar;
        $gambarBaru = UploadGambar::simpan($request, 'rpm', 'gambar', 'gambar_url', $gambarLama);
        if ($request->hasFile('gambar') && $gambarLama && $gambarBaru !== $gambarLama && ! str_starts_with($gambarLama, 'http')) {
            $oldImgPath = public_path($gambarLama);
            if (File::exists($oldImgPath)) {
                File::delete($oldImgPath);
            }
        }

        $fileSilabus = $rpm->file_silabus;
        if ($request->hasFile('file_silabus')) {
            if ($fileSilabus && File::exists(public_path($fileSilabus))) {
                File::delete(public_path($fileSilabus));
            }
            $fileSilabus = $this->simpanDokumen($request, 'file_silabus');
        }

        $fileRpm = $rpm->file_rpm;
        if ($request->hasFile('file_rpm')) {
            if ($fileRpm && File::exists(public_path($fileRpm))) {
                File::delete(public_path($fileRpm));
            }
            $fileRpm = $this->simpanDokumen($request, 'file_rpm');
        }

        $rpm->update([
            'mata_pelajaran' => $data['mata_pelajaran'],
            'tingkat' => $data['tingkat'],
            'judul' => $data['judul'],
            'semester' => $data['semester'],
            'tahun_ajaran' => $data['tahun_ajaran'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'gambar' => $gambarBaru,
            'file_silabus' => $fileSilabus,
            'file_rpm' => $fileRpm,
            'status' => $data['status'],
        ]);

        return redirect()->route('survei.dashboard.konten.rpm.index')
            ->with('success', 'Perangkat RPM / Silabus berhasil diperbarui.');
    }

    public function destroyRpm(int $id): RedirectResponse
    {
        RencanaPembelajaran::query()->findOrFail($id)->delete();

        return redirect()->route('survei.dashboard.konten.rpm.index')
            ->with('success', 'Data RPM / Silabus berhasil dihapus.');
    }

    public function kalender(): View
    {
        $kegiatanList = KalenderAkademik::query()
            ->orderBy('tanggal_mulai')
            ->get();

        return view('survei.dashboard.konten.kalender', compact('kegiatanList'));
    }

    public function storeKalender(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'kategori' => ['required', Rule::in(['akademik', 'ujian', 'libur', 'kegiatan'])],
            'tahun_ajaran' => ['required', 'string', 'max:20'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        KalenderAkademik::create([
            'user_id' => session('survei.user_id'),
            'judul' => $data['judul'],
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'] ?? $data['tanggal_mulai'],
            'kategori' => $data['kategori'],
            'tahun_ajaran' => $data['tahun_ajaran'],
            'deskripsi' => $data['deskripsi'] ?? null,
        ]);

        return redirect()->route('survei.dashboard.konten.kalender.index')
            ->with('success', 'Agenda kalender akademik berhasil ditambahkan.');
    }

    public function destroyKalender(int $id): RedirectResponse
    {
        KalenderAkademik::query()->findOrFail($id)->delete();

        return redirect()->route('survei.dashboard.konten.kalender.index')
            ->with('success', 'Agenda kalender akademik berhasil dihapus.');
    }

    public function templateKalenderCsv()
    {
        // Gunakan UTF-8 BOM + sep=; agar Excel di Windows/ID langsung memisahkan tiap kolom dengan rapi.
        $csv = "\xEF\xBB\xBF"
            ."sep=;\r\n"
            ."judul;tanggal_mulai;tanggal_selesai;kategori;tahun_ajaran;deskripsi\r\n"
            ."Awal Semester Ganjil;2026-07-13;2026-07-13;akademik;2026/2027;Hari pertama masuk sekolah\r\n"
            ."Ujian Tengah Semester Ganjil;2026-09-21;2026-09-26;ujian;2026/2027;Pelaksanaan UTS\r\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_kalender_akademik.csv"',
        ]);
    }

    public function importKalenderCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $path = $request->file('csv_file')->getRealPath();
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! $lines || count($lines) < 2) {
            return back()->withErrors(['csv_file' => 'File CSV kosong atau tidak memiliki baris data.']);
        }

        // Bersihkan UTF-8 BOM dan lewati directive Excel "sep=..." jika ada
        $lines[0] = preg_replace('/^\xEF\xBB\xBF/', '', $lines[0]);
        $forcedDelimiter = null;
        if (preg_match('/^sep=(.|\\t)$/i', trim($lines[0]), $m)) {
            $forcedDelimiter = $m[1] === '\t' ? "\t" : $m[1];
            array_shift($lines);
        }

        if (count($lines) < 2) {
            return back()->withErrors(['csv_file' => 'File CSV tidak memiliki baris data.']);
        }

        $firstLine = $lines[0];
        if ($forcedDelimiter !== null) {
            $delimiter = $forcedDelimiter;
        } else {
            $counts = [
                ';' => substr_count($firstLine, ';'),
                ',' => substr_count($firstLine, ','),
                "\t" => substr_count($firstLine, "\t"),
            ];
            arsort($counts);
            $delimiter = array_key_first($counts) ?: ',';
        }

        $headers = array_map(
            fn ($h) => strtolower(trim((string) $h)),
            str_getcsv($firstLine, $delimiter)
        );

        $wajib = ['judul', 'tanggal_mulai', 'kategori', 'tahun_ajaran'];
        $hilang = array_diff($wajib, $headers);
        if ($hilang !== []) {
            return back()->withErrors([
                'csv_file' => 'Header CSV wajib memuat kolom: '.implode(', ', $wajib).'. Kolom hilang: '.implode(', ', $hilang),
            ]);
        }

        $idx = array_flip($headers);
        $validKategori = ['akademik', 'ujian', 'libur', 'kegiatan'];
        $rowsToInsert = [];
        $errors = [];
        $seen = [];

        foreach (array_slice($lines, 1) as $offset => $line) {
            $barisKe = $offset + 2;
            $cols = str_getcsv($line, $delimiter);

            $judul = trim((string) ($cols[$idx['judul']] ?? ''));
            $tglMulai = trim((string) ($cols[$idx['tanggal_mulai']] ?? ''));
            $tglSelesai = isset($idx['tanggal_selesai']) ? trim((string) ($cols[$idx['tanggal_selesai']] ?? '')) : '';
            $kategori = strtolower(trim((string) ($cols[$idx['kategori']] ?? '')));
            $tahunAjaran = trim((string) ($cols[$idx['tahun_ajaran']] ?? ''));
            $deskripsi = isset($idx['deskripsi']) ? trim((string) ($cols[$idx['deskripsi']] ?? '')) : null;

            if ($judul === '' || $tglMulai === '' || $tahunAjaran === '') {
                $errors[] = "Baris {$barisKe}: judul, tanggal_mulai, dan tahun_ajaran wajib diisi.";
                continue;
            }
            if (! in_array($kategori, $validKategori, true)) {
                $errors[] = "Baris {$barisKe}: kategori '{$kategori}' tidak valid (harus akademik/ujian/libur/kegiatan).";
                continue;
            }

            $mulaiObj = \DateTime::createFromFormat('Y-m-d', $tglMulai);
            if (! $mulaiObj || $mulaiObj->format('Y-m-d') !== $tglMulai) {
                $errors[] = "Baris {$barisKe}: format tanggal_mulai '{$tglMulai}' harus YYYY-MM-DD.";
                continue;
            }

            if ($tglSelesai === '') {
                $tglSelesai = $tglMulai;
            } else {
                $selesaiObj = \DateTime::createFromFormat('Y-m-d', $tglSelesai);
                if (! $selesaiObj || $selesaiObj->format('Y-m-d') !== $tglSelesai || $tglSelesai < $tglMulai) {
                    $errors[] = "Baris {$barisKe}: tanggal_selesai '{$tglSelesai}' tidak valid.";
                    continue;
                }
            }

            $kunciUnik = mb_strtolower($judul).'|'.$tglMulai;
            if (isset($seen[$kunciUnik]) || KalenderAkademik::where('judul', $judul)->whereDate('tanggal_mulai', $tglMulai)->exists()) {
                $errors[] = "Baris {$barisKe}: agenda '{$judul}' pada {$tglMulai} sudah ada (duplikat dilewati).";
                continue;
            }
            $seen[$kunciUnik] = true;

            $rowsToInsert[] = [
                'user_id' => session('survei.user_id'),
                'judul' => mb_substr($judul, 0, 180),
                'tanggal_mulai' => $tglMulai,
                'tanggal_selesai' => $tglSelesai,
                'kategori' => $kategori,
                'tahun_ajaran' => mb_substr($tahunAjaran, 0, 20),
                'deskripsi' => $deskripsi !== '' ? $deskripsi : null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($rowsToInsert === []) {
            return back()->withErrors([
                'csv_file' => 'Tidak ada baris valid yang dapat diimpor. '.implode(' ', array_slice($errors, 0, 3)),
            ]);
        }

        DB::transaction(function () use ($rowsToInsert): void {
            KalenderAkademik::insert($rowsToInsert);
        });

        $pesan = count($rowsToInsert).' agenda kalender berhasil diimpor dari CSV.';
        if ($errors !== []) {
            $pesan .= ' ('.count($errors).' baris dilewati).';
        }

        return redirect()->route('survei.dashboard.konten.kalender.index')
            ->with('success', $pesan);
    }

    private function simpanDokumen(Request $request, string $field): ?string
    {
        if (! $request->hasFile($field)) {
            return null;
        }

        $dir = public_path('uploads/rpm');
        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $file = $request->file($field);
        $nama = time().'_'.$field.'_'.preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
        $file->move($dir, $nama);

        return 'uploads/rpm/'.$nama;
    }
}
