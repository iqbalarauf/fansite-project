<?php

namespace App\Http\Controllers;

use App\Enums\LiveTranscriptStatus;
use App\Jobs\TranscribeLiveTranscript;
use App\Models\LiveStreaming;
use App\Models\LiveTranscript;
use App\Support\LiveTranscription\LiveRecordingResolver;
use App\Support\LiveTranscription\TranscriptFileParser;
use App\Support\Timezone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class LiveTranscriptController extends Controller
{
    public function index(Request $request): View
    {
        $transcriptSearch = trim((string) $request->query('transcript_q', ''));
        $transcriptMatches = collect();

        if ($transcriptSearch !== '') {
            $transcriptMatches = LiveStreaming::query()
                ->whereHas('transcript', function ($query) use ($transcriptSearch): void {
                    $query->where('status', LiveTranscriptStatus::Completed->value)
                        ->where('content', 'like', '%'.$transcriptSearch.'%');
                })
                ->with('transcript')
                ->orderByDesc('live_date')
                ->orderByDesc('id')
                ->limit(50)
                ->get();
        }

        return view('live-transcript.index', [
            'transcriptSearch' => $transcriptSearch,
            'transcriptMatches' => $transcriptMatches,
        ]);
    }

    public function show(LiveStreaming $liveStreaming, LiveRecordingResolver $resolver): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->payload($liveStreaming, $resolver),
        ]);
    }

    public function upload(
        Request $request,
        LiveStreaming $liveStreaming,
        TranscriptFileParser $parser,
        LiveRecordingResolver $resolver,
    ): JsonResponse {
        abort_if(auth()->user()?->isViewOnly(), 403);

        $maxKb = max(1, (int) config('live-transcription.max_upload_kb', 5120));

        $request->validate([
            'transcript' => [
                'required',
                'file',
                'max:'.$maxKb,
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $extension = strtolower((string) $value?->getClientOriginalExtension());

                    if (! in_array($extension, ['txt', 'srt'], true)) {
                        $fail(__('Berkas transkrip harus berekstensi .txt atau .srt.'));
                    }
                },
            ],
        ], [
            'transcript.required' => __('Pilih berkas transkrip terlebih dahulu.'),
            'transcript.file' => __('Berkas transkrip tidak valid.'),
            'transcript.max' => __('Ukuran berkas transkrip maksimal :max KB.', ['max' => $maxKb]),
        ]);

        $file = $request->file('transcript');
        $extension = strtolower((string) $file->getClientOriginalExtension());
        $raw = (string) file_get_contents($file->getRealPath());
        $parsed = $parser->parse($raw, $extension);

        if (trim($parsed['content']) === '') {
            throw ValidationException::withMessages([
                'transcript' => __('Isi transkrip kosong.'),
            ]);
        }

        LiveTranscript::query()->updateOrCreate(
            ['live_streaming_id' => $liveStreaming->id],
            [
                'source' => 'upload',
                'format' => $extension,
                'language' => 'id',
                'content' => $parsed['content'],
                'segments' => $parsed['segments'] !== [] ? $parsed['segments'] : null,
                'original_filename' => $file->getClientOriginalName(),
                'status' => LiveTranscriptStatus::Completed,
                'error_message' => null,
                'word_count' => LiveTranscript::countWords($parsed['content']),
                'processed_at' => now(),
            ],
        );

        $liveStreaming->load('transcript.liveRecording');

        return response()->json([
            'success' => true,
            'message' => __('Transkrip berhasil diunggah.'),
            'data' => $this->payload($liveStreaming, $resolver),
        ]);
    }

    public function transcribe(LiveStreaming $liveStreaming, LiveRecordingResolver $resolver): JsonResponse
    {
        abort_if(auth()->user()?->isViewOnly(), 403);

        if (! filter_var(config('live-transcription.enabled', true), FILTER_VALIDATE_BOOLEAN)) {
            return response()->json([
                'success' => false,
                'message' => __('Fitur transkripsi sedang dinonaktifkan.'),
            ], 422);
        }

        $liveStreaming->load('transcript');
        $transcript = $liveStreaming->transcript;

        if ($transcript instanceof LiveTranscript && $transcript->status?->isActive()) {
            return response()->json([
                'success' => false,
                'message' => __('Transkripsi untuk live ini masih diproses.'),
            ], 422);
        }

        $recording = $resolver->resolve($liveStreaming);

        if ($recording === null) {
            return response()->json([
                'success' => false,
                'message' => __('Rekaman live untuk sesi ini tidak ditemukan.'),
            ], 422);
        }

        if ($recording->absolutePath() === null) {
            return response()->json([
                'success' => false,
                'message' => __('Berkas rekaman live belum tersedia.'),
            ], 422);
        }

        $transcript = LiveTranscript::query()->updateOrCreate(
            ['live_streaming_id' => $liveStreaming->id],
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
            Log::error('Gagal memasukkan job transkripsi ke antrean.', [
                'transcript_id' => $transcript->id,
                'error' => $exception->getMessage(),
            ]);

            $transcript->update([
                'status' => LiveTranscriptStatus::Failed,
                'error_message' => __('Gagal menjadwalkan transkripsi.'),
            ]);

            return response()->json([
                'success' => false,
                'message' => __('Gagal menjadwalkan transkripsi.'),
            ], 500);
        }

        $liveStreaming->load('transcript.liveRecording');

        return response()->json([
            'success' => true,
            'message' => __('Transkripsi sedang diproses di latar belakang.'),
            'data' => $this->payload($liveStreaming, $resolver),
        ], 202);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(LiveStreaming $liveStreaming, LiveRecordingResolver $resolver): array
    {
        $transcript = $liveStreaming->transcript()->with('liveRecording')->first();
        $recording = $transcript?->liveRecording ?? $resolver->resolve($liveStreaming);

        return [
            'live' => [
                'id' => $liveStreaming->id,
                'platform' => (string) $liveStreaming->platform,
                'live_date' => $liveStreaming->live_date?->translatedFormat('d F Y'),
                'additional_info' => $liveStreaming->additional_info,
            ],
            'transcript' => $transcript === null ? null : [
                'status' => $transcript->status->value,
                'status_label' => $transcript->status->label(),
                'status_badge' => $transcript->status->badgeClasses(),
                'source' => $transcript->source,
                'source_label' => $transcript->source === 'generated' ? __('Transkripsi AI') : __('Upload'),
                'format' => $transcript->format,
                'language' => $transcript->language,
                'content' => $transcript->content,
                'segments' => $transcript->segments ?? [],
                'original_filename' => $transcript->original_filename,
                'error_message' => $transcript->error_message,
                'word_count' => $transcript->word_count,
                'processed_at' => $transcript->processed_at?->toIso8601String(),
            ],
            'recording' => $recording === null ? null : [
                'id' => $recording->id,
                'member_name' => $recording->member_name,
                'platform' => $recording->platform,
                'started_at' => $recording->started_at?->timezone(Timezone::display())->translatedFormat('d F Y, H:i'),
                'duration' => $recording->durationLabel(),
                'has_file' => $recording->hasFile(),
            ],
        ];
    }
}
