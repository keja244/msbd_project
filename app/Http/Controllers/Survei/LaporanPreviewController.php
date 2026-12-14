<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use App\Services\SurveiReportPayloadService;
use App\Services\SurveiReportSnapshotService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class LaporanPreviewController extends Controller
{
    public function __construct(
        private readonly SurveiReportPayloadService $payloadService,
        private readonly SurveiReportSnapshotService $snapshotService
    ) {}

    public function index(Request $request): View
    {
        [, , $allowedAspectIds] = $this->konteksTervalidasi($request);

        return $this->tampilkanForm(
            $request,
            $allowedAspectIds
        );
    }

    public function store(Request $request): RedirectResponse
    {
        [$role, $ownerId] = $this->konteksTervalidasi($request);

        $validated = $request->validate([
            'survei_id' => ['required', 'integer', 'min:1'],
            'aspek_ids' => ['required', 'array', 'min:1'],
            'aspek_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        $snapshot = $this->snapshotService->buatSnapshot(
            (int) $validated['survei_id'],
            $ownerId,
            $role,
            array_map('intval', $validated['aspek_ids'])
        );

        return redirect()->route(
            'survei.dashboard.laporan.preview.snapshot',
            ['token' => $snapshot['token']]
        );
    }

    public function show(Request $request, string $token): View
    {
        [$role, $ownerId, $allowedAspectIds] = $this->konteksTervalidasi($request);
        $payload = $this->snapshotService->ambilSnapshot(
            $token,
            $ownerId,
            $role
        );

        return $this->tampilkanForm(
            $request,
            $allowedAspectIds,
            $payload,
            $token
        );
    }

    public function exportPdf(Request $request, string $token): Response
    {
        [$role, $ownerId] = $this->konteksTervalidasi($request);
        $payload = $this->snapshotService->ambilSnapshot(
            $token,
            $ownerId,
            $role
        );

        $response = Pdf::loadView('survei.pengelola.laporan.pdf', [
            'payload' => $payload,
            'printedAt' => now()->format('d-m-Y H:i:s'),
        ])
            ->setPaper('a4', 'landscape')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isPhpEnabled' => false,
                'isRemoteEnabled' => false,
            ])
            ->download($this->namaFilePdf($payload));

        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    private function tampilkanForm(
        Request $request,
        array $allowedAspectIds,
        ?array $payload = null,
        ?string $snapshotToken = null
    ): View {
        $aspects = DB::table('aspek')
            ->whereIn('aspek_id', $allowedAspectIds)
            ->orderBy('aspek_id')
            ->get(['aspek_id', 'nama_aspek']);

        $periods = DB::table('survei')
            ->whereNull('deleted_at')
            ->whereIn('status', ['Aktif', 'Selesai'])
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('survei_id')
            ->get([
                'survei_id',
                'judul_survei',
                'tahun_ajaran',
                'semester',
                'tanggal_mulai',
                'status',
            ]);

        if ($payload !== null) {
            $selectedSurveyId = (int) $payload['filters']['period']['survey_id'];
            $selectedAspectIds = array_map(
                'intval',
                array_column($payload['filters']['aspects'], 'id')
            );
        } else {
            $requestedSurveyId = filter_var(
                $request->query('survei_id'),
                FILTER_VALIDATE_INT
            );
            $requestedPeriod = $requestedSurveyId === false
                ? null
                : $periods->firstWhere('survei_id', $requestedSurveyId);
            $defaultPeriod = $periods->firstWhere('status', 'Aktif')
                ?? $periods->first();
            $selectedSurveyId = (int) (
                $requestedPeriod->survei_id
                ?? $defaultPeriod->survei_id
                ?? 0
            );

            $oldAspects = $request->old('aspek_ids');
            $selectedAspectIds = is_array($oldAspects)
                ? array_values(array_intersect(
                    array_map('intval', $oldAspects),
                    $allowedAspectIds
                ))
                : $allowedAspectIds;
        }

        return view('survei.pengelola.laporan.preview', [
            'periods' => $periods,
            'aspects' => $aspects,
            'selectedSurveyId' => $selectedSurveyId,
            'selectedAspectIds' => $selectedAspectIds,
            'payload' => $payload,
            'snapshotToken' => $snapshotToken,
        ]);
    }

    private function namaFilePdf(array $payload): string
    {
        $title = substr(
            Str::slug((string) ($payload['report']['title'] ?? '')),
            0,
            80
        );
        if ($title === '') {
            $title = 'survei-'.(int) ($payload['report']['survey_id'] ?? 0);
        }

        return 'laporan-'.$title.'-'.now()->format('Ymd-His').'.pdf';
    }

    private function konteksTervalidasi(Request $request): array
    {
        $role = $request->session()->get('survei.role');
        $ownerId = filter_var(
            $request->session()->get('survei.user_id'),
            FILTER_VALIDATE_INT
        );

        if (
            ! is_string($role)
            || $role === ''
            || $ownerId === false
            || $ownerId === null
            || $ownerId < 1
        ) {
            throw new HttpException(403, 'Konteks pengguna survei tidak valid.');
        }

        return [
            $role,
            (int) $ownerId,
            $this->payloadService->resolveAspekAkses($role),
        ];
    }
}
