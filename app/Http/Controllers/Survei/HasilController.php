<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Survei;

class HasilController extends Controller
{
    public function index(Request $request)
    {
        $role = session('survei.role');

        // DATA PERIODE
        $periodes = Survei::daftarPeriode()
            ->sortBy('tanggal_mulai')
            ->values();

        $periode = null;

        if ($request->filled('periode')) {
            $periode = $periodes->firstWhere(
                'survei_id',
                (int) $request->query('periode')
            );
        }

        if (!$periode) {
            $periode = $periodes->firstWhere('status', 'Aktif');
        }

        if (!$periode) {
            $periode = $periodes->last();
        }

        $surveiId = $periode?->survei_id;

        // HAK AKSES ASPEK
        $aspekIdsAkses = self::ambilAspekAkses();

        $opsiAspekQuery = DB::table('aspek')
            ->orderBy('nama_aspek');

        if ($aspekIdsAkses !== null) {
            $opsiAspekQuery->whereIn('aspek_id', $aspekIdsAkses);
        }

        $opsiAspek = $opsiAspekQuery->get();

        $opsiPeriode = $periodes;

        // PILIHAN GRAFIK
        $idAspekValid = $opsiAspek->pluck('aspek_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $grafikAspek = array_map(
            'intval',
            (array) $request->input('grafik_aspek', $idAspekValid)
        );

        $grafikAspek = array_values(
            array_intersect($grafikAspek, $idAspekValid)
        );

        $trenAspek = array_map(
            'intval',
            (array) $request->input('tren_aspek', $idAspekValid)
        );

        $trenAspek = array_values(
            array_intersect($trenAspek, $idAspekValid)
        );

        $pieAspek = $request->filled('pie_aspek')
            ? (int) $request->input('pie_aspek')
            : null;

        if (
            $pieAspek &&
            !in_array($pieAspek, $idAspekValid)
        ) {
            $pieAspek = null;
        }

        $filterKategori = array_map(
            'intval',
            (array) $request->input('filter_kategori', [])
        );

        $filterPeriode = array_map(
            'intval',
            (array) $request->input('filter_periode', [])
        );

        if (!$request->has('filter_periode') && $periode) {
            $filterPeriode = [$periode->survei_id];
        }

        $idPeriodeValid = $periodes->pluck('survei_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $filterPeriode = array_values(
            array_intersect($filterPeriode, $idPeriodeValid)
        );

        // DATA RINGKASAN
        $aspek = collect();
        $ikm = null;
        $nilaiKonversi = null;
        $totalResponden = 0;
        $deltaIkm = null;
        $ringkasanTarget = null;
        $temuan = [];
        $pertanyaanDivisi = collect();

        $chartBatang = collect();

        $chartTren = [
            'labels' => [],
            'datasets' => [],
        ];

        if ($periode) {
            // Divisi membaca view jawaban aspeknya sendiri (bukan tabel
            // dasar jawaban/partisipasi); admin/humas/kepsek tetap memakai
            // hitungan partisipasi penuh periode.
            $sumberDivisi = self::sumberJawabanDivisi();

            $totalResponden = $sumberDivisi !== null
                ? (int) DB::table("{$sumberDivisi} as j")
                    ->where('j.survei_id', $surveiId)
                    ->distinct('j.partisipasi_id')
                    ->count('j.partisipasi_id')
                : $periode->jumlahResponden();

            // RATA-RATA ASPEK PERIODE AKTIF
            $hasilAspek = $this->ambilRataAspek(
                $surveiId,
                $aspekIdsAkses
            );

            // CARI PERIODE SEBELUMNYA
            $periodeSebelumnya = $periodes
                ->filter(function ($item) use ($periode) {
                    return $item->tanggal_mulai
                        < $periode->tanggal_mulai;
                })
                ->sortByDesc('tanggal_mulai')
                ->first();

            $aspekSebelumnya = collect();

            if ($periodeSebelumnya) {
                $aspekSebelumnya = $this->ambilRataAspek(
                    $periodeSebelumnya->survei_id,
                    $aspekIdsAkses
                )->keyBy('aspek_id');
            }

            // HITUNG PERUBAHAN NILAI ASPEK
            $aspek = $hasilAspek->map(function ($item) use ($aspekSebelumnya) {
                $rataSebelumnya = $aspekSebelumnya
                    ->get($item->aspek_id)?->rata;

                $delta = null;

                if (
                    $item->rata !== null &&
                    $rataSebelumnya !== null
                ) {
                    $delta = round(
                        (float) $item->rata - (float) $rataSebelumnya,
                        2
                    );
                }

                return [
                    'nama' => $item->nama_aspek,
                    'bersama' => $item->bersama,
                    'rata' => $item->rata !== null
                        ? (float) $item->rata
                        : null,
                    'delta' => $delta,
                    'slug' => $item->aspek_id,
                    'bobot' => (float) $item->bobot,
                ];
            });

            // HITUNG IKM BERDASARKAN BOBOT (rumus resmi via helper bersama)
            $ikm = $this->hitungIkmDariHasil($aspek);

            if ($ikm !== null) {
                $nilaiKonversi = $ikm * $periode->faktor_konversi;
            }

            // IKM PERIODE SEBELUMNYA UNTUK DELTA RINGKASAN
            $ikmSebelumnya = $aspekSebelumnya->isNotEmpty()
                ? $this->hitungIkmDariHasil($aspekSebelumnya)
                : null;

            $deltaIkm = $ikm !== null && $ikmSebelumnya !== null
                ? round($ikm - $ikmSebelumnya, 2)
                : null;

            // GRAFIK BATANG
            $chartBatang = $aspek->filter(function ($item) use ($grafikAspek) {
                return in_array(
                    (int) $item['slug'],
                    $grafikAspek
                );
            })->values();

            // GRAFIK TREN
            $chartTren = $this->ambilTrenAspek(
                $trenAspek,
                $periodes,
                $aspekIdsAkses
            );

            // RINCIAN SKOR PER BUTIR PERTANYAAN (role divisi: sarpras,
            // kesiswaan, kurikulum). Sumber data memakai view aspek
            // masing-masing divisi agar pembatasan akses tetap di level
            // database; admin/humas/kepsek tidak memakai rincian ini.
            if (
                in_array($role, ['sarpras', 'kesiswaan', 'kurikulum'], true)
                && !empty($aspekIdsAkses)
            ) {
                $sumberPertanyaan = self::sumberPertanyaanDivisi($role) ?? 'pertanyaan';
                $sumberJawaban = self::sumberJawabanDivisi($role) ?? 'jawaban';

                $pertanyaanDivisi = DB::table("{$sumberPertanyaan} as p")
                    ->leftJoin("{$sumberJawaban} as j", function ($join) use ($surveiId) {
                        $join->on('j.pertanyaan_id', '=', 'p.pertanyaan_id')
                            ->where('j.survei_id', '=', $surveiId)
                            ->whereNotNull('j.skor');
                    })
                    ->where('p.survei_id', $surveiId)
                    ->whereIn('p.aspek_id', $aspekIdsAkses)
                    ->where('p.jenis', 'Skala')
                    ->where('p.aktif', 1)
                    ->whereNull('p.deleted_at')
                    ->select(
                        'p.pertanyaan_id',
                        'p.teks_pertanyaan',
                        'p.urutan',
                        'p.aktif',
                        DB::raw('ROUND(AVG(j.skor), 2) as rata'),
                        DB::raw('COUNT(j.jawaban_id) as total_respon')
                    )
                    ->groupBy(
                        'p.pertanyaan_id',
                        'p.teks_pertanyaan',
                        'p.urutan',
                        'p.aktif'
                    )
                    ->orderBy('p.urutan')
                    ->get();
            }
        }

        // PIE CHART
        $chartPie = $this->ambilDistribusiSkor(
            $pieAspek,
            $filterKategori,
            $filterPeriode,
            $aspekIdsAkses
        );

        // ===== RINGKASAN EKSEKUTIF =====
        // Kartu partisipasi vs target hanya untuk role seluruh sekolah
        // (target bersifat sekolah, bukan per divisi).
        $ringkasanTarget = $periode && $aspekIdsAkses === null
            ? $this->ringkasanTarget($surveiId)
            : null;

        $temuan = [];

        if ($deltaIkm !== null) {
            $temuan[] = $deltaIkm > 0
                ? 'IKM meningkat ' . number_format($deltaIkm, 2)
                    . ' poin dibanding periode sebelumnya.'
                : ($deltaIkm < 0
                    ? 'IKM menurun ' . number_format(abs($deltaIkm), 2)
                        . ' poin dibanding periode sebelumnya.'
                    : 'IKM tidak berubah dibanding periode sebelumnya.');
        }

        $aspekBerisi = $aspek->filter(
            fn ($item) => $item['rata'] !== null
        );

        if ($aspekBerisi->isNotEmpty()) {
            $tertinggi = $aspekBerisi->sortByDesc('rata')->first();
            $terendah = $aspekBerisi->sortBy('rata')->first();

            $temuan[] = 'Aspek dengan nilai tertinggi: '
                . $tertinggi['nama'] . ' ('
                . number_format($tertinggi['rata'], 2) . ').';

            $temuan[] = 'Aspek dengan nilai terendah: '
                . $terendah['nama'] . ' ('
                . number_format($terendah['rata'], 2) . ').';

            // Pemilihan peningkatan/penurunan terbesar memakai delta asli
            // (bukan terpilih-2 desimal); bila delta sama, urutan aspek pada
            // halaman (nama_aspek) menjadi tie-break — aturan yang sama
            // dengan halaman Perbandingan.
            $pasangan = $aspekBerisi->map(
                function ($item) use ($aspekSebelumnya) {
                    $sebelumnya = $aspekSebelumnya->get($item['slug']);

                    return [
                        'nama' => $item['nama'],
                        'deltaAsli' => $sebelumnya
                            && $sebelumnya->rata !== null
                            ? (float) $item['rata'] - (float) $sebelumnya->rata
                            : null,
                    ];
                }
            )->filter(fn ($item) => $item['deltaAsli'] !== null);

            $naik = $pasangan->filter(fn ($item) => $item['deltaAsli'] > 0.05)
                ->sortBy([['deltaAsli', 'desc'], ['nama', 'asc']])
                ->first();

            $turun = $pasangan->filter(fn ($item) => $item['deltaAsli'] < -0.05)
                ->sortBy([['deltaAsli', 'asc'], ['nama', 'asc']])
                ->first();

            if ($naik) {
                $temuan[] = 'Peningkatan terbesar: ' . $naik['nama']
                    . ' (+' . number_format($naik['deltaAsli'], 2) . ').';
            }

            if ($turun) {
                $temuan[] = 'Penurunan terbesar: ' . $turun['nama']
                    . ' (' . number_format($turun['deltaAsli'], 2) . ').';
            }
        }

        if ($ringkasanTarget) {
            $temuan[] = 'Partisipasi baru mencapai '
                . $ringkasanTarget['aktual'] . ' dari target '
                . $ringkasanTarget['target'] . ' responden ('
                . $ringkasanTarget['persen'] . '%, '
                . $ringkasanTarget['status'] . ').';
        }

        return view('survei.pengelola.hasil', [
            'role' => $role,
            'pertanyaanDivisi' => $pertanyaanDivisi,
            'periodes' => $periodes,
            'periode' => $periode,

            'semester' => $periode
                ? $periode->tahun_ajaran
                    . ' · Semester '
                    . $periode->semester
                : 'Belum ada periode survei',

            'aspek' => $aspek,
            'rinci' => false,
            'kategori' => [],
            'ikm' => $ikm,
            'nilaiKonversi' => $nilaiKonversi,
            'totalResponden' => $totalResponden,
            'deltaIkm' => $deltaIkm,
            'ringkasanTarget' => $ringkasanTarget,
            'temuan' => $temuan,

            // PILIHAN FILTER
            'opsiAspek' => $opsiAspek,
            'opsiPeriode' => $opsiPeriode,

            // FILTER AKTIF
            'filterPeriode' => $filterPeriode,

            // PILIHAN GRAFIK
            'grafikAspek' => $grafikAspek,
            'trenAspek' => $trenAspek,
            'pieAspek' => $pieAspek,

            // DATA GRAFIK
            'chartBatang' => $chartBatang,
            'chartTren' => $chartTren,
            'chartPie' => $chartPie,
        ]);
    }

