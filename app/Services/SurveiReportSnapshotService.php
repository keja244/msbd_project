<?php

namespace App\Services;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SurveiReportSnapshotService
{
    public const TTL_SECONDS = 900;

    private const PREFIX = 'survei-report:snapshot:';

    private const FORBIDDEN_PAYLOAD_KEYS = [
        'nama_responden',
        'no_hp',
        'identitas_hash',
        'ip_address',
        'user_id',
        'siswa_id',
        'guru_tendik_id',
        'partisipasi_id',
        'jawaban_id',
        'saran',
        'isian',
    ];

    public function __construct(
        private readonly SurveiReportPayloadService $payloadService
    ) {}

    public function buatSnapshot(
        int $surveiId,
        int $pemilikId,
        string $roleTervalidasi,
        ?array $aspekDiminta = null
    ): array {
        if ($pemilikId < 1) {
            throw new HttpException(403, 'Pemilik snapshot tidak valid.');
        }

        $payload = $this->payloadService->buatPayload(
            $surveiId,
            $roleTervalidasi,
            $aspekDiminta
        );
        $this->pastikanPayloadSanitized($payload);
        $context = $this->validasiPayloadDanKonteks(
            $payload,
            $roleTervalidasi
        );

        $token = bin2hex(random_bytes(32));
        $createdAt = now();
        $expiresAt = $createdAt->copy()->addSeconds(self::TTL_SECONDS);
        $cache = $this->cacheRepository();
        $metadata = [
            'owner_id' => $pemilikId,
            'role' => $roleTervalidasi,
            'allowed_aspects' => $context['allowed_aspects'],
            'selected_aspects' => $context['selected_aspects'],
            'survey_id' => $context['survey_id'],
            'survey_status' => $context['survey_status'],
            'created_at' => $createdAt->toIso8601String(),
            'expires_at' => $expiresAt->toIso8601String(),
        ];

        if (! $cache->put(
            $this->cacheKey($token, 'metadata'),
            $metadata,
            $expiresAt
        )) {
            throw new RuntimeException('Snapshot laporan tidak dapat disimpan.');
        }

        if (! $cache->put(
            $this->cacheKey($token, 'payload'),
            $payload,
            $expiresAt
        )) {
            $cache->forget($this->cacheKey($token, 'metadata'));
            throw new RuntimeException('Payload snapshot laporan tidak dapat disimpan.');
        }

        return [
            'token' => $token,
            'payload' => $payload,
        ];
    }

    public function ambilSnapshot(
        string $token,
        int $pemilikId,
        string $roleTervalidasi
    ): array {
        if (
            $pemilikId < 1
            || preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1
        ) {
            throw new HttpException(403, 'Token atau pemilik snapshot tidak valid.');
        }

        $cache = $this->cacheRepository();
        $metadata = $cache->get($this->cacheKey($token, 'metadata'));
        $payload = $cache->get($this->cacheKey($token, 'payload'));

        if (! is_array($metadata) || ! is_array($payload)) {
            $cache->forget($this->cacheKey($token, 'metadata'));
            $cache->forget($this->cacheKey($token, 'payload'));
            throw new HttpException(410, 'Snapshot kedaluwarsa atau tidak tersedia.');
        }

        if ((int) ($metadata['owner_id'] ?? 0) !== $pemilikId) {
            throw new HttpException(403, 'Snapshot tidak dimiliki pengguna ini.');
        }

        if (($metadata['role'] ?? null) !== $roleTervalidasi) {
            throw new HttpException(403, 'Role pengguna berubah sejak pratinjau dibuat.');
        }

        $expiresAt = $metadata['expires_at'] ?? null;
        if (! is_string($expiresAt) || now()->greaterThanOrEqualTo($expiresAt)) {
            $cache->forget($this->cacheKey($token, 'metadata'));
            $cache->forget($this->cacheKey($token, 'payload'));
            throw new HttpException(410, 'Snapshot kedaluwarsa; buat pratinjau ulang.');
        }

        $payloadContext = $this->validasiPayloadDanKonteks(
            $payload,
            $roleTervalidasi
        );

        if (
            $payloadContext['allowed_aspects']
                !== ($metadata['allowed_aspects'] ?? null)
            || $payloadContext['selected_aspects']
                !== ($metadata['selected_aspects'] ?? null)
        ) {
            throw new HttpException(
                403,
                'Otorisasi aspek berubah sejak pratinjau dibuat.'
            );
        }

        if (
            $payloadContext['survey_id'] !== (int) ($metadata['survey_id'] ?? 0)
            || $payloadContext['survey_status'] !== ($metadata['survey_status'] ?? null)
        ) {
            throw new HttpException(
                409,
                'Status atau konteks survei berubah; buat pratinjau ulang.'
            );
        }

        $this->pastikanPayloadSanitized($payload);

        return $payload;
    }

