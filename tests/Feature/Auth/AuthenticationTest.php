<?php

use App\Models\User;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.google.client_id' => 'test-client-id',
        'services.google.client_secret' => 'test-client-secret',
    ]);
});

/**
 * Make Socialite return this Google user instead of calling Google.
 *
 * @param  array<string, mixed>  $overrides
 */
function fakeGoogleUser(array $overrides = []): GoogleUser
{
    $raw = array_merge([
        'sub' => '1234567890',
        'name' => 'Maria Santos',
        'email' => 'Maria.Santos@gmail.com',
        'email_verified' => true,
    ], $overrides);

    $user = (new GoogleUser)->setRaw($raw)->map([
        'id' => $raw['sub'],
        'name' => $raw['name'],
        'email' => $raw['email'],
    ]);

    Socialite::shouldReceive('driver->user')->andReturn($user);

    return $user;
}

test('the login page shows only the Google button', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Continue with Google')
        ->assertSee('href="'.route('auth.google').'"', escape: false)
        ->assertSee('Your account is created the first time')
        ->assertDontSee('type="password"', escape: false)
        ->assertDontSee('name="email"', escape: false);
});

test('login is a pop-up on the welcome page, open at once on /login', function () {
    $this->get(route('home'))
        ->assertSee('data-login-dialog', escape: false)
        ->assertDontSee('data-open-on-load', escape: false)
        ->assertSee('data-open-login', escape: false);

    $this->get(route('login'))
        ->assertSee('Study with intent.')
        ->assertSee('data-open-on-load', escape: false);
});

test('sign-in errors are shown in the pop-up', function () {
    $this->withSession(['error' => 'Google sign-in was cancelled. Please try again.'])
        ->get(route('login'))
        ->assertSee('data-test="login-error"', escape: false)
        ->assertSee('Google sign-in was cancelled');
});

test('logged in users do not get the pop-up', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertDontSee('data-login-dialog', escape: false);
});

test('the login page shows the terms and privacy consent', function () {
    $this->get(route('login'))
        ->assertSee('data-test="login-consent"', escape: false)
        ->assertSee(route('terms'))
        ->assertSee(route('privacy'));
});

test('password, registration, reset and two-factor routes are gone', function () {
    $this->post('/login', ['email' => 'a@example.com', 'password' => 'password'])->assertStatus(405);
    $this->get('/register')->assertRedirect('/login'); // old sign-up links still work
    $this->get('/forgot-password')->assertNotFound();
    $this->get('/two-factor-challenge')->assertNotFound();
    $this->get('/settings/security')->assertNotFound();
});

test('the Google button sends the user to Google', function () {
    $response = $this->get(route('auth.google'));

    $response->assertRedirect();
    expect($response->headers->get('Location'))
        ->toStartWith('https://accounts.google.com/o/oauth2/auth')
        ->toContain('client_id=test-client-id')
        ->toContain(urlencode(route('auth.google.callback')));
});

test('opening the site at another address starts Google sign-in from APP_URL', function () {
    config(['app.url' => 'http://localhost:8000']);

    $this->get('http://127.0.0.1:8000/auth/google')
        ->assertRedirect('http://localhost:8000/auth/google');
});

test('a new Google user gets an account and is logged in', function () {
    fakeGoogleUser();

    $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard', absolute: false));

    $user = User::sole();
    expect($user->name)->toBe('Maria Santos')
        ->and($user->email)->toBe('maria.santos@gmail.com')
        ->and($user->google_id)->toBe('1234567890')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->password)->toBeNull();

    $this->assertAuthenticatedAs($user);
});

test('a returning Google user is logged into the same account', function () {
    $user = User::factory()->create(['google_id' => '1234567890', 'name' => 'My Own Name']);
    fakeGoogleUser(['name' => 'Different Google Name']);

    $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
    expect(User::count())->toBe(1)
        ->and($user->fresh()->name)->toBe('My Own Name'); // the name chosen in Settings is kept
});

