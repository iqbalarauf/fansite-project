<?php

namespace App\Support\LiveTranscription;

use App\Enums\LiveRecordingStatus;
use App\Models\LiveRecording;
use App\Models\LiveStreaming;
use App\Support\Timezone;
use Carbon\Carbon;
use Illuminate\Support\Collection;

final class LiveRecordingResolver
{
    public function resolve(LiveStreaming $live): ?LiveRecording
    {
        $platform = $live->platform instanceof \BackedEnum ? $live->platform->value : (string) $live->platform;

        $query = LiveRecording::query()
            ->where('platform', $platform)
            ->where('status', LiveRecordingStatus::Completed->value)
            ->whereNotNull('file_path');

        if (filled($live->live_id)) {
            $exact = (clone $query)->where('live_slug', (string) $live->live_id)->first();

            if ($exact !== null) {
                return $exact;
            }
        }

        if ($live->live_date === null) {
            return null;
        }

        $localDate = Carbon::parse($live->live_date->toDateString(), Timezone::display());
        $dayStart = Timezone::fromLocal($localDate->copy()->startOfDay());
        $dayEnd = Timezone::fromLocal($localDate->copy()->endOfDay());

        /** @var Collection<int, LiveRecording> $candidates */
        $candidates = (clone $query)
            ->whereBetween('started_at', [$dayStart, $dayEnd])
            ->orderBy('started_at')
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        if ($live->start_time !== null) {
            $target = Carbon::parse($live->start_time->format('Y-m-d H:i:s'), Timezone::display())->utc();

            return $candidates
                ->sortBy(fn (LiveRecording $recording): int => $recording->started_at === null
                    ? PHP_INT_MAX
                    : (int) abs($recording->started_at->diffInSeconds($target, false)))
                ->first();
        }

        return $candidates->sortByDesc('started_at')->first();
    }

    public function resolveLiveStreaming(LiveRecording $recording): ?LiveStreaming
    {
        $platform = $recording->platform instanceof \BackedEnum ? $recording->platform->value : (string) $recording->platform;

        $query = LiveStreaming::query()->where('platform', $platform);

        if (filled($recording->live_slug)) {
            $exact = (clone $query)->where('live_id', (string) $recording->live_slug)->first();

            if ($exact !== null) {
                return $exact;
            }
        }

        if ($recording->started_at === null) {
            return null;
        }

        $localDate = Timezone::toLocal($recording->started_at)?->toDateString();

        if ($localDate === null) {
            return null;
        }

        /** @var Collection<int, LiveStreaming> $candidates */
        $candidates = (clone $query)
            ->whereDate('live_date', $localDate)
            ->orderByDesc('id')
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        return $candidates
            ->sortBy(function (LiveStreaming $live) use ($recording): int {
                if ($live->start_time === null) {
                    return PHP_INT_MAX;
                }

                $liveStartUtc = Carbon::parse($live->start_time->format('Y-m-d H:i:s'), Timezone::display())->utc();

                return (int) abs($recording->started_at->diffInSeconds($liveStartUtc, false));
            })
            ->first();
    }
}
