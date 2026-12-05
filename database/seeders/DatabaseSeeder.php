<?php

namespace Database\Seeders;

use App\Enums\Rating;
use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use App\Services\SpacedRepetition;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with a demo user and three decks.
     * Sign in with Google using DEMO_USER_EMAIL to open it (see README.md).
     */
    public function run(): void
    {
        // Linked to a Google account the first time that email signs in with Google.
        $user = User::factory()->withoutGoogle()->create([
            'name' => 'Demo User',
            'email' => Str::lower((string) config('app.demo_user_email')),
        ]);

        foreach ($this->decks() as $deck) {
            Deck::factory()
                ->for($user)
                ->has(
                    Card::factory()
                        ->count(count($deck['cards']))
                        ->state(new Sequence(...array_map(
                            fn (array $card) => ['front' => $card[0], 'back' => $card[1]],
                            $deck['cards'],
                        ))),
                )
                ->create([
                    'title' => $deck['title'],
                    'description' => $deck['description'],
                ]);
        }

        $this->addReviewHistory($user);
    }

    /**
     * Give "World Capitals" some past reviews (made with the real scheduler) so the
     * demo shows due cards: 4 due now, 3 scheduled for later, 3 still new.
     */
    private function addReviewHistory(User $user): void
    {
        $scheduler = app(SpacedRepetition::class);
        $cards = $user->decks()->where('title', 'World Capitals')->sole()->cards()->orderBy('id')->get();

        // A week ago: first look at 7 cards -> each due again the next day.
        foreach ($cards->take(7) as $card) {
            $scheduler->review($card, Rating::Good, $user, now()->subDays(7));
        }

        // Two days ago: 3 of them reviewed again -> due in 4 days.
        foreach ($cards->take(3) as $card) {
            $scheduler->review($card, Rating::Good, $user, now()->subDays(2));
        }
    }

    /**
     * @return list<array{title: string, description: string, cards: list<array{0: string, 1: string}>}>
     */
    private function decks(): array
    {
        return [
            [
                'title' => 'Spanish Basics',
                'description' => 'Everyday Spanish words and phrases for beginners.',
                'cards' => [
                    ['Hello', 'Hola'],
                    ['Thank you', 'Gracias'],
                    ['Please', 'Por favor'],
                    ['Good morning', 'Buenos días'],
                    ['Water', 'Agua'],
                    ['Friend', 'Amigo / Amiga'],
                    ['Where is the bathroom?', '¿Dónde está el baño?'],
                    ['How much does it cost?', '¿Cuánto cuesta?'],
                    ['I don\'t understand', 'No entiendo'],
                    ['See you later', 'Hasta luego'],
                ],
            ],
            [
                'title' => 'World Capitals',
                'description' => 'Capital cities from around the world.',
                'cards' => [
                    ['Japan', 'Tokyo'],
                    ['Australia', 'Canberra'],
                    ['Canada', 'Ottawa'],
                    ['Brazil', 'Brasília'],
                    ['Philippines', 'Manila'],
                    ['Kenya', 'Nairobi'],
                    ['Norway', 'Oslo'],
                    ['Egypt', 'Cairo'],
                    ['Argentina', 'Buenos Aires'],
                    ['Vietnam', 'Hanoi'],
                ],
            ],
            [
                'title' => 'Laravel Fundamentals',
                'description' => 'Core concepts of the Laravel framework.',
                'cards' => [
                    ['What does Eloquent provide?', 'An ActiveRecord ORM: each database table has a Model used to query and save rows.'],
                    ['Which Artisan command creates a migration?', 'php artisan make:migration create_things_table'],
                    ['What is route model binding?', 'Laravel automatically injects the model whose id matches the route parameter, e.g. /decks/{deck}.'],
                    ['Where do you put authorization logic for a model?', 'In a Policy class, e.g. App\\Policies\\DeckPolicy.'],
                    ['What does `with()` do on a query?', 'Eager-loads relationships to avoid the N+1 query problem.'],
                    ['What is a Livewire component?', 'A PHP class plus a Blade view that re-renders on the server when its state changes.'],
                    ['What does `php artisan migrate:fresh --seed` do?', 'Drops all tables, re-runs every migration, then runs the database seeders.'],
                    ['What is middleware?', 'Code that filters HTTP requests entering the app, e.g. auth checks.'],
                    ['What is the purpose of `$fillable`?', 'Lists attributes that may be mass-assigned, protecting against mass-assignment vulnerabilities.'],
                    ['Which file defines web routes?', 'routes/web.php'],
                ],
            ],
        ];
    }
}