test('an existing account with the same email is linked to Google', function () {
    $user = User::factory()->withoutGoogle()->create(['email' => 'maria.santos@gmail.com']);
    fakeGoogleUser();

    $this->get(route('auth.google.callback'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->google_id)->toBe('1234567890')
        ->and(User::count())->toBe(1);
});

test('an email linked to a different Google account is refused', function () {
    User::factory()->create(['email' => 'maria.santos@gmail.com', 'google_id' => '999']);
    fakeGoogleUser();

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
});

test('a Google account without a verified email is refused', function () {
    fakeGoogleUser(['email_verified' => false]);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
    expect(User::count())->toBe(0);
});

test('cancelling on Google returns to the login page with a message', function () {
    $this->get(route('auth.google.callback', ['error' => 'access_denied']))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->followingRedirects()
        ->get(route('auth.google.callback', ['error' => 'access_denied']))
        ->assertSee('Google sign-in was cancelled');

    $this->assertGuest();
});

test('a failed Google response returns to the login page', function () {
    Socialite::shouldReceive('driver->user')->andThrow(new RuntimeException('Invalid state'));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
});

test('Google sign-in explains when it is not set up', function () {
    config(['services.google.client_id' => null]);

    $this->get(route('auth.google'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');
});

test('logged in users are sent to their reviewers instead of the login page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('login'))
        ->assertRedirect(route('dashboard'));
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('signing in with Google keeps the user signed in with a long-lived remember cookie', function () {
    fakeGoogleUser();

    $response = $this->get(route('auth.google.callback'));

    $recaller = Auth::guard('web')->getRecallerName();
    $response->assertCookie($recaller);

    $cookie = collect($response->headers->getCookies())->first(fn ($c) => $c->getName() === $recaller);
    expect($cookie->getExpiresTime())->toBeGreaterThan(now()->addYear()->getTimestamp())
        ->and(User::sole()->remember_token)->not->toBeEmpty();
});

test('after the session ends, the remember cookie alone signs the user back in', function () {
    fakeGoogleUser();
    $recaller = Auth::guard('web')->getRecallerName();
    $cookie = collect($this->get(route('auth.google.callback'))->headers->getCookies())
        ->first(fn ($c) => $c->getName() === $recaller);

    // A new visit: no session, only the remember cookie the browser kept.
    Auth::forgetGuards();
    $this->flushSession();

    $value = CookieValuePrefix::remove(decrypt($cookie->getValue(), false));

    $this->withCookie($recaller, $value)
        ->get(route('dashboard'))
        ->assertOk();

    $this->assertAuthenticatedAs(User::sole());
});

test('logging out signs out only this device, other devices stay signed in', function () {
    $user = User::factory()->create(['remember_token' => 'token-on-my-other-devices']);

    $this->actingAs($user)->post(route('logout'))->assertRedirect(route('home'));

    $this->assertGuest();
    expect($user->fresh()->remember_token)->toBe('token-on-my-other-devices');
});

test('logging out from a page left open too long still logs out instead of "Page expired"', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $request = Request::create(route('logout'), 'POST');
    $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));
    $request->setLaravelSession(app('session')->driver());
    app()->instance('request', $request);

    $response = app(ExceptionHandler::class)->render($request, new TokenMismatchException);

    expect($response->getStatusCode())->toBe(302)
        ->and($response->headers->get('Location'))->toBe(url('/'));
    $this->assertGuest();
});

test('other stale form posts go back to a fresh page instead of "Page expired"', function () {
    $request = Request::create(route('dashboard'), 'POST', server: ['HTTP_REFERER' => route('dashboard')]);
    $request->setLaravelSession(app('session')->driver());

    $response = app(ExceptionHandler::class)->render($request, new TokenMismatchException);

    expect($response->getStatusCode())->toBe(302);
});

test('a Google account without a password can never be signed into with a password', function () {
    $user = User::factory()->create(['password' => null]);

    expect(Auth::validate(['email' => $user->email, 'password' => '']))->toBeFalse()
        ->and(Auth::validate(['email' => $user->email, 'password' => 'anything']))->toBeFalse();
});