    // DETAIL HASIL SATU ASPEK (rincian per kategori responden)
    public function show(Request $request, $aspek)
    {
        $aspekId = (int) $aspek;

        // DATA PERIODE
        $periodes = Survei::daftarPeriode()
            ->sortBy('tanggal_mulai')
            ->values();

        $periode = Survei::pilihPeriode(
            $request->query('periode')
        );

        $dataAspek = DB::table('aspek')
            ->where('aspek_id', $aspekId)
            ->first();

        if (!$dataAspek || !$periode) {
            abort(404, 'Aspek atau periode survei tidak ditemukan.');
        }

        // HAK AKSES ASPEK
        $aspekIdsAkses = self::ambilAspekAkses();

        if (
            $aspekIdsAkses !== null &&
            !in_array($aspekId, $aspekIdsAkses, true)
        ) {
            abort(403, 'Anda tidak memiliki akses ke aspek ini.');
        }

        $surveiId = $periode->survei_id;

        // RATA-RATA ASPEK PERIODE TERPILIH
        $hasilAspek = $this->ambilRataAspek(
            $surveiId,
            [$aspekId]
        )->first();

        // PERIODE SEBELUMNYA UNTUK DELTA
        $periodeSebelumnya = $periodes
            ->filter(function ($item) use ($periode) {
                return $item->tanggal_mulai
                    < $periode->tanggal_mulai;
            })
            ->sortByDesc('tanggal_mulai')
            ->first();

        $rataSebelumnya = $periodeSebelumnya
            ? $this->ambilRataAspek(
                $periodeSebelumnya->survei_id,
                [$aspekId]
            )->first()?->rata
            : null;

        $delta = null;

        if (
            $hasilAspek?->rata !== null &&
            $rataSebelumnya !== null
        ) {
            $delta = round(
                (float) $hasilAspek->rata - (float) $rataSebelumnya,
                2
            );
        }

        // RINCIAN PER KELOMPOK RESPONDEN
        // Orang Tua/Wali dan Masyarakat dipisah lewat
        // jenis_responden_eksternal pada partisipasi.
        // Kelompok dengan responden < MIN_KELOMPOK disembunyikan
        // untuk menjaga anonimitas.
        // Divisi membaca view jawaban aspeknya (kolom kategori_id dan
        // jenis_responden_eksternal sudah tersedia di view); admin/humas/
        // kepsek tetap membaca tabel dasar jawaban + partisipasi.
        $sumberJawabanDivisi = self::sumberJawabanDivisi();
        $sumberPertanyaanDivisi = self::sumberPertanyaanDivisi() ?? 'pertanyaan';
        $aliasPa = $sumberJawabanDivisi !== null ? 'j' : 'pa';
        $labelKelompok =
            "COALESCE({$aliasPa}.jenis_responden_eksternal, kr.nama)";

        $kategoriHasil = DB::table(
            $sumberJawabanDivisi !== null
                ? "{$sumberJawabanDivisi} as j"
                : 'jawaban as j'
        );

        if ($sumberJawabanDivisi === null) {
            $kategoriHasil->join(
                'partisipasi as pa',
                'pa.partisipasi_id',
                '=',
                'j.partisipasi_id'
            );
        }

        $kategoriHasil = $kategoriHasil
            ->join("{$sumberPertanyaanDivisi} as p", 'p.pertanyaan_id', '=', 'j.pertanyaan_id')
            ->join('kategori_responden as kr', 'kr.kategori_id', '=', "{$aliasPa}.kategori_id")
            ->where('j.survei_id', $surveiId)
            ->where('p.aspek_id', $aspekId)
            ->where('p.jenis', 'Skala')
            ->where('p.aktif', 1)
            ->whereNull('p.deleted_at')
            ->whereNotNull('j.skor')
            ->groupBy("{$aliasPa}.kategori_id")
            ->groupByRaw($labelKelompok)
            ->orderBy("{$aliasPa}.kategori_id")
            ->orderByRaw($labelKelompok)
            ->select(
                "{$aliasPa}.kategori_id",
                DB::raw("{$labelKelompok} as kelompok"),
                DB::raw("COUNT(DISTINCT {$aliasPa}.partisipasi_id) as jumlah_responden"),
                DB::raw('AVG(j.skor) as rata')
            )
            ->get();

        $kategori = [];
        $kategoriMap = [];

        foreach ($kategoriHasil as $item) {
            $kategori[$item->kelompok] = $item->kelompok;

            $kategoriMap[$item->kelompok] = [
                'tampil' => (int) $item->jumlah_responden
                    >= \App\Support\DataHasil::MIN_KELOMPOK,
                'skor' => $item->rata !== null
                    ? (float) $item->rata
                    : null,
            ];
        }

        // TOTAL RESPONDEN TER-SCOPE PADA ASPEK INI
        // Divisi: dari view jawaban aspeknya; role sekolah: tabel dasar.
        $totalResponden = (int) (DB::table(
            (self::sumberJawabanDivisi() ?? 'jawaban') . ' as j'
        )
            ->join("{$sumberPertanyaanDivisi} as p", 'p.pertanyaan_id', '=', 'j.pertanyaan_id')
            ->where('j.survei_id', $surveiId)
            ->where('p.aspek_id', $aspekId)
            ->where('p.jenis', 'Skala')
            ->where('p.aktif', 1)
            ->whereNull('p.deleted_at')
            ->whereNotNull('j.skor')
            ->distinct('j.partisipasi_id')
            ->count('j.partisipasi_id'));

        // IKM SATU ASPEK (bobot tunggal = rata aspek itu sendiri)
        $aspek = collect([[
            'nama' => $dataAspek->nama_aspek,
            'bersama' => (bool) $dataAspek->bersama,
            'rata' => $hasilAspek?->rata !== null
                ? (float) $hasilAspek->rata
                : null,
            'delta' => $delta,
            'slug' => $aspekId,
            'bobot' => (float) $dataAspek->bobot,
            'kategori' => $kategoriMap,
        ]]);

        $ikm = null;
        $nilaiKonversi = null;

        if ($aspek[0]['rata'] !== null) {
            $ikm = $aspek[0]['rata'];
            $nilaiKonversi = $ikm * $periode->faktor_konversi;
        }

        return view('survei.pengelola.hasil', [
            'periodes' => $periodes,
            'periode' => $periode,

            'semester' => $periode->tahun_ajaran
                . ' · Semester '
                . $periode->semester,

            'aspek' => $aspek,
            'rinci' => true,
            'kategori' => $kategori,
            'ikm' => $ikm,
            'nilaiKonversi' => $nilaiKonversi,
            'totalResponden' => $totalResponden,

            // PILIHAN FILTER (tidak dipakai pada tampilan rinci)
            'opsiAspek' => collect(),
            'opsiPeriode' => $periodes,

            // FILTER AKTIF
            'filterPeriode' => [$surveiId],

            // PILIHAN GRAFIK
            'grafikAspek' => [],
            'trenAspek' => [],
            'pieAspek' => null,

            // DATA GRAFIK (tidak dirender pada tampilan rinci)
            'chartBatang' => collect(),
            'chartTren' => [
                'labels' => [],
                'datasets' => [],
            ],
            'chartPie' => collect(),
        ]);
    }

