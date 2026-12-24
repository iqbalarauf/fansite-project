<?php

namespace App\Support;

use App\Models\ShowTeater;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class ShowTeaterInsights
{
    /**
     * @var array<int, string>
     */
    private const DAY_NAMES = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        0 => 'Minggu',
    ];

    /**
     * Ringkasan statistik show teater yang sudah berlangsung (hingga hari ini).
     *
     * @return array{
     *     total_shows: int,
     *     first_show: ?string,
     *     last_show: ?string,
     *     long_streak: array{count: int, start_date: ?string, end_date: ?string},
     *     longest_gap: array{days: int, from: ?string, to: ?string},
     *     busiest_month: array{month: ?string, label: ?string, count: int},
     *     most_common_day: array{day: ?string, count: int},
     *     last_30_days: array{count: int, from: string, to: string}
     * }
     */
    public function summarize(?string $today = null): array
    {
        $today = $today ?? Timezone::today();
        $todayDate = Carbon::parse($today);
        $from30 = $todayDate->copy()->subDays(29)->toDateString();

        /** @var Collection<int, string> $dates */
        $dates = ShowTeater::query()
            ->whereRaw(ShowDate::sqlExpression().' <= ?', [$today])
            ->orderByRaw(ShowDate::sqlExpression().' asc')
            ->pluck('show_date')
            ->filter(fn ($date): bool => filled($date))
            ->map(fn ($date): string => ShowDate::normalize((string) $date))
            ->values();

        $last30 = $dates->filter(
            fn (string $date): bool => $date >= $from30 && $date <= $today
        )->count();

        $result = [
            'total_shows' => $dates->count(),
            'first_show' => $dates->first(),
            'last_show' => $dates->last(),
            'long_streak' => ['count' => 0, 'start_date' => null, 'end_date' => null],
            'longest_gap' => ['days' => 0, 'from' => null, 'to' => null],
            'busiest_month' => ['month' => null, 'label' => null, 'count' => 0],
            'most_common_day' => ['day' => null, 'count' => 0],
            'last_30_days' => ['count' => $last30, 'from' => $from30, 'to' => $today],
        ];

        if ($dates->isEmpty()) {
            return $result;
        }

        $countsByDate = $dates->countBy();

        // Long streak: jumlah show dalam rentang tanggal berurutan terpanjang.
        $previousDate = null;
        $currentShows = 0;
        $currentStart = null;
        $currentEnd = null;

        foreach ($countsByDate as $date => $count) {
            $date = (string) $date;
            $isNextDay = $previousDate !== null
                && Carbon::parse($previousDate)->addDay()->toDateString() === $date;

            if ($isNextDay) {
                $currentShows += $count;
                $currentEnd = $date;
            } else {
                $currentShows = $count;
                $currentStart = $date;
                $currentEnd = $date;
            }

            if ($currentShows > $result['long_streak']['count']) {
                $result['long_streak'] = [
                    'count' => (int) $currentShows,
                    'start_date' => $currentStart,
                    'end_date' => $currentEnd,
                ];
            }

            $previousDate = $date;
        }

        // Jeda terlama: selisih hari terbesar antar tanggal show yang berbeda.
        $distinctDates = array_map('strval', array_keys($countsByDate->all()));

        for ($index = 1; $index < count($distinctDates); $index++) {
            $previous = Carbon::parse($distinctDates[$index - 1]);
            $current = Carbon::parse($distinctDates[$index]);
            $days = (int) $previous->diffInDays($current);

            if ($days > $result['longest_gap']['days']) {
                $result['longest_gap'] = [
                    'days' => $days,
                    'from' => $distinctDates[$index - 1],
                    'to' => $distinctDates[$index],
                ];
            }
        }

        // Bulan tersibuk.
        $monthCounts = $dates->countBy(fn (string $date): string => substr($date, 0, 7))->all();
        arsort($monthCounts);
        $busiestMonth = array_key_first($monthCounts);

        if ($busiestMonth !== null) {
            $result['busiest_month'] = [
                'month' => $busiestMonth,
                'label' => Carbon::parse($busiestMonth.'-01')->locale('id')->isoFormat('MMMM YYYY'),
                'count' => (int) $monthCounts[$busiestMonth],
            ];
        }

        // Hari tersering.
        $dayCounts = array_fill_keys(array_keys(self::DAY_NAMES), 0);

        foreach ($dates as $date) {
            $dayOfWeek = Carbon::parse($date)->dayOfWeek;
            $dayCounts[$dayOfWeek] = ($dayCounts[$dayOfWeek] ?? 0) + 1;
        }

        $mostCommonDay = null;
        $mostCommonCount = 0;

        foreach (array_keys(self::DAY_NAMES) as $dayOfWeek) {
            if ($dayCounts[$dayOfWeek] > $mostCommonCount) {
                $mostCommonDay = $dayOfWeek;
                $mostCommonCount = $dayCounts[$dayOfWeek];
            }
        }

        if ($mostCommonDay !== null) {
            $result['most_common_day'] = [
                'day' => self::DAY_NAMES[$mostCommonDay],
                'count' => $mostCommonCount,
            ];
        }

        return $result;
    }
}
