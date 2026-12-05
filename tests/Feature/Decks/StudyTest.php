<?php

use App\Enums\Rating;
use App\Models\Card;
use App\Models\Deck;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->deck = Deck::factory()->for($this->user)->create(['title' => 'Capitals']);
    $this->actingAs($this->user);
});

test('the study page loads and shows the first card with progress', function () {
    Card::factory()->for($this->deck)->create(['front' => 'Japan', 'back' => 'Tokyo']);
    Card::factory()->for($this->deck)->create(['front' => 'Kenya', 'back' => 'Nairobi']);

    $this->get(route('decks.study', $this->deck))
        ->assertOk()
        ->assertSee('Japan')
        ->assertSee('Card 1 of 2')
        ->assertDontSee('Kenya');
});

test('the study page shows a friendly empty state for an empty deck', function () {
    $this->get(route('decks.study', $this->deck))
        ->assertOk()
        ->assertSee('Nothing to study yet');
});

test('a deck with nothing due says it is caught up and when the next card is due', function () {
    Card::factory()->for($this->deck)->notDue()->create();

    $this->get(route('decks.study', $this->deck))
        ->assertOk()
        ->assertSee('All caught up!')
        ->assertSee('The next one is due');
});

test('a session only includes cards that are new or due', function () {
    $due = Card::factory()->for($this->deck)->due()->create(['front' => 'Due card']);
    $new = Card::factory()->for($this->deck)->create(['front' => 'New card']);
    Card::factory()->for($this->deck)->notDue()->create(['front' => 'Later card']);

    expect($this->deck->studyQueue())->toBe([$due->id, $new->id]);
});

test('due cards come first, most overdue first, then new cards', function () {
    $new = Card::factory()->for($this->deck)->create();
    $dueToday = Card::factory()->for($this->deck)->create(['due_at' => now()->subHour(), 'repetitions' => 1, 'interval' => 1]);
    $overdue = Card::factory()->for($this->deck)->create(['due_at' => now()->subDays(3), 'repetitions' => 1, 'interval' => 1]);

    expect($this->deck->studyQueue())->toBe([$overdue->id, $dueToday->id, $new->id]);
});

test('a session includes at most 20 new cards but every due card', function () {
    Card::factory()->for($this->deck)->count(25)->create();
    Card::factory()->for($this->deck)->due()->count(30)->create();

    $queue = $this->deck->studyQueue();

    expect($queue)->toHaveCount(50)
        ->and(Card::whereIn('id', $queue)->new()->count())->toBe(20)
        ->and(Card::whereIn('id', $queue)->due()->count())->toBe(30);
});

test('cards from other decks are never in the queue', function () {
    Card::factory()->due()->create(); // another user's deck
    $mine = Card::factory()->for($this->deck)->create();

    expect($this->deck->studyQueue())->toBe([$mine->id]);
});

test('rating a card schedules it, logs a review and shows the next card', function () {
    $japan = Card::factory()->for($this->deck)->create(['front' => 'Japan']);
    Card::factory()->for($this->deck)->create(['front' => 'Kenya']);

    Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->assertSee('Japan')
        ->call('rate', $japan->id, Rating::Good->value)
        ->assertSee('Kenya')
        ->assertSee('Card 2 of 2');

    $japan->refresh();
    expect($japan->repetitions)->toBe(1)
        ->and($japan->interval)->toBe(1)
        ->and($japan->due_at->isFuture())->toBeTrue();

    $review = Review::sole();
    expect($review->card_id)->toBe($japan->id)
        ->and($review->user_id)->toBe($this->user->id)
        ->and($review->rating)->toBe(Rating::Good)
        ->and($review->reviewed_at)->not->toBeNull();
});

test('"again" shows the card again later in the same session', function () {
    $japan = Card::factory()->for($this->deck)->create(['front' => 'Japan']);
    $kenya = Card::factory()->for($this->deck)->create(['front' => 'Kenya']);

    $component = Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->call('rate', $japan->id, Rating::Again->value)
        ->assertSee('Kenya')
        ->assertSee('Card 2 of 2'); // Japan comes back at the end, but the count of cards stays the same

    $component->call('rate', $kenya->id, Rating::Good->value)
        ->assertSee('Japan')
        ->assertSee('Another try')
        ->assertSee('Another try: 1 missed card left')
        ->call('rate', $japan->id, Rating::Good->value)
        ->assertSee('Session complete!');

    expect(Review::where('card_id', $japan->id)->count())->toBe(2);
});

