<?php

namespace Database\Factories;

use App\Enums\LiveTranscriptStatus;
use App\Models\LiveStreaming;
use App\Models\LiveTranscript;
use Illuminate\Database\Eloquent\Factories\Factory;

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
}
