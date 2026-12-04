<?php

namespace Database\Factories;

use App\Models\Card;
use App\Models\Deck;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Card>
 */
class CardFactory extends Factory
{
    /**
     * Define the model's default state: a new, never-reviewed card.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'deck_id' => Deck::factory(),
            'front' => rtrim(fake()->sentence(), '.').'?',
            'back' => fake()->sentence(),
            'ease_factor' => 2.50,
            'interval' => 0,
            'repetitions' => 0,
            'due_at' => null,
        ];
    }

    /**
     * Indicate that the card has been reviewed before and is due now.
     */
    public function due(): static
    {
        return $this->state(fn (array $attributes) => [
            'interval' => 1,
            'repetitions' => 1,
            'due_at' => now()->subHour(),
        ]);
    }

    /**
     * Indicate that the card has been reviewed and is not due yet.
     */
    public function notDue(): static
    {
        return $this->state(fn (array $attributes) => [
            'interval' => 6,
            'repetitions' => 2,
            'due_at' => now()->addDays(6),
        ]);
    }
}
