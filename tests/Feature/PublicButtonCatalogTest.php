<?php

use App\Support\ButtonLibrary\ButtonLibraryCatalog;

test('the complete button catalog is available on a public paginated page', function () {
    $this->get(route('buttons.index'))
        ->assertOk()
        ->assertSee('Buttons for your next website')
        ->assertSee('1,231')
        ->assertSee('Page')
        ->assertSee('Copy code')
        ->assertSee('uiverse.io');
});

test('the button catalog can be searched by creator and tags', function () {
    $this->get(route('buttons.index', ['q' => 'social media']))
        ->assertOk()
        ->assertSee('social media')
        ->assertSee('Afraid Eagle 38')
        ->assertDontSee('Hungry Penguin 30');
});

test('the catalog shows source code escaped while previews block scripts and external connections', function () {
    $this->get(route('buttons.index'))
        ->assertOk()
        ->assertSee('&lt;button', false);

    $preview = $this->get(route('buttons.preview', ['button' => '0x-Sarthak_hungry-penguin-30']))
        ->assertOk()
        ->assertSee('<button', false)
        ->assertHeaderContains('Content-Security-Policy', "script-src 'none'")
        ->assertHeaderContains('Content-Security-Policy', "connect-src 'none'")
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($preview->baseResponse->headers->get('Content-Security-Policy'))->toContain("default-src 'none'");
});

test('unknown button previews return not found', function () {
    $this->get(route('buttons.preview', ['button' => 'unknown-button']))
        ->assertNotFound();
});

test('the Studio catalog summary is small and the export contains the full metadata-only snapshot', function () {
    $catalog = app(ButtonLibraryCatalog::class);
    $summary = $catalog->summary();
    $manifest = $catalog->catalog();
    $export = $catalog->exportData();
    $firstItem = $export['items'][0];

    expect($summary['count'])->toBe($manifest['count'])
        ->and($summary['source_commit'])->toBe($manifest['sourceCommit'])
        ->and($export['count'])->toBe(1231)
        ->and(count($export['items']))->toBe(1231)
        ->and(array_keys($firstItem))->toBe(['id', 'title', 'author', 'tags', 'source_url', 'repository_url'])
        ->and(is_file(resource_path('data/uiverse-buttons/snippets/'.$manifest['items'][0]['filename'])))->toBeTrue();
});
