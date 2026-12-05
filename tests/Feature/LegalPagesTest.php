<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the privacy policy and terms are public pages', function (string $route, string $heading) {
    $this->get(route($route))
        ->assertOk()
        ->assertSee($heading)
        ->assertSee(route('privacy'))
        ->assertSee(route('terms'));
})->with([
    'privacy policy' => ['privacy', 'Privacy Policy'],
    'terms of use' => ['terms', 'Terms of Use'],
]);

test('the privacy policy describes the real data, cookies and AI sharing', function () {
    $this->get(route('privacy'))
        ->assertOk()
        ->assertSee('Data Privacy Act of 2012')
        ->assertSee(config('session.cookie'))
        ->assertSee('XSRF-TOKEN')
        ->assertSee('Gemini')
        ->assertSee('We do not use analytics, advertising or tracking tools')
        ->assertSee('National Privacy Commission');
});

test('the legal pages show the contact email when one is configured', function () {
    config(['app.operator' => 'Example School Org', 'app.contact_email' => 'privacy@example.com']);

    $this->get(route('privacy'))
        ->assertSee('Example School Org')
        ->assertSee('mailto:privacy@example.com', escape: false);

    $this->get(route('terms'))->assertSee('privacy@example.com');
});

test('the legal pages fall back to the site administrator without a contact email', function () {
    config(['app.contact_email' => null]);

    $this->get(route('terms'))
        ->assertOk()
        ->assertSee('contact the site administrator')
        ->assertDontSee('mailto:', escape: false);
});

test('the welcome, login and app pages link to the legal pages', function () {
    $this->get(route('home'))->assertSee(route('privacy'))->assertSee(route('terms'));
    $this->get(route('login'))->assertSee(route('privacy'))->assertSee(route('terms'));

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertSee(route('privacy'))
        ->assertSee(route('terms'))
        ->assertSee('Skip to main content');
});

test('the back button returns to the page the user came from', function () {
    $this->withHeader('referer', route('register'))
        ->get(route('privacy'))
        ->assertOk()
        ->assertSee('data-test="legal-back"', escape: false)
        ->assertSee('href="'.route('register').'"', escape: false);
});

test('the back button keeps the original page when switching between privacy and terms', function () {
    $this->withHeader('referer', route('login'))->get(route('terms'));

    $this->withHeader('referer', route('terms'))
        ->get(route('privacy'))
        ->assertSee('href="'.route('login').'"', escape: false);
});

test('the back button ignores other websites and falls back to a safe page', function () {
    $this->withHeader('referer', 'https://evil.example/phish')
        ->get(route('terms'))
        ->assertSee('href="'.route('home').'"', escape: false)
        ->assertDontSee('evil.example');

    $this->actingAs(User::factory()->create())
        ->withHeader('referer', 'https://evil.example/phish')
        ->get(route('privacy'))
        ->assertSee('href="'.route('dashboard').'"', escape: false);
});
