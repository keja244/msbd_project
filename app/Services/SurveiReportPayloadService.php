<?php

namespace App\Services;

use App\Support\DataHasil;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SurveiReportPayloadService
{
    private const ROLE_DIVISI = [
        'sarpras' => 'Sarpras',
        'kesiswaan' => 'Kesiswaan',
        'kurikulum' => 'Kurikulum',
    ];

    private const ROLE_SEKOLAH = ['admin', 'humas', 'kepsek'];

    public function __construct(
        private readonly SurveiReportService $reportService
    ) {}

    public function buatPayload(
        int $surveiId,
        string $roleTervalidasi,
        ?array $aspekDiminta = null
    ): array {
        return DB::transaction(fn () => $this->buatPayloadDalamTransaksi(
            $surveiId,
            $roleTervalidasi,
            $aspekDiminta
        ));
    }

    private function buatPayloadDalamTransaksi(
        int $surveiId,
        string $roleTervalidasi,
        ?array $aspekDiminta
    ): array {
        $allowedAspectIds = $this->resolveAspekAkses($roleTervalidasi);
        $selectedAspectIds = $this->validasiAspekDiminta(
            $aspekDiminta,
            $allowedAspectIds
        );
        $survei = $this->ambilSurveiLaporan($surveiId);

        $jenisLaporan = match ($survei->status) {
            'Aktif' => 'temporary',
            'Selesai' => 'final',
            default => throw new HttpException(
                403,
                'Laporan hanya tersedia untuk survei Aktif atau Selesai.'
            ),
        };

        $waktuAmbil = now()->toIso8601String();
        $current = $this->ambilDataPeriode(
            $survei,
            $selectedAspectIds,
            $roleTervalidasi,
            true
        );

        $previousSurvey = $this->ambilPeriodeSebelumnyaSelesai($survei);
        $previous = $previousSurvey
            ? $this->ambilDataPeriode(
                $previousSurvey,
                $selectedAspectIds,
                $roleTervalidasi,
                false
            )
            : null;

        $selectedAspects = DB::table('aspek')
            ->whereIn('aspek_id', $selectedAspectIds)
            ->orderBy('aspek_id')
            ->get(['aspek_id', 'nama_aspek']);

        $aspectRows = $this->susunAspek(
            $selectedAspects,
            $current,
            $previous,
            $survei
        );

        $hasHiddenScore = $this->adaNilaiTersembunyi($aspectRows);
        $ikm = $hasHiddenScore
            ? null
            : $this->reportService->hitungIkmDariHasil(
                $current['rata_aspek']
            );
        $ikmSuppressed = $hasHiddenScore;
        $conversion = $ikm === null
            ? null
            : $ikm * (float) $survei->faktor_konversi;

        $previousIkm = null;
        $ikmDelta = null;
        $comparisonSuppressed = $previous !== null && $hasHiddenScore;

        if ($previous !== null && ! $hasHiddenScore) {
            $previousRows = $this->susunAspek(
                $selectedAspects,
                $previous,
                null,
                $previousSurvey
            );

            if ($this->adaNilaiTersembunyi($previousRows)) {
                $comparisonSuppressed = true;
            } else {
                $previousIkm = $this->reportService->hitungIkmDariHasil(
                    $previous['rata_aspek']
                );
                $ikmDelta = $ikm !== null && $previousIkm !== null
                    ? $ikm - $previousIkm
                    : null;
            }
        }

        $summarySuppressed = $current['jumlah_responden'] < DataHasil::MIN_KELOMPOK
            || $hasHiddenScore;
        $answersSuppressed = $summarySuppressed
            || $this->adaPertanyaanTersembunyi($current['pertanyaan']);
        $questionCount = $current['pertanyaan']->count();

        $partisipasi = $this->jumlahPartisipasi($surveiId, $roleTervalidasi);
        if (
            $partisipasi['available']
            && $partisipasi['value'] < DataHasil::MIN_KELOMPOK
        ) {
            $partisipasi['value'] = null;
            $partisipasi['suppressed'] = true;
        }

        if ($summarySuppressed) {
            $partisipasi['value'] = null;
            $partisipasi['suppressed'] = true;
        }

        $respondentsValue = $summarySuppressed
            ? null
            : $current['jumlah_responden'];
        $answersValue = $answersSuppressed
            ? null
            : $current['jumlah_jawaban'];

        $comparison = [
            'period' => $previous === null
                ? null
                : $this->ringkasIdentitasPeriode($previousSurvey),
            'ikm' => $previousIkm,
            'ikm_delta' => $ikmDelta,
            'suppressed' => $comparisonSuppressed,
        ];

        $rankingSuppressed = $hasHiddenScore
            || $ikm === null
            || collect($aspectRows)->contains(
                fn ($aspect) => $aspect['suppressed']
            );
        $ranking = $rankingSuppressed
            ? ['aspects' => [], 'suppressed' => true]
            : $this->susunRanking($aspectRows);

        $trends = $this->susunTren(
            $survei,
            $selectedAspectIds,
            $roleTervalidasi
        );
        $categories = $current['categories'];
        $recommendations = $rankingSuppressed
            ? []
            : $this->susunRekomendasi(
                $aspectRows,
                $current['pertanyaan'],
                $categories
            );
        $publicAspectRows = array_map(
            function ($aspect) {
                unset($aspect['_nilai_disembunyikan']);

                return $aspect;
            },
            $aspectRows
        );

        return [
            'report' => [
                'survey_id' => (int) $survei->survei_id,
                'title' => $survei->judul_survei,
                'status' => $survei->status,
                'type' => $jenisLaporan,
                'label' => $jenisLaporan === 'temporary'
                    ? 'LAPORAN SEMENTARA'
                    : 'LAPORAN FINAL',
                'generated_at' => $waktuAmbil,
                'data_as_of' => $waktuAmbil,
                'data_may_change' => $jenisLaporan === 'temporary',
            ],
            'filters' => [
                'period' => $this->ringkasIdentitasPeriode($survei),
                'aspects' => $selectedAspects
                    ->map(fn ($aspect) => [
                        'id' => (int) $aspect->aspek_id,
                        'name' => $aspect->nama_aspek,
                    ])
                    ->values()
                    ->all(),
                'scope' => count($selectedAspectIds) === count($allowedAspectIds)
                    ? 'all_accessible'
                    : 'selected',
            ],
            'summary' => [
                'participations' => $partisipasi,
                'scored_respondents' => [
                    'value' => $respondentsValue,
                    'suppressed' => $summarySuppressed,
                ],
                'scored_answers' => [
                    'value' => $answersValue,
                    'suppressed' => $answersSuppressed,
                ],
                'active_questions' => [
                    'value' => $questionCount,
                    'suppressed' => false,
                ],
                'ikm' => [
                    'value' => $summarySuppressed ? null : $ikm,
                    'scope' => count($selectedAspectIds) === count($allowedAspectIds)
                        ? 'seluruh aspek yang dapat diakses'
                        : 'aspek terpilih',
                    'suppressed' => $summarySuppressed || $ikmSuppressed,
                ],
                'conversion' => [
                    'value' => $summarySuppressed ? null : $conversion,
                    'factor' => (float) $survei->faktor_konversi,
                    'suppressed' => $summarySuppressed || $ikmSuppressed,
                ],
                'comparison' => $comparison,
                'suppressed' => $summarySuppressed,
            ],
            'aspects' => $publicAspectRows,
            'questions' => $this->susunPertanyaan($current['pertanyaan']),
            'trends' => $trends,
            'categories' => $categories,
            'ranking' => $ranking,
            'recommendations' => $recommendations,
            'methodology' => [
                'question_average' => 'AVG(skor) untuk jawaban berskor pada pertanyaan Skala aktif dan belum dihapus.',
                'aspect_average' => 'Rata-rata nilai pertanyaan pada aspek; setiap pertanyaan berbobot sama.',
                'ikm' => 'SUM(rata_aspek × bobot_aspek) / SUM(bobot_aspek), hanya aspek dengan nilai.',
                'conversion' => 'IKM × faktor konversi survei.',
                'scored_answers' => 'Jumlah baris jawaban dengan skor bukan NULL dalam cakupan laporan.',
                'scored_respondents' => 'Jumlah partisipasi unik dengan minimal satu jawaban berskor dalam cakupan laporan.',
                'participations' => 'Jumlah seluruh record partisipasi survei; tidak tersedia bagi role divisi dari sumber database yang diizinkan.',
                'comparison' => 'Periode sebelumnya berstatus Selesai dengan tanggal mulai sebelum periode laporan.',
                'priority_rules' => 'Prioritas Utama bila rata-rata < 3.40 atau nilai menengah turun lebih dari 0.05; Perlu Perhatian bila nilai menengah stabil atau nilai baik turun lebih dari 0.05; selain itu Baik.',
                'anonymity_threshold' => DataHasil::MIN_KELOMPOK,
                'complementary_suppression' => 'Jika satu pertanyaan dalam aspek memiliki responden di bawah ambang, seluruh metrik aspek dan pertanyaannya disembunyikan; IKM, ranking, dan rekomendasi terkait juga disembunyikan. Jika satu sel kategori tidak memenuhi ambang, seluruh bagian kategori disembunyikan.',
            ],
        ];
    }

    public function resolveAspekAkses(string $roleTervalidasi): array
    {
        if (in_array($roleTervalidasi, self::ROLE_SEKOLAH, true)) {
            return DB::table('aspek')
                ->orderBy('aspek_id')
                ->pluck('aspek_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $namaRole = self::ROLE_DIVISI[$roleTervalidasi] ?? null;
        if ($namaRole === null) {
            throw new HttpException(403, 'Role tidak memiliki akses laporan.');
        }

        $roleId = DB::table('roles')
            ->where('nama_role', $namaRole)
            ->value('role_id');

        if ($roleId === null) {
            throw new HttpException(403, 'Scope aspek role tidak dapat ditentukan.');
        }

        $aspekIds = DB::table('role_aspek')
            ->where('role_id', $roleId)
            ->orderBy('aspek_id')
            ->pluck('aspek_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($aspekIds === []) {
            throw new HttpException(403, 'Scope aspek role tidak dapat ditentukan.');
        }

        return $aspekIds;
    }

    public function validasiAspekDiminta(
        ?array $aspekDiminta,
        array $allowedAspectIds
    ): array {
        $selected = $aspekDiminta === null
            ? $allowedAspectIds
            : array_values(array_unique(array_map('intval', $aspekDiminta)));

        if ($selected === []) {
            throw new HttpException(403, 'Minimal satu aspek harus dipilih.');
        }

        foreach ($selected as $aspekId) {
            if (! in_array($aspekId, $allowedAspectIds, true)) {
                throw new HttpException(403, 'Akses ke aspek yang diminta ditolak.');
            }
        }

        sort($selected);

        return $selected;
    }

    public function ambilSurveiLaporan(int $surveiId): object
    {
        $survei = DB::table('survei')
            ->where('survei_id', $surveiId)
            ->whereNull('deleted_at')
            ->first();

        if ($survei === null) {
            throw new HttpException(403, 'Survei tidak tersedia untuk laporan.');
        }

        if (! in_array($survei->status, ['Aktif', 'Selesai'], true)) {
            throw new HttpException(
                403,
                'Laporan hanya tersedia untuk survei Aktif atau Selesai.'
            );
        }

        return $survei;
    }

    private function ambilPeriodeSebelumnyaSelesai(object $survei): ?object
    {
        return DB::table('survei')
            ->whereNull('deleted_at')
            ->where('status', 'Selesai')
            ->where('tanggal_mulai', '<', $survei->tanggal_mulai)
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('survei_id')
            ->first();
    }

    private function ambilDataPeriode(
        object $survei,
        array $aspekIds,
        string $role,
        bool $sertakanKategori
    ): array {
        $rataAspek = $this->reportService->ambilRataAspek(
            $survei->survei_id,
            $aspekIds,
            $role
        );
        $pertanyaan = $this->reportService->ambilRataPertanyaan(
            $survei->survei_id,
            $aspekIds,
            $role
        );
        $sumber = $this->reportService->resolverSumber($role);

        $basis = DB::table($sumber['jawaban'].' as j')
            ->join(
                $sumber['pertanyaan'].' as p',
                'p.pertanyaan_id',
                '=',
                'j.pertanyaan_id'
            )
            ->where('j.survei_id', $survei->survei_id)
            ->where('p.survei_id', $survei->survei_id)
            ->where('p.jenis', 'Skala')
            ->where('p.aktif', 1)
            ->whereNull('p.deleted_at')
            ->whereNotNull('j.skor')
            ->whereIn('p.aspek_id', $aspekIds);

        $jumlahResponden = (int) (clone $basis)
            ->distinct()
            ->count('j.partisipasi_id');
        $jumlahJawaban = (int) (clone $basis)->count('j.jawaban_id');

        $statistikAspek = (clone $basis)
            ->groupBy('p.aspek_id')
            ->selectRaw(
                'p.aspek_id, COUNT(DISTINCT j.partisipasi_id) as jumlah_responden, COUNT(j.jawaban_id) as jumlah_jawaban'
            )
            ->get()
            ->keyBy(fn ($item) => (int) $item->aspek_id);

        $statistikPertanyaan = $pertanyaan->keyBy(
            fn ($item) => (int) $item->pertanyaan_id
        );

        return [
            'rata_aspek' => $rataAspek,
            'pertanyaan' => $statistikPertanyaan,
            'statistik_aspek' => $statistikAspek,
            'jumlah_responden' => $jumlahResponden,
            'jumlah_jawaban' => $jumlahJawaban,
            'categories' => $sertakanKategori
                ? $this->ambilKategori($survei->survei_id, $aspekIds, $role, $sumber)
                : ['groups' => [], 'matrix' => [], 'suppressed' => false],
        ];
    }

    private function ambilKategori(
        int $surveiId,
        array $aspekIds,
        string $role,
        array $sumber
    ): array {
        $divisi = isset(self::ROLE_DIVISI[$role]);
        $query = DB::table($sumber['jawaban'].' as j')
            ->join(
                $sumber['pertanyaan'].' as p',
                'p.pertanyaan_id',
                '=',
                'j.pertanyaan_id'
            );

        if ($divisi) {
            $kategoriId = 'j.kategori_id';
            $jenisEksternal = 'j.jenis_responden_eksternal';
        } else {
            $query->join(
                'partisipasi as pa',
                'pa.partisipasi_id',
                '=',
                'j.partisipasi_id'
            );
            $kategoriId = 'pa.kategori_id';
            $jenisEksternal = 'pa.jenis_responden_eksternal';
        }

        $label = "COALESCE(NULLIF({$jenisEksternal}, ''), kr.nama)";
        $query
            ->join('kategori_responden as kr', 'kr.kategori_id', '=', $kategoriId)
            ->where('j.survei_id', $surveiId)
            ->where('p.survei_id', $surveiId)
            ->where('p.jenis', 'Skala')
            ->where('p.aktif', 1)
            ->whereNull('p.deleted_at')
            ->whereNotNull('j.skor')
            ->whereIn('p.aspek_id', $aspekIds);

        $groups = (clone $query)
            ->groupBy($kategoriId, DB::raw($label))
            ->selectRaw(
                "{$kategoriId} as kategori_id, {$label} as label, COUNT(DISTINCT j.partisipasi_id) as respondents, COUNT(j.jawaban_id) as answers, AVG(j.skor) as average"
            )
            ->orderBy($kategoriId)
            ->orderByRaw($label)
            ->get();

        $matrix = (clone $query)
            ->groupBy('p.aspek_id', $kategoriId, DB::raw($label))
            ->selectRaw(
                "p.aspek_id, {$kategoriId} as kategori_id, {$label} as label, COUNT(DISTINCT j.partisipasi_id) as respondents, COUNT(j.jawaban_id) as answers, AVG(j.skor) as average"
            )
            ->orderBy('p.aspek_id')
            ->orderBy($kategoriId)
            ->get();

        $hasSmallGroup = $groups->contains(
            fn ($group) => (int) $group->respondents < DataHasil::MIN_KELOMPOK
        );
        $hasSmallCell = $matrix->contains(
            fn ($cell) => (int) $cell->respondents < DataHasil::MIN_KELOMPOK
        );

        foreach ($aspekIds as $aspekId) {
            foreach ($groups as $group) {
                $cellExists = $matrix->contains(
                    fn ($cell) => (int) $cell->aspek_id === $aspekId
                        && (int) $cell->kategori_id === (int) $group->kategori_id
                        && $cell->label === $group->label
                );

                if (! $cellExists) {
                    $hasSmallCell = true;
                    break 2;
                }
            }
        }

        if ($hasSmallGroup || $hasSmallCell) {
            return [
                'groups' => [],
                'matrix' => [],
                'suppressed' => true,
                'complementary_suppression' => true,
            ];
        }

        return [
            'groups' => $groups->map(fn ($group) => [
                'label' => $group->label,
                'respondents' => (int) $group->respondents,
                'answers' => (int) $group->answers,
                'average' => $group->average === null
                    ? null
                    : (float) $group->average,
            ])->values()->all(),
            'matrix' => $matrix->map(fn ($cell) => [
                'aspect_id' => (int) $cell->aspek_id,
                'category' => $cell->label,
                'respondents' => (int) $cell->respondents,
                'answers' => (int) $cell->answers,
                'average' => $cell->average === null
                    ? null
                    : (float) $cell->average,
            ])->values()->all(),
            'suppressed' => false,
            'complementary_suppression' => false,
        ];
    }

    private function susunAspek(
        Collection $selectedAspects,
        array $data,
        ?array $previous,
        object $survei
    ): array {
        $questionGroups = $data['pertanyaan']->groupBy(
            fn ($question) => (int) $question->aspek_id
        );
        $previousRows = $previous === null
            ? collect()
            : $previous['rata_aspek']->keyBy(
                fn ($aspect) => (int) $aspect->aspek_id
            );

        return $selectedAspects->map(function ($aspect) use (
            $data,
            $questionGroups,
            $previous,
            $previousRows,
            $survei
        ) {
            $aspectId = (int) $aspect->aspek_id;
            $average = $data['rata_aspek']->first(
                fn ($row) => (int) $row->aspek_id === $aspectId
            );
            $stats = $data['statistik_aspek']->get($aspectId);
            $questions = $questionGroups->get($aspectId, collect());
            $respondents = (int) ($stats->jumlah_responden ?? 0);
            $answers = (int) ($stats->jumlah_jawaban ?? 0);
            $hasSmallQuestion = $questions->contains(
                fn ($question) => (int) $question->jumlah_responden
                    < DataHasil::MIN_KELOMPOK
            );
            $averageValue = $average?->rata === null
                ? null
                : (float) $average->rata;
            $suppressed = $respondents < DataHasil::MIN_KELOMPOK
                || $hasSmallQuestion;
            $visible = ! $suppressed && $averageValue !== null;
            $weight = $average === null ? null : (float) $average->bobot;
            $previousAverage = $previousRows->get($aspectId)?->rata;
            $delta = $visible
                && $previousAverage !== null
                && $this->aspekTampil($previous, $aspectId)
                ? $averageValue - (float) $previousAverage
                : null;

            return [
                'aspect_id' => $aspectId,
                'name' => $aspect->nama_aspek,
                'average' => $visible ? $averageValue : null,
                'weight' => $weight,
                'ikm_contribution' => $visible && $weight !== null
                    ? $averageValue * $weight
                    : null,
                'conversion' => $visible
                    ? $averageValue * (float) $survei->faktor_konversi
                    : null,
                'question_count' => $questions->count(),
                'respondents' => $visible ? $respondents : null,
                'answers' => $visible ? $answers : null,
                'delta' => $delta,
                'suppressed' => $suppressed,
                '_nilai_disembunyikan' => $suppressed
                    && $averageValue !== null,
            ];
        })->values()->all();
    }

    private function susunPertanyaan(Collection $questions): array
    {
        $visibleAspectIds = [];
        foreach ($questions->groupBy(fn ($question) => (int) $question->aspek_id) as $aspectId => $items) {
            $hasSmallQuestion = $items->contains(
                fn ($question) => (int) $question->jumlah_responden
                    < DataHasil::MIN_KELOMPOK
            );
            if (! $hasSmallQuestion) {
                $visibleAspectIds[] = (int) $aspectId;
            }
        }

        return $questions
            ->filter(fn ($question) => in_array(
                (int) $question->aspek_id,
                $visibleAspectIds,
                true
            ))
            ->map(fn ($question) => [
                'question_id' => (int) $question->pertanyaan_id,
                'text' => $question->teks_pertanyaan,
                'aspect_id' => (int) $question->aspek_id,
                'aspect_name' => $question->nama_aspek,
                'order' => (int) $question->urutan,
                'average' => $question->rata === null
                    ? null
                    : (float) $question->rata,
                'answers' => (int) $question->jumlah_jawaban,
                'respondents' => (int) $question->jumlah_responden,
                'suppressed' => false,
            ])
            ->values()
            ->all();
    }

    private function susunTren(
        object $survei,
        array $aspekIds,
        string $role
    ): array {
        $periods = DB::table('survei')
            ->whereNull('deleted_at')
            ->where('status', 'Selesai')
            ->where('tanggal_mulai', '<=', $survei->tanggal_mulai)
            ->orderBy('tanggal_mulai')
            ->orderBy('survei_id')
            ->get();

        if ($survei->status === 'Aktif') {
            $periods->push($survei);
        }

        $periods = $periods
            ->unique('survei_id')
            ->sortBy([
                ['tanggal_mulai', 'asc'],
                ['survei_id', 'asc'],
            ])
            ->values();

        $points = [];
        $hasHidden = false;

        foreach ($periods as $period) {
            $data = $this->ambilDataPeriode(
                $period,
                $aspekIds,
                $role,
                false
            );
            $rows = $this->susunAspek(
                DB::table('aspek')
                    ->whereIn('aspek_id', $aspekIds)
                    ->orderBy('aspek_id')
                    ->get(['aspek_id', 'nama_aspek']),
                $data,
                null,
                $period
            );
            $hasHidden = $hasHidden || $this->adaNilaiTersembunyi($rows);
            $points[] = [
                'period' => $this->ringkasIdentitasPeriode($period),
                'rows' => $rows,
                'ikm' => $this->reportService->hitungIkmDariHasil(
                    $data['rata_aspek']
                ),
            ];
        }

        if ($hasHidden) {
            return [
                'periods' => [],
                'ikm' => [],
                'aspects' => [],
                'suppressed' => true,
            ];
        }

        $aspectSeries = [];
        foreach ($aspekIds as $aspectId) {
            $aspect = DB::table('aspek')
                ->where('aspek_id', $aspectId)
                ->value('nama_aspek');
            $aspectSeries[] = [
                'aspect_id' => $aspectId,
                'name' => $aspect,
                'values' => array_map(function ($point) use ($aspectId) {
                    foreach ($point['rows'] as $row) {
                        if ($row['aspect_id'] === $aspectId) {
                            return $row['average'];
                        }
                    }

                    return null;
                }, $points),
            ];
        }

        return [
            'periods' => array_column($points, 'period'),
            'ikm' => array_column($points, 'ikm'),
            'aspects' => $aspectSeries,
            'suppressed' => false,
        ];
    }

    private function susunRanking(array $aspects): array
    {
        $sorted = collect($aspects)
            ->filter(fn ($aspect) => $aspect['average'] !== null)
            ->sortByDesc('average')
            ->values();

        if ($sorted->count() !== count($aspects)) {
            return ['aspects' => [], 'suppressed' => true];
        }

        return [
            'aspects' => $sorted->values()->map(
                fn ($aspect, $index) => [
                    'rank' => $index + 1,
                    'aspect_id' => $aspect['aspect_id'],
                    'name' => $aspect['name'],
                    'average' => $aspect['average'],
                    'delta' => $aspect['delta'],
                    'category' => $this->kategoriPrioritas(
                        $aspect['average'],
                        $aspect['delta']
                    ),
                    'conversion' => $aspect['conversion'],
                    'question_count' => $aspect['question_count'],
                    'respondents' => $aspect['respondents'],
                ]
            )->all(),
            'suppressed' => false,
        ];
    }

    private function kategoriPrioritas(float $average, ?float $delta): string
    {
        if ($average < 3.4) {
            return 'Prioritas Utama';
        }

        if ($average < 4.0) {
            return $delta !== null && $delta < -0.05
                ? 'Prioritas Utama'
                : 'Perlu Perhatian';
        }

        return $delta !== null && $delta < -0.05
            ? 'Perlu Perhatian'
            : 'Baik';
    }

    private function susunRekomendasi(
        array $aspects,
        Collection $questions,
        array $categories
    ): array {
        $items = [];
        $lowestAspect = collect($aspects)
            ->sortBy('average')
            ->first();

        if ($lowestAspect !== null) {
            $items[] = [
                'finding' => 'Aspek '.$lowestAspect['name']
                    .' memiliki rata-rata terendah ('
                    .number_format($lowestAspect['average'], 2).').',
                'action' => 'Fokuskan program perbaikan pada aspek '
                    .$lowestAspect['name'].'.',
                'indicator' => 'Rata-rata aspek '.$lowestAspect['name']
                    .' meningkat pada periode berikutnya.',
            ];
        }

        $largestDecline = collect($aspects)
            ->filter(fn ($aspect) => $aspect['delta'] !== null
                && $aspect['delta'] < 0)
            ->sortBy('delta')
            ->first();

        if ($largestDecline !== null) {
            $items[] = [
                'finding' => 'Nilai aspek '.$largestDecline['name']
                    .' turun sebesar '
                    .number_format(abs($largestDecline['delta']), 2)
                    .' dibanding periode sebelumnya.',
                'action' => 'Tinjau program pada aspek '
                    .$largestDecline['name'].' bersama divisi terkait.',
                'indicator' => 'Nilai aspek '.$largestDecline['name']
                    .' tidak lebih rendah pada periode berikutnya.',
            ];
        }

        $lowestQuestions = $questions
            ->filter(fn ($question) => $question->rata !== null)
            ->sortBy('rata')
            ->take(3);

        if ($lowestQuestions->isNotEmpty()) {
            $items[] = [
                'finding' => 'Pertanyaan dengan nilai terendah: '
                    .$lowestQuestions->map(fn ($question) => '"'
                        .$question->teks_pertanyaan.'" ('
                        .$question->nama_aspek.': '
                        .number_format((float) $question->rata, 2).')')
                        ->implode(', ').'.',
                'action' => 'Evaluasi layanan yang dinilai oleh pertanyaan tersebut.',
                'indicator' => 'Rata-rata pertanyaan meningkat pada periode berikutnya.',
            ];
        }

        if (! $categories['suppressed'] && $categories['groups'] !== []) {
            $lowestCategory = collect($categories['groups'])
                ->sortBy('average')
                ->first();

            if ($lowestCategory !== null) {
                $items[] = [
                    'finding' => 'Kelompok '.$lowestCategory['label']
                        .' memberikan penilaian rata-rata terendah ('
                        .number_format($lowestCategory['average'], 2).').',
                    'action' => 'Tinjau faktor yang memengaruhi penilaian kelompok tersebut.',
                    'indicator' => 'Penilaian kelompok tersebut meningkat pada periode berikutnya.',
                ];
            }
        }

        return $items;
    }

    private function adaNilaiTersembunyi(array $aspects): bool
    {
        foreach ($aspects as $aspect) {
            if ($aspect['_nilai_disembunyikan'] ?? false) {
                return true;
            }
        }

        return false;
    }

    private function aspekTampil(?array $data, int $aspectId): bool
    {
        if ($data === null) {
            return false;
        }

        $average = $data['rata_aspek']->first(
            fn ($row) => (int) $row->aspek_id === $aspectId
        );
        $stats = $data['statistik_aspek']->get($aspectId);
        $questions = $data['pertanyaan']->filter(
            fn ($question) => (int) $question->aspek_id === $aspectId
        );

        return $average !== null
            && $average->rata !== null
            && (int) ($stats->jumlah_responden ?? 0) >= DataHasil::MIN_KELOMPOK
            && ! $questions->contains(
                fn ($question) => (int) $question->jumlah_responden
                    < DataHasil::MIN_KELOMPOK
            );
    }

    private function adaPertanyaanTersembunyi(Collection $questions): bool
    {
        foreach ($questions->groupBy(
            fn ($question) => (int) $question->aspek_id
        ) as $items) {
            if ($items->contains(
                fn ($question) => (int) $question->jumlah_responden
                    < DataHasil::MIN_KELOMPOK
            )) {
                return true;
            }
        }

        return false;
    }

    private function jumlahPartisipasi(int $surveiId, string $role): array
    {
        if (isset(self::ROLE_DIVISI[$role])) {
            return [
                'value' => null,
                'available' => false,
                'suppressed' => false,
                'reason' => 'not_available_under_division_privileges',
            ];
        }

        return [
            'value' => (int) DB::table('partisipasi')
                ->where('survei_id', $surveiId)
                ->count(),
            'available' => true,
            'suppressed' => false,
            'reason' => null,
        ];
    }

    private function ringkasIdentitasPeriode(object $survei): array
    {
        return [
            'survey_id' => (int) $survei->survei_id,
            'title' => $survei->judul_survei,
            'academic_year' => $survei->tahun_ajaran,
            'semester' => (int) $survei->semester,
            'start_date' => (string) $survei->tanggal_mulai,
            'end_date' => (string) $survei->tanggal_selesai,
            'status' => $survei->status,
            'label' => $survei->tahun_ajaran.' S'.$survei->semester,
        ];
    }
}
