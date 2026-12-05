<?php

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    // The CSP is skipped while the Vite dev server runs; test it as the live site sends it.
    Vite::useHotFile(storage_path('framework/testing-no-vite-hot'));
});

/**
 * The nonce in the response's Content-Security-Policy.
 */
function cspNonce(TestResponse $response): string
{
    preg_match("/'nonce-([a-f0-9]{32})'/", (string) $response->headers->get('Content-Security-Policy'), $match);

    expect($match)->not->toBeEmpty();

    return $match[1];
}

/**
 * Every inline <script> on the page (not JSON data) must carry the CSP nonce, or browsers block it.
 */
function expectInlineScriptsCarry(TestResponse $response, string $nonce): void
{
    $dom = new DOMDocument;
    @$dom->loadHTML((string) $response->getContent());
    $inline = 0;

    foreach ($dom->getElementsByTagName('script') as $script) {
        if ($script->getAttribute('src') !== '' || $script->getAttribute('type') === 'application/json') {
            continue;
        }

        $inline++;
        expect($script->getAttribute('nonce'))->toBe($nonce, 'Inline script without the CSP nonce: '.substr(trim($script->textContent), 0, 80));
    }

    expect($inline)->toBeGreaterThan(0);
}

test('html pages send a strict content security policy', function () {
    $policy = (string) $this->get(route('home'))->assertOk()->headers->get('Content-Security-Policy');

    expect($policy)
        ->toContain("default-src 'self'")
        ->toContain("object-src 'none'")
        ->toContain("base-uri 'self'")
        ->toContain("form-action 'self'")
        ->toContain("frame-ancestors 'self'")
        ->toContain("connect-src 'self'")
        ->not->toContain("script-src 'self' 'unsafe-inline'");
});

test('every inline script carries the nonce of the policy', function (string $route, bool $auth) {
    $user = User::factory()->create();
    $deck = Deck::factory()->for($user)->create();
    Card::factory()->for($deck)->create();

    if ($auth) {
        $this->actingAs($user);
    }

    $response = $this->get(route($route, $route === 'decks.show' || $route === 'decks.study' ? $deck : []))->assertOk();

    expectInlineScriptsCarry($response, cspNonce($response));
})->with([
    'welcome' => ['home', false],
    'login' => ['login', false],
    'privacy' => ['privacy', false],
    'dashboard' => ['dashboard', true],
    'reviewer' => ['decks.show', true],
    'study' => ['decks.study', true],
    'settings' => ['profile.edit', true],
]);

test('error pages carry the nonce too', function () {
    $this->actingAs(User::factory()->create());
    $response = $this->get(route('decks.show', 999999))->assertNotFound();

    expectInlineScriptsCarry($response, cspNonce($response));
});

test('the nonce stays the same within a session, so pages opened with wire:navigate keep working', function () {
    $this->actingAs(User::factory()->create());

    $first = cspNonce($this->get(route('dashboard')));
    $second = cspNonce($this->get(route('trash')));

    expect($second)->toBe($first);

    // A new visitor (a new session) gets a different one.
    $this->flushSession();
    expect(cspNonce($this->get(route('privacy'))))->not->toBe($first);
});

test('https responses ask browsers to always use https', function () {
    $this->get('https://localhost/privacy')
        ->assertOk()
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000');

    expect($this->get('https://localhost/privacy')->headers->get('Content-Security-Policy'))->toContain('upgrade-insecure-requests');

    $this->get('http://localhost/privacy')->assertHeaderMissing('Strict-Transport-Security');
});

test('pages send the extra isolation headers', function () {
    $this->get(route('home'))
        ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
        ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');
});

test('guests are rate limited per IP address', function () {
    config(['app.rate_limits.guest' => 3]);

    foreach (range(1, 3) as $i) {
        $this->get(route('privacy'))->assertOk();
    }

    $this->get(route('privacy'))
        ->assertTooManyRequests()
        ->assertSee('Slow down a little')
        ->assertHeader('Retry-After');
});

