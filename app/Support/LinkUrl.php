<?php

namespace App\Support;

final class LinkUrl
{
    /**
     * URL eksternal (http/https) atau path internal yang diawali "/".
     */
    public static function isValid(?string $url): bool
    {
        $url = trim((string) $url);

        if ($url === '' || preg_match('/\s/', $url) === 1) {
            return false;
        }

        if (str_starts_with($url, '/')) {
            return ! str_starts_with($url, '//') && strlen($url) > 1;
        }

        if (str_starts_with($url, '#')) {
            return strlen($url) > 1;
        }

        if (preg_match('#^https?://#i', $url) !== 1) {
            return false;
        }

        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    public static function isExternal(?string $url): bool
    {
        return preg_match('#^https?://#i', trim((string) $url)) === 1;
    }
}