test('the end-of-session summary shows cards reviewed, counts per rating and the next due date', function () {
    $a = Card::factory()->for($this->deck)->create();
    $b = Card::factory()->for($this->deck)->create();
    $c = Card::factory()->for($this->deck)->create();

    $component = Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->call('rate', $a->id, Rating::Again->value)
        ->call('rate', $b->id, Rating::Hard->value)
        ->call('rate', $c->id, Rating::Easy->value)
        ->call('rate', $a->id, Rating::Good->value)
        ->assertSee('Session complete!')
        ->assertSee('You reviewed 3 cards.')
        ->assertSee('Next card due:');

    $session = $component->get('session');
    expect($session->reviewedCount())->toBe(3)
        ->and($session->reviewsCount())->toBe(4)
        ->and($session->ratingCounts())->toBe([1 => 1, 2 => 1, 3 => 1, 4 => 1]);
});

test('swiping right (wrong) and left (right) is counted, and a missed card comes back', function () {
    $japan = Card::factory()->for($this->deck)->create(['front' => 'Japan']);
    $kenya = Card::factory()->for($this->deck)->create(['front' => 'Kenya']);

    // The swipe UI sends "Again" for wrong and "Good" for right.
    $component = Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->assertSeeHtml('data-test="correct-count"')
        ->call('rate', $japan->id, Rating::Again->value)   // swiped right: wrong
        ->call('rate', $kenya->id, Rating::Good->value)    // swiped left: right
        ->call('rate', $japan->id, Rating::Good->value);   // Japan came back, right this time

    $session = $component->get('session');
    expect($session->correctCount())->toBe(2)
        ->and($session->wrongCount())->toBe(1);

    $component->assertSee('Session complete!')
        ->assertSeeHtml('data-test="summary-correct">2<')
        ->assertSeeHtml('data-test="summary-wrong">1<');
});

test('the live right / wrong counters update after each answer', function () {
    $cards = Card::factory()->for($this->deck)->count(3)->create();

    $component = Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->call('rate', $cards[0]->id, Rating::Good->value)
        ->call('rate', $cards[1]->id, Rating::Again->value);

    expect($component->get('session')->correctCount())->toBe(1)
        ->and($component->get('session')->wrongCount())->toBe(1);

    // Both badges are on screen with their numbers.
    $html = preg_replace('/\s+/', ' ', $component->html());
    expect($html)->toMatch('/data-test="correct-count"[^>]*>.*?\b1\b/')
        ->toMatch('/data-test="wrong-count"[^>]*>.*?\b1\b/');
});

test('the summary mentions new cards left over beyond the 20-card limit', function () {
    $cards = Card::factory()->for($this->deck)->count(21)->create();

    $component = Livewire::test('pages::decks.study', ['deck' => $this->deck]);

    foreach ($cards->take(20) as $card) {
        $component->call('rate', $card->id, Rating::Good->value);
    }

    $component->assertSee('Session complete!')
        ->assertSee('1 new card is waiting.')
        ->call('restart')
        ->assertSee('Card 1 of 1');
});

test('a rating for a card that is not on screen is ignored (double-click / stale tab)', function () {
    $japan = Card::factory()->for($this->deck)->create();
    $kenya = Card::factory()->for($this->deck)->create();

    Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->call('rate', $japan->id, Rating::Good->value)
        ->call('rate', $japan->id, Rating::Good->value) // second click on the same card
        ->call('rate', $kenya->id, 9); // invalid rating

    expect(Review::count())->toBe(1)
        ->and($kenya->fresh()->due_at)->toBeNull();
});

test('a card deleted mid-session is skipped', function () {
    $japan = Card::factory()->for($this->deck)->create(['front' => 'Japan']);
    $gone = Card::factory()->for($this->deck)->create(['front' => 'Gone']);
    Card::factory()->for($this->deck)->create(['front' => 'Kenya']);

    $component = Livewire::test('pages::decks.study', ['deck' => $this->deck]);
    $gone->delete();

    $component->call('rate', $japan->id, Rating::Good->value)
        ->assertSee('Kenya')
        ->assertDontSee('Gone');
});

test('another user cannot rate cards in my deck', function () {
    $card = Card::factory()->for($this->deck)->create();

    $this->actingAs(User::factory()->create());

    Livewire::test('pages::decks.study', ['deck' => $this->deck])->assertForbidden();

    expect(Review::count())->toBe(0)
        ->and($card->fresh()->due_at)->toBeNull();
});
