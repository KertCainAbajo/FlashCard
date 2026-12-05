<?php

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the sidebar shows today\'s cards and links to the reviewer with the most to study', function () {
    $user = User::factory()->create();
    Deck::factory()->for($user)->has(Card::factory()->count(1))->create(['title' => 'Chemistry']);
    $biology = Deck::factory()->for($user)->has(Card::factory()->count(3))->create(['title' => 'Biology']);

    $this->actingAs($user)->get(route('trash'))
        ->assertOk()
        ->assertSeeHtml('data-test="sidebar-today"')
        ->assertSeeInOrder(['4', 'cards ready'])
        ->assertSee('Study Biology')
        ->assertSee(route('decks.study', $biology));
});

test('the sidebar says why there is nothing to study', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('trash'))->assertSee('No reviewers yet');

    $deck = Deck::factory()->for($user)->create();
    $this->get(route('trash'))->assertSee('No cards yet');

    Card::factory()->for($deck)->create(['due_at' => now()->addWeek(), 'repetitions' => 1]);
    $this->get(route('trash'))->assertSee('All caught up')->assertDontSeeHtml('data-test="sidebar-study-now"');
});

test('the sidebar counts reviewers and trash, and links to settings', function () {
    $user = User::factory()->create();
    Deck::factory()->for($user)->count(2)->create();
    Deck::factory()->for($user)->create()->delete();

    $html = $this->actingAs($user)->get(route('dashboard'))->getContent();

    expect($html)->toMatch('/data-test="sidebar-reviewers".*?data-flux-navlist-badge[^>]*>\s*2\s*</s')
        ->toMatch('/data-test="sidebar-trash".*?data-flux-navlist-badge[^>]*>\s*1\s*</s')
        ->toContain('data-test="sidebar-settings"');
});

test('a long name is shown in full when hovering the account card', function () {
    $user = User::factory()->create(['name' => 'Maria Clara Santos Dela Cruz Reyes']);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSeeHtml('title="Maria Clara Santos Dela Cruz Reyes"')
        ->assertSee($user->email)
        ->assertSeeHtml('data-test="logout-button"');
});