    // ===== TAHAP 2: ANALISIS =====

    // MEMILIH PERIODE DARI REQUEST (param -> Aktif -> terakhir)
    private function pilihPeriodeDari(Request $request, $periodes)
    {
        $periode = null;

        if ($request->filled('periode')) {
            $periode = $periodes->firstWhere(
                'survei_id',
                (int) $request->query('periode')
            );
        }

        if (!$periode) {
            $periode = $periodes->firstWhere('status', 'Aktif');
        }

        if (!$periode) {
            $periode = $periodes->last();
        }

        return $periode;
    }

    // LABEL SINGKAT SATU PERIODE
    private function labelPeriode($periode): string
    {
        return $periode->tahun_ajaran . ' S' . $periode->semester;
    }

    // TREN KONSISTEN SATU ASPEK ANTARPERIODE
    // Nilai berurutan sesuai urutan periode. Dipakai hanya run berurutan
    // berujung di nilai terakhir; NULL di tengah run memutus penyimpulan.
    // Mengembalikan 'meningkat'/'menurun' atau null bila tidak dapat disimpulkan.
    private function trenKonsisten(array $nilaiUrut): ?string
    {
        $nilai = array_values($nilaiUrut);

        // Run non-null terakhir (dari indeks terakhir yang bernilai mundur)
        $akhir = count($nilai) - 1;

        while ($akhir >= 0 && $nilai[$akhir] === null) {
            $akhir--;
        }

        $mulai = $akhir;

        while ($mulai > 0 && $nilai[$mulai - 1] !== null) {
            $mulai--;
        }

        if ($akhir - $mulai + 1 < 3) {
            return null;
        }

        $semuaNaik = true;
        $semuaTurun = true;

        for ($i = $mulai + 1; $i <= $akhir; $i++) {
            $delta = $nilai[$i] - $nilai[$i - 1];

            if ($delta <= 0.05) {
                $semuaNaik = false;
            }

            if ($delta >= -0.05) {
                $semuaTurun = false;
            }
        }

        if ($semuaNaik) {
            return 'meningkat';
        }

        if ($semuaTurun) {
            return 'menurun';
        }

        return null;
    }

    // IKM DARI HASIL RATA ASPEK (rumus resmi):
    // SUM(rata_aspek * bobot) / SUM(bobot), hanya aspek dengan nilai.
    // Menerima array (dari index) maupun objek (dari ambilRataAspek).
    public function hitungIkmDariHasil($aspek): ?float
    {
        $totalBobot = 0;
        $jumlah = 0;

        foreach ($aspek as $item) {
            $rata = is_array($item) ? $item['rata'] : $item->rata;
            $bobot = is_array($item) ? $item['bobot'] : $item->bobot;

            if ($rata === null) {
                continue;
            }

            $totalBobot += $bobot;
            $jumlah += $rata * $bobot;
        }

        return $totalBobot > 0 ? $jumlah / $totalBobot : null;
    }

    // RINGKASAN PARTISIPASI TERHADAP TARGET
    // Total hanya dari kelompok ber-target (> 0), konvensi sama dengan
    // halaman Partisipasi. Null bila tidak ada target sama sekali.
    private function ringkasanTarget($surveiId): ?array
    {
        $target = DB::table('target_partisipasi')
            ->where('survei_id', $surveiId)
            ->get();

        $berTarget = $target->filter(
            fn ($t) => (int) $t->target_responden > 0
        );

        if ($berTarget->isEmpty()) {
            return null;
        }

        $aktual = DB::table('partisipasi as p')
            ->where('p.survei_id', $surveiId)
            ->groupByRaw("p.kategori_id, COALESCE(p.jenis_responden_eksternal, '')")
            ->selectRaw("p.kategori_id, COALESCE(p.jenis_responden_eksternal, '') as kunci, COUNT(DISTINCT p.partisipasi_id) as jumlah")
            ->get()
            ->keyBy(fn ($r) => $r->kategori_id . '|' . $r->kunci);

        $totalTarget = (int) $berTarget->sum('target_responden');
        $totalAktual = (int) $berTarget->sum(
            fn ($t) => (int) ($aktual->get(
                $t->kategori_id . '|' . ($t->jenis_responden_eksternal ?? '')
            )->jumlah ?? 0)
        );

        return [
            'target' => $totalTarget,
            'aktual' => $totalAktual,
            'persen' => (int) round($totalAktual / $totalTarget * 100),
            'status' => $totalAktual >= $totalTarget
                ? 'Tercapai'
                : 'Berjalan',
        ];
    }

    // RATA-RATA, JUMLAH JAWABAN, DAN RESPONDEN UNIK SETIAP PERTANYAAN
    private function ambilRataPertanyaan($surveiId, $aspekIdsAkses = null)
    {
        // Divisi membaca view jawaban dan view pertanyaan aspeknya; role
        // sekolah tetap tabel dasar.
        $sumberJawaban = self::sumberJawabanDivisi() ?? 'jawaban';
        $sumberPertanyaan = self::sumberPertanyaanDivisi() ?? 'pertanyaan';

        $query = DB::table("{$sumberPertanyaan} as p")
            ->join('aspek as a', 'a.aspek_id', '=', 'p.aspek_id')
            ->leftJoin("{$sumberJawaban} as j", function ($join) use ($surveiId) {
                $join->on('j.pertanyaan_id', '=', 'p.pertanyaan_id')
                    ->where('j.survei_id', '=', $surveiId)
                    ->whereNotNull('j.skor');
            })
            ->where('p.survei_id', $surveiId)
            ->where('p.jenis', 'Skala')
            ->where('p.aktif', 1)
            ->whereNull('p.deleted_at');

        if ($aspekIdsAkses !== null) {
            if (empty($aspekIdsAkses)) {
                return collect();
            }

            $query->whereIn('p.aspek_id', $aspekIdsAkses);
        }

        return $query
            ->groupBy(
                'p.pertanyaan_id',
                'p.teks_pertanyaan',
                'p.aspek_id',
                'a.nama_aspek',
                'p.urutan'
            )
            ->orderBy('p.aspek_id')
            ->orderBy('p.urutan')
            ->select(
                'p.pertanyaan_id',
                'p.teks_pertanyaan',
                'p.aspek_id',
                'a.nama_aspek',
                'p.urutan',
                DB::raw('COUNT(j.jawaban_id) as jumlah_jawaban'),
                DB::raw('COUNT(DISTINCT j.partisipasi_id) as jumlah_responden'),
                DB::raw('AVG(j.skor) as rata')
            )
            ->get();
    }

