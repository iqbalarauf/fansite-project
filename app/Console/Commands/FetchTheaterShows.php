<?php

namespace App\Console\Commands;

use App\Models\AboutSettings;
use App\Models\ShowTeater;
use App\Models\TheaterReference;
use App\Support\SettingBag;
use App\Support\ShowTeaterNormalizer;
use App\Support\ShowTeaterUnitSongPredictor;
use App\Support\Timezone;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class FetchTheaterShows extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:fetch-theater-shows';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch theater shows data from JKT48Connect API';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // Reset bulanan: hapus reference lama, pertahankan yang dipakai show yang belum lewat.
        $now = Timezone::nowLocal();
        TheaterReference::deleteOldReferences($now->month, $now->year);

        return $this->fetchFromConnect();
    }

    /**
     * Fetch shows from the JKT48Connect API.
     */
    private function fetchFromConnect(): int
    {
        $baseUrl = rtrim((string) config('services.jkt48connect.url'), '/');
        $apiKey = (string) config('services.jkt48connect.key');

        if ($baseUrl === '' || $apiKey === '') {
            $this->error('JKT48Connect API is not configured (JKT48CONNECT_LIVE_URL / JKT48CONNECT_API_KEY).');

            return self::FAILURE;
        }

        $idolShortname = AboutSettings::query()->where('key', 'idol_shortname')->value('value');
        if (! $idolShortname) {
            $this->error('Idol shortname not found in about_settings.');

            return self::FAILURE;
        }

        $payload = $this->fetchFromApi("{$baseUrl}/api/theater", $apiKey);
        if ($payload === null) {
            $this->error('Failed to fetch theater data from JKT48Connect API.');

            return self::FAILURE;
        }

        $shows = $payload['theater'] ?? $payload['data'] ?? [];
        if (! is_array($shows) || $shows === []) {
            $this->error('No theater data found.');

            return self::FAILURE;
        }

        $unitSongPredictions = SettingBag::showTeaterPredictorEnabled()
            ? app(ShowTeaterUnitSongPredictor::class)->mapBySetlist()
            : [];

        foreach ($this->sortShowsByDate($shows) as $show) {
            if (is_array($show)) {
                $this->processShow($show, trim((string) $idolShortname), $unitSongPredictions);
            }
        }

        $this->info('Fetch completed.');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $show
     * @param  array<string, string>  $unitSongPredictions
     */
    private function processShow(array $show, string $idolShortname, array $unitSongPredictions): void
    {
        // Reference code diambil dari id/url, fallback ke reference_code atau link ?code=.
        $referenceCode = $this->extractReferenceCode(
            $show['url'] ?? $show['link'] ?? null,
            $show['reference_code'] ?? $show['id'] ?? null,
        );

        if (! $referenceCode) {
            return;
        }

        $date = $this->normalizeShowDate($show['date'] ?? $show['start_date'] ?? null);
        $title = isset($show['title']) ? trim((string) $show['title']) : '';

        if ($date === null || $title === '') {
            return;
        }

        $alreadySynced = $this->showExists($date, $title);
        $prediction = $unitSongPredictions[$title] ?? null;
        $event = $this->seitansaiEvent($show['seitansai'] ?? null);

        // Reference sudah pernah diproses pada bulan berjalan.
        if (TheaterReference::query()->where('reference_code', $referenceCode)->exists()) {
            if ($alreadySynced) {
                $this->attachReferenceCode($date, $title, $referenceCode, $prediction, $event);
                $this->error('Show terbaru sudah tersinkronisasi');
            }

            return;
        }

        if (! $this->lineupIncludesIdol($show['members'] ?? $show['lineup'] ?? [], $idolShortname)) {
            return;
        }

        // Endpoint lama memakai field type (SHOW/EVENT); endpoint /api/theater tidak mengirimnya.
        if (array_key_exists('type', $show) && $show['type'] !== null && $show['type'] !== 'SHOW') {
            return;
        }

        $this->recordReference($referenceCode);

        if ($alreadySynced) {
            $this->attachReferenceCode($date, $title, $referenceCode, $prediction, $event);
            $this->error('Show terbaru sudah tersinkronisasi');

            return;
        }

        // Hitung dari seluruh baris (termasuk yang ter-soft delete) agar show_id tidak menimpa PK.
        $newShowId = (int) (ShowTeater::withTrashed()->max('show_id') ?? 0) + 1;

        // Unit song: pakai dari API bila ada, jika tidak prediksi dari show terakhir setlist sama.
        $apiUnitSong = $show['unit_song'] ?? null;
        $unitSong = is_string($apiUnitSong) && trim($apiUnitSong) !== ''
            ? trim($apiUnitSong)
            : ($prediction['unit_song'] ?? null);

        $attributes = [
            'show_id' => $newShowId,
            'show_date' => $date,
            'setlist' => $title,
            'unit_song' => $unitSong,
            'reference_code' => $referenceCode,
            'is_scraped_data' => 1,
        ];

        if ($event !== null) {
            $attributes['is_the_show_has_event'] = $event;
        }

        // Center (input manual, tidak ada di API): ikut prediksi bila show sebelumnya center.
        if ($prediction['is_global_center'] ?? false) {
            $attributes['is_global_center'] = 1;
        }

        if ($prediction['is_us_center'] ?? false) {
            $attributes['is_us_center'] = 1;
        }

        ShowTeater::query()->create($attributes);

        app(ShowTeaterNormalizer::class)->syncShow($newShowId);

        $this->info("Saved show: {$newShowId} - {$date} - {$title}");
    }

    /**
     * Isi reference_code, event & center pada show yang sudah ada namun belum terisi.
     *
     * @param  array{unit_song: ?string, is_global_center: bool, is_us_center: bool}|null  $prediction
     */
    private function attachReferenceCode(string $date, string $title, string $referenceCode, ?array $prediction = null, ?string $event = null): void
    {
        $dateSlash = str_replace('-', '/', $date);

        $matchShow = fn () => ShowTeater::withTrashed()
            ->where(function ($query) use ($date, $dateSlash): void {
                $query->where('show_date', $date)->orWhere('show_date', $dateSlash);
            })
            ->where('setlist', $title);

        $matchShow()
            ->whereNull('reference_code')
            ->update(['reference_code' => $referenceCode]);

        // Event diisi hanya bila belum ada nilainya, agar input manual tidak tertimpa.
        if ($event !== null) {
            $matchShow()->whereNull('is_the_show_has_event')->update(['is_the_show_has_event' => $event]);
        }

        // Center diisi hanya bila belum ada nilainya (NULL), agar input manual 0 tidak tertimpa.
        if ($prediction['is_global_center'] ?? false) {
            $matchShow()->whereNull('is_global_center')->update(['is_global_center' => 1]);
        }

        if ($prediction['is_us_center'] ?? false) {
            $matchShow()->whereNull('is_us_center')->update(['is_us_center' => 1]);
        }
    }

    /**
     * Format seitansai menjadi label event "STS {name}" (null bila tidak ada nama valid).
     */
    private function seitansaiEvent(mixed $seitansai): ?string
    {
        if (! is_array($seitansai)) {
            return null;
        }

        $names = [];

        foreach ($seitansai as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $name = isset($entry['name']) ? trim((string) $entry['name']) : '';

            if ($name !== '') {
                $names[] = $name;
            }
        }

        return $names === [] ? null : 'STS '.implode(', ', array_unique($names));
    }

    /**
     * Ubah tanggal API (ISO 8601 atau Y-m-d) menjadi tanggal lokal Y-m-d.
     */
    private function normalizeShowDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Timezone::toLocal(trim($value))?->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Urutkan show dari tanggal paling lama ke paling baru agar show_id mengikuti kronologi.
     *
     * @param  array<int, mixed>  $shows
     * @return array<int, mixed>
     */
    private function sortShowsByDate(array $shows): array
    {
        $keyed = [];

        foreach ($shows as $index => $show) {
            $date = is_array($show)
                ? $this->normalizeShowDate($show['date'] ?? $show['start_date'] ?? null)
                : null;

            $keyed[] = ['index' => $index, 'date' => $date, 'show' => $show];
        }

        usort($keyed, function (array $left, array $right): int {
            if ($left['date'] === null || $right['date'] === null) {
                return $left['date'] === $right['date'] ? $left['index'] <=> $right['index'] : ($left['date'] === null ? 1 : -1);
            }

            return $left['date'] <=> $right['date'] ?: $left['index'] <=> $right['index'];
        });

        return array_values(array_map(fn (array $entry): mixed => $entry['show'], $keyed));
    }

    /**
     * Ambil reference code dari link (mis. ...?code=SH79AC); fallback ke field reference_code.
     *
     * @param  mixed  $link
     * @param  mixed  $fallback
     */
    private function extractReferenceCode($link, $fallback): ?string
    {
        if (is_string($link) && $link !== '') {
            $query = parse_url($link, PHP_URL_QUERY);

            if (is_string($query)) {
                parse_str($query, $params);

                if (isset($params['code']) && is_string($params['code']) && $params['code'] !== '') {
                    return $params['code'];
                }
            }

            // Link berupa kode langsung (tanpa skema/separator).
            if (! str_contains($link, '/') && ! str_contains($link, '?')) {
                return $link;
            }
        }

        return is_string($fallback) && $fallback !== '' ? $fallback : null;
    }

    private function showExists(string $date, string $title): bool
    {
        $dateSlash = str_replace('-', '/', $date);

        return ShowTeater::withTrashed()
            ->where(function ($query) use ($date, $dateSlash): void {
                $query->where('show_date', $date)->orWhere('show_date', $dateSlash);
            })
            ->where('setlist', $title)
            ->exists();
    }

    /**
     * @param  mixed  $lineup
     */
    private function lineupIncludesIdol($lineup, string $idolShortname): bool
    {
        if (! is_array($lineup) || $idolShortname === '') {
            return false;
        }

        foreach ($lineup as $member) {
            if (! is_array($member) || ! isset($member['name'])) {
                continue;
            }

            if (strcasecmp(trim((string) $member['name']), $idolShortname) === 0) {
                return true;
            }
        }

        return false;
    }

    private function recordReference(string $referenceCode): void
    {
        TheaterReference::query()->firstOrCreate(
            ['reference_code' => $referenceCode],
            [
                'month' => Timezone::nowLocal()->month,
                'year' => Timezone::nowLocal()->year,
                'processed_at' => now(),
            ],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchFromApi(string $url, string $apiKey = '', int $retry = 2): ?array
    {
        $headers = ['Accept' => 'application/json'];

        if ($apiKey !== '') {
            $headers['Authorization'] = 'Bearer '.$apiKey;
            $headers['X-API-KEY'] = $apiKey;
        }

        for ($attempt = 1; $attempt <= $retry; $attempt++) {
            $response = Http::withHeaders($headers)->get($url);

            if ($response->successful()) {
                $json = $response->json();

                if (is_array($json)) {
                    return $json;
                }
            }

            if ($attempt < $retry) {
                usleep(500000);
            }
        }

        return null;
    }
}
