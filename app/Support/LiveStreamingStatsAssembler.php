<?php

namespace App\Support;

use App\Models\LiveStreaming;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Ringkasan statistik live streaming untuk dashboard admin.
 *
 * Semua angka mengikuti filter periode yang sama dengan dashboard utama
 * (All, 7 Hari, Bulanan, Kuartal, 6 Bulan, 1 Tahun).
 */
final class LiveStreamingStatsAssembler
{
    private const ALLOWED_PERIODS = ['all', '7days', 'monthly', 'quarter', '6months', 'yearly'];

    private const CACHE_SECONDS = 300;

    private const LEADERBOARD_LIMIT = 10;

    /**
     * @var array<string, string>
     */
    private const DONOR_SEGMENTS = [
        'core' => 'Donatur inti',
        'potential' => 'Donatur potensial',
        'promising' => 'Baru menjanjikan',
        'care' => 'Perlu dijaga',
        'loyal_small' => 'Setia (nilai kecil)',
        'win_back' => 'Win-back',
        'one_time' => 'Sekali lewat',
        'other' => 'Lainnya',
    ];

    /**
     * Platform yang dikenal oleh tabel live_streaming.
     *
     * @var array<int, string>
     */
    private const PLATFORMS = ['IDN App', 'Showroom'];

