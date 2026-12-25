<?php

namespace Tests\Feature;

use App\Enums\LiveRecordingStatus;
use App\Enums\LiveStreamingPlatform;
use App\Enums\LiveTranscriptStatus;
use App\Jobs\TranscribeLiveTranscript;
use App\Models\LiveRecording;
use App\Models\LiveStreaming;
use App\Models\LiveTranscript;
use App\Models\User;
use App\Support\LiveTranscription\AutoTranscribeCompletedRecording;
use App\Support\LiveTranscription\LiveRecordingResolver;
use App\Support\LiveTranscription\Transcriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LiveTranscriptTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('recordings');

        config([
            'live-recording.disk' => 'recordings',
            'live-recording.directory' => 'live',
            'live-transcription.enabled' => true,
        ]);
    }

    public function test_index_exposes_transcript_action_modal_and_links_to_transcript_page(): void
    {
        $user = User::factory()->create();
        $stream = LiveStreaming::factory()->create();

        $this->actingAs($user)
            ->get(route('live-streaming.index'))
            ->assertOk()
            ->assertSee('Live Transcript')
            ->assertSee('openTranscriptModal('.$stream->id.')', false)
            ->assertSee('modal-live-transcript', false)
            ->assertSee('Upload Transkrip (.txt / .srt)')
            ->assertSee('Transkripsi dari Rekaman')
            ->assertDontSee('Cari Transkrip Semua Live')
            ->assertDontSee('name="transcript_q"', false);

        $this->actingAs($user)
            ->get(route('live-transcript.index'))
            ->assertOk()
            ->assertSee('Live Transcript')
            ->assertSee('Cari Transkrip Semua Live')
            ->assertSee('name="transcript_q"', false)
            ->assertSee('modal-live-transcript', false);
    }

    public function test_transcript_can_be_opened_as_json(): void
    {
        $user = User::factory()->create();
        $stream = LiveStreaming::factory()->create([
            'platform' => LiveStreamingPlatform::IdnApp->value,
            'live_date' => '2026-09-24',
            'additional_info' => 'Live Spesial',
        ]);

        LiveTranscript::factory()->create([
            'live_streaming_id' => $stream->id,
            'content' => 'Halo semua, selamat datang di live.',
        ]);

        $this->actingAs($user)
            ->getJson(route('live-streaming.transcript.show', $stream))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.live.platform', 'IDN App')
            ->assertJsonPath('data.live.additional_info', 'Live Spesial')
            ->assertJsonPath('data.transcript.source', 'upload')
            ->assertJsonPath('data.transcript.status', 'completed')
            ->assertJsonPath('data.transcript.content', 'Halo semua, selamat datang di live.');
    }

    public function test_admin_can_upload_txt_transcript(): void
    {
        $user = User::factory()->create();
        $stream = LiveStreaming::factory()->create();

        $file = UploadedFile::fake()->createWithContent(
            'live.txt',
            "Halo semua selamat datang di live Oniel\r\nBaris kedua transkrip",
        );

        $response = $this->actingAs($user)->post(route('live-streaming.transcript.upload', $stream), [
            'transcript' => $file,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.transcript.source', 'upload')
            ->assertJsonPath('data.transcript.format', 'txt')
            ->assertJsonPath('data.transcript.status', 'completed')
            ->assertJsonPath('data.transcript.original_filename', 'live.txt')
            ->assertJsonPath('data.transcript.content', "Halo semua selamat datang di live Oniel\nBaris kedua transkrip");

        $this->assertDatabaseHas('live_transcripts', [
            'live_streaming_id' => $stream->id,
            'source' => 'upload',
            'format' => 'txt',
            'status' => LiveTranscriptStatus::Completed->value,
            'original_filename' => 'live.txt',
        ]);
    }

    public function test_admin_can_upload_srt_transcript_and_segments_are_parsed(): void
    {
        $user = User::factory()->create();
        $stream = LiveStreaming::factory()->create();

        $srt = "1\r\n00:00:01,000 --> 00:00:03,000\r\nHalo <b>semua</b>\r\n\r\n"
            ."2\r\n00:00:04,500 --> 00:00:06,250\r\nSelamat datang\r\n";

        $file = UploadedFile::fake()->createWithContent('live.srt', $srt);

        $this->actingAs($user)->post(route('live-streaming.transcript.upload', $stream), [
            'transcript' => $file,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.transcript.format', 'srt')
            ->assertJsonPath('data.transcript.content', "Halo semua\nSelamat datang");

        $transcript = LiveTranscript::query()->where('live_streaming_id', $stream->id)->firstOrFail();

        $this->assertSame(2, count($transcript->segments));
        $this->assertEquals(1.0, $transcript->segments[0]['start']);
        $this->assertEquals(3.0, $transcript->segments[0]['end']);
        $this->assertSame('Halo semua', $transcript->segments[0]['text']);
        $this->assertEquals(4.5, $transcript->segments[1]['start']);
        $this->assertSame('Selamat datang', $transcript->segments[1]['text']);
        $this->assertGreaterThan(0, $transcript->word_count);
    }

    public function test_upload_rejects_unsupported_extension(): void
    {
        $user = User::factory()->create();
        $stream = LiveStreaming::factory()->create();

        $file = UploadedFile::fake()->createWithContent('live.pdf', 'bukan transkrip');

        $this->actingAs($user)
            ->post(route('live-streaming.transcript.upload', $stream), ['transcript' => $file], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('transcript');

        $this->assertDatabaseCount('live_transcripts', 0);
    }

    public function test_view_only_user_can_view_transcript_but_cannot_upload_or_transcribe(): void
    {
        $viewer = User::factory()->viewOnly()->create();
        $stream = LiveStreaming::factory()->create();

        LiveTranscript::factory()->create([
            'live_streaming_id' => $stream->id,
            'content' => 'Transkrip hanya bisa dibaca.',
        ]);

        $this->actingAs($viewer)
            ->getJson(route('live-streaming.transcript.show', $stream))
            ->assertOk()
            ->assertJsonPath('data.transcript.content', 'Transkrip hanya bisa dibaca.');

        $file = UploadedFile::fake()->createWithContent('live.txt', 'Tidak boleh upload');

        $this->actingAs($viewer)
            ->post(route('live-streaming.transcript.upload', $stream), ['transcript' => $file])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->postJson(route('live-streaming.transcript.transcribe', $stream))
            ->assertForbidden();
    }

    public function test_search_finds_matching_transcripts_across_all_lives(): void
    {
        $user = User::factory()->create();

        $matching = LiveStreaming::factory()->create([
            'additional_info' => 'Live Spesial',
        ]);
        LiveTranscript::factory()->create([
            'live_streaming_id' => $matching->id,
            'content' => 'Malam ini Oniel menyanyikan lagu spesial untuk fans.',
        ]);

        $other = LiveStreaming::factory()->create([
            'additional_info' => 'Live Lain',
        ]);
        LiveTranscript::factory()->create([
            'live_streaming_id' => $other->id,
            'content' => 'Topik lain yang sama sekali tidak relevan.',
        ]);

        $response = $this->actingAs($user)->get(route('live-transcript.index', [
            'transcript_q' => 'menyanyikan',
        ]));

        $response->assertOk()
            ->assertSee('Hasil pencarian transkrip')
            ->assertSee('menyanyikan')
            ->assertSee('Live Spesial');

        $matches = $response->viewData('transcriptMatches');

        $this->assertCount(1, $matches);
        $this->assertSame($matching->id, $matches->first()->id);
    }

    public function test_auto_transcription_creates_pending_transcript_for_completed_recording(): void
    {
        Queue::fake();

        $stream = LiveStreaming::factory()->create([
            'platform' => LiveStreamingPlatform::IdnApp->value,
            'live_date' => '2026-09-24',
            'start_time' => '2026-09-24 18:09:57',
        ]);
        $recording = $this->makeRecordingForLive($stream);

        $transcript = app(AutoTranscribeCompletedRecording::class)->dispatchIfEligible($recording);

        $this->assertInstanceOf(LiveTranscript::class, $transcript);
        $this->assertSame($stream->id, $transcript->live_streaming_id);
        $this->assertSame($recording->id, $transcript->live_recording_id);
        $this->assertSame(LiveTranscriptStatus::Pending, $transcript->status);
        $this->assertSame('generated', $transcript->source);
        $this->assertNull($transcript->content);

        Queue::assertPushed(TranscribeLiveTranscript::class, fn (TranscribeLiveTranscript $job): bool => $job->transcriptId === $transcript->id);
    }

    public function test_auto_transcription_skips_when_uploaded_transcript_already_exists(): void
    {
        Queue::fake();

        $stream = LiveStreaming::factory()->create([
            'platform' => LiveStreamingPlatform::IdnApp->value,
            'live_date' => '2026-09-24',
            'start_time' => '2026-09-24 18:09:57',
        ]);
        $recording = $this->makeRecordingForLive($stream);
        $uploaded = LiveTranscript::factory()->create([
            'live_streaming_id' => $stream->id,
            'source' => 'upload',
            'content' => 'Transkrip manual yang tidak boleh ditimpa.',
        ]);

        $result = app(AutoTranscribeCompletedRecording::class)->dispatchIfEligible($recording);

        $this->assertNull($result);
        $this->assertSame('upload', $uploaded->fresh()->source);
        $this->assertSame('Transkrip manual yang tidak boleh ditimpa.', $uploaded->fresh()->content);
        Queue::assertNothingPushed();
    }

    public function test_auto_transcription_can_be_disabled_via_config(): void
    {
        Queue::fake();
        config(['live-transcription.auto' => false]);

        $stream = LiveStreaming::factory()->create([
            'platform' => LiveStreamingPlatform::IdnApp->value,
            'live_date' => '2026-09-24',
            'start_time' => '2026-09-24 18:09:57',
        ]);
        $recording = $this->makeRecordingForLive($stream);

        $result = app(AutoTranscribeCompletedRecording::class)->dispatchIfEligible($recording);

        $this->assertNull($result);
        $this->assertDatabaseCount('live_transcripts', 0);
        Queue::assertNothingPushed();
    }

    public function test_auto_transcription_respects_live_transcript_feature_toggle(): void
    {
        Queue::fake();

        DB::table('app_settings')->updateOrInsert(
            ['key' => 'live_transcript_enabled'],
            ['value' => 'false', 'created_at' => now(), 'updated_at' => now()],
        );
        Cache::forget('app_settings');

        $stream = LiveStreaming::factory()->create([
            'platform' => LiveStreamingPlatform::IdnApp->value,
            'live_date' => '2026-09-24',
            'start_time' => '2026-09-24 18:09:57',
        ]);
        $recording = $this->makeRecordingForLive($stream);

        $result = app(AutoTranscribeCompletedRecording::class)->dispatchIfEligible($recording);

        $this->assertNull($result);
        $this->assertDatabaseCount('live_transcripts', 0);
        Queue::assertNothingPushed();
    }

    public function test_transcribe_endpoint_creates_pending_transcript_and_dispatches_job(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $stream = LiveStreaming::factory()->create([
            'platform' => LiveStreamingPlatform::IdnApp->value,
            'live_date' => '2026-09-24',
            'start_time' => '2026-09-24 18:09:57',
        ]);
        $recording = $this->makeRecordingForLive($stream);

        $response = $this->actingAs($user)->postJson(route('live-streaming.transcript.transcribe', $stream));

        $response->assertStatus(202)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.transcript.status', 'pending')
            ->assertJsonPath('data.recording.id', $recording->id);

        $transcript = LiveTranscript::query()->where('live_streaming_id', $stream->id)->firstOrFail();

        $this->assertSame($recording->id, $transcript->live_recording_id);
        $this->assertSame(LiveTranscriptStatus::Pending, $transcript->status);

        Queue::assertPushed(TranscribeLiveTranscript::class, fn (TranscribeLiveTranscript $job): bool => $job->transcriptId === $transcript->id);
    }

    public function test_transcribe_prefers_recording_closest_to_live_start_time(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $stream = LiveStreaming::factory()->create([
            'platform' => LiveStreamingPlatform::IdnApp->value,
            'live_date' => '2026-09-24',
            'start_time' => '2026-09-24 18:09:57',
        ]);

        $this->makeRecordingForLive($stream, [
            'live_slug' => 'far-recording',
            'started_at' => Carbon::parse('2026-09-24 09:00:00', 'UTC'),
            'file_path' => 'live/far.mp4',
        ]);
        $nearest = $this->makeRecordingForLive($stream, [
            'live_slug' => 'near-recording',
            'started_at' => Carbon::parse('2026-09-24 11:10:00', 'UTC'),
            'file_path' => 'live/near.mp4',
        ]);

        $this->actingAs($user)
            ->postJson(route('live-streaming.transcript.transcribe', $stream))
            ->assertStatus(202)
            ->assertJsonPath('data.recording.id', $nearest->id);

        $transcript = LiveTranscript::query()->where('live_streaming_id', $stream->id)->firstOrFail();
        $this->assertSame($nearest->id, $transcript->live_recording_id);
    }

    public function test_transcribe_endpoint_rejects_when_recording_is_not_available(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $stream = LiveStreaming::factory()->create();

        $this->actingAs($user)
            ->postJson(route('live-streaming.transcript.transcribe', $stream))
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Rekaman live untuk sesi ini tidak ditemukan.');

        $this->assertDatabaseCount('live_transcripts', 0);
        Queue::assertNothingPushed();
    }

    public function test_job_transcribes_recording_with_whisper_indonesian_language(): void
    {
        $stream = LiveStreaming::factory()->create([
            'platform' => LiveStreamingPlatform::IdnApp->value,
            'live_date' => '2026-09-24',
            'start_time' => '2026-09-24 18:09:57',
        ]);
        $recording = $this->makeRecordingForLive($stream);

        $transcript = LiveTranscript::factory()->create([
            'live_streaming_id' => $stream->id,
            'live_recording_id' => $recording->id,
            'source' => 'generated',
            'status' => LiveTranscriptStatus::Pending,
            'content' => null,
            'segments' => null,
            'word_count' => 0,
            'processed_at' => null,
        ]);

        $command = null;

        Process::fake(function (PendingProcess $process) use (&$command): mixed {
            $command = is_array($process->command)
                ? implode(' ', array_map('strval', $process->command))
                : (string) $process->command;

            return Process::result(output: json_encode([
                'language' => 'id',
                'text' => 'Halo semua, selamat malam.',
                'segments' => [
                    ['start' => 0.5, 'end' => 2.1, 'text' => 'Halo semua,'],
                    ['start' => 2.1, 'end' => 3.5, 'text' => 'selamat malam.'],
                ],
            ], JSON_UNESCAPED_UNICODE));
        });

        (new TranscribeLiveTranscript($transcript->id))->handle(
            app(Transcriber::class),
            app(LiveRecordingResolver::class),
        );

        $transcript->refresh();

        $this->assertSame(LiveTranscriptStatus::Completed, $transcript->status);
        $this->assertSame('Halo semua, selamat malam.', $transcript->content);
        $this->assertSame('id', $transcript->language);
        $this->assertSame('generated', $transcript->source);
        $this->assertCount(2, $transcript->segments);
        $this->assertSame(4, $transcript->word_count);
        $this->assertNotNull($transcript->processed_at);
        $this->assertStringContainsString('transcribe.py', (string) $command);
        $this->assertStringContainsString('--language id', (string) $command);
    }

    public function test_job_marks_transcript_failed_when_whisper_process_fails(): void
    {
        $stream = LiveStreaming::factory()->create([
            'platform' => LiveStreamingPlatform::IdnApp->value,
            'live_date' => '2026-09-24',
            'start_time' => '2026-09-24 18:09:57',
        ]);
        $recording = $this->makeRecordingForLive($stream);

        $transcript = LiveTranscript::factory()->create([
            'live_streaming_id' => $stream->id,
            'live_recording_id' => $recording->id,
            'source' => 'generated',
            'status' => LiveTranscriptStatus::Processing,
            'content' => null,
            'segments' => null,
            'word_count' => 0,
            'processed_at' => null,
        ]);

        Process::fake(fn (): mixed => Process::result(
            exitCode: 1,
            errorOutput: 'Library faster-whisper belum terpasang.',
        ));

        (new TranscribeLiveTranscript($transcript->id))->handle(
            app(Transcriber::class),
            app(LiveRecordingResolver::class),
        );

        $transcript->refresh();

        $this->assertSame(LiveTranscriptStatus::Failed, $transcript->status);
        $this->assertStringContainsString('Transkripsi gagal', (string) $transcript->error_message);
        $this->assertNull($transcript->content);
    }

    private function makeRecordingForLive(LiveStreaming $live, array $overrides = []): LiveRecording
    {
        $platform = $live->platform instanceof \BackedEnum ? $live->platform->value : (string) $live->platform;
        $path = $overrides['file_path'] ?? 'live/recording-'.$live->id.'.mp4';

        $recording = LiveRecording::factory()->create(array_merge([
            'live_slug' => 'recording-'.$live->id,
            'platform' => $platform,
            'member_name' => 'Oniel',
            'status' => LiveRecordingStatus::Completed->value,
            'started_at' => Carbon::parse($live->live_date->toDateString().' 11:10:00', 'UTC'),
            'ended_at' => Carbon::parse($live->live_date->toDateString().' 12:10:00', 'UTC'),
            'duration_seconds' => 3600,
            'file_path' => $path,
        ], $overrides));

        Storage::disk('recordings')->put($path, 'video-bytes');

        return $recording;
    }
}
