<?php

namespace App\Http\Controllers;

use App\Models\KalenderAkademik;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KalenderController extends Controller
{
    public function bulanan()
    {
        return view('akademik.kalender', ['events' => $this->events()]);
    }

    public function tahunan()
    {
        return view('akademik.kalender-tahunan', ['events' => $this->events()]);
    }

    public function downloadSemesterPdf(Request $request)
    {
        $now = Carbon::now('Asia/Jakarta');
        $defaultSemester = $now->month >= 7 ? 1 : 2;
        $semester = (int) $request->query('semester', $defaultSemester);
        if (! in_array($semester, [1, 2], true)) {
            $semester = $defaultSemester;
        }

        $tahun = (int) $request->query('tahun', $now->year);
        if ($tahun < 2020 || $tahun > 2035) {
            $tahun = $now->year;
        }

        $bulanMulai = $semester === 1 ? 7 : 1;
        $bulanSelesai = $semester === 1 ? 12 : 6;
        $labelSemester = $semester === 1 ? 'Semester Ganjil' : 'Semester Genap';
        $tahunAjaran = $semester === 1
            ? $tahun.'/'.($tahun + 1)
            : ($tahun - 1).'/'.$tahun;

        $awalSemester = Carbon::create($tahun, $bulanMulai, 1)->startOfDay();
        $akhirSemester = Carbon::create($tahun, $bulanSelesai, 1)->endOfMonth()->endOfDay();

        $allEvents = $this->events();
        $semesterEvents = collect($allEvents)
            ->filter(function (array $e) use ($awalSemester, $akhirSemester): bool {
                $mulai = Carbon::parse($e['tanggal'])->startOfDay();
                $selesai = Carbon::parse($e['sampai'] ?? $e['tanggal'])->endOfDay();

                return $mulai->lte($akhirSemester) && $selesai->gte($awalSemester);
            })
            ->sortBy('tanggal')
            ->values();

        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $months = [];
        for ($m = $bulanMulai; $m <= $bulanSelesai; $m++) {
            $firstDay = Carbon::create($tahun, $m, 1);
            $daysInMonth = $firstDay->daysInMonth;
            $startOffset = ($firstDay->dayOfWeekIso - 1); // 0 = Senin .. 6 = Minggu

            $weeks = [];
            $week = array_fill(0, $startOffset, null);

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dateStr = sprintf('%04d-%02d-%02d', $tahun, $m, $d);
                $dayEvents = $semesterEvents->filter(function (array $e) use ($dateStr): bool {
                    return $dateStr >= $e['tanggal'] && $dateStr <= ($e['sampai'] ?? $e['tanggal']);
                })->values();

                $week[] = [
                    'day' => $d,
                    'date' => $dateStr,
                    'is_sunday' => Carbon::create($tahun, $m, $d)->isSunday(),
                    'events' => $dayEvents->all(),
                ];

                if (count($week) === 7) {
                    $weeks[] = $week;
                    $week = [];
                }
            }

            if ($week !== []) {
                while (count($week) < 7) {
                    $week[] = null;
                }
                $weeks[] = $week;
            }

            $months[] = [
                'month' => $m,
                'name' => $namaBulan[$m],
                'year' => $tahun,
                'weeks' => $weeks,
            ];
        }

        $pdf = Pdf::loadView('akademik.kalender-semester-pdf', [
            'months' => $months,
            'events' => $semesterEvents,
            'labelSemester' => $labelSemester,
            'tahunAjaran' => $tahunAjaran,
            'tahun' => $tahun,
            'semester' => $semester,
            'generatedAt' => $now->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'portrait');

        $slugSemester = $semester === 1 ? 'ganjil' : 'genap';
        $filename = 'kalender-akademik-smandu-'.$slugSemester.'-'.$tahun.'.pdf';

        return $pdf->download($filename);
    }

    private function events(): array
    {
        if (Schema::hasTable('kalender_akademik')) {
            $rows = KalenderAkademik::query()
                ->orderBy('tanggal_mulai')
                ->get();

            if ($rows->isNotEmpty()) {
                return $rows->map(function (KalenderAkademik $e): array {
                    $mulai = $e->tanggal_mulai?->format('Y-m-d');
                    $selesai = $e->tanggal_selesai?->format('Y-m-d');

                    return array_filter([
                        'tanggal' => $mulai,
                        'sampai' => ($selesai && $selesai !== $mulai) ? $selesai : null,
                        'judul' => $e->judul,
                        'kategori' => strtolower($e->kategori),
                        'deskripsi' => $e->deskripsi ?: null,
                    ], fn ($v) => $v !== null);
                })->all();
            }
        }

        if (Schema::hasTable('kalender_kegiatan')) {
            return DB::table('kalender_kegiatan')
                ->whereNull('deleted_at')
                ->orderBy('tanggal_mulai')
                ->get()
                ->map(function ($e): array {
                    $kat = match (strtolower((string) $e->kategori)) {
                        'ujian' => 'ujian',
                        'libur' => 'libur',
                        'kesiswaan', 'kegiatan' => 'kegiatan',
                        default => 'akademik',
                    };

                    return array_filter([
                        'tanggal' => $e->tanggal_mulai,
                        'sampai' => ($e->tanggal_selesai && $e->tanggal_selesai !== $e->tanggal_mulai) ? $e->tanggal_selesai : null,
                        'judul' => $e->judul,
                        'kategori' => $kat,
                        'deskripsi' => $e->deskripsi ?? null,
                    ], fn ($v) => $v !== null);
                })
                ->all();
        }

        return [];
    }
}
