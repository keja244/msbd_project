<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GoogleReviewService
{
    private const CACHE_KEY = 'google_reviews_sman2_v2';

    /**
     * Ambil ulasan Google Places API untuk SMA Negeri 2 Medan dengan cache aman.
     * Mendukung Places API (New) maupun Legacy Places API, serta hanya meng-cache hasil sukses.
     *
     * @return array{configured: bool, ok: bool, place_name: ?string, rating: ?float, total_ratings: int, reviews: array<int, array<string, mixed>>, maps_url: string, error_message: ?string}
     */
    public static function fetch(): array
    {
        $apiKey = trim((string) config('services.google_places.api_key', ''));
        $placeId = trim((string) config('services.google_places.place_id', ''));
        $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=SMA+Negeri+2+Medan';

        if ($apiKey === '' || $placeId === '') {
            return [
                'configured' => false,
                'ok' => false,
                'place_name' => null,
                'rating' => null,
                'total_ratings' => 0,
                'reviews' => [],
                'maps_url' => $mapsUrl,
                'error_message' => null,
            ];
        }

        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached) && ! empty($cached['ok'])) {
            return $cached;
        }

        // 1) Coba Places API (New) terlebih dahulu
        $newResult = self::fetchFromPlacesNew($apiKey, $placeId, $mapsUrl);
        if ($newResult['ok']) {
            Cache::put(self::CACHE_KEY, $newResult, 3600);

            return $newResult;
        }

        // 2) Fallback ke Legacy Places API
        $legacyResult = self::fetchFromPlacesLegacy($apiKey, $placeId, $mapsUrl);
        if ($legacyResult['ok']) {
            Cache::put(self::CACHE_KEY, $legacyResult, 3600);

            return $legacyResult;
        }

        return [
            'configured' => true,
            'ok' => false,
            'place_name' => null,
            'rating' => null,
            'total_ratings' => 0,
            'reviews' => [],
            'maps_url' => $mapsUrl,
            'error_message' => $newResult['error_message'] ?? $legacyResult['error_message'] ?? 'Gagal memuat ulasan dari Google Places API.',
        ];
    }

    private static function fetchFromPlacesNew(string $apiKey, string $placeId, string $mapsUrl): array
    {
        try {
            $response = Http::timeout(6)
                ->withHeaders([
                    'X-Goog-Api-Key' => $apiKey,
                    'X-Goog-FieldMask' => 'displayName,rating,userRatingCount,googleMapsUri,reviews',
                ])
                ->get('https://places.googleapis.com/v1/places/' . rawurlencode($placeId), [
                    'languageCode' => 'id',
                ]);

            if (! $response->ok()) {
                $errMsg = $response->json('error.message') ?? ('HTTP ' . $response->status());

                return ['ok' => false, 'error_message' => 'Places API (New): ' . $errMsg];
            }

            $json = $response->json();
            $reviews = collect($json['reviews'] ?? [])
                ->take(6)
                ->map(fn (array $r): array => [
                    'author_name' => (string) ($r['authorAttribution']['displayName'] ?? 'Pengunjung'),
                    'rating' => (int) ($r['rating'] ?? 5),
                    'relative_time' => (string) ($r['relativePublishTimeDescription'] ?? ''),
                    'text' => (string) ($r['text']['text'] ?? $r['originalText']['text'] ?? ''),
                    'profile_photo_url' => filter_var($r['authorAttribution']['photoUri'] ?? '', FILTER_VALIDATE_URL) ?: null,
                ])
                ->all();

            return [
                'configured' => true,
                'ok' => true,
                'place_name' => (string) ($json['displayName']['text'] ?? 'SMA Negeri 2 Medan'),
                'rating' => isset($json['rating']) ? (float) $json['rating'] : null,
                'total_ratings' => (int) ($json['userRatingCount'] ?? 0),
                'reviews' => $reviews,
                'maps_url' => filter_var($json['googleMapsUri'] ?? '', FILTER_VALIDATE_URL) ?: $mapsUrl,
                'error_message' => null,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error_message' => 'Koneksi Google Places API gagal: ' . $e->getMessage()];
        }
    }

    private static function fetchFromPlacesLegacy(string $apiKey, string $placeId, string $mapsUrl): array
    {
        try {
            $response = Http::timeout(6)->get('https://maps.googleapis.com/maps/api/place/details/json', [
                'place_id' => $placeId,
                'fields' => 'name,rating,user_ratings_total,reviews,url',
                'language' => 'id',
                'key' => $apiKey,
            ]);

            if (! $response->ok()) {
                return ['ok' => false, 'error_message' => 'Places API (Legacy): HTTP ' . $response->status()];
            }

            $json = $response->json();
            if (($json['status'] ?? '') !== 'OK' || empty($json['result'])) {
                $status = (string) ($json['status'] ?? 'UNKNOWN');
                $detail = (string) ($json['error_message'] ?? '');

                return ['ok' => false, 'error_message' => trim("Places API ({$status}): {$detail}")];
            }

            $result = $json['result'];
            $reviews = collect($result['reviews'] ?? [])
                ->take(6)
                ->map(fn (array $r): array => [
                    'author_name' => (string) ($r['author_name'] ?? 'Pengunjung'),
                    'rating' => (int) ($r['rating'] ?? 5),
                    'relative_time' => (string) ($r['relative_time_description'] ?? ''),
                    'text' => (string) ($r['text'] ?? ''),
                    'profile_photo_url' => filter_var($r['profile_photo_url'] ?? '', FILTER_VALIDATE_URL) ?: null,
                ])
                ->all();

            return [
                'configured' => true,
                'ok' => true,
                'place_name' => (string) ($result['name'] ?? 'SMA Negeri 2 Medan'),
                'rating' => isset($result['rating']) ? (float) $result['rating'] : null,
                'total_ratings' => (int) ($result['user_ratings_total'] ?? 0),
                'reviews' => $reviews,
                'maps_url' => filter_var($result['url'] ?? '', FILTER_VALIDATE_URL) ?: $mapsUrl,
                'error_message' => null,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error_message' => 'Koneksi Google Places API gagal: ' . $e->getMessage()];
        }
    }
}
