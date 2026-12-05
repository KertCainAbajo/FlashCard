<?php

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('guests are redirected to login from deck pages', function () {
    Auth::logout();
    $deck = Deck::factory()->create();

    $this->get(route('decks.create'))->assertRedirect(route('login'));
    $this->get(route('decks.show', $deck))->assertRedirect(route('login'));
    $this->get(route('decks.edit', $deck))->assertRedirect(route('login'));
    $this->get(route('decks.study', $deck))->assertRedirect(route('login'));
});

test('dashboard lists only my decks with their card counts', function () {
    $mine = Deck::factory()->for($this->user)->has(Card::factory()->count(3))->create(['title' => 'My Spanish deck']);
    Deck::factory()->has(Card::factory()->count(5))->create(['title' => 'Somebody else\'s deck']);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('My Spanish deck')
        ->assertSee('3 cards')
        ->assertDontSee('Somebody else\'s deck');

    expect(Livewire::test('pages::dashboard')->instance()->decks->pluck('id')->all())->toBe([$mine->id]);
});

test('dashboard shows an empty state when I have no decks', function () {
    $this->get(route('dashboard'))->assertOk()->assertSee('No reviewers yet');
});

test('dashboard loads card counts without N+1 queries', function () {
    Deck::factory()->count(5)->for($this->user)->has(Card::factory()->count(2))->create();

    DB::enableQueryLog();
    Livewire::test('pages::dashboard');
    $deckQueries = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], '"decks"'));

    expect($deckQueries)->toHaveCount(1);
});

test('the create deck page is displayed', function () {
    $this->get(route('decks.create'))->assertOk()->assertSee('New Reviewer');
});

test('a deck can be created', function () {
    Livewire::test('pages::decks.create')
        ->set('form.title', 'Biology')
        ->set('form.description', 'Cells and stuff')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('decks.show', Deck::first()));

    $deck = Deck::sole();
    expect($deck->user_id)->toBe($this->user->id)
        ->and($deck->title)->toBe('Biology')
        ->and($deck->description)->toBe('Cells and stuff')
        ->and($deck->is_public)->toBeFalse();
});

test('an empty description is stored as null', function () {
    Livewire::test('pages::decks.create')
        ->set('form.title', 'Biology')
        ->set('form.description', '')
        ->call('save')
        ->assertHasNoErrors();

    expect(Deck::sole()->description)->toBeNull();
});

test('creating a deck validates its fields', function (array $data, array $errors) {
    Livewire::test('pages::decks.create')
        ->set($data)
        ->call('save')
        ->assertHasErrors($errors);

    expect(Deck::count())->toBe(0);
})->with([
    'title missing' => [['form.title' => ''], ['form.title' => 'required']],
    'title too long' => [['form.title' => str_repeat('a', 101)], ['form.title' => 'max']],
    'description too long' => [['form.title' => 'Ok', 'form.description' => str_repeat('a', 501)], ['form.description' => 'max']],
]);

test('validation errors have readable messages', function () {
    Livewire::test('pages::decks.create')
        ->set('form.title', '')
        ->call('save')
        ->assertSee('The title field is required.');
});

test('the edit deck page is displayed', function () {
    $deck = Deck::factory()->for($this->user)->create(['title' => 'Old title']);

    $this->get(route('decks.edit', $deck))->assertOk()->assertSee('Old title');
});

test('a deck can be updated', function () {
    $deck = Deck::factory()->for($this->user)->create(['title' => 'Old title']);

    Livewire::test('pages::decks.edit', ['deck' => $deck])
        ->assertSet('form.title', 'Old title')
        ->set('form.title', 'New title')
        ->set('form.description', 'New description')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('decks.show', $deck));

    expect($deck->fresh())
        ->title->toBe('New title')
        ->description->toBe('New description');
});

test('updating a deck validates its fields', function () {
    $deck = Deck::factory()->for($this->user)->create(['title' => 'Old title']);

    Livewire::test('pages::decks.edit', ['deck' => $deck])
        ->set('form.title', '')
        ->call('save')
        ->assertHasErrors(['form.title' => 'required']);

    expect($deck->fresh()->title)->toBe('Old title');
});

test('deleting a deck asks for confirmation first', function () {
    $deck = Deck::factory()->for($this->user)->create();

    Livewire::test('pages::dashboard')
        ->call('confirmDelete', $deck->id)
        ->assertSet('deletingDeckId', $deck->id);

    expect(Deck::count())->toBe(1);
});

test('deleting a deck moves it to the trash with its cards', function () {
    $deck = Deck::factory()->for($this->user)->has(Card::factory()->count(2))->create();

    Livewire::test('pages::dashboard')
        ->call('confirmDelete', $deck->id)
        ->assertSee('will be moved to the trash')
        ->call('deleteDeck')
        ->assertHasNoErrors()
        ->assertSet('deletingDeckId', null)
        ->assertDontSee($deck->title);

    $this->assertSoftDeleted($deck);
    expect(Deck::count())->toBe(0)
        ->and(Card::count())->toBe(2) // the cards stay with the deck in the trash
        ->and(Deck::withTrashed()->count())->toBe(1);
});

test('the app calls decks "reviewers" in the interface', function () {
    $this->get(route('dashboard'))
        ->assertSee('My Reviewers')
        ->assertSee('New Reviewer')
        ->assertDontSee('My decks')
        ->assertDontSee('New deck');
});

test('the new reviewer page has a live preview, title ideas and the next steps', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('decks.create'))
        ->assertOk()
        ->assertSeeHtml('data-test="deck-preview"')
        ->assertSeeHtml('data-test="title-suggestions"')
        ->assertSee('Spanish vocabulary')
        ->assertSeeHtml('data-test="next-steps"')
        ->assertSeeInOrder(['Name it', 'Add cards', 'Study']);
});

test('the edit page previews the reviewer without the new-reviewer extras', function () {
    $user = User::factory()->create();
    $deck = Deck::factory()->for($user)->create(['title' => 'Chemistry']);
    Card::factory()->count(2)->for($deck)->create();

    $this->actingAs($user)->get(route('decks.edit', $deck))
        ->assertOk()
        ->assertSee('Edit Reviewer')
        ->assertSeeHtml('data-test="deck-preview"')
        ->assertSee('2 cards')
        ->assertDontSeeHtml('data-test="title-suggestions"')
        ->assertDontSeeHtml('data-test="next-steps"');
});
