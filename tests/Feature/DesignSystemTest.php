<?php

use Illuminate\Support\Facades\Route;

test('the public page presents FORMIQ as a design engineering product', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('FORMIQ')
        ->assertSee('Great design deserves a system.')
        ->assertSee('Explore Design Systems')
        ->assertSee('Illustrative direction')
        ->assertSee('Plans in development')
        ->assertSee('Live browser scanning and audit results are not implemented');
});

test('the public page offers English, French, and Arabic locales', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('data-locale-choice="en"', false)
        ->assertSee('data-locale-choice="fr"', false)
        ->assertSee('data-locale-choice="ar"', false)
        ->assertSee('data-i18n="navStudio"', false)
        ->assertSee('Français')
        ->assertSee('العربية');
});

test('the internal component reference renders in the test environment', function () {
    expect(app()->environment())->toBe('testing')
        ->and(Route::has('internal.components'))->toBeTrue();

    $this->get(route('internal.components'))
        ->assertOk()
        ->assertSee('Component library')
        ->assertSee('Color tokens')
        ->assertSee('On this page')
        ->assertSee('Studio workspace layout')
        ->assertSee('RTL')
        ->assertSee('Copyable Blade example')
        ->assertSee('Copy example');
});

test('the app preview route stays inside the local development route group', function () {
    expect(app()->environment())->toBe('testing')
        ->and(Route::has('internal.app-preview'))->toBeTrue();

    $this->get(route('internal.app-preview'))
        ->assertOk()
        ->assertSee('Start with the design foundation')
        ->assertSee('Upcoming product areas')
        ->assertDontSee('Unavailable');
});
