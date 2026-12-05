<?php

use App\Models\Deck;
use App\Models\User;
use App\Support\Inspiration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

test('every verse and quote has text and a source, with no repeats', function () {
    foreach ([Inspiration::verses(), Inspiration::quotes()] as $items) {
        expect($items)->not->toBeEmpty();

        foreach ($items as $item) {
            expect(trim($item['text']))->not->toBe('')
                ->and(trim($item['source']))->not->toBe('');
        }

        expect(collect($items)->pluck('text')->unique())->toHaveCount(count($items));
    }
});

test('a different item shows each day, the same one all day, going through the whole list', function () {
    $verses = Inspiration::verses();
    $day = Carbon::parse('2026-12-05 00:05');

    expect(Inspiration::indexFor($verses, $day))->toBe(Inspiration::indexFor($verses, $day->copy()->setTime(23, 55)));

    $seen = collect(range(0, count($verses) - 1))
        ->map(fn (int $i) => Inspiration::indexFor($verses, $day->copy()->addDays($i)));

    expect($seen->unique())->toHaveCount(count($verses));
});

test('My Reviewers stays free of verses and quotes, so studying is not interrupted', function () {
    $user = User::factory()->create();
    Deck::factory()->for($user)->create();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertDontSeeHtml('data-test="daily-inspiration"')
        ->assertDontSee('Verse of the day')
        ->assertDontSee('Quote of the day');

    $this->get(route('appearance.edit'))->assertDontSee('Daily inspiration');
});

test('the Inspiration page has every verse and quote for the endless feed, today first, linked from the sidebar', function () {
    $user = User::factory()->create();
    Deck::factory()->for($user)->create();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSee(route('inspiration'))
        ->assertSeeHtml('data-test="sidebar-inspiration"');

    $this->get(route('inspiration'))
        ->assertOk()
        ->assertSeeHtml('data-test="reel-feed"')
        ->assertSeeHtml('reelFeed(')
        ->assertSee(['For you', 'Verses', 'Quotes', 'Liked']);

    $page = Livewire\Livewire::test('pages::inspiration')->instance();
    $items = $page->items();

    expect($items)->toHaveCount(count(Inspiration::verses()) + count(Inspiration::quotes()))
        ->and(collect($items)->pluck('id')->unique())->toHaveCount(count($items))
        ->and($page->todayIds())->toBe([
            'verse-'.Inspiration::indexFor(Inspiration::verses(), now()),
            'quote-'.Inspiration::indexFor(Inspiration::quotes(), now()),
        ])
        ->and(collect($items)->pluck('id'))->toContain(...$page->todayIds());
});

test('guests cannot open the Inspiration page', function () {
    $this->get(route('inspiration'))->assertRedirect(route('login'));
});
