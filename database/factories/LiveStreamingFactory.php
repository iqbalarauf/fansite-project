<?php

namespace Database\Factories;

use App\Enums\LiveStreamingPlatform;
use App\Models\LiveStreaming;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LiveStreaming>
 */
class LiveStreamingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'live_id' => 'live-'.Str::lower(Str::random(12)),
            'platform' => LiveStreamingPlatform::Showroom->value,
            'live_date' => now()->toDateString(),
            'duration' => 60,
            'additional_info' => fake()->sentence(),
        ];
    }
}