    // PERBANDINGAN HASIL ANTARPERIODE (seluruh sekolah)
    public function perbandingan(Request $request)
    {
        $periodes = Survei::daftarPeriode()
            ->sortBy('tanggal_mulai')
            ->values();

        $periode = $this->pilihPeriodeDari($request, $periodes);

        $aspekIdsAkses = self::ambilAspekAkses();

        // Rata-rata aspek per periode (rumus sama dengan halaman Hasil)
        $rataPerPeriode = [];
        $ikmPerPeriode = [];

        foreach ($periodes as $item) {
            $hasil = $this->ambilRataAspek($item->survei_id, $aspekIdsAkses);
            $rataPerPeriode[$item->survei_id] = $hasil->keyBy('aspek_id');

            $terisi = $hasil->filter(fn ($row) => $row->rata !== null);
            $totalBobot = $terisi->sum('bobot');

            if ($totalBobot > 0) {
                $ikm = $terisi->sum(
                    fn ($row) => $row->rata * $row->bobot
                ) / $totalBobot;

                $ikmPerPeriode[$item->survei_id] = [
                    'ikm' => $ikm,
                    'konversi' => $ikm * $item->faktor_konversi,
                ];
            } else {
                $ikmPerPeriode[$item->survei_id] = null;
            }
        }

        // Daftar aspek ter-scope
        $aspekQuery = DB::table('aspek')->orderBy('nama_aspek');

        if ($aspekIdsAkses !== null) {
            $aspekQuery->whereIn('aspek_id', $aspekIdsAkses);
        }

        $aspek = $aspekQuery->get();

        // Nilai per periode + delta dibanding periode sebelumnya
        $baris = $aspek->map(function ($a) use ($periodes, $rataPerPeriode) {
            $nilaiPerPeriode = [];
            $periodeSebelumnyaId = null;

            foreach ($periodes as $p) {
                $sel = $rataPerPeriode[$p->survei_id]->get($a->aspek_id);
                $nilai = $sel && $sel->rata !== null
                    ? (float) $sel->rata
                    : null;

                $delta = null;

                if ($nilai !== null && $periodeSebelumnyaId !== null) {
                    $sebelumnya = $rataPerPeriode[$periodeSebelumnyaId]
                        ->get($a->aspek_id);
                    $nilaiSebelumnya = $sebelumnya
                        && $sebelumnya->rata !== null
                        ? (float) $sebelumnya->rata
                        : null;

                    if ($nilaiSebelumnya !== null) {
                        $delta = round($nilai - $nilaiSebelumnya, 2);
                    }
                }

                $nilaiPerPeriode[$p->survei_id] = [
                    'nilai' => $nilai,
                    'delta' => $delta,
                ];

                $periodeSebelumnyaId = $p->survei_id;
            }

            return [
                'nama' => $a->nama_aspek,
                'bersama' => (bool) $a->bersama,
                'nilai' => $nilaiPerPeriode,
            ];
        });

        $kolom = $periodes->map(function ($p) {
            return [
                'id' => $p->survei_id,
                'label' => $this->labelPeriode($p),
            ];
        })->all();

        // ===== ANALISIS PERUBAHAN =====
        // Ambang klasifikasi delta (KEPUTUSAN): > +0,05 meningkat,
        // < -0,05 menurun, di antaranya stabil. Nilai asli untuk
        // perhitungan; pembulatan hanya untuk tampilan.
        $naikTerbesar = null;
        $turunTerbesar = null;
        $interpretasiIkm = null;

        $barisTeranalisis = collect();

        foreach ($baris as $b) {
            // Delta pasangan periode terakhir yang keduanya bernilai
            $nilaiUrut = [];

            foreach ($periodes as $p) {
                $nilaiUrut[$p->survei_id]
                    = $b['nilai'][$p->survei_id]['nilai'] ?? null;
            }

            $ids = array_keys($nilaiUrut);
            $deltaTerakhir = null;

            for ($i = count($ids) - 1; $i > 0; $i--) {
                $kini = $nilaiUrut[$ids[$i]];
                $lalu = $nilaiUrut[$ids[$i - 1]];

                if ($kini !== null && $lalu !== null) {
                    $deltaTerakhir = $kini - $lalu;
                    break;
                }
            }

            $b['interpretasi'] = $deltaTerakhir === null
                ? null
                : ($deltaTerakhir > 0.05
                    ? 'meningkat'
                    : ($deltaTerakhir < -0.05 ? 'menurun' : 'stabil'));

            // Tren konsisten: minimal 3 periode berurutan (run berujung di
            // periode terakhir yang bernilai) seluruhnya bernilai, tanpa NULL
            // di tengah run, dan semua delta berurutan searah.
            $b['konsisten'] = $this->trenKonsisten($nilaiUrut);

            $barisTeranalisis->push($b);

            if ($deltaTerakhir !== null && $deltaTerakhir > 0.05) {
                if ($naikTerbesar === null
                    || $deltaTerakhir > $naikTerbesar['delta']) {
                    $naikTerbesar = [
                        'nama' => $b['nama'],
                        'delta' => $deltaTerakhir,
                    ];
                }
            }

            if ($deltaTerakhir !== null && $deltaTerakhir < -0.05) {
                if ($turunTerbesar === null
                    || $deltaTerakhir < $turunTerbesar['delta']) {
                    $turunTerbesar = [
                        'nama' => $b['nama'],
                        'delta' => $deltaTerakhir,
                    ];
                }
            }
        }

        $baris = $barisTeranalisis;

        // Interpretasi IKM: pasangan periode terakhir yang keduanya bernilai
        $idUrut = $periodes->pluck('survei_id')->all();

        for ($i = count($idUrut) - 1; $i > 0; $i--) {
            $kini = $ikmPerPeriode[$idUrut[$i]] ?? null;
            $lalu = $ikmPerPeriode[$idUrut[$i - 1]] ?? null;

            if ($kini !== null && $lalu !== null) {
                $deltaIkm = $kini['ikm'] - $lalu['ikm'];

                $interpretasiIkm = [
                    'arah' => $deltaIkm > 0.05
                        ? 'meningkat'
                        : ($deltaIkm < -0.05 ? 'menurun' : 'stabil'),
                    'delta' => $deltaIkm,
                    'dari' => $lalu['ikm'],
                    'ke' => $kini['ikm'],
                    'konversiDari' => $lalu['konversi'],
                    'konversiKe' => $kini['konversi'],
                    'labelDari' => collect($kolom)
                        ->firstWhere('id', $idUrut[$i - 1])['label'],
                    'labelKe' => collect($kolom)
                        ->firstWhere('id', $idUrut[$i])['label'],
                ];

                break;
            }
        }

        return view('survei.pengelola.hasil.perbandingan', [
            'periodes' => $periodes,
            'periode' => $periode,
            'semester' => $periode
                ? $this->labelPeriode($periode)
                : 'Belum ada periode survei',
            'kolom' => $kolom,
            'baris' => $baris,
            'ikmPerPeriode' => $ikmPerPeriode,
            'naikTerbesar' => $naikTerbesar,
            'turunTerbesar' => $turunTerbesar,
            'interpretasiIkm' => $interpretasiIkm,
            'skalaMin' => $periode?->skala_min,
            'skalaMax' => $periode?->skala_max,
        ]);
    }

