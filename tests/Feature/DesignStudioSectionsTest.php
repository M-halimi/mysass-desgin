<?php

use App\Actions\DesignSystems\CreateDesignSystem;
use App\Actions\Workspaces\CreatePersonalWorkspace;
use App\Enums\WorkspaceRole;
use App\Livewire\DesignSystems\Editor as DesignSystemEditor;
use App\Models\DesignSystem;
use App\Models\User;
use App\Support\DesignSystems\SectionRegistry;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function createSectionBuilderSystem(User $user): DesignSystem
{
    $workspace = app(CreatePersonalWorkspace::class)->handle($user);

    return app(CreateDesignSystem::class)->handle(
        $user,
        $workspace,
        'Section builder system',
        'A section builder test system.',
        'saas-tech',
        ['brand_personality' => 'trustworthy'],
        'dual',
    );
}

test('legacy preset sections become editable and section changes persist without creating snapshots', function () {
    $owner = User::factory()->create();
    $system = createSectionBuilderSystem($owner);
    $originalSectionCount = count($system->sections);

    $this->actingAs($owner);
    $editor = Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ]);

    $editor->assertSet('sections.0.type', 'navigation')
        ->set('newSectionType', 'features')
        ->call('addSection')
        ->assertSet('saveStatus', 'studioSavedStatus');

    $system->refresh();
    $addedSection = $system->sections[$originalSectionCount];
    expect($system->sections)->toHaveCount($originalSectionCount + 1)
        ->and($addedSection['type'])->toBe('features')
        ->and($system->lock_version)->toBe(2)
        ->and($system->revision)->toBe(1)
        ->and($system->versions()->count())->toBe(1);

    $editor->call('moveSection', $originalSectionCount, -1);
    $system->refresh();
    expect($system->sections[$originalSectionCount - 1]['type'])->toBe('features');

    $editor->call('removeSection', $addedSection['id']);
    $system->refresh();
    expect($system->sections)->toHaveCount($originalSectionCount)
        ->and($system->versions()->count())->toBe(1);
});

test('section fields validate and safely render as escaped text', function () {
    $owner = User::factory()->create();
    $system = createSectionBuilderSystem($owner);
    $this->actingAs($owner);
    $editor = Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ]);

    $editor->set('sections.1.title', '<script>alert("section")</script>')
        ->assertSee('&lt;script&gt;alert(&quot;section&quot;)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert("section")</script>', false);

    expect($system->refresh()->sections[1]['title'])->toBe('<script>alert("section")</script>');

    $editor->set('sections.1.title', str_repeat('x', 101))
        ->assertHasErrors('sections.1.title');
    expect($system->refresh()->sections[1]['title'])->toBe('<script>alert("section")</script>');
});

test('section builder enforces workspace update policies and rejects unknown templates', function () {
    $owner = User::factory()->create();
    $system = createSectionBuilderSystem($owner);
    $workspace = $system->workspace;
    $viewer = User::factory()->create();
    $workspace->memberships()->create([
        'user_id' => $viewer->getKey(),
        'role' => WorkspaceRole::ClientViewer,
        'joined_at' => now(),
    ]);
    $viewer->forceFill(['current_workspace_id' => $workspace->getKey()])->save();

    $this->actingAs($viewer);
    Livewire::test(DesignSystemEditor::class, ['designSystemId' => $system->getKey(), 'themeKey' => 'light'])
        ->call('addSection')
        ->assertForbidden();

    $this->actingAs($owner);
    $editor = Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ]);

    $editor->set('newSectionType', 'script')
        ->call('addSection')
        ->assertHasErrors('newSectionType');

    expect($system->refresh()->sections)->toHaveCount(7);
});

test('section registry limits supported page previews to sixteen entries', function () {
    $registry = app(SectionRegistry::class);
    $sections = array_map(
        fn (int $index): array => $registry->make('features', 'section-'.$index),
        range(0, 16),
    );

    expect($registry->validate(array_slice($sections, 0, 16)))->toHaveCount(16)
        ->and(fn () => $registry->validate($sections))->toThrow(ValidationException::class);
});

test('studio preview renders visible saved section types in their saved order', function () {
    $owner = User::factory()->create();
    $system = createSectionBuilderSystem($owner);
    $registry = app(SectionRegistry::class);
    $this->actingAs($owner);

    foreach (array_chunk($registry->types(), 16) as $batchIndex => $types) {
        $sections = [];
        foreach ($types as $index => $type) {
            $section = $registry->make($type, 'preview-'.$batchIndex.'-'.$index);
            if ($batchIndex === 0 && $index === 5) {
                $section['visible'] = false;
            }
            $sections[] = $section;
        }

        $system->update(['sections' => $sections]);
        $html = Livewire::test(DesignSystemEditor::class, [
            'designSystemId' => $system->getKey(),
            'themeKey' => 'light',
        ])->html();
        $visibleSections = array_values(array_filter($sections, fn (array $section): bool => $section['visible']));
        $renderedPositions = array_map(
            fn (array $section): int|false => strpos($html, 'data-preview-section-id="'.$section['id'].'"'),
            $visibleSections,
        );

        expect(collect($renderedPositions)->contains(false))->toBeFalse()
            ->and($renderedPositions)->toEqual(collect($renderedPositions)->sort()->values()->all());

        foreach ($visibleSections as $section) {
            expect($html)->toContain('ds-page-section--'.$section['type']);
        }

        if ($batchIndex === 0) {
            expect($html)->not->toContain('data-preview-section-id="preview-0-5"');
        }
    }
});
