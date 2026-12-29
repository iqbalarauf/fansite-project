<?php

namespace Database\Factories;

use App\Models\MessageBoardMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessageBoardMessage>
 */
class MessageBoardMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'message' => fake()->sentence(12),
            'color' => fake()->randomElement(array_keys(MessageBoardMessage::colorOptions())),
        ];
    }
}