    // PERBANDINGAN ANTAR KELOMPOK RESPONDEN (seluruh sekolah)
    public function kategori(Request $request)
    {
        $periodes = Survei::daftarPeriode()
            ->sortBy('tanggal_mulai')
            ->values();

        $periode = $this->pilihPeriodeDari($request, $periodes);

        $aspekIdsAkses = self::ambilAspekAkses();

        $surveiId = $periode?->survei_id;

        $minKelompok = \App\Support\DataHasil::MIN_KELOMPOK;

        $baris = collect();
        $kelompok = collect();
        $perKelompok = collect();
        $gapTerbesar = null;
        $adaKesenjangan = false;

        if ($surveiId) {
            // Kelompok responden: Orang Tua/Wali dan Masyarakat dipisah
            // lewat jenis_responden_eksternal pada partisipasi.
            $labelKelompok =
                "COALESCE(pa.jenis_responden_eksternal, kr.nama)";

            $basis = function () use ($surveiId, $aspekIdsAkses) {
                $query = DB::table('jawaban as j')
                    ->join('partisipasi as pa', 'pa.partisipasi_id', '=', 'j.partisipasi_id')
                    ->join('pertanyaan as p', 'p.pertanyaan_id', '=', 'j.pertanyaan_id')
                    ->join('aspek as a', 'a.aspek_id', '=', 'p.aspek_id')
                    ->join('kategori_responden as kr', 'kr.kategori_id', '=', 'pa.kategori_id')
                    ->where('j.survei_id', $surveiId)
                    ->where('p.jenis', 'Skala')
                    ->where('p.aktif', 1)
                    ->whereNull('p.deleted_at')
                    ->whereNotNull('j.skor');

                if ($aspekIdsAkses !== null) {
                    $query->whereIn('p.aspek_id', $aspekIdsAkses);
                }

                return $query;
            };

            $perAspek = $basis()
                ->selectRaw("a.aspek_id as aspek_id, a.nama_aspek as nama_aspek, kr.kategori_id as kategori_id, {$labelKelompok} as kelompok, COUNT(DISTINCT pa.partisipasi_id) as jumlah_responden, AVG(j.skor) as rata")
                ->groupByRaw("a.aspek_id, a.nama_aspek, kr.kategori_id, {$labelKelompok}")
                ->orderBy('a.nama_aspek')
                ->orderBy('kr.kategori_id')
                ->orderByRaw($labelKelompok)
                ->get();

            $perKelompok = $basis()
                ->selectRaw("kr.kategori_id as kategori_id, {$labelKelompok} as kelompok, COUNT(DISTINCT pa.partisipasi_id) as jumlah_responden, AVG(j.skor) as rata")
                ->groupByRaw("kr.kategori_id, {$labelKelompok}")
                ->orderBy('kr.kategori_id')
                ->orderByRaw($labelKelompok)
                ->get();

            // Daftar kelompok dengan urutan kategori responden
            $kelompok = $perKelompok
                ->map(fn ($item) => [
                    'label' => $item->kelompok,
                    'urut' => (int) $item->kategori_id,
                ])
                ->unique('label')
                ->sortBy('urut')
                ->values();

            // Matriks aspek x kelompok (sel disembunyikan bila n < MIN_KELOMPOK)
            $aspekQuery = DB::table('aspek')->orderBy('nama_aspek');

            if ($aspekIdsAkses !== null) {
                $aspekQuery->whereIn('aspek_id', $aspekIdsAkses);
            }

            $baris = $aspekQuery->get()->map(function ($a) use ($perAspek, $kelompok, $minKelompok, &$adaKesenjangan, &$gapTerbesar) {
                $sel = [];

                $tampil = [];

                foreach ($kelompok as $k) {
                    $data = $perAspek->first(function ($item) use ($a, $k) {
                        return (int) $item->aspek_id === (int) $a->aspek_id
                            && $item->kelompok === $k['label'];
                    });

                    $responden = $data ? (int) $data->jumlah_responden : 0;
                    $boleh = $responden >= $minKelompok;

                    $sel[$k['label']] = [
                        'tampil' => $boleh,
                        'responden' => $responden,
                        'skor' => $data && $data->rata !== null
                            ? (float) $data->rata
                            : null,
                    ];

                    if ($boleh) {
                        $tampil[] = $sel[$k['label']]['skor'];
                    }
                }

                // Kesenjangan antarkelompok dihitung hanya dari sel yang tampil
                $gap = null;

                if (count($tampil) >= 2) {
                    $gap = round(max($tampil) - min($tampil), 2);
                    $adaKesenjangan = true;

                    if ($gapTerbesar === null || $gap > $gapTerbesar['gap']) {
                        $gapTerbesar = [
                            'nama' => $a->nama_aspek,
                            'gap' => $gap,
                        ];
                    }
                }

                return [
                    'nama' => $a->nama_aspek,
                    'bersama' => (bool) $a->bersama,
                    'sel' => $sel,
                    'gap' => $gap,
                ];
            });

            $perKelompok = $perKelompok->map(function ($item) use ($minKelompok) {
                return [
                    'label' => $item->kelompok,
                    'responden' => (int) $item->jumlah_responden,
                    'tampil' => (int) $item->jumlah_responden >= $minKelompok,
                    'rata' => $item->rata !== null
                        ? (float) $item->rata
                        : null,
                ];
            })->values();
        }

        return view('survei.pengelola.hasil.kategori', [
            'periodes' => $periodes,
            'periode' => $periode,
            'semester' => $periode
                ? $this->labelPeriode($periode)
                : 'Belum ada periode survei',
            'kelompok' => $kelompok,
            'baris' => $baris,
            'perKelompok' => $perKelompok,
            'gapTerbesar' => $gapTerbesar,
            'adaKesenjangan' => $adaKesenjangan,
            'minKelompok' => $minKelompok,
            'skalaMin' => $periode?->skala_min,
            'skalaMax' => $periode?->skala_max,
        ]);
    }

    // RANKING ASPEK PADA SATU PERIODE (seluruh sekolah)
    public function ranking(Request $request)
    {
        $periodes = Survei::daftarPeriode()
            ->sortBy('tanggal_mulai')
            ->values();

        $periode = $this->pilihPeriodeDari($request, $periodes);

        $aspekIdsAkses = self::ambilAspekAkses();

        $surveiId = $periode?->survei_id;

        $baris = collect();

        if ($surveiId) {
            $hasil = $this->ambilRataAspek($surveiId, $aspekIdsAkses);

            // Jumlah pertanyaan Skala aktif per aspek
            $jmlPertanyaan = DB::table('pertanyaan')
                ->where('survei_id', $surveiId)
                ->where('jenis', 'Skala')
                ->where('aktif', 1)
                ->whereNull('deleted_at')
                ->groupBy('aspek_id')
                ->selectRaw('aspek_id, COUNT(*) as jumlah')
                ->pluck('jumlah', 'aspek_id');

            // Responden unik per aspek
            $respondenAspek = DB::table('jawaban as j')
                ->join('pertanyaan as p', 'p.pertanyaan_id', '=', 'j.pertanyaan_id')
                ->where('j.survei_id', $surveiId)
                ->where('p.jenis', 'Skala')
                ->where('p.aktif', 1)
                ->whereNull('p.deleted_at')
                ->whereNotNull('j.skor')
                ->groupBy('p.aspek_id')
                ->selectRaw('p.aspek_id, COUNT(DISTINCT j.partisipasi_id) as jumlah')
                ->pluck('jumlah', 'p.aspek_id');

            // Urut dari nilai tertinggi; tanpa nilai diletakkan terakhir
            $baris = $hasil
                ->filter(fn ($item) => $item->rata !== null)
                ->sortByDesc('rata')
                ->values()
                ->map(function ($item, $i) use ($jmlPertanyaan, $respondenAspek, $periode) {
                    $rentang = max(1, $periode->skala_max - $periode->skala_min);

                    return [
                        'aspekId' => (int) $item->aspek_id,
                        'peringkat' => $i + 1,
                        'nama' => $item->nama_aspek,
                        'bersama' => (bool) $item->bersama,
                        'rata' => (float) $item->rata,
                        'konversi' => (float) $item->rata * $periode->faktor_konversi,
                        'jmlPertanyaan' => (int) ($jmlPertanyaan[$item->aspek_id] ?? 0),
                        'responden' => (int) ($respondenAspek[$item->aspek_id] ?? 0),
                        'persenBar' => max(0, min(100, (($item->rata - $periode->skala_min) / $rentang) * 100)),
                    ];
                });

            // ===== PRIORITAS ASPEK =====

            // Rata aspek periode sebelumnya (pembanding delta)
            $periodeSebelumnya = $periodes
                ->filter(function ($item) use ($periode) {
                    return $item->tanggal_mulai
                        < $periode->tanggal_mulai;
                })
                ->sortByDesc('tanggal_mulai')
                ->first();

            $rataSebelumnya = $periodeSebelumnya
                ? $this->ambilRataAspek(
                    $periodeSebelumnya->survei_id,
                    $aspekIdsAkses
                )->keyBy('aspek_id')
                : collect();

            // Pertanyaan terendah tiap aspek (untuk alasan faktual)
            $pertanyaanRendah = $this->ambilRataPertanyaan($surveiId, $aspekIdsAkses)
                ->filter(fn ($item) => $item->rata !== null)
                ->groupBy('aspek_id')
                ->map(fn ($g) => $g->sortBy('rata')->first());

            // Divisi penanggung jawab dari role_aspek
            // (Super Admin dan Humas dikecualikan; tanpa pemetaan khusus
            // ditampilkan "Belum ditetapkan").
            $divisiAspek = DB::table('role_aspek as ra')
                ->join('roles as r', 'r.role_id', '=', 'ra.role_id')
                ->whereNotIn('r.nama_role', ['Super Admin', 'Humas'])
                ->select('ra.aspek_id', 'r.nama_role')
                ->get()
                ->groupBy('aspek_id')
                ->map(fn ($g) => $g->pluck('nama_role')
                    ->unique()
                    ->values()
                    ->implode(', '));

            $baris = $baris->map(function ($b) use (
                $rataSebelumnya,
                $pertanyaanRendah,
                $divisiAspek
            ) {
                // Delta asli (bukan terpilih-2 desimal); NULL bila aspek
                // tidak tersedia atau belum bernilai pada periode sebelumnya.
                $sebelumnya = $rataSebelumnya->get($b['aspekId']);

                $deltaAsli = $sebelumnya && $sebelumnya->rata !== null
                    ? $b['rata'] - (float) $sebelumnya->rata
                    : null;

                $b['delta'] = $deltaAsli;
                $b['kategori'] = $this->kategoriPrioritas(
                    $b['rata'],
                    $deltaAsli
                );
                $b['alasan'] = $this->alasanPrioritas(
                    $b,
                    $deltaAsli,
                    $pertanyaanRendah->get($b['aspekId'])
                );
                $b['divisi'] = $divisiAspek->get($b['aspekId'])
                    ?: 'Belum ditetapkan';

                return $b;
            })->values();
        }

        // Ringkasan 2-3 aspek Prioritas Utama (nilai terendah dulu)
        $prioritas = $baris
            ->filter(fn ($b) => $b['kategori'] === 'Prioritas Utama')
            ->sortBy('rata')
            ->take(3)
            ->values();

        return view('survei.pengelola.hasil.ranking', [
            'periodes' => $periodes,
            'periode' => $periode,
            'semester' => $periode
                ? $this->labelPeriode($periode)
                : 'Belum ada periode survei',
            'baris' => $baris,
            'prioritas' => $prioritas,
            'skalaMin' => $periode?->skala_min,
            'skalaMax' => $periode?->skala_max,
        ]);
    }

