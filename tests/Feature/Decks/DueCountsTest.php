<?php

use App\Enums\Rating;
use App\Models\Card;
use App\Models\Deck;
use App\Models\Review;
use App\Models\User;
use App\Services\SpacedRepetition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('decks report total, due and new card counts in one query', function () {
    $deck = Deck::factory()->for($this->user)->create();
    Card::factory()->for($deck)->count(2)->create();          // new
    Card::factory()->for($deck)->due()->count(3)->create();   // due
    Card::factory()->for($deck)->notDue()->count(4)->create(); // scheduled later

    DB::enableQueryLog();
    $loaded = $this->user->decks()->withStudyCounts()->sole();

    expect(DB::getQueryLog())->toHaveCount(1)
        ->and($loaded->cards_count)->toBe(9)
        ->and($loaded->due_cards_count)->toBe(3)
        ->and($loaded->new_cards_count)->toBe(2)
        ->and($loaded->studyableCount())->toBe(5);
});

test('studyable count includes every new card, with no per-session cap', function () {
    $deck = Deck::factory()->for($this->user)->create();
    Card::factory()->for($deck)->count(25)->create();
    Card::factory()->for($deck)->due()->create();

    expect($this->user->decks()->withStudyCounts()->sole()->studyableCount())->toBe(26);
});

test('the dashboard shows "X due" and "Study now" per deck', function () {
    $deck = Deck::factory()->for($this->user)->create(['title' => 'Capitals']);
    Card::factory()->for($deck)->due()->count(3)->create();
    Card::factory()->for($deck)->count(2)->create();

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('3 due')
        ->assertSee('2 new')
        ->assertSee('Study now');
});

test('the dashboard says a deck is caught up when nothing is due or new', function () {
    $deck = Deck::factory()->for($this->user)->create();
    Card::factory()->for($deck)->notDue()->create();

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('All caught up')
        ->assertDontSee('Study now');
});

test('the dashboard does not run one query per deck', function () {
    Deck::factory()->for($this->user)->count(10)->has(Card::factory()->count(3))->create();

    DB::enableQueryLog();
    Livewire::test('pages::dashboard');

    $deckQueries = collect(DB::getQueryLog())->filter(fn (array $q) => str_contains($q['query'], 'from "decks"'));
    expect($deckQueries)->toHaveCount(1);
});

test('next due date is the earliest future due date', function () {
    $deck = Deck::factory()->for($this->user)->create();
    Card::factory()->for($deck)->create(['due_at' => now()->addDays(5)]);
    Card::factory()->for($deck)->create(['due_at' => now()->addDays(2)]);
    Card::factory()->for($deck)->due()->create(); // already due, not "next"

    expect($deck->nextDueAt()->toDateString())->toBe(now()->addDays(2)->toDateString());
});

test('next due date is null when nothing is scheduled', function () {
    $deck = Deck::factory()->for($this->user)->create();
    Card::factory()->for($deck)->create();

    expect($deck->nextDueAt())->toBeNull();
});

test('the service saves the card and logs the review atomically', function () {
    $card = Card::factory()->create();

    $review = app(SpacedRepetition::class)->review($card, Rating::Easy, $this->user);

    expect($review->exists)->toBeTrue()
        ->and($review->rating)->toBe(Rating::Easy)
        ->and($card->fresh()->ease_factor)->toBe(2.6)
        ->and($card->fresh()->repetitions)->toBe(1)
        ->and(Review::count())->toBe(1);
});

test('the service accepts a plain integer rating and rejects invalid ones', function () {
    $card = Card::factory()->create();

    app(SpacedRepetition::class)->review($card, 3, $this->user);
    expect(Review::sole()->rating)->toBe(Rating::Good);

    app(SpacedRepetition::class)->review($card, 5, $this->user);
})->throws(ValueError::class);

test('ease factor round-trips through the database with two decimals', function () {
    $card = Card::factory()->create();
    $srs = app(SpacedRepetition::class);

    $srs->review($card, Rating::Hard, $this->user); // 2.36
    $srs->review($card->fresh(), Rating::Hard, $this->user); // 2.22

    expect($card->fresh()->ease_factor)->toBe(2.22);
});
