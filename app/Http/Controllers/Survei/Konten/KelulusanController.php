<?php

namespace App\Http\Controllers\Survei\Konten;

use App\Http\Controllers\Controller;
use App\Models\KelulusanSiswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class KelulusanController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $konten = Schema::hasTable('halaman_konten')
            ? DB::table('halaman_konten')->where('kunci', 'pengumuman_siswa')->first()
            : null;
        $meta = ($konten && $konten->metadata) ? json_decode($konten->metadata, true) : [];

        $items = KelulusanSiswa::query()
            ->when($cari !== '', function ($q) use ($cari): void {
                $like = '%'.addcslashes($cari, '%_\\').'%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('nama', 'like', $like)
                        ->orWhere('nisn', 'like', $like)
                        ->orWhere('kelas_jurusan', 'like', $like);
                });
            })
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('survei.dashboard.konten.kelulusan', [
            'konten' => $konten,
            'meta' => $meta,
            'items' => $items,
            'cari' => $cari,
        ]);
    }

    public function updateJadwal(Request $request): RedirectResponse
    {
        if ($request->boolean('reset_jadwal')) {
            $existing = DB::table('halaman_konten')->where('kunci', 'pengumuman_siswa')->first();
            $meta = ($existing && $existing->metadata) ? json_decode($existing->metadata, true) : [];
            $meta['jadwal_aktif'] = false;
            $meta['waktu_pengumuman'] = null;

            DB::table('halaman_konten')->updateOrInsert(
                ['kunci' => 'pengumuman_siswa'],
                [
                    'judul' => $existing->judul ?? 'Pengumuman Kelulusan Siswa',
                    'subjudul' => $existing->subjudul ?? 'SMA Negeri 2 Medan',
                    'isi' => $existing->isi ?? 'Pengumuman kelulusan resmi SMA Negeri 2 Medan.',
                    'metadata' => json_encode($meta),
                    'updated_by' => session('survei.user_id'),
                    'updated_at' => now(),
                ]
            );

            return redirect()->route('survei.dashboard.konten.kelulusan.index')
                ->with('success', 'Jadwal pengumuman kelulusan berhasil di-reset (status belum dijadwalkan).');
        }

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'subjudul' => ['nullable', 'string', 'max:255'],
            'isi' => ['nullable', 'string'],
            'waktu_pengumuman' => ['nullable', 'date'],
            'jadwal_aktif' => ['nullable', 'boolean'],
        ]);

        $jadwalAktif = $request->boolean('jadwal_aktif') && ! empty($data['waktu_pengumuman']);

        $meta = [
            'jadwal_aktif' => $jadwalAktif,
            'waktu_pengumuman' => ! empty($data['waktu_pengumuman']) ? str_replace('T', ' ', $data['waktu_pengumuman']) : null,
        ];

        DB::table('halaman_konten')->updateOrInsert(
            ['kunci' => 'pengumuman_siswa'],
            [
                'judul' => $data['judul'],
                'subjudul' => $data['subjudul'] ?? null,
                'isi' => $data['isi'] ?? 'Pengumuman resmi kelulusan SMA Negeri 2 Medan.',
                'metadata' => json_encode($meta),
                'updated_by' => session('survei.user_id'),
                'updated_at' => now(),
            ]
        );

        return redirect()->route('survei.dashboard.konten.kelulusan.index')
            ->with('success', 'Pengaturan jadwal pengumuman kelulusan berhasil disimpan.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'nisn' => ['required', 'string', 'max:20', Rule::unique('kelulusan_siswa', 'nisn')],
            'kelas_jurusan' => ['nullable', 'string', 'max:60'],
            'status_lulus' => ['required', Rule::in(['Lulus', 'Tidak Lulus'])],
            'nomor_surat' => ['nullable', 'string', 'max:80'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        KelulusanSiswa::create($data);

        return redirect()->route('survei.dashboard.konten.kelulusan.index')
            ->with('success', 'Data kelulusan siswa berhasil ditambahkan.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $row = KelulusanSiswa::findOrFail($id);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'nisn' => ['required', 'string', 'max:20', Rule::unique('kelulusan_siswa', 'nisn')->ignore($id)],
            'kelas_jurusan' => ['nullable', 'string', 'max:60'],
            'status_lulus' => ['required', Rule::in(['Lulus', 'Tidak Lulus'])],
            'nomor_surat' => ['nullable', 'string', 'max:80'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $row->update($data);

        return redirect()->route('survei.dashboard.konten.kelulusan.index')
            ->with('success', 'Data kelulusan siswa berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        KelulusanSiswa::findOrFail($id)->delete();

        return redirect()->route('survei.dashboard.konten.kelulusan.index')
            ->with('success', 'Data kelulusan siswa berhasil dihapus.');
    }

    public function templateExcel()
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'tpl_kelulusan_').'.xlsx';
        $writer = new XlsxWriter;
        $writer->openToFile($tempPath);

        $writer->addRow(Row::fromValues([
            'nama',
            'nisn',
            'kelas_jurusan',
            'status_lulus',
            'nomor_surat',
            'keterangan',
        ]));

        $writer->addRow(Row::fromValues([
            'Andi Pratama',
            '0081234567',
            'XII IPA 1',
            'Lulus',
            '421.3/102/SMAN2/2026',
            'Lulus dengan predikat sangat baik',
        ]));

        $writer->close();

        return response()->download($tempPath, 'template_kelulusan_siswa.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function importExcel(Request $request): RedirectResponse
    {
        $request->validate([
            'excel_file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ]);

        $file = $request->file('excel_file');
        $ext = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();
        $rawRows = [];

        if ($ext === 'xlsx') {
            $reader = new XlsxReader;
            $reader->open($path);
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = array_map(
                        fn ($cell) => is_scalar($cell->getValue()) ? trim((string) $cell->getValue()) : '',
                        $row->getCells()
                    );
                    if (implode('', $cells) !== '') {
                        $rawRows[] = $cells;
                    }
                }
                break;
            }
            $reader->close();
        } else {
            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (! $lines || count($lines) < 2) {
                return back()->withErrors(['excel_file' => 'File kosong atau tidak memiliki baris data.']);
            }
            $lines[0] = preg_replace('/^\xEF\xBB\xBF/', '', $lines[0]);
            $delimiter = substr_count($lines[0], ';') >= substr_count($lines[0], ',') ? ';' : ',';
            foreach ($lines as $line) {
                $rawRows[] = array_map(fn ($v) => trim((string) $v), str_getcsv($line, $delimiter));
            }
        }

        if (count($rawRows) < 2) {
            return back()->withErrors(['excel_file' => 'File tidak memiliki baris data selain header.']);
        }

        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $rawRows[0]);
        $wajib = ['nama', 'nisn', 'status_lulus'];
        $hilang = array_diff($wajib, $headers);
        if ($hilang !== []) {
            return back()->withErrors([
                'excel_file' => 'Header wajib memuat kolom: '.implode(', ', $wajib).'. Kolom hilang: '.implode(', ', $hilang),
            ]);
        }

        $idx = array_flip($headers);
        $imported = 0;
        $errors = [];

        DB::transaction(function () use ($rawRows, $idx, &$imported, &$errors): void {
            foreach (array_slice($rawRows, 1) as $offset => $cols) {
                $barisKe = $offset + 2;
                $nama = trim((string) ($cols[$idx['nama']] ?? ''));
                $nisn = trim((string) ($cols[$idx['nisn']] ?? ''));
                $kelas = isset($idx['kelas_jurusan']) ? trim((string) ($cols[$idx['kelas_jurusan']] ?? '')) : null;
                $statusRaw = strtolower(trim((string) ($cols[$idx['status_lulus']] ?? '')));
                $nomorSurat = isset($idx['nomor_surat']) ? trim((string) ($cols[$idx['nomor_surat']] ?? '')) : null;
                $keterangan = isset($idx['keterangan']) ? trim((string) ($cols[$idx['keterangan']] ?? '')) : null;

                if ($nama === '' || $nisn === '') {
                    $errors[] = "Baris {$barisKe}: nama dan nisn wajib diisi.";
                    continue;
                }

                $status = match ($statusRaw) {
                    'lulus' => 'Lulus',
                    'tidak lulus', 'tidak_lulus', 'belum lulus' => 'Tidak Lulus',
                    default => null,
                };
                if ($status === null) {
                    $errors[] = "Baris {$barisKe}: status_lulus harus 'Lulus' atau 'Tidak Lulus'.";
                    continue;
                }

                KelulusanSiswa::withTrashed()->updateOrCreate(
                    ['nisn' => mb_substr($nisn, 0, 20)],
                    [
                        'nama' => mb_substr($nama, 0, 120),
                        'kelas_jurusan' => $kelas !== '' ? mb_substr((string) $kelas, 0, 60) : null,
                        'status_lulus' => $status,
                        'nomor_surat' => $nomorSurat !== '' ? mb_substr((string) $nomorSurat, 0, 80) : null,
                        'keterangan' => $keterangan !== '' ? $keterangan : null,
                        'deleted_at' => null,
                    ]
                );
                $imported++;
            }
        });

        if ($imported === 0) {
            return back()->withErrors([
                'excel_file' => 'Tidak ada baris valid yang dapat diimpor. '.implode(' | ', array_slice($errors, 0, 5)),
            ]);
        }

        $msg = "{$imported} data kelulusan siswa berhasil diimpor.";
        if ($errors !== []) {
            $msg .= ' ('.count($errors).' baris dilewati).';
        }

        return redirect()->route('survei.dashboard.konten.kelulusan.index')->with('success', $msg);
    }
}