test('signed-in users are rate limited per account, across pages', function () {
    config(['app.rate_limits.user' => 4]);
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))->assertOk();
    $this->get(route('trash'))->assertOk();
    $this->get(route('inspiration'))->assertOk();
    $this->get(route('profile.edit'))->assertOk();
    $this->get(route('dashboard'))->assertTooManyRequests();

    // Another account is not affected.
    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk();
});

test('adding cards too fast is refused with a clear message', function () {
    $user = User::factory()->create();
    $deck = Deck::factory()->for($user)->create();
    $this->actingAs($user);

    foreach (range(1, 60) as $i) {
        RateLimiter::hit('action:add-card:'.$user->id, 60);
    }

    Livewire::test('pages::decks.show', ['deck' => $deck])
        ->set('newCard.front', 'Q')
        ->set('newCard.back', 'A')
        ->call('addCard')
        ->assertHasErrors(['newCard.front']);

    expect($deck->cards()->count())->toBe(0);
});

test('making reviewers too fast is refused', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    foreach (range(1, 20) as $i) {
        RateLimiter::hit('action:create-reviewer:'.$user->id, 60);
    }

    Livewire::test('pages::decks.create')
        ->set('form.title', 'Spam')
        ->call('save')
        ->assertHasErrors(['form.title']);

    expect($user->decks()->count())->toBe(0);
});

test('trash buttons pressed too fast do nothing', function () {
    $user = User::factory()->create();
    $deck = Deck::factory()->for($user)->create();
    $deck->delete();
    $this->actingAs($user);

    foreach (range(1, 60) as $i) {
        RateLimiter::hit('action:trash:'.$user->id, 60);
    }

    Livewire::test('pages::trash')->call('restoreDeck', $deck->id);

    expect($deck->fresh()->trashed())->toBeTrue();
});

test('an account cannot make more reviewers than its cap, counting the trash', function () {
    config(['app.limits.reviewers' => 2]);
    $user = User::factory()->create();
    Deck::factory()->for($user)->create();
    Deck::factory()->for($user)->create()->delete(); // in the Trash: still counts
    $this->actingAs($user);

    Livewire::test('pages::decks.create')
        ->set('form.title', 'One too many')
        ->call('save')
        ->assertHasErrors(['form.title']);

    expect($user->decks()->withTrashed()->count())->toBe(2);
});

test('an account cannot store more cards than its cap', function () {
    config(['app.limits.cards' => 3]);
    $user = User::factory()->create();
    $deck = Deck::factory()->for($user)->create();
    Card::factory()->count(2)->for($deck)->create();
    Card::factory()->for($deck)->create()->delete(); // in the Trash: still counts
    $this->actingAs($user);

    Livewire::test('pages::decks.show', ['deck' => $deck])
        ->set('newCard.front', 'Q')
        ->set('newCard.back', 'A')
        ->call('addCard')
        ->assertHasErrors(['newCard.front']);

    expect($deck->cards()->withTrashed()->count())->toBe(3);
});

test('saving generated cards respects the card cap and keeps the cards on screen', function () {
    config(['app.limits.cards' => 2]);
    $user = User::factory()->create();
    $deck = Deck::factory()->for($user)->create();
    $this->actingAs($user);

    Livewire::test('pages::decks.generate', ['deck' => $deck])
        ->set('cards', [
            ['front' => 'Q1', 'back' => 'A1', 'selected' => true],
            ['front' => 'Q2', 'back' => 'A2', 'selected' => true],
            ['front' => 'Q3', 'back' => 'A3', 'selected' => true],
        ])
        ->call('save')
        ->assertNoRedirect()
        ->assertSet('errorMessage', fn (?string $message) => str_contains((string) $message, 'limit of 2 cards'))
        ->assertCount('cards', 3);

    expect($deck->cards()->count())->toBe(0);
});

test('session cookies are http-only and same-site', function () {
    $cookie = collect($this->get(route('home'))->headers->getCookies())
        ->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));

    expect($cookie)->not->toBeNull()
        ->and($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->getSameSite())->toBe('lax');
});
