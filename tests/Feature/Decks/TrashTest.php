<?php

use App\Models\Card;
use App\Models\Deck;
use App\Models\Review;
use App\Models\User;
use App\Services\Trash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

function trashPage(): Testable
{
    return Livewire::test('pages::trash');
}

test('the trash page loads, shows an empty state, and is linked from the sidebar', function () {
    $this->get(route('trash'))
        ->assertOk()
        ->assertSee('The trash is empty');

    $this->get(route('dashboard'))->assertSee(route('trash'));
});

test('guests cannot open the trash', function () {
    Auth::logout();

    $this->get(route('trash'))->assertRedirect(route('login'));
});

test('the trash lists deleted decks and deleted cards, but not active ones or other users\' items', function () {
    $active = Deck::factory()->for($this->user)->create(['title' => 'Still here']);
    $trashedDeck = Deck::factory()->for($this->user)->has(Card::factory()->count(3))->create(['title' => 'Old Biology']);
    $trashedDeck->delete();

    $trashedCard = Card::factory()->for($active)->create(['front' => 'Capital of Peru?', 'back' => 'Lima']);
    $trashedCard->delete();
    Card::factory()->for($active)->create(['front' => 'Active card']);

    $otherUsersDeck = Deck::factory()->create(['title' => 'Someone else']);
    $otherUsersDeck->delete();

    trashPage()
        ->assertSee('Old Biology')
        ->assertSee('3 cards')
        ->assertSee('Capital of Peru?')
        ->assertSee('From "Still here"')
        ->assertDontSee('Active card')
        ->assertDontSee('Someone else')
        ->assertSet('total', 2);
});

test('cards inside a deleted deck are not listed separately', function () {
    $deck = Deck::factory()->for($this->user)->create();
    $card = Card::factory()->for($deck)->create(['front' => 'Trashed before its deck']);
    $card->delete();
    $deck->delete();

    trashPage()
        ->assertDontSee('Trashed before its deck')
        ->assertSet('total', 1);
});

test('restoring a deck brings it back with its cards', function () {
    $deck = Deck::factory()->for($this->user)->has(Card::factory()->count(2))->create(['title' => 'Spanish']);
    $deck->delete();

    $this->get(route('decks.show', $deck))->assertNotFound();

    trashPage()
        ->call('restoreDeck', $deck->id)
        ->assertHasNoErrors()
        ->assertSee('The trash is empty');

    $this->assertNotSoftDeleted($deck);
    $this->get(route('decks.show', $deck))->assertOk();
    $this->get(route('dashboard'))->assertSee('Spanish')->assertSee('2 cards');
});

test('restoring a card puts it back in its deck', function () {
    $deck = Deck::factory()->for($this->user)->create();
    $card = Card::factory()->for($deck)->create(['front' => 'Back again']);
    $card->delete();

    trashPage()->call('restoreCard', $card->id)->assertHasNoErrors();

    $this->assertNotSoftDeleted($card);
    $this->get(route('decks.show', $deck))->assertSee('Back again');
});

test('deleting a deck forever removes it, its cards and their review history', function () {
    $deck = Deck::factory()->for($this->user)->create();
    $cards = Card::factory()->for($deck)->count(2)->create();
    Review::factory()->for($cards[0])->for($this->user)->create();
    $deck->delete();

    trashPage()->call('deleteDeckForever', $deck->id)->assertHasNoErrors();

    expect(Deck::withTrashed()->count())->toBe(0)
        ->and(Card::withTrashed()->count())->toBe(0)
        ->and(Review::count())->toBe(0);
});

test('deleting a card forever removes only that card', function () {
    $deck = Deck::factory()->for($this->user)->create();
    $gone = Card::factory()->for($deck)->create();
    $kept = Card::factory()->for($deck)->create();
    $gone->delete();

    trashPage()->call('deleteCardForever', $gone->id)->assertHasNoErrors();

    expect(Card::withTrashed()->pluck('id')->all())->toBe([$kept->id]);
});

test('restore all brings back every deck and card, including cards deleted inside deleted decks', function () {
    $activeDeck = Deck::factory()->for($this->user)->create();
    $looseCard = Card::factory()->for($activeDeck)->create();
    $looseCard->delete();

    $trashedDeck = Deck::factory()->for($this->user)->create();
    $innerCard = Card::factory()->for($trashedDeck)->create();
    $innerCard->delete();
    $trashedDeck->delete();

    $mineToo = Deck::factory()->for($this->user)->create();
    $mineToo->delete();

    $others = Deck::factory()->create();
    $others->delete();

    trashPage()
        ->call('restoreAll')
        ->assertHasNoErrors()
        ->assertSee('The trash is empty');

    expect(Deck::onlyTrashed()->pluck('id')->all())->toBe([$others->id])
        ->and(Card::onlyTrashed()->count())->toBe(0);
});

test('delete all empties the trash forever without touching active items or other users', function () {
    $activeDeck = Deck::factory()->for($this->user)->create();
    $activeCard = Card::factory()->for($activeDeck)->create();
    $looseCard = Card::factory()->for($activeDeck)->create();
    $looseCard->delete();

    $trashedDeck = Deck::factory()->for($this->user)->has(Card::factory()->count(2))->create();
    $trashedDeck->delete();

    $others = Deck::factory()->has(Card::factory())->create();
    $others->delete();

    trashPage()
        ->assertSee('2 items will be deleted permanently')
        ->call('emptyTrash')
        ->assertHasNoErrors()
        ->assertSee('The trash is empty');

    expect(Deck::withTrashed()->pluck('id')->sort()->values()->all())->toBe([$activeDeck->id, $others->id])
        ->and(Card::withTrashed()->where('deck_id', $activeDeck->id)->pluck('id')->all())->toBe([$activeCard->id])
        ->and(Card::withTrashed()->where('deck_id', $others->id)->count())->toBe(1);
});

