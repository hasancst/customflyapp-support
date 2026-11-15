<?php

namespace App\Inti;

class MediaHelper
{
    private static array $dimCache = [];

    /**
     * Kembalikan URL versi .webp jika file .webp lokal tersedia di public/.
     */
    public static function webpUrl(string $url): string
    {
        if ($url === '' || str_ends_with(strtolower($url), '.webp')) {
            return $url;
        }

        $rel = self::toPublicRelativePath($url);
        if ($rel === null) {
            return $url;
        }

        $webpRel = preg_replace('/\.(png|jpe?g)$/i', '.webp', $rel);
        if ($webpRel && $webpRel !== $rel && is_file(public_path($webpRel))) {
            return '/' . ltrim($webpRel, '/');
        }

        return $url;
    }

    /**
     * Ambil [width, height] gambar lokal untuk mencegah CLS.
     */
    public static function dimensions(string $url): array
    {
        $rel = self::toPublicRelativePath($url);
        if ($rel === null) {
            return [null, null];
        }

        if (isset(self::$dimCache[$rel])) {
            return self::$dimCache[$rel];
        }

        $full = public_path($rel);
        $info = is_file($full) ? @getimagesize($full) : false;
        self::$dimCache[$rel] = $info ? [(int) $info[0], (int) $info[1]] : [null, null];

        return self::$dimCache[$rel];
    }

    private static function toPublicRelativePath(string $url): ?string
    {
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            $host = parse_url($url, PHP_URL_HOST);
            $appHost = parse_url(config('app.url'), PHP_URL_HOST);
            if ($host && $appHost && strcasecmp($host, $appHost) !== 0) {
                return null;
            }
            $path = (string) parse_url($url, PHP_URL_PATH);
        } else {
            $path = $url;
        }

        return ltrim($path, '/');
    }
}