    /**
     * @return array<string, mixed>
     */
    public function assemble(Request $request): array
    {
        $period = (string) $request->get('period', 'all');
        $normalizeGifters = $request->get('normalize_gifters') === '1';
        $donorSegment = (string) $request->get('donor_segment', 'all');

        if (! in_array($period, self::ALLOWED_PERIODS, true)) {
            $period = 'all';
        }

        if ($donorSegment !== 'all' && ! array_key_exists($donorSegment, self::DONOR_SEGMENTS)) {
            $donorSegment = 'all';
        }

        [$dateFrom, $dateTo] = $this->resolveRange($period);

        $stats = Cache::remember(
            "live_streaming_stats_v2_{$dateFrom->toDateString()}_{$dateTo->toDateString()}_".(int) $normalizeGifters,
            self::CACHE_SECONDS,
            fn (): array => $this->build($dateFrom, $dateTo, $normalizeGifters),
        );

        $donorInsights = $stats['donorInsights'];
        $filteredDonors = array_values(array_filter(
            $donorInsights['donors'],
            fn (array $donor): bool => $donorSegment === 'all' || $donor['segment_key'] === $donorSegment,
        ));
        $donorInsights['selected_segment'] = $donorSegment;
        $donorInsights['filtered_donors'] = $filteredDonors;
        $donorInsights['filtered_count'] = count($filteredDonors);
        $donorInsights['filtered_total_gold'] = array_sum(array_column($filteredDonors, 'total_gold'));
        unset($donorInsights['donors']);
        $stats['donorInsights'] = $donorInsights;

        return array_merge($stats, [
            'period' => $period,
            'periodLabel' => $this->periodLabel($period),
            'periodFrom' => $dateFrom,
            'periodTo' => $dateTo,
            'normalizeGifters' => $normalizeGifters,
            'donorSegment' => $donorSegment,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function build(CarbonInterface $dateFrom, CarbonInterface $dateTo, bool $normalizeGifters): array
    {
        $lives = LiveStreaming::query()
            ->whereBetween('live_date', [$dateFrom->toDateString(), $dateTo->toDateString()])
            ->get();

        $durations = $this->numericValues($lives->pluck('duration'));
        $giftCounts = $this->numericValues($lives->pluck('gift_count'));

        $platformStats = [];

        foreach (self::PLATFORMS as $platform) {
            $platformLives = $lives->where('platform', $platform);
            $platformDurations = $this->numericValues($platformLives->pluck('duration'));
            $platformGiftCounts = $this->numericValues($platformLives->pluck('gift_count'));
            $gifts = $this->aggregateGifts($platformLives);

            $platformStats[$platform] = [
                'name' => $platform,
                'count' => $platformLives->count(),
                'duration' => array_sum($platformDurations),
                'avg_duration' => $this->average($platformDurations),
                'gift_total' => array_sum($platformGiftCounts),
                'gift_avg' => $this->average($platformGiftCounts),
                'gift_median' => $this->median($platformGiftCounts),
                'gold_total' => (int) $platformLives->sum('total_gold'),
                'top_gift' => $gifts[0] ?? null,
                'gifts' => $gifts,
            ];
        }

        $giftTypes = $this->aggregateGifts($lives);
        $topGifters = $this->aggregateTopGifters($lives, $normalizeGifters);

        return [
            'totalLives' => $lives->count(),
            'totalDuration' => array_sum($durations),
            'avgDuration' => $this->average($durations),
            'totalGifts' => array_sum($giftCounts),
            'totalGold' => (int) $lives->sum('total_gold'),
            'durationStats' => [
                'avg' => $this->average($durations),
                'median' => $this->median($durations),
                'min' => $durations === [] ? null : min($durations),
                'max' => $durations === [] ? null : max($durations),
            ],
            'giftStats' => [
                'avg' => $this->average($giftCounts),
                'median' => $this->median($giftCounts),
            ],
            'platformStats' => $platformStats,
            'leaderboard' => array_slice($topGifters, 0, self::LEADERBOARD_LIMIT),
            'donorInsights' => $this->donorInsights($topGifters),
            'dayStats' => $this->dayStats($lives),
            'hourStats' => $this->hourStats($lives),
            'topGift' => $giftTypes[0] ?? null,
            'giftTypes' => $giftTypes,
        ];
    }

    /**
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    private function resolveRange(string $period): array
    {
        $now = Timezone::nowLocal();

        return match ($period) {
            'monthly' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'quarter' => [$now->copy()->firstOfQuarter(), $now->copy()->lastOfQuarter()],
            '6months' => [$now->copy()->subMonths(6)->startOfDay(), $now->copy()->endOfDay()],
            'yearly' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            '7days' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            default => $this->resolveAllRange(),
        };
    }

    /**
     * Rentang "All" mengikuti data live yang tersedia, bukan data show/event.
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    private function resolveAllRange(): array
    {
        $first = LiveStreaming::query()->min('live_date');
        $last = LiveStreaming::query()->max('live_date');

        if (! $first || ! $last) {
            $today = Timezone::nowLocal();

            return [$today->copy()->startOfDay(), $today->copy()->endOfDay()];
        }

        return [
            Carbon::parse((string) $first)->startOfDay(),
            Carbon::parse((string) $last)->endOfDay(),
        ];
    }

    private function periodLabel(string $period): string
    {
        return match ($period) {
            '7days' => '7 Hari',
            'monthly' => 'Bulanan',
            'quarter' => 'Kuartal',
            '6months' => '6 Bulan',
            'yearly' => '1 Tahun',
            default => 'All',
        };
    }

    /**
     * @param  Collection<int, mixed>  $values
     * @return array<int, int>
     */
    private function numericValues(Collection $values): array
    {
        return $values
            ->filter(fn (mixed $value): bool => is_numeric($value))
            ->map(fn (mixed $value): int => (int) $value)
            ->values()
            ->all();
    }

    /**
     * @param  array<int, int>  $values
     */
    private function average(array $values): ?float
    {
        return $values === [] ? null : (float) (array_sum($values) / count($values));
    }

    /**
     * @param  array<int, int>  $values
     */
    private function median(array $values): ?float
    {
        $count = count($values);

        if ($count === 0) {
            return null;
        }

        sort($values);
        $middle = intdiv($count, 2);

        return $count % 2 === 1
            ? (float) $values[$middle]
            : (float) (($values[$middle - 1] + $values[$middle]) / 2);
    }

    /**
     * Gabungkan top_senders dari semua live agar dapat dianalisis per supporter.
     *
     * @param  Collection<int, LiveStreaming>  $lives
     * @return array<int, array{name: string, avatar: ?string, total_gold: int, lives: int, best_gold: int, first_seen: ?string, last_seen: ?string, recent_90_gold: int}>
     */
    private function aggregateTopGifters(Collection $lives, bool $normalizeNames): array
    {
        $normalizationCollisions = $normalizeNames ? $this->normalizationCollisions($lives) : [];
        $aggregated = [];
        $recent90Start = Timezone::nowLocal()->startOfDay()->subDays(89)->toDateString();

        foreach ($lives as $live) {
            $liveDate = $live->live_date?->toDateString();

            foreach (($live->top_senders ?? []) as $sender) {
                if (! is_array($sender)) {
                    continue;
                }

                $name = trim((string) ($sender['name'] ?? ''));

                if ($name === '') {
                    continue;
                }

                $key = $normalizeNames ? $this->normalizedGifterName($name) : mb_strtolower($name);

                if ($key === '') {
                    $key = 'raw:'.mb_strtolower($name);
                }

                if (isset($normalizationCollisions[$key])) {
                    $key .= '|'.mb_strtolower($name);
                }

                $gold = (int) ($sender['total_gold'] ?? 0);

                $aggregated[$key] ??= [
                    'name' => $name,
                    'avatar' => null,
                    'total_gold' => 0,
                    'lives' => 0,
                    'best_gold' => 0,
                    'first_seen' => $liveDate,
                    'last_seen' => $liveDate,
                    'recent_90_gold' => 0,
                ];

                $aggregated[$key]['total_gold'] += $gold;
                $aggregated[$key]['lives']++;
                $aggregated[$key]['best_gold'] = max($aggregated[$key]['best_gold'], $gold);

                if ($liveDate !== null) {
                    $aggregated[$key]['first_seen'] = $aggregated[$key]['first_seen'] === null
                        ? $liveDate
                        : min($aggregated[$key]['first_seen'], $liveDate);
                    $aggregated[$key]['last_seen'] = $aggregated[$key]['last_seen'] === null
                        ? $liveDate
                        : max($aggregated[$key]['last_seen'], $liveDate);

                    if ($liveDate >= $recent90Start) {
                        $aggregated[$key]['recent_90_gold'] += $gold;
                    }
                }

                if ($aggregated[$key]['avatar'] === null && filled($sender['avatar'] ?? null)) {
                    $aggregated[$key]['avatar'] = (string) $sender['avatar'];
                }
            }
        }

        usort(
            $aggregated,
            fn (array $left, array $right): int => $right['total_gold'] <=> $left['total_gold'],
        );

        return array_values($aggregated);
    }

    /**
     * @param  Collection<int, LiveStreaming>  $lives
     * @return array<string, true>
     */
    private function normalizationCollisions(Collection $lives): array
    {
        $collisions = [];

        foreach ($lives as $live) {
            $variantsByNormalizedName = [];

            foreach (($live->top_senders ?? []) as $sender) {
                if (! is_array($sender)) {
                    continue;
                }

                $name = trim((string) ($sender['name'] ?? ''));
                $normalizedName = $this->normalizedGifterName($name);

                if ($name !== '' && $normalizedName !== '') {
                    $variantsByNormalizedName[$normalizedName][mb_strtolower($name)] = true;
                }
            }

            foreach ($variantsByNormalizedName as $normalizedName => $variants) {
                if (count($variants) > 1) {
                    $collisions[$normalizedName] = true;
                }
            }
        }

        return $collisions;
    }

    private function normalizedGifterName(string $name): string
    {
        $normalizedName = preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower(trim($name)));

        return $normalizedName ?? '';
    }

    /**
     * @param  array<int, array{name: string, avatar: ?string, total_gold: int, lives: int, best_gold: int, first_seen: ?string, last_seen: ?string, recent_90_gold: int}>  $topGifters
     * @return array<string, mixed>
     */
    private function donorInsights(array $topGifters): array
    {
        $segments = [];

        foreach (self::DONOR_SEGMENTS as $key => $label) {
            $segments[$key] = [
                'key' => $key,
                'label' => $label,
                'count' => 0,
                'total_gold' => 0,
            ];
        }

        $today = Timezone::nowLocal()->startOfDay();
        $supporters = [];

        foreach ($topGifters as $gifter) {
            $daysSinceLast = $gifter['last_seen'] === null
                ? null
                : (int) Carbon::parse($gifter['last_seen'])->startOfDay()->diffInDays($today);
            $daysSinceFirst = $gifter['first_seen'] === null
                ? null
                : (int) Carbon::parse($gifter['first_seen'])->startOfDay()->diffInDays($today);
            $averageGold = $gifter['lives'] > 0 ? $gifter['total_gold'] / $gifter['lives'] : 0;
            $recentGoldShare = $gifter['total_gold'] > 0
                ? $gifter['recent_90_gold'] / $gifter['total_gold']
                : 0;

            $segment = match (true) {
                $gifter['total_gold'] >= 10000 && $daysSinceLast !== null && $daysSinceLast <= 30 => 'core',
                $daysSinceLast !== null && $daysSinceLast <= 30
                    && $gifter['lives'] >= 6
                    && $gifter['total_gold'] >= 2000 => 'potential',
                $daysSinceFirst !== null && $daysSinceFirst <= 60
                    && $gifter['lives'] >= 3
                    && $gifter['total_gold'] >= 1000 => 'promising',
                $gifter['total_gold'] >= 3000
                    && $gifter['lives'] >= 5
                    && (($daysSinceLast !== null && $daysSinceLast > 30) || $recentGoldShare < 0.15) => 'care',
                $daysSinceLast !== null && $daysSinceLast <= 30
                    && $gifter['lives'] >= 15
                    && $averageGold < 100 => 'loyal_small',
                $daysSinceLast !== null && $daysSinceLast > 90 && $gifter['total_gold'] >= 1500 => 'win_back',
                $gifter['lives'] === 1 => 'one_time',
                default => 'other',
            };

            $supporters[] = [
                ...$gifter,
                'average_gold' => $averageGold,
                'days_since_last' => $daysSinceLast,
                'segment_key' => $segment,
                'segment' => self::DONOR_SEGMENTS[$segment],
            ];

            $segments[$segment]['count']++;
            $segments[$segment]['total_gold'] += $gifter['total_gold'];
        }

        $potentialDonors = array_values(array_filter(
            $supporters,
            fn (array $supporter): bool => $supporter['segment_key'] === 'potential',
        ));

        return [
            'supporter_count' => count($supporters),
            'repeat_supporters' => count(array_filter(
                $supporters,
                fn (array $supporter): bool => $supporter['lives'] >= 2,
            )),
            'active_supporters' => count(array_filter(
                $supporters,
                fn (array $supporter): bool => $supporter['days_since_last'] !== null
                    && $supporter['days_since_last'] <= 30,
            )),
            'potential_count' => $segments['potential']['count'],
            'potential_gold' => $segments['potential']['total_gold'],
            'top_potential_donors' => array_slice($potentialDonors, 0, 5),
            'donors' => $supporters,
            'segments' => array_values($segments),
        ];
    }

    /**
     * Gabungkan daftar gift dari setiap live menjadi statistik per jenis gift.
     *
     * @param  Collection<int, LiveStreaming>  $lives
     * @return array<int, array{name: string, image_url: ?string, count: int, total_gold: int, sessions: int}>
     */
    private function aggregateGifts(Collection $lives): array
    {
        $aggregated = [];

        foreach ($lives as $live) {
            foreach (($live->gifts ?? []) as $gift) {
                if (! is_array($gift)) {
                    continue;
                }

                $name = trim((string) ($gift['name'] ?? ''));

                if ($name === '') {
                    continue;
                }

                $key = mb_strtolower($name);
                $count = (int) ($gift['count'] ?? 0);
                $totalGold = (int) ($gift['total_gold'] ?? 0);

                if ($totalGold === 0 && isset($gift['gold_per_unit'])) {
                    $totalGold = (int) $gift['gold_per_unit'] * $count;
                }

                $aggregated[$key] ??= [
                    'name' => $name,
                    'image_url' => null,
                    'count' => 0,
                    'total_gold' => 0,
                    'sessions' => 0,
                ];

                $aggregated[$key]['count'] += $count;
                $aggregated[$key]['total_gold'] += $totalGold;
                $aggregated[$key]['sessions']++;

                if ($aggregated[$key]['image_url'] === null && filled($gift['image_url'] ?? null)) {
                    $aggregated[$key]['image_url'] = (string) $gift['image_url'];
                }
            }
        }

        usort(
            $aggregated,
            fn (array $left, array $right): int => [$right['count'], $right['total_gold']] <=> [$left['count'], $left['total_gold']],
        );

        return array_values($aggregated);
    }

    /**
     * @param  Collection<int, LiveStreaming>  $lives
     * @return array{top: ?array{label: string, count: int}, breakdown: array<int, array{label: string, count: int}>}
     */
    private function dayStats(Collection $lives): array
    {
        $counts = array_fill(1, 7, 0);

        foreach ($lives as $live) {
            if ($live->live_date === null) {
                continue;
            }

            $counts[(int) $live->live_date->dayOfWeekIso]++;
        }

        $breakdown = [];

        for ($day = 1; $day <= 7; $day++) {
            $breakdown[] = [
                'label' => Carbon::now()
                    ->startOfWeek(Carbon::MONDAY)
                    ->addDays($day - 1)
                    ->locale('id')
                    ->isoFormat('dddd'),
                'count' => $counts[$day],
            ];
        }

        $top = null;

        foreach ($breakdown as $row) {
            if ($row['count'] > 0 && ($top === null || $row['count'] > $top['count'])) {
                $top = $row;
            }
        }

        return ['top' => $top, 'breakdown' => $breakdown];
    }

    /**
     * @param  Collection<int, LiveStreaming>  $lives
     * @return array{top: ?array{label: string, count: int}, ranked: array<int, array{label: string, count: int}>}
     */
    private function hourStats(Collection $lives): array
    {
        $counts = array_fill(0, 24, 0);

        foreach ($lives as $live) {
            if ($live->start_time === null) {
                continue;
            }

            $counts[(int) $live->start_time->format('G')]++;
        }

        $ranked = [];

        for ($hour = 0; $hour < 24; $hour++) {
            if ($counts[$hour] === 0) {
                continue;
            }

            $ranked[] = [
                'label' => sprintf('%02d:00', $hour),
                'count' => $counts[$hour],
            ];
        }

        usort($ranked, fn (array $left, array $right): int => $right['count'] <=> $left['count']);

        return [
            'top' => $ranked[0] ?? null,
            'ranked' => array_slice($ranked, 0, 5),
        ];
    }
}
