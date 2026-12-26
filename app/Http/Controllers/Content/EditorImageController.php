<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;
use App\Support\ImageOptimizer;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class EditorImageController extends Controller
{
    private const MAX_IMAGE_BYTES = 5 * 1024 * 1024;

    private const MAX_REMOTE_IMAGE_DIMENSION = 8000;

    private const MAX_REMOTE_REDIRECTS = 3;

    /**
     * @var array<int, string>
     */
    private const REMOTE_IMAGE_EXTENSIONS = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_GIF => 'gif',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_BMP => 'bmp',
    ];

    /**
     * Unggah gambar dari rich text editor dan kembalikan URL publiknya.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'image' => ['required', 'image', 'max:5120', 'dimensions:max_width=8000,max_height=8000'],
        ], [
            'image.required' => 'Gambar wajib diunggah.',
            'image.image' => 'Berkas harus berupa gambar.',
            'image.max' => 'Ukuran gambar maksimal 5MB.',
        ]);

        return $this->storeImage($validated['image']);
    }

    /**
     * Impor gambar dari URL eksternal (mis. hasil copy-paste gambar dari web)
     * lalu simpan ke storage publik agar tidak bergantung pada host sumber.
     */
    public function importRemote(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'image_url' => ['required', 'string', 'max:2048'],
        ], [
            'image_url.required' => 'URL gambar wajib diisi.',
            'image_url.max' => 'URL gambar terlalu panjang.',
        ]);

        $tempPath = null;

        try {
            $body = $this->downloadRemoteImage(trim($validated['image_url']));
            [$file, $tempPath] = $this->makeUploadedFileFromRemoteContent($body);

            return $this->storeImage($file);
        } finally {
            if ($tempPath !== null && is_file($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    private function storeImage(UploadedFile $file): JsonResponse
    {
        try {
            $path = ImageOptimizer::store($file, 'content/editor');
        } catch (Throwable $exception) {
            Log::error('Gagal menyimpan gambar dari editor.', [
                'directory' => 'content/editor',
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Gagal menyimpan gambar. Silakan hubungi administrator.',
            ], 500);
        }

        if (! Storage::disk('public')->exists($path)) {
            Log::error('Gambar editor tidak ditemukan setelah disimpan.', ['path' => $path]);

            return response()->json([
                'message' => 'Gagal menyimpan gambar. Silakan hubungi administrator.',
            ], 500);
        }

        return response()->json([
            'url' => Storage::disk('public')->url($path),
        ]);
    }

    private function downloadRemoteImage(string $url): string
    {
        $currentUrl = $url;

        for ($hop = 0; $hop <= self::MAX_REMOTE_REDIRECTS; $hop++) {
            $this->assertSafeRemoteImageUrl($currentUrl);

            try {
                $response = Http::withOptions([
                    'allow_redirects' => false,
                    'stream' => true,
                ])->withHeaders([
                    'Accept' => 'image/avif,image/webp,image/png,image/jpeg,image/gif,image/*;q=0.8',
                    'User-Agent' => 'FANSIGHT-Editor/1.0',
                ])->connectTimeout(5)->timeout(15)->get($currentUrl);
            } catch (Throwable) {
                throw ValidationException::withMessages([
                    'image_url' => 'Gagal mengambil gambar dari URL.',
                ]);
            }

            if (in_array($response->status(), [301, 302, 303, 307, 308], true)) {
                $location = trim((string) $response->header('Location'));

                if ($location === '' || $hop === self::MAX_REMOTE_REDIRECTS) {
                    throw ValidationException::withMessages([
                        'image_url' => 'URL gambar terlalu banyak melakukan redirect.',
                    ]);
                }

                $currentUrl = $this->resolveRedirectUrl($currentUrl, $location);

                continue;
            }

            if (! $response->successful()) {
                throw ValidationException::withMessages([
                    'image_url' => 'URL gambar tidak dapat diakses.',
                ]);
            }

            $declaredLength = $response->header('Content-Length');

            if (is_numeric($declaredLength) && (int) $declaredLength > self::MAX_IMAGE_BYTES) {
                throw ValidationException::withMessages([
                    'image_url' => 'Ukuran gambar dari URL melebihi 5MB.',
                ]);
            }

            return $this->readResponseBodyWithLimit($response);
        }

        throw ValidationException::withMessages([
            'image_url' => 'URL gambar terlalu banyak melakukan redirect.',
        ]);
    }

    /**
     * Pastikan URL yang akan diunduh server mengarah ke host publik (bukan
     * jaringan internal/loopback) untuk mencegah SSRF.
     */
    private function assertSafeRemoteImageUrl(string $url): void
    {
        $parts = parse_url($url);

        if (! is_array($parts)) {
            throw ValidationException::withMessages(['image_url' => 'URL gambar tidak valid.']);
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true)) {
            throw ValidationException::withMessages(['image_url' => 'URL gambar harus menggunakan http atau https.']);
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw ValidationException::withMessages(['image_url' => 'URL gambar tidak valid.']);
        }

        $host = rtrim(strtolower(trim((string) ($parts['host'] ?? ''), '[]')), '.');

        if ($host === '') {
            throw ValidationException::withMessages(['image_url' => 'URL gambar tidak valid.']);
        }

        $ips = $this->resolveHostIps($host);

        if ($ips === []) {
            throw ValidationException::withMessages(['image_url' => 'Host gambar tidak dapat ditemukan.']);
        }

        foreach ($ips as $ip) {
            if (! $this->isPublicIp($ip)) {
                throw ValidationException::withMessages([
                    'image_url' => 'URL gambar mengarah ke alamat internal dan tidak diizinkan.',
                ]);
            }
        }
    }

    /**
     * @return array<int, string>
     */
    private function resolveHostIps(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }

        if (function_exists('idn_to_ascii')) {
            $asciiHost = idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);

            if (is_string($asciiHost) && $asciiHost !== '') {
                $host = $asciiHost;
            }
        }

        $ips = [];

        if (function_exists('dns_get_record')) {
            $records = @dns_get_record($host, DNS_A | DNS_AAAA);

            if (is_array($records)) {
                foreach ($records as $record) {
                    if (! empty($record['ip']) && is_string($record['ip'])) {
                        $ips[] = $record['ip'];
                    }

                    if (! empty($record['ipv6']) && is_string($record['ipv6'])) {
                        $ips[] = $record['ipv6'];
                    }
                }
            }
        }

        if ($ips === []) {
            $resolved = @gethostbynamel($host);

            if (is_array($resolved)) {
                $ips = $resolved;
            }
        }

        return array_values(array_unique($ips));
    }

    private function isPublicIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            $packed = @inet_pton($ip);

            if ($packed !== false && strlen($packed) === 16
                && substr($packed, 0, 10) === str_repeat("\0", 10)
                && substr($packed, 10, 2) === "\xff\xff") {
                $mappedIpv4 = inet_ntop(substr($packed, 12, 4));

                if (is_string($mappedIpv4)) {
                    $ip = $mappedIpv4;
                }
            }
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            $long = ip2long($ip);

            if ($long === false) {
                return false;
            }

            // CGNAT 100.64.0.0/10 tidak ditandai sebagai privat/reserved oleh flag PHP.
            if ($long >= ip2long('100.64.0.0') && $long <= ip2long('100.127.255.255')) {
                return false;
            }
        }

        return true;
    }

    private function readResponseBodyWithLimit(Response $response): string
    {
        $stream = $response->toPsrResponse()->getBody();
        $body = '';

        try {
            while (! $stream->eof()) {
                $chunk = $stream->read(8192);

                if ($chunk === '') {
                    break;
                }

                $body .= $chunk;

                if (strlen($body) > self::MAX_IMAGE_BYTES) {
                    throw ValidationException::withMessages([
                        'image_url' => 'Ukuran gambar dari URL melebihi 5MB.',
                    ]);
                }
            }
        } finally {
            $stream->close();
        }

        if ($body === '') {
            throw ValidationException::withMessages([
                'image_url' => 'Gambar dari URL kosong atau tidak dapat dibaca.',
            ]);
        }

        return $body;
    }

    /**
     * @return array{0: UploadedFile, 1: string}
     */
    private function makeUploadedFileFromRemoteContent(string $body): array
    {
        $info = @getimagesizefromstring($body);

        if ($info === false) {
            throw ValidationException::withMessages([
                'image_url' => 'Konten dari URL bukan gambar yang valid.',
            ]);
        }

        $type = $info[2] ?? null;
        $extension = is_int($type) ? (self::REMOTE_IMAGE_EXTENSIONS[$type] ?? null) : null;

        if ($extension === null) {
            throw ValidationException::withMessages([
                'image_url' => 'Format gambar dari URL tidak didukung.',
            ]);
        }

        $width = (int) ($info[0] ?? 0);
        $height = (int) ($info[1] ?? 0);

        if ($width <= 0 || $height <= 0 || $width > self::MAX_REMOTE_IMAGE_DIMENSION || $height > self::MAX_REMOTE_IMAGE_DIMENSION) {
            throw ValidationException::withMessages([
                'image_url' => 'Dimensi gambar dari URL melebihi batas 8000x8000 piksel.',
            ]);
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'fansight-editor-');

        if ($tempPath === false || file_put_contents($tempPath, $body) === false) {
            if ($tempPath !== false && is_file($tempPath)) {
                @unlink($tempPath);
            }

            throw ValidationException::withMessages([
                'image_url' => 'Gagal menyiapkan gambar untuk diunggah.',
            ]);
        }

        $file = new UploadedFile(
            $tempPath,
            'remote-image.'.$extension,
            image_type_to_mime_type($type),
            null,
            true,
        );

        return [$file, $tempPath];
    }

    private function resolveRedirectUrl(string $baseUrl, string $location): string
    {
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $location) === 1) {
            return $location;
        }

        $base = parse_url($baseUrl);

        if (! is_array($base) || empty($base['scheme']) || empty($base['host'])) {
            return $location;
        }

        $scheme = (string) $base['scheme'];
        $authority = $scheme.'://'.$base['host'].(isset($base['port']) ? ':'.$base['port'] : '');

        if (str_starts_with($location, '//')) {
            return $scheme.':'.$location;
        }

        if (str_starts_with($location, '/')) {
            return $authority.$location;
        }

        $basePath = (string) ($base['path'] ?? '/');
        $directory = substr($basePath, 0, (int) strrpos($basePath, '/') + 1);

        if ($directory === '') {
            $directory = '/';
        }

        return $authority.$directory.$location;
    }
}
