<?php

namespace App\Support\LiveTranscription;

use App\Enums\LiveRecordingStatus;
use App\Enums\LiveTranscriptStatus;
use App\Jobs\TranscribeLiveTranscript;
use App\Models\LiveRecording;
use App\Models\LiveTranscript;
use App\Support\SettingBag;
use Illuminate\Support\Facades\Log;
use Throwable;

final class AutoTranscribeCompletedRecording
{
    public function __construct(private readonly LiveRecordingResolver $resolver) {}

    public function dispatchIfEligible(LiveRecording $recording): ?LiveTranscript
    {
        if (! SettingBag::featureEnabled('live_transcript')) {
            return null;
        }

        if (! filter_var(config('live-transcription.enabled', true), FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        if (! filter_var(config('live-transcription.auto', true), FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        if ($recording->status !== LiveRecordingStatus::Completed) {
            return null;
        }

        if ($recording->absolutePath() === null) {
            return null;
        }

        $live = $this->resolver->resolveLiveStreaming($recording);

        if ($live === null) {
            return null;
        }

        $existing = LiveTranscript::query()
            ->where('live_streaming_id', $live->id)
            ->first();

        if ($existing !== null) {
            if ($existing->source === 'upload') {
                return null;
            }

            if ($existing->status?->isActive() || $existing->status === LiveTranscriptStatus::Completed) {
                return null;
            }
        }

        $transcript = LiveTranscript::query()->updateOrCreate(
            ['live_streaming_id' => $live->id],
            [
                'live_recording_id' => $recording->id,
                'source' => 'generated',
                'format' => 'txt',
                'language' => (string) config('live-transcription.language', 'id'),
                'status' => LiveTranscriptStatus::Pending,
                'error_message' => null,
                'processed_at' => null,
            ],
        );

        try {
            TranscribeLiveTranscript::dispatch($transcript->id);
        } catch (Throwable $exception) {
            Log::error('Gagal menjadwalkan transkripsi otomatis.', [
                'transcript_id' => $transcript->id,
                'live_streaming_id' => $live->id,
                'recording_id' => $recording->id,
                'error' => $exception->getMessage(),
            ]);

            $transcript->update([
                'status' => LiveTranscriptStatus::Failed,
                'error_message' => __('Gagal menjadwalkan transkripsi otomatis.'),
            ]);

            return null;
        }

        return $transcript;
    }
}
