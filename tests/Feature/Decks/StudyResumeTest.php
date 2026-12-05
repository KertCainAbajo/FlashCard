<?php

use App\Enums\Rating;
use App\Models\Card;
use App\Models\Deck;
use App\Models\Review;
use App\Models\User;
use App\Services\StudyProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Session;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->deck = Deck::factory()->for($this->user)->create(['title' => 'Capitals']);
    $this->actingAs($this->user);

    $this->japan = Card::factory()->for($this->deck)->create(['front' => 'Japan']);
    $this->kenya = Card::factory()->for($this->deck)->create(['front' => 'Kenya']);
    $this->peru = Card::factory()->for($this->deck)->create(['front' => 'Peru']);
});

test('leaving mid-session and coming back resumes at the same card', function () {
    Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->call('rate', $this->japan->id, Rating::Good->value)
        ->call('rate', $this->kenya->id, Rating::Again->value);

    Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->assertSee('Peru')
        ->assertSee('Card 3 of 3')
        ->assertSeeHtml('data-test="resumed-note"')
        ->assertSee('Welcome back!');
});

test('the page knows a session is in progress only after the first answer', function () {
    $component = Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->assertSeeHtml('data-in-progress="false"');

    $component->call('rate', $this->japan->id, Rating::Good->value)
        ->assertSeeHtml('data-in-progress="true"')
        ->assertSee('Leave this study session?')
        ->assertSee('You have answered 1 of 3 cards.');
});

test('start over drops the saved place', function () {
    Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->call('rate', $this->japan->id, Rating::Good->value);

    Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->call('restart')
        ->assertDontSeeHtml('data-test="resumed-note"')
        ->assertSee('Card 1 of 2'); // Japan is no longer new, so only Kenya and Peru are left

    expect(StudyProgress::get($this->deck->id))->toBeNull();
});

test('"resume later" keeps the place and goes to the chosen page', function () {
    Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->call('rate', $this->japan->id, Rating::Good->value)
        ->call('leave', route('dashboard'), true)
        ->assertRedirect(route('dashboard'));

    expect(StudyProgress::get($this->deck->id)?->currentCardId())->toBe($this->kenya->id);
});

test('"end session" forgets the place', function () {
    Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->call('rate', $this->japan->id, Rating::Good->value)
        ->call('leave', route('dashboard'), false)
        ->assertRedirect(route('dashboard'));

    expect(StudyProgress::get($this->deck->id))->toBeNull();

    Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->assertDontSeeHtml('data-test="resumed-note"');
});

test('leaving only goes to pages of this site', function () {
    Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->call('rate', $this->japan->id, Rating::Good->value)
        ->call('leave', 'https://evil.example.com/phish', true)
        ->assertRedirect(route('decks.show', $this->deck));
});

test('a finished session is not offered for resuming', function () {
    Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->call('rate', $this->japan->id, Rating::Good->value)
        ->call('rate', $this->kenya->id, Rating::Good->value)
        ->call('rate', $this->peru->id, Rating::Good->value)
        ->assertSee('Session complete!');

    expect(StudyProgress::get($this->deck->id))->toBeNull();
});

test('saved progress older than a day is ignored', function () {
    Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->call('rate', $this->japan->id, Rating::Good->value);

    Session::put('study_progress.'.$this->deck->id.'.saved_at', time() - 90000);

    expect(StudyProgress::get($this->deck->id))->toBeNull();
});

test('retake goes through every card again without changing the schedule', function () {
    $component = Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->call('rate', $this->japan->id, Rating::Good->value)
        ->call('rate', $this->kenya->id, Rating::Good->value)
        ->call('rate', $this->peru->id, Rating::Good->value)
        ->assertSee('Retake all cards');

    $reviews = Review::count();
    $dueBefore = $this->japan->fresh()->due_at;

    $component->call('retake')
        ->assertSee('Japan')
        ->assertSee('Card 1 of 3')
        ->assertSeeHtml('data-test="practice-badge"')
        ->call('rate', $this->japan->id, Rating::Again->value)
        ->call('rate', $this->kenya->id, Rating::Good->value)
        ->call('rate', $this->peru->id, Rating::Good->value)
        ->call('rate', $this->japan->id, Rating::Good->value)
        ->assertSee('Session complete!')
        ->assertSee('Practice round: your review schedule was not changed.')
        ->assertSeeHtml('data-test="summary-wrong">1<');

    expect(Review::count())->toBe($reviews)
        ->and($this->japan->fresh()->due_at->equalTo($dueBefore))->toBeTrue();
});

test('a caught-up reviewer can still be practised', function () {
    Card::query()->update(['due_at' => now()->addWeek()]);

    Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->assertSee('All caught up!')
        ->call('retake')
        ->assertSee('Japan')
        ->assertSee('Card 1 of 3');
});

test('my reviewers shows a paused session with a resume button', function () {
    Livewire::test('pages::decks.study', ['deck' => $this->deck])
        ->call('rate', $this->japan->id, Rating::Good->value);

    $this->get(route('dashboard'))
        ->assertSeeHtml('data-test="deck-paused"')
        ->assertSee('Paused · 1 / 3')
        ->assertSeeHtml('data-test="resume-deck"');
});
