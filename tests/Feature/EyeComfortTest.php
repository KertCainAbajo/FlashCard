<?php

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the appearance settings page has the eye comfort options', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('appearance.edit'))
        ->assertOk()
        ->assertSee('Eye comfort')
        ->assertSee('Warm screen tint')
        ->assertSee('Calm mode')
        ->assertSee('Text size')
        ->assertSee('Break reminders')
        ->assertSee('x-data="comfortSettings"', escape: false);
});

test('every page applies the saved eye comfort settings before it paints', function (string $route) {
    $this->get(route($route))
        ->assertOk()
        ->assertSee("localStorage.getItem('acadecards.comfort')", escape: false)
        ->assertSee("r.setAttribute('data-warm', '')", escape: false);
})->with(['home', 'login', 'privacy']);

test('the study page includes the hidden break reminder', function () {
    $user = User::factory()->create();
    $deck = Deck::factory()->for($user)->create();
    Card::factory()->for($deck)->create();

    $this->actingAs($user)
        ->get(route('decks.study', $deck))
        ->assertOk()
        ->assertSee('data-break-reminder', escape: false)
        ->assertSee('Time to rest your eyes')
        ->assertSee('data-break-action="rest"', escape: false);
});
