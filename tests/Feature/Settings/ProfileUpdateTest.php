<?php

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Exceptions\PublicPropertyNotFoundException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('profile page is displayed', function () {
    $this->actingAs($user = User::factory()->create());

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertSee($user->email)
        ->assertDontSee(route('profile.edit').'/security');
});

test('the name can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($user->refresh()->name)->toEqual('Test User');
});

test('the name is required', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::settings.profile')
        ->set('name', '')
        ->call('updateProfileInformation')
        ->assertHasErrors(['name' => 'required']);
});

test('the email comes from Google and cannot be changed', function () {
    $user = User::factory()->create(['email' => 'maria@gmail.com']);

    $this->actingAs($user);

    Livewire::test('pages::settings.profile')
        ->set('email', 'other@example.com')
        ->call('updateProfileInformation');

    expect($user->refresh()->email)->toBe('maria@gmail.com');
})->throws(PublicPropertyNotFoundException::class);

test('user can delete their account by typing DELETE', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::settings.delete-user-modal')
        ->set('confirmation', 'DELETE')
        ->call('deleteUser')
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('the account is kept unless DELETE is typed', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::settings.delete-user-modal')
        ->set('confirmation', 'delete me')
        ->call('deleteUser')
        ->assertHasErrors(['confirmation']);

    expect($user->fresh())->not->toBeNull();
});

test('the profile card shows the account at a glance', function () {
    $user = User::factory()->create(['name' => 'Ada Lovelace']);
    $deck = Deck::factory()->for($user)->create();
    Card::factory()->count(3)->for($deck)->create();

    $this->actingAs($user)->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('AL')
        ->assertSee('Signed in with Google')
        ->assertSee('Member since')
        ->assertSeeHtml('data-test="profile-reviewers">1<')
        ->assertSeeHtml('data-test="profile-cards">3<')
        ->assertSee('Danger zone');
});

test('the appearance page has a light, dark and system theme picker', function () {
    $this->actingAs(User::factory()->create())->get(route('appearance.edit'))
        ->assertOk()
        ->assertSeeHtml('data-test="theme-picker"')
        ->assertSeeInOrder(['Light', 'Dark', 'System'])
        ->assertSeeHtml('x-model="$flux.appearance"');
});
