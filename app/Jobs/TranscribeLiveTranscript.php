<?php

namespace App\Jobs;

use App\Enums\LiveTranscriptStatus;
use App\Models\LiveTranscript;
use App\Support\LiveTranscription\LiveRecordingResolver;
use App\Support\LiveTranscription\Transcriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class TranscribeLiveTranscript implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout;

    public function __construct(public int $transcriptId)
    {
        $this->timeout = max(60, (int) config('live-transcription.timeout_seconds', 3600));
    }

    public function handle(Transcriber $transcriber, LiveRecordingResolver $resolver): void
    {
        $transcript = LiveTranscript::query()
            ->with(['liveStreaming', 'liveRecording'])
            ->find($this->transcriptId);

        if (! $transcript instanceof LiveTranscript) {
            return;
        }

        $live = $transcript->liveStreaming;
        $recording = $transcript->liveRecording ?? ($live !== null ? $resolver->resolve($live) : null);

        if ($live === null || $recording === null) {
            $this->markFailed($transcript, 'Rekaman live untuk sesi ini tidak ditemukan.');

            return;
        }

        $path = $recording->absolutePath();

        if ($path === null) {
            $this->markFailed($transcript, 'Berkas rekaman live tidak ditemukan.');

            return;
        }

        $language = $transcript->language !== '' ? $transcript->language : (string) config('live-transcription.language', 'id');

        $transcript->update([
            'status' => LiveTranscriptStatus::Processing,
            'live_recording_id' => $recording->id,
            'error_message' => null,
            'processed_at' => null,
        ]);

        try {
            $result = $transcriber->transcribe($path, $language);
            $content = trim($result['text']);

            if ($content === '') {
                throw new RuntimeException('Hasil transkripsi kosong.');
            }

            $transcript->update([
                'status' => LiveTranscriptStatus::Completed,
                'source' => 'generated',
                'format' => 'txt',
                'language' => $result['language'] !== '' ? $result['language'] : $language,
                'content' => $content,
                'segments' => $result['segments'],
                'original_filename' => null,
                'word_count' => LiveTranscript::countWords($content),
                'error_message' => null,
                'processed_at' => now(),
            ]);
        } catch (Throwable $exception) {
            Log::error('Transkripsi live gagal.', [
                'transcript_id' => $transcript->id,
                'live_streaming_id' => $live->id,
                'recording_id' => $recording->id,
                'error' => $exception->getMessage(),
            ]);

            $this->markFailed($transcript, Str::limit($exception->getMessage(), 500));
        }
    }

    public function failed(?Throwable $exception): void
    {
        $transcript = LiveTranscript::query()->find($this->transcriptId);

        if ($transcript instanceof LiveTranscript && $transcript->status?->isActive()) {
            $this->markFailed(
                $transcript,
                $exception !== null && $exception->getMessage() !== ''
                    ? Str::limit($exception->getMessage(), 500)
                    : 'Proses transkripsi gagal.',
            );
        }
    }

    private function markFailed(LiveTranscript $transcript, string $message): void
    {
        $transcript->update([
            'status' => LiveTranscriptStatus::Failed,
            'error_message' => $message !== '' ? $message : 'Proses transkripsi gagal.',
        ]);
    }
}