    // KATEGORI PRIORITAS ASPEK (nilai aktual + tren; ambang stabil 0,05)
    private function kategoriPrioritas($rata, ?float $deltaAsli): string
    {
        if ($rata < 3.4) {
            return 'Prioritas Utama';
        }

        if ($rata < 4.0) {
            return $deltaAsli !== null && $deltaAsli < -0.05
                ? 'Prioritas Utama'
                : 'Perlu Perhatian';
        }

        return $deltaAsli !== null && $deltaAsli < -0.05
            ? 'Perlu Perhatian'
            : 'Baik';
    }

    // ALASAN FAKTUAL PRIORITAS (nilai, tren, pertanyaan terendah)
    private function alasanPrioritas($b, ?float $deltaAsli, $pertanyaanTerendah): string
    {
        $bagian = [];

        if ($b['rata'] < 3.4) {
            $bagian[] = 'nilai rendah (< 3.40)';
        } elseif ($b['rata'] < 4.0) {
            $bagian[] = 'nilai menengah (3.40 s.d. 3.99)';
        } else {
            $bagian[] = 'nilai baik (>= 4.00)';
        }

        if ($deltaAsli === null) {
            $bagian[] = 'belum ada pembanding periode sebelumnya';
        } elseif ($deltaAsli > 0.05) {
            $bagian[] = 'meningkat '
                . number_format($deltaAsli, 2)
                . ' dibanding periode sebelumnya';
        } elseif ($deltaAsli < -0.05) {
            $bagian[] = 'menurun '
                . number_format(abs($deltaAsli), 2)
                . ' dibanding periode sebelumnya';
        } else {
            $bagian[] = 'stabil dibanding periode sebelumnya';
        }

        if ($pertanyaanTerendah) {
            $bagian[] = 'pertanyaan terendah: "'
                . \Illuminate\Support\Str::limit(
                    $pertanyaanTerendah->teks_pertanyaan,
                    60
                ) . '" ('
                . number_format((float) $pertanyaanTerendah->rata, 2) . ')';
        }

        return implode(' · ', $bagian);
    }

    // EVALUASI SKOR SETIAP PERTANYAAN (ter-scope role)
    public function pertanyaan(Request $request)
    {
        $periodes = Survei::daftarPeriode()
            ->sortBy('tanggal_mulai')
            ->values();

        $periode = $this->pilihPeriodeDari($request, $periodes);

        $aspekIdsAkses = self::ambilAspekAkses();

        $surveiId = $periode?->survei_id;

        // Filter aspek opsional; divisi tetap dibatasi pada aspek miliknya
        $filterAspek = $request->filled('filter_aspek')
            ? (int) $request->query('filter_aspek')
            : null;

        if (
            $filterAspek &&
            $aspekIdsAkses !== null &&
            !in_array($filterAspek, $aspekIdsAkses, true)
        ) {
            $filterAspek = null;
        }

        $baris = collect();

        if ($surveiId) {
            // Divisi membaca view jawaban dan view pertanyaan aspeknya; role
            // sekolah tetap tabel dasar.
            $sumberJawaban = self::sumberJawabanDivisi() ?? 'jawaban';
            $sumberPertanyaan = self::sumberPertanyaanDivisi() ?? 'pertanyaan';

            $query = DB::table("{$sumberPertanyaan} as p")
                ->join('aspek as a', 'a.aspek_id', '=', 'p.aspek_id')
                ->leftJoin("{$sumberJawaban} as j", function ($join) use ($surveiId) {
                    $join->on('j.pertanyaan_id', '=', 'p.pertanyaan_id')
                        ->where('j.survei_id', '=', $surveiId)
                        ->whereNotNull('j.skor');
                })
                ->where('p.survei_id', $surveiId)
                ->where('p.jenis', 'Skala')
                ->where('p.aktif', 1)
                ->whereNull('p.deleted_at');

            if ($aspekIdsAkses !== null) {
                $query->whereIn('p.aspek_id', $aspekIdsAkses);
            }

            if ($filterAspek) {
                $query->where('p.aspek_id', $filterAspek);
            }

            $baris = $query
                ->groupBy(
                    'p.pertanyaan_id',
                    'p.teks_pertanyaan',
                    'p.aspek_id',
                    'a.nama_aspek',
                    'p.urutan'
                )
                ->orderByRaw('(AVG(j.skor) IS NULL) ASC, AVG(j.skor) ASC, p.urutan ASC')
                ->select(
                    'p.pertanyaan_id',
                    'p.teks_pertanyaan',
                    'p.aspek_id',
                    'a.nama_aspek',
                    'p.urutan',
                    DB::raw('COUNT(j.jawaban_id) as jumlah_jawaban'),
                    DB::raw('COUNT(DISTINCT j.partisipasi_id) as jumlah_responden'),
                    DB::raw('ROUND(AVG(j.skor), 2) as rata')
                )
                ->get();
        }

        // Opsi filter aspek (ter-scope)
        $opsiAspekQuery = DB::table('aspek')->orderBy('nama_aspek');

        if ($aspekIdsAkses !== null) {
            $opsiAspekQuery->whereIn('aspek_id', $aspekIdsAkses);
        }

        return view('survei.pengelola.hasil.pertanyaan', [
            'periodes' => $periodes,
            'periode' => $periode,
            'semester' => $periode
                ? $this->labelPeriode($periode)
                : 'Belum ada periode survei',
            'baris' => $baris,
            'opsiAspek' => $opsiAspekQuery->get(),
            'filterAspek' => $filterAspek,
            'skalaMin' => $periode?->skala_min,
            'skalaMax' => $periode?->skala_max,
        ]);
    }

