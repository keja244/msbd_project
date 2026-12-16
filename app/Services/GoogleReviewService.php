<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GoogleReviewService
{
    /**
     * Ambil ulasan Google Places API untuk SMA Negeri 2 Medan dengan cache aman.
     *
     * @return array{configured: bool, ok: bool, rating: ?float, total_ratings: int, reviews: array<int, array<string, mixed>>, maps_url: string}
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
                'rating' => null,
                'total_ratings' => 0,
                'reviews' => [],
                'maps_url' => $mapsUrl,
            ];
        }

        return Cache::remember('google_reviews_sman2_v1', 3600, function () use ($apiKey, $placeId, $mapsUrl): array {
            try {
                $response = Http::timeout(5)->get('https://maps.googleapis.com/maps/api/place/details/json', [
                    'place_id' => $placeId,
                    'fields' => 'name,rating,user_ratings_total,reviews,url',
                    'language' => 'id',
                    'key' => $apiKey,
                ]);

                if (! $response->ok()) {
                    return [
                        'configured' => true,
                        'ok' => false,
                        'rating' => null,
                        'total_ratings' => 0,
                        'reviews' => [],
                        'maps_url' => $mapsUrl,
                    ];
                }

                $json = $response->json();
                if (($json['status'] ?? '') !== 'OK' || empty($json['result'])) {
                    return [
                        'configured' => true,
                        'ok' => false,
                        'rating' => null,
                        'total_ratings' => 0,
                        'reviews' => [],
                        'maps_url' => $mapsUrl,
                    ];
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
                    'rating' => isset($result['rating']) ? (float) $result['rating'] : null,
                    'total_ratings' => (int) ($result['user_ratings_total'] ?? 0),
                    'reviews' => $reviews,
                    'maps_url' => filter_var($result['url'] ?? '', FILTER_VALIDATE_URL) ?: $mapsUrl,
                ];
            } catch (\Throwable) {
                return [
                    'configured' => true,
                    'ok' => false,
                    'rating' => null,
                    'total_ratings' => 0,
                    'reviews' => [],
                    'maps_url' => $mapsUrl,
                ];
            }
        });
    }
}
