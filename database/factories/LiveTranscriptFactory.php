<?php

namespace Database\Factories;

use App\Enums\LiveTranscriptStatus;
use App\Models\LiveStreaming;
use App\Models\LiveTranscript;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LiveTranscript>
 */
class LiveTranscriptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $content = fake()->paragraph();

        return [
            'live_streaming_id' => LiveStreaming::factory(),
            'source' => 'upload',
            'format' => 'txt',
            'language' => 'id',
            'content' => $content,
            'segments' => null,
            'original_filename' => 'transcript.txt',
            'status' => LiveTranscriptStatus::Completed,
            'error_message' => null,
            'word_count' => LiveTranscript::countWords($content),
            'processed_at' => now(),
        ];
    }

    public function srt(string $content = "1\n00:00:01,000 --> 00:00:03,000\nHalo semua"): static
    {
        return $this->state(fn (): array => [
            'format' => 'srt',
            'content' => $content,
            'segments' => [
                ['start' => 1.0, 'end' => 3.0, 'text' => 'Halo semua'],
            ],
            'original_filename' => 'transcript.srt',
        ]);
    }

    public function generated(): static
    {
        return $this->state(fn (): array => [
            'source' => 'generated',
            'original_filename' => null,
            'processed_at' => now(),
        ]);
    }

    public function failed(string $message = 'Transkripsi gagal.'): static
    {
        return $this->state(fn (): array => [
            'status' => LiveTranscriptStatus::Failed,
            'error_message' => Str::limit($message, 500),
            'content' => null,
            'segments' => null,
            'word_count' => 0,
        ]);
    }
}