    // REKOMENDASI TINDAK LANJUT (aturan sederhana atas data aktual)
    public function rekomendasi(Request $request)
    {
        $periodes = Survei::daftarPeriode()
            ->sortBy('tanggal_mulai')
            ->values();

        $periode = $this->pilihPeriodeDari($request, $periodes);

        $aspekIdsAkses = self::ambilAspekAkses();

        $surveiId = $periode?->survei_id;

        $minKelompok = \App\Support\DataHasil::MIN_KELOMPOK;

        $items = collect();

        if ($surveiId) {
            // Rata-rata aspek + delta vs periode sebelumnya
            $rataAspek = $this->ambilRataAspek($surveiId, $aspekIdsAkses);

            $periodeSebelumnya = $periodes
                ->filter(function ($item) use ($periode) {
                    return $item->tanggal_mulai
                        < $periode->tanggal_mulai;
                })
                ->sortByDesc('tanggal_mulai')
                ->first();

            $sebelumnya = $periodeSebelumnya
                ? $this->ambilRataAspek(
                    $periodeSebelumnya->survei_id,
                    $aspekIdsAkses
                )->keyBy('aspek_id')
                : collect();

            $aspekDelta = $rataAspek->map(function ($item) use ($sebelumnya) {
                $rataSebelumnya = $sebelumnya->get($item->aspek_id)?->rata;

                return [
                    'aspek_id' => (int) $item->aspek_id,
                    'nama' => $item->nama_aspek,
                    'rata' => $item->rata !== null
                        ? (float) $item->rata
                        : null,
                    // Delta mentah (tanpa pembulatan) agar pemilihan
                    // penurunan/kenaikan konsisten dengan halaman
                    // Perbandingan; pembulatan hanya saat ditampilkan.
                    'delta' => ($item->rata !== null && $rataSebelumnya !== null)
                        ? (float) $item->rata - (float) $rataSebelumnya
                        : null,
                ];
            })->values();

            $terisi = $aspekDelta
                ->filter(fn ($item) => $item['rata'] !== null)
                ->sortBy('rata')
                ->values();

            // Divisi penanggung jawab tiap aspek (dari role_aspek)
            $pemetaanDivisi = collect();

            if ($terisi->isNotEmpty()) {
                $pemetaanDivisi = DB::table('role_aspek as ra')
                    ->join('roles as r', 'r.role_id', '=', 'ra.role_id')
                    ->whereIn('ra.aspek_id', $terisi->pluck('aspek_id')->all())
                    ->select('ra.aspek_id', 'r.nama_role')
                    ->get()
                    ->groupBy('aspek_id')
                    ->map(fn ($g) => $g->pluck('nama_role')->unique()->values()->all());
            }

            // 1. Prioritas: aspek dengan rata-rata terendah
            if ($terisi->isNotEmpty()) {
                $terendah = $terisi->first();

                $items->push([
                    'judul' => 'Prioritas perbaikan aspek',
                    'temuan' => 'Aspek ' . $terendah['nama']
                        . ' memiliki rata-rata terendah ('
                        . number_format($terendah['rata'], 2)
                        . ' dari skala '
                        . $periode->skala_min . '–' . $periode->skala_max . ').',
                    'divisi' => $pemetaanDivisi->get($terendah['aspek_id'], []),
                    'tindakan' => 'Fokuskan program perbaikan layanan pada aspek '
                        . $terendah['nama'] . ' pada periode berjalan.',
                    'indikator' => 'Rata-rata aspek ' . $terendah['nama']
                        . ' pada periode berikutnya lebih tinggi dari '
                        . number_format($terendah['rata'], 2) . '.',
                ]);
            }

            // 2. Penurunan terbesar dibanding periode sebelumnya
            $turun = $aspekDelta
                ->filter(fn ($item) => $item['delta'] !== null && $item['delta'] < 0)
                ->sortBy('delta')
                ->first();

            if ($turun) {
                $items->push([
                    'judul' => 'Penurunan nilai antarperiode',
                    'temuan' => 'Nilai aspek ' . $turun['nama']
                        . ' turun sebesar '
                        . number_format(abs($turun['delta']), 2)
                        . ' dibanding periode sebelumnya.',
                    'divisi' => $pemetaanDivisi->get($turun['aspek_id'], []),
                    'tindakan' => 'Tinjau program pada aspek ' . $turun['nama']
                        . ' bersama divisi terkait dan periksa faktor yang berubah.',
                    'indikator' => 'Nilai aspek ' . $turun['nama']
                        . ' pada periode berikutnya tidak lebih rendah dari nilai sebelumnya.',
                ]);
            }

            // 3. Pertanyaan dengan skor terendah (maksimum 3)
            $pertanyaanRendah = $this->ambilRataPertanyaan($surveiId, $aspekIdsAkses)
                ->filter(fn ($item) => $item->rata !== null)
                ->sortBy('rata')
                ->take(3)
                ->values();

            if ($pertanyaanRendah->isNotEmpty()) {
                $daftar = $pertanyaanRendah
                    ->map(fn ($item) => '"' . $item->teks_pertanyaan . '" ('
                        . $item->nama_aspek . ': '
                        . number_format((float) $item->rata, 2) . ')')
                    ->implode(', ');

                $items->push([
                    'judul' => 'Evaluasi pertanyaan dengan skor terendah',
                    'temuan' => 'Pertanyaan dengan nilai terendah: ' . $daftar . '.',
                    'divisi' => $pertanyaanRendah
                        ->flatMap(fn ($item) => $pemetaanDivisi->get($item->aspek_id, []))
                        ->unique()
                        ->values()
                        ->all(),
                    'tindakan' => 'Lakukan evaluasi layanan yang dinilai oleh pertanyaan tersebut bersama divisi terkait.',
                    'indikator' => 'Rata-rata pertanyaan tersebut naik pada periode survei berikutnya.',
                ]);
            }

            // 4. Kelompok responden dengan penilaian terendah
            // (hanya kelompok dengan responden >= MIN_KELOMPOK)
            // Divisi membaca view jawaban aspeknya (kategori_id dan
            // jenis_responden_eksternal tersedia di view); admin/humas/
            // kepsek tetap membaca tabel dasar jawaban + partisipasi.
            $sumberJawabanDivisi = self::sumberJawabanDivisi();
            $sumberPertanyaanDivisi = self::sumberPertanyaanDivisi() ?? 'pertanyaan';
            $aliasPa = $sumberJawabanDivisi !== null ? 'j' : 'pa';
            $labelKelompok = "COALESCE({$aliasPa}.jenis_responden_eksternal, kr.nama)";

            $kelompokQuery = DB::table(
                $sumberJawabanDivisi !== null
                    ? "{$sumberJawabanDivisi} as j"
                    : 'jawaban as j'
            );

            if ($sumberJawabanDivisi === null) {
                $kelompokQuery->join(
                    'partisipasi as pa',
                    'pa.partisipasi_id',
                    '=',
                    'j.partisipasi_id'
                );
            }

            $kelompokQuery
                ->join("{$sumberPertanyaanDivisi} as p", 'p.pertanyaan_id', '=', 'j.pertanyaan_id')
                ->join('kategori_responden as kr', 'kr.kategori_id', '=', "{$aliasPa}.kategori_id")
                ->where('j.survei_id', $surveiId)
                ->where('p.jenis', 'Skala')
                ->where('p.aktif', 1)
                ->whereNull('p.deleted_at')
                ->whereNotNull('j.skor');

            if ($aspekIdsAkses !== null) {
                $kelompokQuery->whereIn('p.aspek_id', $aspekIdsAkses);
            }

            $kelompok = $kelompokQuery
                ->selectRaw("{$labelKelompok} as kelompok, COUNT(DISTINCT {$aliasPa}.partisipasi_id) as jumlah_responden, AVG(j.skor) as rata")
                ->groupByRaw($labelKelompok)
                ->get()
                ->filter(fn ($item) => (int) $item->jumlah_responden >= $minKelompok)
                ->sortBy('rata')
                ->first();

            if ($kelompok) {
                $items->push([
                    'judul' => 'Kelompok responden paling tidak puas',
                    'temuan' => 'Kelompok ' . $kelompok->kelompok
                        . ' memberikan penilaian terendah (rata-rata '
                        . number_format((float) $kelompok->rata, 2)
                        . ', ' . (int) $kelompok->jumlah_responden . ' responden).',
                    'divisi' => [],
                    'tindakan' => 'Selidiki penyebab perbedaan penilaian kelompok '
                        . $kelompok->kelompok . ' terhadap layanan sekolah.',
                    'indikator' => 'Selisih penilaian antarkelompok responden menyempit pada periode berikutnya.',
                ]);
            }

            if ($items->isEmpty()) {
                $items->push([
                    'judul' => 'Belum ada data yang dapat dievaluasi',
                    'temuan' => 'Belum ada jawaban survei berskor pada periode ini.',
                    'divisi' => [],
                    'tindakan' => 'Aktifkan periode survei dan pastikan responden mengisi survei.',
                    'indikator' => 'Tersedia jawaban survei pada periode berikutnya.',
                ]);
            }
        }

        return view('survei.pengelola.hasil.rekomendasi', [
            'periodes' => $periodes,
            'periode' => $periode,
            'semester' => $periode
                ? $this->labelPeriode($periode)
                : 'Belum ada periode survei',
            'items' => $items,
            'skalaMin' => $periode?->skala_min,
            'skalaMax' => $periode?->skala_max,
        ]);
    }

