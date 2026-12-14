<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class UploadGambar
{
    /**
     * Simpan gambar dari file upload atau path/URL yang aman.
     * Prioritas: file upload baru > input path/URL baru > fallback nilai lama.
     */
    public static function simpan(
        Request $request,
        string $folder,
        string $fileField = 'gambar',
        string $urlField = 'gambar_url',
        ?string $fallback = null
    ): ?string {
        if ($request->hasFile($fileField) && $request->file($fileField)->isValid()) {
            $file = $request->file($fileField);
            $dir = public_path('uploads/' . trim($folder, '/'));
            if (! File::exists($dir)) {
                File::makeDirectory($dir, 0755, true);
            }

            $base = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $safeBase = preg_replace('/[^A-Za-z0-9_-]/', '_', $base) ?: 'gambar';
            $nama = time() . '_' . Str::lower(Str::random(6)) . '_' . substr($safeBase, 0, 60) . '.' . $ext;
            $file->move($dir, $nama);

            return 'uploads/' . trim($folder, '/') . '/' . $nama;
        }

        if ($request->exists($urlField)) {
            $raw = trim((string) $request->input($urlField, ''));
            if ($raw === '') {
                return $fallback;
            }

            $sanitized = self::sanitizePathOrUrl($raw);
            if ($sanitized !== null) {
                return $sanitized;
            }
        }

        return $fallback;
    }

    /**
     * Validasi path lokal atau URL eksternal agar bebas path traversal & XSS scheme.
     */
    public static function sanitizePathOrUrl(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = trim(str_replace(["\0", '\\'], ['', '/'], $value));
        if ($clean === '' || str_contains($clean, '..')) {
            return null;
        }

        if (preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:/', $clean)) {
            $scheme = strtolower((string) parse_url($clean, PHP_URL_SCHEME));
            if (! in_array($scheme, ['http', 'https'], true)) {
                return null;
            }

            return $clean;
        }

        return ltrim($clean, '/');
    }

    /**
     * Resolve path gambar untuk ditampilkan di tag <img>.
     */
    public static function resolveUrl(?string $path, string $default = 'images/slide1.jpeg'): string
    {
        $clean = self::sanitizePathOrUrl($path);
        if ($clean === null || $clean === '') {
            return asset($default);
        }

        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }

        return asset($clean);
    }
}