    private function validasiPayloadDanKonteks(
        array $payload,
        string $roleTervalidasi
    ): array {
        $surveyId = filter_var(
            $payload['report']['survey_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        $status = $payload['report']['status'] ?? null;
        $periodSurveyId = filter_var(
            $payload['filters']['period']['survey_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $surveyId === false
            || $periodSurveyId === false
            || $surveyId !== $periodSurveyId
            || ! is_string($status)
        ) {
            throw new HttpException(422, 'Payload laporan tidak memiliki konteks valid.');
        }

        $survey = $this->payloadService->ambilSurveiLaporan($surveyId);
        if ($survey->status !== $status) {
            throw new HttpException(
                409,
                'Status survei berubah; buat pratinjau ulang.'
            );
        }

        $allowedAspects = $this->payloadService->resolveAspekAkses(
            $roleTervalidasi
        );
        $requestedAspects = array_map(
            fn ($aspect) => (int) ($aspect['id'] ?? 0),
            $payload['filters']['aspects'] ?? []
        );
        $selectedAspects = $this->payloadService->validasiAspekDiminta(
            $requestedAspects,
            $allowedAspects
        );

        if (
            ! in_array($status, ['Aktif', 'Selesai'], true)
            || ($payload['report']['type'] ?? null)
                !== ($status === 'Aktif' ? 'temporary' : 'final')
        ) {
            throw new HttpException(403, 'Jenis laporan tidak sesuai status survei.');
        }

        return [
            'survey_id' => (int) $surveyId,
            'survey_status' => $status,
            'allowed_aspects' => $allowedAspects,
            'selected_aspects' => $selectedAspects,
        ];
    }

    private function pastikanPayloadSanitized(array $payload): void
    {
        $walk = function (array $value) use (&$walk): void {
            foreach ($value as $key => $item) {
                if (
                    is_string($key)
                    && in_array(
                        strtolower($key),
                        self::FORBIDDEN_PAYLOAD_KEYS,
                        true
                    )
                ) {
                    throw new HttpException(
                        422,
                        'Payload laporan mengandung field yang dilarang.'
                    );
                }

                if (is_array($item)) {
                    $walk($item);
                }
            }
        };

        $walk($payload);
    }

    private function cacheRepository(): Repository
    {
        $store = (string) config('cache.default');
        $storeConfig = config("cache.stores.{$store}");
        $driver = is_array($storeConfig)
            ? ($storeConfig['driver'] ?? null)
            : null;

        if (
            ! is_array($storeConfig)
            || ! is_string($driver)
            || in_array($driver, ['array', 'null', 'failover', 'session', 'octane'], true)
        ) {
            throw new RuntimeException(
                'Snapshot membutuhkan cache store persisten yang tersedia.'
            );
        }

        if ($driver === 'database') {
            if (empty($storeConfig['connection'])) {
                $storeConfig['connection'] = config('database.default');
            }

            return Cache::build($storeConfig);
        }

        return Cache::store($store);
    }

    private function cacheKey(string $token, string $bagian): string
    {
        return self::PREFIX.hash('sha256', $token).':'.$bagian;
    }
}