test('another user\'s trash items cannot be restored or deleted, even with their ids', function () {
    $deck = Deck::factory()->create();
    $card = Card::factory()->for(Deck::factory()->create())->create();
    $deck->delete();
    $card->delete();

    foreach ([['restoreDeck', $deck->id], ['deleteDeckForever', $deck->id], ['restoreCard', $card->id], ['deleteCardForever', $card->id]] as [$action, $id]) {
        trashPage()->call($action, $id)->assertNotFound();
    }

    $this->assertSoftDeleted($deck);
    $this->assertSoftDeleted($card);
});

test('active items cannot be "restored" or deleted forever through the trash', function () {
    $deck = Deck::factory()->for($this->user)->create();
    $card = Card::factory()->for($deck)->create();

    trashPage()->call('deleteDeckForever', $deck->id)->assertNotFound();
    trashPage()->call('deleteCardForever', $card->id)->assertNotFound();

    expect($deck->fresh())->not->toBeNull()
        ->and($card->fresh())->not->toBeNull();
});

test('a deleted deck\'s pages are not found', function (string $route) {
    $deck = Deck::factory()->for($this->user)->create();
    $deck->delete();

    $this->get(route($route, $deck))->assertNotFound();
})->with(['decks.show', 'decks.edit', 'decks.study', 'decks.generate']);

test('deleted cards are left out of study sessions and deck counts', function () {
    $deck = Deck::factory()->for($this->user)->create();
    $kept = Card::factory()->for($deck)->due()->create();
    Card::factory()->for($deck)->due()->create()->delete();
    Card::factory()->for($deck)->create()->delete();

    expect($deck->studyQueue())->toBe([$kept->id]);

    $withCounts = Deck::withStudyCounts()->find($deck->id);
    expect($withCounts->cards_count)->toBe(1)
        ->and($withCounts->due_cards_count)->toBe(1)
        ->and($withCounts->new_cards_count)->toBe(0);
});

test('AI-generated cards cannot be saved into a deck in the trash', function () {
    $deck = Deck::factory()->for($this->user)->create();
    $trashed = Deck::factory()->for($this->user)->create();
    $trashed->delete();

    Livewire::test('pages::decks.generate', ['deck' => $deck])
        ->set('cards', [['front' => 'Q', 'back' => 'A', 'selected' => true]])
        ->set('targetDeckId', $trashed->id)
        ->call('save')
        ->assertHasErrors(['targetDeckId' => 'exists']);

    expect(Card::withTrashed()->count())->toBe(0);
});

test('long lists of trashed cards are paginated', function () {
    $deck = Deck::factory()->for($this->user)->create();
    Card::factory()->for($deck)->count(35)->create()->each->delete();

    trashPage()
        ->assertSet('total', 35)
        ->assertSee('35 cards')
        ->tap(fn ($page) => expect($page->get('cards')->count())->toBe(30));
});

test('the trash count matches what the page lists', function () {
    $deck = Deck::factory()->for($this->user)->create();
    Card::factory()->for($deck)->count(2)->create()->each->delete();
    Deck::factory()->for($this->user)->create()->delete();

    expect(app(Trash::class)->count($this->user))->toBe(3);
});

test('uploads still work after a deck was restored (sanity)', function () {
    config(['services.gemini.key' => 'k']);
    $deck = Deck::factory()->for($this->user)->create();
    $deck->delete();
    $deck->restore();

    Livewire::test('pages::decks.generate', ['deck' => $deck])
        ->set('newUploads', [UploadedFile::fake()->createWithContent('a.txt', 'x')])
        ->assertCount('uploads', 1);
});

test('the delete-forever confirmation survives a reviewer title with quotes', function () {
    $deck = Deck::factory()->for($this->user)->create(['title' => 'The "Big" Exam']);
    $deck->delete();

    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8"?>'.trashPage()->html());
    /** @var DOMElement|null $button */
    $button = (new DOMXPath($dom))->query('//*[@data-test="delete-deck-forever-'.$deck->id.'"]')->item(0);

    // A raw double quote in the message used to end the x-on:click attribute early, so the dialog never opened.
    expect($button)->not->toBeNull()
        ->and($button->getAttribute('x-on:click'))
        ->toContain('and its cards will be gone for good')
        ->toContain('$wire.deleteDeckForever('.$deck->id.')');
});

test('the filter appears only when the trash holds both reviewers and cards', function () {
    $deck = Deck::factory()->for($this->user)->create();
    $deck->delete();

    trashPage()->assertDontSeeHtml('data-test="trash-filter"')->assertSee('1 item');

    $keep = Deck::factory()->for($this->user)->create();
    Card::factory()->for($keep)->create()->delete();

    trashPage()
        ->assertSeeHtml('data-test="trash-filter"')
        ->assertSee('2 items')
        ->assertSee(['1 reviewer', '1 card']);
});

test('the empty trash links back to My Reviewers', function () {
    trashPage()
        ->assertSeeHtml('data-test="trash-empty"')
        ->assertSee('Back to My Reviewers')
        ->assertSee(route('dashboard'));
});
