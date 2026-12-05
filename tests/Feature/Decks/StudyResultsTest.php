<?php

use App\Enums\Rating;
use App\Models\Card;
use App\Models\Deck;
use App\Models\Review;
use App\Models\User;
use App\Services\SpacedRepetition;
use App\Services\StudySession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->deck = Deck::factory()->for($this->user)->create();
    $this->actingAs($this->user);

    $this->japan = Card::factory()->for($this->deck)->create(['front' => 'Capital of Japan', 'back' => 'Tokyo']);
    $this->kenya = Card::factory()->for($this->deck)->create(['front' => 'Capital of Kenya', 'back' => 'Nairobi']);
    $this->peru = Card::factory()->for($this->deck)->create(['front' => 'Capital of Peru', 'back' => 'Lima']);
});

/**
 * Japan right; Kenya wrong twice; Peru wrong once; then both right on the way round.
 */
function finishWithMistakes(): Testable
{
    return Livewire::test('pages::decks.study', ['deck' => test()->deck])
        ->call('rate', test()->japan->id, Rating::Good->value)
        ->call('rate', test()->kenya->id, Rating::Again->value)
        ->call('rate', test()->peru->id, Rating::Again->value)
        ->call('rate', test()->kenya->id, Rating::Again->value)
        ->call('rate', test()->peru->id, Rating::Good->value)
        ->call('rate', test()->kenya->id, Rating::Good->value);
}

test('the summary lists missed cards with their answers, most missed first', function () {
    finishWithMistakes()
        ->assertSee('Session complete!')
        ->assertSeeHtml('data-test="summary-wrong">3<')
        ->assertSeeHtml('data-test="results-missed"')
        ->assertSee('Cards to review again')
        ->assertSeeInOrder(['Capital of Kenya', 'Missed 2 times', 'Nairobi', 'Capital of Peru', 'Missed 1 time', 'Lima'])
        ->assertSee('Right the first time')
        ->assertSeeInOrder(['Right the first time', 'Capital of Japan', 'Tokyo']);
});

test('a perfect session shows only the right list, opened', function () {
    $component = Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->call('rate', $this->japan->id, Rating::Good->value)
        ->call('rate', $this->kenya->id, Rating::Good->value)
        ->call('rate', $this->peru->id, Rating::Easy->value)
        ->assertSee('100%')
        ->assertDontSeeHtml('data-test="results-missed"')
        ->assertDontSeeHtml('data-test="retake-missed"');

    expect($component->html())->toMatch('/data-test="results-right"\s+open/');
});

test('retake missed cards practises only those cards', function () {
    $component = finishWithMistakes()->assertSeeHtml('data-test="retake-missed"');
    $reviews = Review::count();

    $component->call('retakeMissed')
        ->assertSeeHtml('data-test="practice-badge"')
        ->assertSee('Card 1 of 2')
        ->assertSee('Capital of Kenya')
        ->call('rate', $this->kenya->id, Rating::Good->value)
        ->call('rate', $this->peru->id, Rating::Good->value)
        ->assertSee('Session complete!')
        ->assertSeeHtml('data-test="summary-correct">2<');

    expect(Review::count())->toBe($reviews);
});

test('missed cards survive leaving and resuming', function () {
    $session = StudySession::start($this->deck);
    $session->rate($this->japan, Rating::Again, $this->user, app(SpacedRepetition::class));

    expect(StudySession::fromLivewire($session->toLivewire())->misses())->toBe([$this->japan->id => 1]);
});

test('while answering it shows the card count and that there is no time limit', function () {
    Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->assertSee('Card 1 of 3')
        ->assertSeeHtml('data-test="no-time-limit"')
        ->assertSee('No time limit')
        ->call('rate', $this->japan->id, Rating::Good->value)
        ->assertSee('Card 2 of 3');
});

test('the card total does not grow when answers are wrong', function () {
    Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->call('rate', $this->japan->id, Rating::Again->value)
        ->assertSee('Card 2 of 3')
        ->call('rate', $this->kenya->id, Rating::Again->value)
        ->assertSee('Card 3 of 3')
        ->assertSee('You have answered 2 of 3 cards.')
        ->call('rate', $this->peru->id, Rating::Good->value)
        ->assertSee('Another try: 2 missed cards left')
        ->call('rate', $this->japan->id, Rating::Again->value)
        ->assertSee('Another try: 2 missed cards left')
        ->assertDontSee('of 4');
});
