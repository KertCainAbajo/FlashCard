<?php

namespace Database\Factories;

use App\Enums\Rating;
use App\Models\Card;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'card_id' => Card::factory(),
            'user_id' => User::factory(),
            'rating' => fake()->randomElement(Rating::cases()),
            'reviewed_at' => now(),
        ];
    }
}