    // MENGAMBIL ASPEK SESUAI HAK AKSES ROLE
    // Dibuat public static agar dapat dipakai ulang controller lain
    // (mis. DashboardController) dengan aturan akses yang sama.
    public static function ambilAspekAkses()
    {
        $role = session('survei.role');

        // Role yang boleh melihat seluruh aspek
        if (in_array($role, ['admin', 'humas', 'kepsek'])) {
            return null;
        }

        $namaRole = match ($role) {
            'sarpras' => 'Sarpras',
            'kesiswaan' => 'Kesiswaan',
            'kurikulum' => 'Kurikulum',
            default => null,
        };

        if (!$namaRole) {
            return [];
        }

        $roleId = DB::table('roles')
            ->where('nama_role', $namaRole)
            ->value('role_id');

        if (!$roleId) {
            return [];
        }

        return DB::table('role_aspek')
            ->where('role_id', $roleId)
            ->pluck('aspek_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    // SUMBER DATA JAWABAN SESUAI ROLE DIVISI
    // Nama view dipetakan eksplisit dari role session (bukan dari input
    // pengguna). Setiap view telah membatasi aspek di level database
    // (filter aspek_id hardcoded). Null berarti role membaca tabel dasar
    // jawaban/partisipasi (admin, humas, kepsek, dan role lain).
    public static function sumberJawabanDivisi(?string $role = null): ?string
    {
        $role ??= session('survei.role');

        return match ($role) {
            'sarpras' => 'v_jawaban_sarpras',
            'kesiswaan' => 'v_jawaban_kesiswaan',
            'kurikulum' => 'v_jawaban_kurikulum',
            default => null,
        };
    }

    // SUMBER DATA PERTANYAAN SESUAI ROLE DIVISI
    // Nama view dipetakan eksplisit dari role session (bukan dari input
    // pengguna). Setiap view membatasi aspek di level database (filter
    // aspek_id) dan memuat kolom identik dengan tabel dasar pertanyaan.
    // Null berarti role membaca tabel dasar pertanyaan (admin, humas,
    // kepsek, dan role lain).
    public static function sumberPertanyaanDivisi(?string $role = null): ?string
    {
        $role ??= session('survei.role');

        return match ($role) {
            'sarpras' => 'v_pertanyaan_sarpras',
            'kesiswaan' => 'v_pertanyaan_kesiswaan',
            'kurikulum' => 'v_pertanyaan_kurikulum',
            default => null,
        };
    }

    // RATA-RATA SETIAP ASPEK
    public function ambilRataAspek($surveiId, $aspekIdsAkses = null)
    {
        // Divisi membaca view jawaban dan view pertanyaan aspeknya; role
        // sekolah tetap tabel dasar.
        $sumberJawaban = self::sumberJawabanDivisi() ?? 'jawaban';
        $sumberPertanyaan = self::sumberPertanyaanDivisi() ?? 'pertanyaan';

        $rataPertanyaan = DB::table("{$sumberPertanyaan} as p")
            ->leftJoin("{$sumberJawaban} as j", function ($join) use ($surveiId) {
                $join->on('j.pertanyaan_id', '=', 'p.pertanyaan_id')
                    ->where('j.survei_id', '=', $surveiId)
                    ->whereNotNull('j.skor');
            })
            ->where('p.survei_id', $surveiId)
            ->where('p.jenis', 'Skala')
            ->where('p.aktif', 1)
            ->whereNull('p.deleted_at');

        if ($aspekIdsAkses !== null) {
            if (empty($aspekIdsAkses)) {
                return collect();
            }

            $rataPertanyaan->whereIn(
                'p.aspek_id',
                $aspekIdsAkses
            );
        }

        $rataPertanyaan = $rataPertanyaan
            ->select(
                'p.pertanyaan_id',
                'p.aspek_id',
                DB::raw('AVG(j.skor) as rata_pertanyaan')
            )
            ->groupBy('p.pertanyaan_id', 'p.aspek_id');

        return DB::query()
            ->fromSub($rataPertanyaan, 'rp')
            ->join('aspek as a', 'a.aspek_id', '=', 'rp.aspek_id')
            ->select(
                'a.aspek_id',
                'a.nama_aspek',
                'a.bersama',
                'a.bobot',
                DB::raw('ROUND(AVG(rp.rata_pertanyaan), 4) as rata')
            )
            ->groupBy(
                'a.aspek_id',
                'a.nama_aspek',
                'a.bersama',
                'a.bobot'
            )
            ->orderBy('a.aspek_id')
            ->get();
    }

    // TREN RATA-RATA ASPEK ANTARPERIODE
    private function ambilTrenAspek(
        $aspekIds,
        $periodes,
        $aspekIdsAkses = null
    ) {
        $labels = $periodes->map(function ($periode) {
            return $periode->tahun_ajaran
                . ' S'
                . $periode->semester;
        })->all();

        if (empty($aspekIds)) {
            return [
                'labels' => $labels,
                'datasets' => [],
            ];
        }

        // RATA-RATA ASPEK DIHITUNG SEKALI PER PERIODE,
        // LALU DIPAKAI ULANG UNTUK SEMUA ASPEK
        $rataPerPeriode = [];

        foreach ($periodes as $periode) {
            $rataPerPeriode[$periode->survei_id] = $this->ambilRataAspek(
                $periode->survei_id,
                $aspekIdsAkses
            )->keyBy('aspek_id');
        }

        // NAMA ASPEK DIAMBIL DARI HASIL AGREGASI
        $namaAspek = [];

        foreach ($rataPerPeriode as $hasil) {
            foreach ($hasil as $item) {
                $namaAspek[$item->aspek_id] = $item->nama_aspek;
            }
        }

        // ASPEK TANPA HASIL AGREGASI DICARI SEKALI SAJA
        $aspekTanpaHasil = array_diff(
            $aspekIds,
            array_keys($namaAspek)
        );

        if (!empty($aspekTanpaHasil)) {
            $namaAspek += DB::table('aspek')
                ->whereIn('aspek_id', $aspekTanpaHasil)
                ->pluck('nama_aspek', 'aspek_id')
                ->all();
        }

        $datasets = [];

        foreach ($aspekIds as $aspekId) {
            if (!isset($namaAspek[$aspekId])) {
                continue;
            }

            $nilaiPeriode = [];

            foreach ($periodes as $periode) {
                $nilai = $rataPerPeriode[$periode->survei_id]
                    ->get($aspekId);

                $nilaiPeriode[] = $nilai && $nilai->rata !== null
                    ? (float) $nilai->rata
                    : null;
            }

            $datasets[] = [
                'nama' => $namaAspek[$aspekId],
                'data' => $nilaiPeriode,
            ];
        }

        return [
            'labels' => $labels,
            'datasets' => $datasets,
        ];
    }

    // DISTRIBUSI SKOR UNTUK PIE CHART
    private function ambilDistribusiSkor(
        $filterAspek,
        $filterKategori,
        $filterPeriode,
        $aspekIdsAkses = null
    ) {
        if ($aspekIdsAkses !== null && empty($aspekIdsAkses)) {
            return collect();
        }

        // Divisi membaca view jawaban aspeknya (kategori_id dan survei_id
        // tersedia di view); admin/humas/kepsek tetap membaca tabel dasar
        // jawaban + partisipasi.
        $sumberJawabanDivisi = self::sumberJawabanDivisi();
        $sumberPertanyaanDivisi = self::sumberPertanyaanDivisi() ?? 'pertanyaan';
        $aliasPa = $sumberJawabanDivisi !== null ? 'j' : 'pa';

        $query = DB::table(
            $sumberJawabanDivisi !== null
                ? "{$sumberJawabanDivisi} as j"
                : 'jawaban as j'
        );

        if ($sumberJawabanDivisi === null) {
            $query->join(
                'partisipasi as pa',
                'pa.partisipasi_id',
                '=',
                'j.partisipasi_id'
            );
        }

        $query
            ->join("{$sumberPertanyaanDivisi} as p", 'p.pertanyaan_id', '=', 'j.pertanyaan_id')
            ->join('survei as s', 's.survei_id', '=', "{$aliasPa}.survei_id")
            ->where('p.jenis', 'Skala')
            ->where('p.aktif', 1)
            ->whereNull('p.deleted_at')
            ->whereNull('s.deleted_at')
            ->whereNotNull('j.skor');

        if ($aspekIdsAkses !== null) {
            $query->whereIn('p.aspek_id', $aspekIdsAkses);
        }

        if ($filterAspek) {
            $query->where('p.aspek_id', $filterAspek);
        }

        if (!empty($filterKategori)) {
            $query->whereIn("{$aliasPa}.kategori_id", $filterKategori);
        }

        if (!empty($filterPeriode)) {
            $query->whereIn("{$aliasPa}.survei_id", $filterPeriode);
        }

        $labelSkor = [
            1 => 'Sangat Tidak Puas',
            2 => 'Tidak Puas',
            3 => 'Cukup',
            4 => 'Puas',
        ];

        // Rentang skala diambil dari survei yang dianalisis dalam filter
        // yang sama (MIN skala_min / MAX skala_max bila multi periode).
        $rows = $query
            ->select(
                'j.skor',
                DB::raw('COUNT(*) as jumlah'),
                DB::raw('MIN(s.skala_min) as skala_min'),
                DB::raw('MAX(s.skala_max) as skala_max')
            )
            ->groupBy('j.skor')
            ->orderBy('j.skor')
            ->get();

        if ($rows->isEmpty()) {
            return collect();
        }

        $skalaMin = (int) $rows->first()->skala_min;
        $skalaMax = (int) $rows->first()->skala_max;
        $jumlahPerSkor = $rows->keyBy(fn ($item) => (int) $item->skor);

        // Seluruh rentang skala dicantumkan (termasuk skor berjumlah 0);
        // jumlah tetap berasal dari data aktual database.
        $distribusi = collect();

        for ($skor = $skalaMin; $skor <= $skalaMax; $skor++) {
            $distribusi->push([
                'skor' => $skor,
                'label' => $labelSkor[$skor] ?? 'Skor ' . $skor,
                'jumlah' => (int) ($jumlahPerSkor[$skor]->jumlah ?? 0),
            ]);
        }

        return $distribusi;
    }
}
