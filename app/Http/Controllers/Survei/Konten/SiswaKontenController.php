<?php

namespace App\Http\Controllers\Survei\Konten;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class SiswaKontenController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $angkatan = $request->query('angkatan');
        $status = (string) $request->query('status', '');

        $angkatanList = DB::table('siswa')
            ->whereNull('deleted_at')
            ->whereNotNull('angkatan')
            ->distinct()
            ->orderByDesc('angkatan')
            ->pluck('angkatan');

        $items = DB::table('siswa')
            ->whereNull('deleted_at')
            ->when(is_numeric($angkatan), fn ($q) => $q->where('angkatan', (int) $angkatan))
            ->when(in_array($status, ['Aktif', 'Lulus', 'Pindah', 'Keluar', 'Alumni'], true), fn ($q) => $q->where('status', $status))
            ->when($cari !== '', function ($q) use ($cari): void {
                $like = '%'.addcslashes($cari, '%_\\').'%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('nama_lengkap', 'like', $like)
                        ->orWhere('nis', 'like', $like)
                        ->orWhere('nisn', 'like', $like)
                        ->orWhere('kelas', 'like', $like);
                });
            })
            ->orderBy('kelas')
            ->orderBy('nama_lengkap')
            ->paginate(15)
            ->withQueryString();

        return view('survei.dashboard.konten.siswa', [
            'mode' => 'index',
            'items' => $items,
            'angkatanList' => $angkatanList,
            'cari' => $cari,
            'angkatan' => $angkatan,
            'statusFilter' => $status,
        ]);
    }

    public function create(): View
    {
        return view('survei.dashboard.konten.siswa', [
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nisn' => ['required', 'string', 'max:20', Rule::unique('siswa', 'nisn')],
            'nis' => ['nullable', 'string', 'max:30', Rule::unique('siswa', 'nis')],
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'kelas' => ['required', 'string', 'max:20'],
            'tahun_masuk' => ['required', 'integer', 'min:2000', 'max:2100'],
            'status' => ['required', 'in:Aktif,Lulus,Pindah,Keluar,Alumni'],
            'jenis_kelamin' => ['required', 'in:L,P'],
        ]);

        DB::table('siswa')->insert([
            'nisn' => $data['nisn'],
            'nis' => $data['nis'] ?: null,
            'nama_lengkap' => $data['nama_lengkap'],
            'kelas' => $data['kelas'],
            'tahun_masuk' => $data['tahun_masuk'],
            'status' => $data['status'],
            'jenis_kelamin' => $data['jenis_kelamin'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('survei.dashboard.konten.siswa.index')
            ->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $item = DB::table('siswa')
            ->where('siswa_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $item, 404);

        return view('survei.dashboard.konten.siswa', [
            'mode' => 'edit',
            'item' => $item,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $item = DB::table('siswa')
            ->where('siswa_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $item, 404);

        $data = $request->validate([
            'nisn' => ['required', 'string', 'max:20', Rule::unique('siswa', 'nisn')->ignore($id, 'siswa_id')],
            'nis' => ['nullable', 'string', 'max:30', Rule::unique('siswa', 'nis')->ignore($id, 'siswa_id')],
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'kelas' => ['required', 'string', 'max:20'],
            'tahun_masuk' => ['required', 'integer', 'min:2000', 'max:2100'],
            'status' => ['required', 'in:Aktif,Lulus,Pindah,Keluar,Alumni'],
            'jenis_kelamin' => ['required', 'in:L,P'],
        ]);

        DB::table('siswa')
            ->where('siswa_id', $id)
            ->update([
                'nisn' => $data['nisn'],
                'nis' => $data['nis'] ?: null,
                'nama_lengkap' => $data['nama_lengkap'],
                'kelas' => $data['kelas'],
                'tahun_masuk' => $data['tahun_masuk'],
                'status' => $data['status'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'updated_at' => now(),
            ]);

        return redirect()->route('survei.dashboard.konten.siswa.index')
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        DB::table('siswa')
            ->where('siswa_id', $id)
            ->update(['deleted_at' => now(), 'updated_at' => now()]);

        return redirect()->route('survei.dashboard.konten.siswa.index')
            ->with('success', 'Data siswa berhasil dihapus.');
    }

    /**
     * Mutasi massal siswa aktif 1 angkatan menjadi alumni dalam satu transaksi DB.
     */
    public function mutasiAlumniMassal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'angkatan' => ['required', 'integer', 'min:1990', 'max:2100'],
            'tahun_lulus' => ['nullable', 'integer', 'min:1990', 'max:2100'],
        ]);

        $angkatan = (int) $data['angkatan'];
        $tahunLulus = (int) ($data['tahun_lulus'] ?? date('Y'));
        $terproses = 0;

        DB::transaction(function () use ($angkatan, $tahunLulus, &$terproses): void {
            $now = now();

            $siswaList = DB::table('siswa')
                ->whereNull('deleted_at')
                ->where('status', 'Aktif')
                ->where('angkatan', $angkatan)
                ->get(['siswa_id']);

            if ($siswaList->isEmpty()) {
                return;
            }

            $ids = $siswaList->pluck('siswa_id')->all();

            DB::table('siswa')
                ->whereIn('siswa_id', $ids)
                ->update([
                    'status' => 'Alumni',
                    'updated_at' => $now,
                ]);

            foreach ($ids as $siswaId) {
                DB::table('alumni')->updateOrInsert(
                    ['siswa_id' => $siswaId],
                    [
                        'tahun_lulus' => $tahunLulus,
                        'updated_at' => $now,
                        'deleted_at' => null,
                    ]
                );
            }

            $terproses = count($ids);
        });

        if ($terproses === 0) {
            return redirect()->route('survei.dashboard.konten.siswa.index')
                ->with('error', "Tidak ditemukan siswa berstatus Aktif pada angkatan {$angkatan}.");
        }

        return redirect()->route('survei.dashboard.konten.siswa.index')
            ->with('success', "Berhasil memutasi {$terproses} siswa aktif angkatan {$angkatan} menjadi Alumni (lulus {$tahunLulus}).");
    }

    public function templateExcel()
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'tpl_siswa_').'.xlsx';
        $writer = new XlsxWriter;
        $writer->openToFile($tempPath);

        $writer->addRow(Row::fromValues([
            'nis',
            'nisn',
            'nama_lengkap',
            'jenis_kelamin',
            'kelas',
            'tahun_masuk',
            'angkatan',
            'status',
        ]));

        $writer->addRow(Row::fromValues([
            '2026001',
            '0091234567',
            'Budi Santoso',
            'L',
            'X-1',
            2026,
            2026,
            'Aktif',
        ]));

        $writer->addRow(Row::fromValues([
            '2026002',
            '0091234568',
            'Siti Aisyah',
            'P',
            'X-2',
            2026,
            2026,
            'Aktif',
        ]));

        $writer->close();

        return response()->download($tempPath, 'template_import_siswa.xlsx', [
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
                break; // hanya sheet pertama
            }
            $reader->close();
        } else {
            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (! $lines || count($lines) < 2) {
                return back()->withErrors(['excel_file' => 'File kosong atau tidak memiliki baris data.']);
            }
            $lines[0] = preg_replace('/^\xEF\xBB\xBF/', '', $lines[0]);
            $forcedDelimiter = null;
            if (preg_match('/^sep=(.|\\t)$/i', trim($lines[0]), $m)) {
                $forcedDelimiter = $m[1] === '\t' ? "\t" : $m[1];
                array_shift($lines);
            }
            $firstLine = $lines[0] ?? '';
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
            foreach ($lines as $line) {
                $rawRows[] = array_map(fn ($v) => trim((string) $v), str_getcsv($line, $delimiter));
            }
        }

        if (count($rawRows) < 2) {
            return back()->withErrors(['excel_file' => 'File tidak memiliki baris data selain header.']);
        }

        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $rawRows[0]);
        $wajib = ['nisn', 'nama_lengkap', 'jenis_kelamin', 'kelas', 'tahun_masuk'];
        $hilang = array_diff($wajib, $headers);
        if ($hilang !== []) {
            return back()->withErrors([
                'excel_file' => 'Header wajib memuat kolom terpisah: '.implode(', ', $wajib).'. Kolom hilang: '.implode(', ', $hilang),
            ]);
        }

        $idx = array_flip($headers);
        $validStatus = ['Aktif', 'Lulus', 'Pindah', 'Keluar', 'Alumni'];
        $existingNisn = DB::table('siswa')->pluck('nisn')->flip()->all();
        $existingNis = DB::table('siswa')->whereNotNull('nis')->pluck('nis')->flip()->all();
        $seenNisn = [];
        $seenNis = [];
        $rowsToInsert = [];
        $errors = [];

        foreach (array_slice($rawRows, 1) as $offset => $cols) {
            $barisKe = $offset + 2;

            $nis = isset($idx['nis']) ? trim((string) ($cols[$idx['nis']] ?? '')) : '';
            $nisn = trim((string) ($cols[$idx['nisn']] ?? ''));
            $nama = trim((string) ($cols[$idx['nama_lengkap']] ?? ''));
            $jk = strtoupper(trim((string) ($cols[$idx['jenis_kelamin']] ?? '')));
            $kelas = trim((string) ($cols[$idx['kelas']] ?? ''));
            $tahunMasukRaw = trim((string) ($cols[$idx['tahun_masuk']] ?? ''));
            $angkatanRaw = isset($idx['angkatan']) ? trim((string) ($cols[$idx['angkatan']] ?? '')) : $tahunMasukRaw;
            $status = isset($idx['status']) && trim((string) ($cols[$idx['status']] ?? '')) !== ''
                ? ucfirst(strtolower(trim((string) $cols[$idx['status']])))
                : 'Aktif';

            if ($nisn === '' || $nama === '' || $kelas === '' || $tahunMasukRaw === '') {
                $errors[] = "Baris {$barisKe}: nisn, nama_lengkap, kelas, dan tahun_masuk wajib diisi.";
                continue;
            }

            if (! in_array($jk, ['L', 'P'], true)) {
                $errors[] = "Baris {$barisKe}: jenis_kelamin '{$jk}' harus 'L' atau 'P'.";
                continue;
            }

            if (! is_numeric($tahunMasukRaw) || (int) $tahunMasukRaw < 1990 || (int) $tahunMasukRaw > 2100) {
                $errors[] = "Baris {$barisKe}: tahun_masuk '{$tahunMasukRaw}' tidak valid.";
                continue;
            }

            if (! in_array($status, $validStatus, true)) {
                $errors[] = "Baris {$barisKe}: status '{$status}' tidak valid (Aktif/Lulus/Pindah/Keluar/Alumni).";
                continue;
            }

            if (isset($existingNisn[$nisn]) || isset($seenNisn[$nisn])) {
                $errors[] = "Baris {$barisKe}: NISN '{$nisn}' sudah terdaftar / duplikat.";
                continue;
            }

            if ($nis !== '' && (isset($existingNis[$nis]) || isset($seenNis[$nis]))) {
                $errors[] = "Baris {$barisKe}: NIS '{$nis}' sudah terdaftar / duplikat.";
                continue;
            }

            $seenNisn[$nisn] = true;
            if ($nis !== '') {
                $seenNis[$nis] = true;
            }

            $tahunMasuk = (int) $tahunMasukRaw;
            $angkatan = is_numeric($angkatanRaw) ? (int) $angkatanRaw : $tahunMasuk;

            $rowsToInsert[] = [
                'nis' => $nis !== '' ? mb_substr($nis, 0, 30) : null,
                'nisn' => mb_substr($nisn, 0, 20),
                'nama_lengkap' => mb_substr($nama, 0, 100),
                'jenis_kelamin' => $jk,
                'kelas' => mb_substr($kelas, 0, 20),
                'tahun_masuk' => $tahunMasuk,
                'angkatan' => $angkatan,
                'status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($rowsToInsert === []) {
            return back()->withErrors([
                'excel_file' => 'Tidak ada baris valid yang dapat diimpor. '.implode(' | ', array_slice($errors, 0, 5)),
            ]);
        }

        DB::transaction(function () use ($rowsToInsert): void {
            foreach (array_chunk($rowsToInsert, 200) as $chunk) {
                DB::table('siswa')->insert($chunk);
            }
        });

        $pesan = count($rowsToInsert).' data siswa berhasil diimpor.';
        if ($errors !== []) {
            return redirect()->route('survei.dashboard.konten.siswa.index')
                ->with('success', $pesan)
                ->with('import_warnings', $errors);
        }

        return redirect()->route('survei.dashboard.konten.siswa.index')
            ->with('success', $pesan);
    }
}
