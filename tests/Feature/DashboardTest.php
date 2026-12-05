<?php

use App\Models\Card;
use App\Models\Deck;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the dashboard greets the user by first name', function () {
    $this->actingAs(User::factory()->create(['name' => 'MARIA CLARA SANTOS']))
        ->get(route('dashboard'))
        ->assertSee('Welcome back, Maria.');
});

test('the greeting keeps the capitals of a mixed-case name', function (string $name, string $greeting) {
    $this->actingAs(User::factory()->create(['name' => $name]))
        ->get(route('dashboard'))
        ->assertSee($greeting);
})->with([
    ['McDonald Smith', 'Welcome back, McDonald.'],
    ['JP Rizal', 'Welcome back, JP.'],
    ['maria clara', 'Welcome back, Maria.'],
    ['  Ana  ', 'Welcome back, Ana.'],
]);

test('a new user is invited to start a streak instead of seeing a 0-day streak', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertSee('Start a streak today')
        ->assertDontSee('0-day streak');
});

test('the dashboard shows study stats, a streak and the reviewer to study next', function () {
    $user = User::factory()->create();
    $biology = Deck::factory()->for($user)->create(['title' => 'Biology 101']);
    Card::factory()->count(5)->for($biology)->create();
    $history = Deck::factory()->for($user)->create(['title' => 'History']);
    Card::factory()->count(2)->for($history)->create();

    // Reviews today and on the two days before: a 3-day streak.
    $card = $biology->cards()->first();
    foreach ([0, 1, 2] as $daysAgo) {
        Review::create([
            'card_id' => $card->id,
            'user_id' => $user->id,
            'rating' => 3,
            'reviewed_at' => now()->subDays($daysAgo),
        ]);
    }

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSeeInOrder(['data-test="stat-ready"', '7'], escape: false)
        ->assertSeeInOrder(['data-test="stat-today"', '1'], escape: false)
        ->assertSeeInOrder(['data-test="stat-streak"', '3'], escape: false)
        ->assertSeeInOrder(['data-test="stat-cards"', '7'], escape: false)
        ->assertSeeInOrder(['data-test="up-next"', 'Biology 101', 'Study now'], escape: false);
});

test('there is no up next banner when everything is caught up', function () {
    $user = User::factory()->create();
    Deck::factory()->for($user)->create();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertDontSee('data-test="up-next"', escape: false)
        ->assertSee('Nothing is due right now');
});

test('an empty reviewer asks for cards instead of saying it is caught up', function () {
    $user = User::factory()->create();
    Deck::factory()->for($user)->create(['title' => 'Chemistry']);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSeeHtml('data-test="deck-empty"')
        ->assertSeeHtml('data-test="add-cards"')
        ->assertDontSee('All caught up');
});

test('this week shows the answers of the last 7 days', function () {
    $user = User::factory()->create();
    $card = Card::factory()->for(Deck::factory()->for($user))->create();
    foreach ([0, 0, 3, 9] as $daysAgo) {
        Review::create(['card_id' => $card->id, 'user_id' => $user->id, 'rating' => 3, 'reviewed_at' => now()->subDays($daysAgo)]);
    }

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSeeHtml('data-test="this-week"')
        ->assertSee('3 answers this week'); // the review 9 days ago is not counted
});

test('reviewers can be sorted by name or by what is due', function () {
    $user = User::factory()->create();
    $zoology = Deck::factory()->for($user)->create(['title' => 'Zoology', 'created_at' => now()->subDay()]);
    Card::factory()->count(3)->for($zoology)->create();
    Deck::factory()->for($user)->create(['title' => 'Algebra', 'created_at' => now()]);

    $this->actingAs($user);

    Livewire\Livewire::test('pages::dashboard')
        ->assertSeeInOrder(['Algebra', 'Zoology'])
        ->set('sort', 'due')
        ->assertSeeInOrder(['Zoology', 'Algebra'])
        ->set('sort', 'name')
        ->assertSeeInOrder(['Algebra', 'Zoology'])
        ->set('sort', 'nonsense')
        ->assertSet('sort', 'recent');
});
