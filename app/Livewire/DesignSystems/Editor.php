<?php

namespace App\Livewire\DesignSystems;

use App\Actions\DesignSystems\DesignSystemSnapshot;
use App\Actions\DesignSystems\PublishDesignSystem;
use App\Actions\DesignSystems\SaveDesignSystem;
use App\Actions\DesignSystems\SaveDesignSystemSections;
use App\Actions\Workspaces\ResolveCurrentWorkspace;
use App\Models\DesignSystem;
use App\Models\Workspace;
use App\Support\ButtonLibrary\ButtonLibraryCatalog;
use App\Support\DesignSystems\ComponentMotionCatalog;
use App\Support\DesignSystems\ComponentRegistry;
use App\Support\DesignSystems\DesignSystemPresentation;
use App\Support\DesignSystems\DesignSystemRecommendations;
use App\Support\DesignSystems\ResponsiveConfiguration;
use App\Support\DesignSystems\SectionRegistry;
use App\Support\DesignSystems\TokenValueValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Editor extends Component
{
    private const HISTORY_LIMIT = 20;

    public int $designSystemId;

    public string $themeKey = 'light';

    public string $name = '';

    public string $description = '';

    public int $mobileBreakpoint = ResponsiveConfiguration::DEFAULT_MOBILE_BREAKPOINT_PX;

    public int $lockVersion = 1;

    public string $versionName = '';

    public string $versionNotes = '';

    /** @var array<string, string> */
    public array $tokens = [];

    /** @var array<string, string> Semantic token keys mapped to primitive token keys. */
    public array $tokenReferences = [];

    /** @var list<array{name: string, description: string, mobileBreakpoint: int, tokens: array<string, string>, tokenReferences: array<string, string>, componentValues: array<string, array{name: string, description: string, configuration: array<string, string>, mobile_configuration: array<string, string>, motion_configuration: array{effect: string, duration_token: string}}>}> */
    #[Locked]
    public array $undoHistory = [];

    /** @var list<array{name: string, description: string, mobileBreakpoint: int, tokens: array<string, string>, tokenReferences: array<string, string>, componentValues: array<string, array{name: string, description: string, configuration: array<string, string>, mobile_configuration: array<string, string>, motion_configuration: array{effect: string, duration_token: string}}>}> */
    #[Locked]
    public array $redoHistory = [];

    /** @var array{name: string, description: string, mobileBreakpoint: int, tokens: array<string, string>, tokenReferences: array<string, string>, componentValues: array<string, array{name: string, description: string, configuration: array<string, string>, mobile_configuration: array<string, string>, motion_configuration: array{effect: string, duration_token: string}}>}|null */
    #[Locked]
    public ?array $pendingUndoSnapshot = null;

    /** @var array<string, array{name: string, description: string, configuration: array<string, string>, mobile_configuration: array<string, string>, motion_configuration: array{effect: string, duration_token: string}}> */
    public array $componentValues = [];

    /** @var list<array{id: string, type: string, title: string, body: string, variant: string, visible: bool}> */
    public array $sections = [];

    public string $newSectionType = 'hero';

    public string $viewport = 'desktop';

    public string $componentState = 'default';

    /** @var list<string> */
    public array $dismissedRecommendationIds = [];

    public ?string $previewRecommendationId = null;

    public string $saveStatus = 'studioSavedStatus';

    public bool $saveBlocked = false;

    public function mount(int $designSystemId, string $themeKey = 'light'): void
    {
        $this->designSystemId = $designSystemId;
        $this->themeKey = in_array($themeKey, ['light', 'dark'], true) ? $themeKey : 'light';
        $this->loadEditorState();
    }

    public function setTheme(string $themeKey, SaveDesignSystem $saveDesignSystem): void
    {
        if ($this->saveBlocked || ! in_array($themeKey, ['light', 'dark'], true) || $themeKey === $this->themeKey) {
            return;
        }

        $system = $this->authorizedSystem('view');
        $nextTheme = $system->themes()->where('theme_key', $themeKey)->first();
        if (! $nextTheme) {
            return;
        }

        if (Gate::allows('update', $system)) {
            $currentTheme = $system->themes()->where('theme_key', $this->themeKey)->firstOrFail();
            $this->validate([
                'name' => ['required', 'string', 'max:120'],
                'description' => ['nullable', 'string', 'max:2000'],
                'mobileBreakpoint' => ['required', 'integer', 'between:480,1024'],
                'tokens' => ['required', 'array'],
                'tokens.*' => ['required', 'string', 'max:255'],
                'tokenReferences' => ['present', 'array'],
                'tokenReferences.*' => ['nullable', 'string', 'max:64'],
                'componentValues' => ['required', 'array'],
                'componentValues.*.name' => ['required', 'string', 'max:100'],
                'componentValues.*.description' => ['nullable', 'string', 'max:255'],
                'componentValues.*.configuration' => ['required', 'array'],
                'componentValues.*.configuration.*' => ['required', 'string', 'max:64'],
                'componentValues.*.mobile_configuration' => ['sometimes', 'array'],
                'componentValues.*.mobile_configuration.*' => ['nullable', 'string', 'max:64'],
                'componentValues.*.motion_configuration' => ['sometimes', 'array'],
                'componentValues.*.motion_configuration.effect' => ['required', 'string', 'in:none,lift,press'],
                'componentValues.*.motion_configuration.duration_token' => ['required', 'string', 'in:motion_fast,motion_standard'],
            ]);
            $saved = $saveDesignSystem->handle(
                auth()->user(),
                $system,
                $currentTheme,
                ['name' => trim($this->name), 'description' => trim($this->description) ?: null],
                $this->tokens,
                $this->componentValues,
                $this->lockVersion,
                false,
                [],
                $this->tokenReferences,
                $this->mobileBreakpoint,
            );
            if (! $saved) {
                $this->addError('conflict', 'This design system changed in another session. Reload the editor before switching themes.');
                $this->saveBlocked = true;
                $this->saveStatus = 'studioConflictStatus';

                return;
            }
        }

        $this->themeKey = $themeKey;
        $this->loadEditorState();
    }

    public function setViewport(string $viewport): void
    {
        if (in_array($viewport, ['desktop', 'tablet', 'mobile'], true)) {
            $this->viewport = $viewport;
        }
    }

    public function setComponentState(string $state): void
    {
        if (in_array($state, ['default', 'hover', 'active', 'focus', 'disabled', 'loading', 'error', 'success'], true)) {
            $this->componentState = $state;
        }
    }

    public function updating(string $property, mixed $value): void
    {
        if ($this->saveBlocked || ! $this->isPersistentProperty($property) || data_get($this, $property) === $value) {
            return;
        }

        $this->pendingUndoSnapshot = $this->captureHistorySnapshot();
    }

    public function previewRecommendation(
        string $id,
        DesignSystemRecommendations $recommendations,
        TokenValueValidator $tokenValidator,
    ): void {
        $recommendation = $this->findCurrentRecommendation($id, $recommendations, $tokenValidator);
        if (! $recommendation) {
            $this->clearRecommendationPreview();

            return;
        }

        $this->previewRecommendationId = $id;
        $this->dispatch('studio-recommendation-preview', values: [
            $recommendation['token_key'] => $recommendation['suggested_value'],
        ]);
    }

    public function clearRecommendationPreview(): void
    {
        $this->previewRecommendationId = null;
        $this->dispatch('studio-recommendation-preview', values: []);
    }

    public function dismissRecommendation(
        string $id,
        DesignSystemRecommendations $recommendations,
        TokenValueValidator $tokenValidator,
    ): void {
        if (! $this->findCurrentRecommendation($id, $recommendations, $tokenValidator)) {
            return;
        }

        $this->dismissedRecommendationIds = array_values(array_unique([
            ...$this->dismissedRecommendationIds,
            $id,
        ]));
        session()->put($this->recommendationSessionKey(), $this->dismissedRecommendationIds);

        if ($this->previewRecommendationId === $id) {
            $this->clearRecommendationPreview();
        }
    }

    public function applyRecommendation(
        string $id,
        DesignSystemRecommendations $recommendations,
        TokenValueValidator $tokenValidator,
    ): void {
        if ($this->saveBlocked) {
            return;
        }

        $this->authorizedSystem('update');
        $recommendation = $this->findCurrentRecommendation($id, $recommendations, $tokenValidator);
        if (! $recommendation) {
            return;
        }

        $tokenKey = $recommendation['token_key'];
        $value = $recommendation['suggested_value'];
        if (($this->tokens[$tokenKey] ?? null) !== $value) {
            $this->pendingUndoSnapshot = $this->captureHistorySnapshot();
        }
        unset($this->tokenReferences[$tokenKey]);
        $this->tokens[$tokenKey] = $value;
        $this->clearRecommendationPreview();

        $this->updated('tokens.'.$tokenKey, $value);
    }

    public function updated(string $property, mixed $value): void
    {
        if ($this->saveBlocked) {
            $this->pendingUndoSnapshot = null;

            return;
        }

        if (str_starts_with($property, 'sections.')) {
            $this->persistSections(app(SectionRegistry::class), app(SaveDesignSystemSections::class));

            return;
        }

        if (! $this->isPersistentProperty($property)) {
            return;
        }

        if (str_starts_with($property, 'tokens.')) {
            unset($this->tokenReferences[substr($property, strlen('tokens.'))]);
        }
        $this->syncLinkedTokenValues();

        if ($this->previewRecommendationId !== null) {
            $this->clearRecommendationPreview();
        }

        $system = $this->authorizedSystem('update');
        $this->saveStatus = 'studioSavingStatus';

        try {
            $this->validate([
                'name' => ['required', 'string', 'max:120'],
                'description' => ['nullable', 'string', 'max:2000'],
                'mobileBreakpoint' => ['required', 'integer', 'between:480,1024'],
                'tokens' => ['required', 'array'],
                'tokens.*' => ['required', 'string', 'max:255'],
                'tokenReferences' => ['present', 'array'],
                'tokenReferences.*' => ['nullable', 'string', 'max:64'],
                'componentValues' => ['required', 'array'],
                'componentValues.*.name' => ['required', 'string', 'max:100'],
                'componentValues.*.description' => ['nullable', 'string', 'max:255'],
                'componentValues.*.configuration' => ['required', 'array'],
                'componentValues.*.configuration.*' => ['required', 'string', 'max:64'],
                'componentValues.*.mobile_configuration' => ['sometimes', 'array'],
                'componentValues.*.mobile_configuration.*' => ['nullable', 'string', 'max:64'],
                'componentValues.*.motion_configuration' => ['sometimes', 'array'],
                'componentValues.*.motion_configuration.effect' => ['required', 'string', 'in:none,lift,press'],
                'componentValues.*.motion_configuration.duration_token' => ['required', 'string', 'in:motion_fast,motion_standard'],
            ]);

            $theme = $system->themes()->where('theme_key', $this->themeKey)->firstOrFail();
            $updated = app(SaveDesignSystem::class)->handle(
                auth()->user(),
                $system,
                $theme,
                ['name' => trim($this->name), 'description' => trim($this->description) ?: null],
                $this->tokens,
                $this->componentValues,
                $this->lockVersion,
                false,
                [],
                $this->tokenReferences,
                $this->mobileBreakpoint,
            );
        } catch (ValidationException $exception) {
            $this->pendingUndoSnapshot = null;
            $this->saveStatus = 'studioSaveFailedStatus';

            throw $exception;
        }

        if (! $updated) {
            $this->pendingUndoSnapshot = null;
            $this->saveBlocked = true;
            $this->addError('conflict', 'This design system changed in another session. Reload before saving more changes.');
            $this->saveStatus = 'studioConflictStatus';

            return;
        }

        $this->lockVersion = $updated->lock_version;
        $this->commitPendingHistory();
        $this->saveStatus = 'studioSavedStatus';
        $this->dispatch('design-system-autosaved');
    }

    public function undo(SaveDesignSystem $saveDesignSystem): void
    {
        $this->applyHistoryStep('undo', $saveDesignSystem);
    }

    public function redo(SaveDesignSystem $saveDesignSystem): void
    {
        $this->applyHistoryStep('redo', $saveDesignSystem);
    }

    public function saveSections(SectionRegistry $registry, SaveDesignSystemSections $saveSections): void
    {
        if (! $this->saveBlocked) {
            $this->persistSections($registry, $saveSections);
        }
    }

    public function addSection(SectionRegistry $registry, SaveDesignSystemSections $saveSections): void
    {
        if ($this->saveBlocked) {
            return;
        }

        $this->authorizedSystem('update');

        if (count($this->sections) >= 16) {
            $this->addError('sections', 'A design system can contain up to 16 preview sections.');

            return;
        }

        if (! in_array($this->newSectionType, $registry->types(), true)) {
            throw ValidationException::withMessages(['newSectionType' => 'Choose a supported section type.']);
        }

        $this->sections[] = $registry->make($this->newSectionType);
        $this->persistSections($registry, $saveSections);
    }

    public function moveSection(int $index, int $direction, SectionRegistry $registry, SaveDesignSystemSections $saveSections): void
    {
        if ($this->saveBlocked || ! in_array($direction, [-1, 1], true)) {
            return;
        }

        $this->authorizedSystem('update');
        $target = $index + $direction;
        if (! array_key_exists($index, $this->sections) || ! array_key_exists($target, $this->sections)) {
            return;
        }

        [$this->sections[$index], $this->sections[$target]] = [$this->sections[$target], $this->sections[$index]];
        $this->persistSections($registry, $saveSections);
    }

    public function removeSection(string $id, SectionRegistry $registry, SaveDesignSystemSections $saveSections): void
    {
        if ($this->saveBlocked) {
            return;
        }

        $this->authorizedSystem('update');
        $matchingIndex = null;
        foreach ($this->sections as $index => $section) {
            if ($section['id'] === $id) {
                $matchingIndex = $index;
                break;
            }
        }

        if ($matchingIndex === null) {
            return;
        }

        array_splice($this->sections, $matchingIndex, 1);
        $this->persistSections($registry, $saveSections);
    }

    public function save(SaveDesignSystem $saveDesignSystem): void
    {
        $system = $this->authorizedSystem('update');
        $theme = $system->themes()->where('theme_key', $this->themeKey)->firstOrFail();
        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'mobileBreakpoint' => ['required', 'integer', 'between:480,1024'],
            'versionName' => ['nullable', 'string', 'max:120'],
            'versionNotes' => ['nullable', 'string', 'max:1000'],
            'tokens' => ['required', 'array'],
            'tokens.*' => ['required', 'string', 'max:255'],
            'tokenReferences' => ['present', 'array'],
            'tokenReferences.*' => ['nullable', 'string', 'max:64'],
            'componentValues' => ['required', 'array'],
            'componentValues.*.name' => ['required', 'string', 'max:100'],
            'componentValues.*.description' => ['nullable', 'string', 'max:255'],
            'componentValues.*.configuration' => ['required', 'array'],
            'componentValues.*.configuration.*' => ['required', 'string', 'max:64'],
            'componentValues.*.mobile_configuration' => ['sometimes', 'array'],
            'componentValues.*.mobile_configuration.*' => ['nullable', 'string', 'max:64'],
            'componentValues.*.motion_configuration' => ['sometimes', 'array'],
            'componentValues.*.motion_configuration.effect' => ['required', 'string', 'in:none,lift,press'],
            'componentValues.*.motion_configuration.duration_token' => ['required', 'string', 'in:motion_fast,motion_standard'],
        ]);

        $updated = $saveDesignSystem->handle(
            auth()->user(),
            $system,
            $theme,
            ['name' => trim($this->name), 'description' => trim($this->description)],
            $this->tokens,
            $this->componentValues,
            $this->lockVersion,
            true,
            [
                'name' => $this->versionName ?: null,
                'notes' => $this->versionNotes ?: null,
            ],
            $this->tokenReferences,
            $this->mobileBreakpoint,
        );

        if (! $updated) {
            $this->saveBlocked = true;
            $this->addError('conflict', 'This design system changed in another session. Reload the editor before saving again.');
            $this->saveStatus = 'studioConflictStatus';

            return;
        }

        $this->loadEditorState();
        $this->saveBlocked = false;
        $this->saveStatus = 'studioSavedStatus';
        $this->dispatch('design-system-saved');
    }

    public function publish(SaveDesignSystem $saveDesignSystem, PublishDesignSystem $publishDesignSystem): void
    {
        $system = $this->authorizedSystem('update');
        $validated = $this->validate([
            'versionName' => ['nullable', 'string', 'max:120'],
            'versionNotes' => ['nullable', 'string', 'max:1000'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'mobileBreakpoint' => ['required', 'integer', 'between:480,1024'],
            'tokens' => ['required', 'array'],
            'tokens.*' => ['required', 'string', 'max:255'],
            'tokenReferences' => ['present', 'array'],
            'tokenReferences.*' => ['nullable', 'string', 'max:64'],
            'componentValues' => ['required', 'array'],
            'componentValues.*.name' => ['required', 'string', 'max:100'],
            'componentValues.*.description' => ['nullable', 'string', 'max:255'],
            'componentValues.*.configuration' => ['required', 'array'],
            'componentValues.*.configuration.*' => ['required', 'string', 'max:64'],
            'componentValues.*.mobile_configuration' => ['sometimes', 'array'],
            'componentValues.*.mobile_configuration.*' => ['nullable', 'string', 'max:64'],
            'componentValues.*.motion_configuration' => ['sometimes', 'array'],
            'componentValues.*.motion_configuration.effect' => ['required', 'string', 'in:none,lift,press'],
            'componentValues.*.motion_configuration.duration_token' => ['required', 'string', 'in:motion_fast,motion_standard'],
        ]);

        $theme = $system->themes()->where('theme_key', $this->themeKey)->firstOrFail();
        $saved = $saveDesignSystem->handle(
            auth()->user(),
            $system,
            $theme,
            ['name' => trim($this->name), 'description' => trim($this->description) ?: null],
            $this->tokens,
            $this->componentValues,
            $this->lockVersion,
            false,
            [],
            $this->tokenReferences,
            $this->mobileBreakpoint,
        );
        if (! $saved) {
            $this->saveBlocked = true;
            $this->addError('conflict', 'This design system changed in another session. Reload the editor before publishing.');
            $this->saveStatus = 'studioConflictStatus';

            return;
        }

        $version = $publishDesignSystem->handle(
            auth()->user(),
            $saved,
            $saved->lock_version,
            trim($validated['versionName']) ?: null,
            trim($validated['versionNotes']) ?: null,
        );

        $this->loadEditorState();
        $this->saveBlocked = false;
        $this->saveStatus = 'studioPublishedStatus';
        $this->dispatch('design-system-published');
    }

    public function restoreVersion(int $versionId, DesignSystemSnapshot $snapshotter, TokenValueValidator $tokenValues): void
    {
        $system = $this->authorizedSystem('update');
        $version = $system->versions()->whereKey($versionId)->firstOrFail();
        $snapshot = $version->snapshot;
        if (! is_string($snapshot['name'] ?? null)
            || trim($snapshot['name']) === ''
            || mb_strlen($snapshot['name']) > 120
            || (isset($snapshot['description']) && (! is_string($snapshot['description']) || mb_strlen($snapshot['description']) > 2000))
            || ! is_array($snapshot['themes'] ?? null)
            || ! is_array($snapshot['components'] ?? null)) {
            throw ValidationException::withMessages(['version' => 'The selected snapshot has invalid design system details.']);
        }

        DB::transaction(function () use ($system, $snapshot, $snapshotter, $tokenValues): void {
            $locked = $this->workspace()->designSystems()
                ->whereKey($system->getKey())
                ->with(['themes.tokens', 'components'])
                ->lockForUpdate()
                ->firstOrFail();
            if ($locked->lock_version !== $this->lockVersion) {
                throw ValidationException::withMessages(['conflict' => 'This design system changed in another session. Reload before restoring a version.']);
            }

            $restorePlans = [];
            $componentRegistry = app(ComponentRegistry::class);
            foreach ($locked->themes as $theme) {
                $themeData = $snapshot['themes'][$theme->theme_key] ?? null;
                if (! is_array($themeData) || ! is_array($themeData['tokens'] ?? null)) {
                    throw ValidationException::withMessages(['version' => 'The selected snapshot does not match this design system schema.']);
                }

                $tokens = $theme->tokens->keyBy('token_key');
                $snapshotHasLayers = collect($themeData['tokens'])->contains(
                    fn (mixed $token): bool => is_array($token)
                        && (array_key_exists('layer', $token) || array_key_exists('reference_token_key', $token)),
                );
                $snapshotKeys = array_keys($themeData['tokens']);
                $semanticKeys = $tokens->filter(fn ($token): bool => ($token->layer ?? 'semantic') === 'semantic')->keys()->all();
                if (array_diff($snapshotKeys, $tokens->keys()->all()) !== []
                    || array_diff($semanticKeys, $snapshotKeys) !== []
                    || (! $snapshotHasLayers && array_diff($snapshotKeys, $semanticKeys) !== [])) {
                    throw ValidationException::withMessages(['version' => 'The selected snapshot does not contain the expected token set.']);
                }

                $restoreTokens = [];
                foreach ($themeData['tokens'] as $tokenKey => $tokenSnapshot) {
                    $token = $tokens->get($tokenKey);
                    $value = is_array($tokenSnapshot) ? ($tokenSnapshot['value'] ?? null) : null;
                    if (! $token || ! is_string($value) || ! $tokenValues->accepts($token->input_type, $value)) {
                        throw ValidationException::withMessages(['version' => 'The selected snapshot contains an unsupported token value.']);
                    }

                    $layer = $tokenSnapshot['layer'] ?? 'semantic';
                    $reference = $tokenSnapshot['reference_token_key'] ?? null;
                    if ($layer !== ($token->layer ?? 'semantic')
                        || ! in_array($layer, ['primitive', 'semantic'], true)
                        || ($layer === 'primitive' && $reference !== null)
                        || ($reference !== null && ! is_string($reference))) {
                        throw ValidationException::withMessages(['version' => 'The selected snapshot contains invalid token layer metadata.']);
                    }
                    if ((isset($tokenSnapshot['category']) && $tokenSnapshot['category'] !== $token->category)
                        || (isset($tokenSnapshot['type']) && $tokenSnapshot['type'] !== $token->input_type)) {
                        throw ValidationException::withMessages(['version' => 'The selected snapshot contains incompatible token metadata.']);
                    }

                    $restoreTokens[$tokenKey] = ['value' => $value, 'reference' => $reference, 'layer' => $layer];
                }

                foreach ($restoreTokens as $tokenKey => $tokenSnapshot) {
                    if ($tokenSnapshot['reference'] === null) {
                        continue;
                    }
                    $primitive = $tokens->get($tokenSnapshot['reference']);
                    $semantic = $tokens->get($tokenKey);
                    $primitiveSnapshot = $restoreTokens[$tokenSnapshot['reference']] ?? null;
                    if (! $primitive || $primitive->layer !== 'primitive'
                        || $primitive->category !== $semantic->category
                        || $primitive->input_type !== $semantic->input_type
                        || ! $primitiveSnapshot
                        || $primitiveSnapshot['layer'] !== 'primitive'
                        || $primitiveSnapshot['value'] !== $tokenSnapshot['value']) {
                        throw ValidationException::withMessages(['version' => 'The selected snapshot contains an unsupported primitive reference.']);
                    }
                }

                $restorePlans[$theme->theme_key] = ['tokens' => $restoreTokens, 'has_layers' => $snapshotHasLayers];
            }

            foreach ($restorePlans as $themeKey => $plan) {
                $theme = $locked->themes->firstWhere('theme_key', $themeKey);
                $tokens = $theme->tokens->keyBy('token_key');
                foreach ($plan['tokens'] as $tokenKey => $tokenSnapshot) {
                    $tokens->get($tokenKey)->update(['value' => $tokenSnapshot['value']]);
                }
                foreach ($tokens as $token) {
                    if (($token->layer ?? 'semantic') === 'semantic') {
                        $token->update(['reference_token_key' => null]);
                    }
                }
                if ($plan['has_layers']) {
                    foreach ($plan['tokens'] as $tokenKey => $tokenSnapshot) {
                        if ($tokenSnapshot['layer'] === 'semantic' && is_string($tokenSnapshot['reference'])) {
                            $primitiveValue = $tokens->get($tokenSnapshot['reference'])->value;
                            $tokens->get($tokenKey)->update([
                                'reference_token_key' => $tokenSnapshot['reference'],
                                'value' => $primitiveValue,
                            ]);
                        }
                    }
                }
            }

            $componentFields = [
                'button' => ['background_token' => 'color', 'foreground_token' => 'color', 'radius_token' => 'radius'],
                'input' => ['border_token' => 'color', 'focus_token' => 'color', 'radius_token' => 'radius'],
                'card' => ['background_token' => 'color', 'border_token' => 'color', 'radius_token' => 'radius', 'shadow_token' => 'shadow'],
            ];
            foreach ($snapshot['themes'] as $themeKey => $themeData) {
                if (! $locked->themes->contains('theme_key', $themeKey) || ! is_array($themeData)) {
                    throw ValidationException::withMessages(['version' => 'The selected snapshot contains an unknown theme.']);
                }
            }

            foreach ($snapshot['components'] as $componentSnapshot) {
                if (! is_array($componentSnapshot)) {
                    throw ValidationException::withMessages(['version' => 'The selected snapshot contains an invalid component.']);
                }
                $componentKey = $componentSnapshot['key'] ?? null;
                $component = is_string($componentKey) ? $locked->components->firstWhere('component_key', $componentKey) : null;
                $configuration = $componentSnapshot['configuration'] ?? null;
                $expectedFields = $componentFields[$componentKey] ?? null;
                $variant = is_array($configuration)
                    ? ($configuration['variant'] ?? $componentRegistry->defaultVariant(is_string($componentKey) ? $componentKey : ''))
                    : null;
                $tokenConfiguration = is_array($configuration) ? array_diff_key($configuration, ['variant' => true]) : [];
                if (! is_string($componentKey) || ! $component || ! is_array($expectedFields) || ! is_array($configuration)
                    || array_diff(array_keys($tokenConfiguration), array_keys($expectedFields)) !== []
                    || array_diff(array_keys($expectedFields), array_keys($tokenConfiguration)) !== []
                    || ! $componentRegistry->supportsVariant($componentKey, $variant)
                    || ! is_string($componentSnapshot['name'] ?? null)
                    || trim($componentSnapshot['name']) === ''
                    || mb_strlen($componentSnapshot['name']) > 100
                    || (isset($componentSnapshot['description']) && (! is_string($componentSnapshot['description']) || mb_strlen($componentSnapshot['description']) > 255))) {
                    throw ValidationException::withMessages(['version' => 'The selected snapshot contains an unsupported component configuration.']);
                }

                foreach ($expectedFields as $field => $category) {
                    foreach ($locked->themes as $theme) {
                        $token = $theme->tokens->firstWhere('token_key', $tokenConfiguration[$field] ?? null);
                        if (! $token || ($token->layer ?? 'semantic') !== 'semantic' || $token->category !== $category) {
                            throw ValidationException::withMessages(['version' => 'The selected snapshot references an unsupported component token.']);
                        }
                    }
                }

                $mobileConfiguration = $componentSnapshot['mobile_configuration'] ?? [];
                if (! is_array($mobileConfiguration)
                    || array_diff(array_keys($mobileConfiguration), array_keys($expectedFields)) !== []) {
                    throw ValidationException::withMessages(['version' => 'The selected snapshot contains unsupported mobile component mappings.']);
                }
                foreach ($mobileConfiguration as $field => $tokenKey) {
                    if (! is_string($tokenKey) || $tokenKey === '') {
                        continue;
                    }
                    foreach ($locked->themes as $theme) {
                        $token = $theme->tokens->firstWhere('token_key', $tokenKey);
                        if (! $token || ($token->layer ?? 'semantic') !== 'semantic'
                            || $token->category !== ($expectedFields[$field] ?? null)) {
                            throw ValidationException::withMessages(['version' => 'The selected snapshot references an unsupported mobile component token.']);
                        }
                    }
                }

                $motionConfiguration = $componentSnapshot['motion_configuration']
                    ?? ComponentMotionCatalog::defaults($componentKey);
                $motionConfiguration = is_array($motionConfiguration)
                    ? ComponentMotionCatalog::normalize($motionConfiguration, $componentKey)
                    : null;
                if ($motionConfiguration === null) {
                    throw ValidationException::withMessages(['version' => 'The selected snapshot contains an unsupported component motion preset.']);
                }
                foreach ($locked->themes as $theme) {
                    $durationToken = $theme->tokens->firstWhere('token_key', $motionConfiguration['duration_token']);
                    if (! $durationToken || ($durationToken->layer ?? 'semantic') !== 'semantic'
                        || $durationToken->category !== 'motion' || $durationToken->input_type !== 'duration') {
                        throw ValidationException::withMessages(['version' => 'The selected snapshot references an unsupported motion duration token.']);
                    }
                }

                $component->update([
                    'name' => $componentSnapshot['name'],
                    'description' => $componentSnapshot['description'],
                    'configuration' => [...$tokenConfiguration, 'variant' => $variant],
                    'mobile_configuration' => $mobileConfiguration,
                    'motion_configuration' => $motionConfiguration,
                ]);
            }
            if (count($snapshot['components']) !== $locked->components->count()) {
                throw ValidationException::withMessages(['version' => 'The selected snapshot does not contain the expected component set.']);
            }

            $presetKey = $snapshot['preset_key'] ?? null;
            if (! is_string($presetKey) || ! array_key_exists($presetKey, config('studio-presets.presets', []))) {
                $presetKey = $locked->preset_key;
            }
            $locked->update([
                'name' => $snapshot['name'],
                'description' => $snapshot['description'],
                'preset_key' => $presetKey,
                'settings' => ResponsiveConfiguration::normalizeSettings($snapshot['settings'] ?? []),
                'sections' => is_array($snapshot['sections'] ?? null) ? $snapshot['sections'] : $locked->sections,
                'lock_version' => $locked->lock_version + 1,
                'revision' => $locked->revision + 1,
                'status' => 'draft',
            ]);
            $nextVersion = ((int) $locked->versions()->max('version')) + 1;
            $locked->versions()->create([
                'workspace_id' => $locked->workspace_id,
                'created_by_user_id' => auth()->id(),
                'version' => $nextVersion,
                'status' => 'draft',
                'snapshot' => $snapshotter->capture($locked->refresh()),
                'created_at' => now(),
            ]);
            $locked->workspace->activities()->create([
                'actor_user_id' => auth()->id(),
                'event' => 'design_system.version_restored',
                'subject_type' => DesignSystem::class,
                'subject_id' => $locked->getKey(),
                'created_at' => now(),
            ]);
        });

        $this->loadEditorState();
        $this->saveStatus = 'studioRestoredStatus';
    }

    public function render(
        DesignSystemPresentation $presentation,
        DesignSystemRecommendations $localRecommendations,
        TokenValueValidator $tokenValidator,
        ComponentRegistry $componentRegistry,
        ButtonLibraryCatalog $buttonLibrary,
    ): View {
        $system = $this->authorizedSystem('view');
        $system->load(['themes.tokens', 'components', 'versions.creator']);
        $theme = $system->themes->firstWhere('theme_key', $this->themeKey) ?? $system->themes->first();
        abort_if(! $theme, 404);

        $persistedTokens = $theme->tokens->pluck('value', 'token_key')->all();
        $previewTokens = $persistedTokens;
        foreach ($this->tokens as $key => $value) {
            $token = $theme->tokens->firstWhere('token_key', $key);
            if ($token && $tokenValidator->accepts($token->input_type, $value)) {
                $previewTokens[$key] = $value;
            }
        }

        $allRecommendations = $localRecommendations->generate($previewTokens);
        $recommendations = array_values(array_filter(
            $allRecommendations,
            fn (array $recommendation): bool => ! in_array($recommendation['id'], $this->dismissedRecommendationIds, true),
        ));
        $recommendationPreview = [];
        $activePreview = null;
        foreach ($allRecommendations as $recommendation) {
            if ($recommendation['id'] === $this->previewRecommendationId
                && ! in_array($recommendation['id'], $this->dismissedRecommendationIds, true)) {
                $recommendationPreview[$recommendation['token_key']] = $recommendation['suggested_value'];
                $activePreview = $recommendation['id'];
                break;
            }
        }
        if ($this->previewRecommendationId !== null && $activePreview === null) {
            $this->previewRecommendationId = null;
        }
        $previewStyleTokens = array_replace($previewTokens, $recommendationPreview);
        $previewReferences = array_filter(
            $this->tokenReferences,
            static fn (string $reference, string $key): bool => $reference !== ''
                && ! array_key_exists($key, $recommendationPreview),
            ARRAY_FILTER_USE_BOTH,
        );

        $buttonConfiguration = $this->componentValues['button']['configuration'] ?? [];
        $buttonMobileConfiguration = $this->componentValues['button']['mobile_configuration'] ?? [];
        $buttonForegroundKey = is_string($buttonConfiguration['foreground_token'] ?? null)
            ? $buttonConfiguration['foreground_token']
            : 'color_on_primary';
        $buttonBackgroundKey = is_string($buttonConfiguration['background_token'] ?? null)
            ? $buttonConfiguration['background_token']
            : 'color_primary';
        if ($this->viewport === 'mobile') {
            $buttonForegroundKey = is_string($buttonMobileConfiguration['foreground_token'] ?? null)
                && $buttonMobileConfiguration['foreground_token'] !== ''
                ? $buttonMobileConfiguration['foreground_token']
                : $buttonForegroundKey;
            $buttonBackgroundKey = is_string($buttonMobileConfiguration['background_token'] ?? null)
                && $buttonMobileConfiguration['background_token'] !== ''
                ? $buttonMobileConfiguration['background_token']
                : $buttonBackgroundKey;
        }
        $resolvePreviewColor = static function (string $key) use ($previewTokens, $previewReferences): string {
            $reference = $previewReferences[$key] ?? null;
            $resolvedKey = is_string($reference) && array_key_exists($reference, $previewTokens) ? $reference : $key;

            return is_string($previewTokens[$resolvedKey] ?? null) ? $previewTokens[$resolvedKey] : '';
        };
        $componentButtonContrast = $presentation->contrastRatio(
            $resolvePreviewColor($buttonForegroundKey),
            $resolvePreviewColor($buttonBackgroundKey),
        );

        $tokensByCategory = $theme->tokens->groupBy('category');
        $primitiveTokensByCategory = $theme->tokens
            ->where('layer', 'primitive')
            ->groupBy('category');
        $semanticTokens = $theme->tokens->filter(fn ($token): bool => ($token->layer ?? 'semantic') === 'semantic');

        return view('design-systems.edit', [
            'workspace' => $system->workspace,
            'designSystem' => $system,
            'themes' => $system->themes,
            'theme' => $theme,
            'tokensByCategory' => $tokensByCategory,
            'primitiveTokensByCategory' => $primitiveTokensByCategory,
            'semanticTokens' => $semanticTokens,
            'allColorTokens' => $theme->tokens->where('category', 'color'),
            'colorTokens' => $semanticTokens->where('category', 'color'),
            'radiusTokens' => $semanticTokens->where('category', 'radius'),
            'shadowTokens' => $semanticTokens->where('category', 'shadow'),
            'motionDurationTokens' => $semanticTokens
                ->where('category', 'motion')
                ->where('input_type', 'duration'),
            'componentMotionEffects' => ComponentMotionCatalog::effects(),
            'cssVariables' => $presentation->cssVariables($previewStyleTokens, $previewReferences),
            'previewTokens' => $previewTokens,
            'bodyContrast' => $presentation->contrastRatio($previewStyleTokens['color_foreground'] ?? '', $previewStyleTokens['color_background'] ?? ''),
            'buttonContrast' => $presentation->contrastRatio($previewStyleTokens['color_on_primary'] ?? '', $previewStyleTokens['color_primary'] ?? ''),
            'componentButtonContrast' => $componentButtonContrast,
            'canEdit' => Gate::allows('update', $system),
            'canDelete' => Gate::allows('delete', $system),
            'canExport' => Gate::allows('export', $system),
            'tokens' => $previewTokens,
            'mobileBreakpoint' => $this->mobileBreakpoint,
            'componentValues' => $this->componentValues,
            'componentDefinitions' => $componentRegistry->definitions(),
            'buttonLibrary' => $buttonLibrary->summary(),
            'recommendations' => $recommendations,
            'recommendationPreview' => $recommendationPreview,
            'previewRecommendationId' => $activePreview,
            'viewport' => $this->viewport,
            'componentState' => $this->componentState,
            'versionName' => $this->versionName,
            'versionNotes' => $this->versionNotes,
            'sections' => $this->sections,
            'sectionTypes' => collect(app(SectionRegistry::class)->types())
                ->mapWithKeys(fn (string $type): array => [$type => app(SectionRegistry::class)->label($type)])
                ->all(),
            'sectionLimitReached' => count($this->sections) >= 16,
            'canUndo' => Gate::allows('update', $system) && $this->undoHistory !== [],
            'canRedo' => Gate::allows('update', $system) && $this->redoHistory !== [],
        ]);
    }

    private function loadEditorState(): void
    {
        $system = $this->authorizedSystem('view')->load(['themes.tokens', 'components']);
        $theme = $system->themes->firstWhere('theme_key', $this->themeKey) ?? $system->themes->first();
        abort_if(! $theme, 404);

        $this->themeKey = $theme->theme_key;
        $this->name = $system->name;
        $this->description = $system->description ?? '';
        $this->mobileBreakpoint = ResponsiveConfiguration::mobileBreakpoint($system->settings);
        $this->lockVersion = $system->lock_version;
        $this->undoHistory = [];
        $this->redoHistory = [];
        $this->pendingUndoSnapshot = null;
        $this->tokens = $theme->tokens->pluck('value', 'token_key')->all();
        $this->tokenReferences = $theme->tokens
            ->filter(fn ($token): bool => ($token->layer ?? 'semantic') === 'semantic' && is_string($token->reference_token_key))
            ->mapWithKeys(fn ($token): array => [$token->token_key => $token->reference_token_key])
            ->all();
        $this->versionName = '';
        $this->versionNotes = '';
        $componentRegistry = app(ComponentRegistry::class);
        $this->componentValues = $system->components
            ->mapWithKeys(fn ($component): array => [$component->component_key => [
                'name' => $component->name,
                'description' => $component->description ?? '',
                'configuration' => [
                    ...$component->configuration,
                    'variant' => $componentRegistry->normalizeVariant(
                        $component->component_key,
                        $component->configuration['variant'] ?? null,
                    ) ?? '',
                ],
                'mobile_configuration' => $component->mobile_configuration ?? [],
                'motion_configuration' => $component->motion_configuration
                    ?? ComponentMotionCatalog::defaults($component->component_key),
            ]])
            ->all();
        $this->sections = app(SectionRegistry::class)->normalize($system->sections);
        $this->dismissedRecommendationIds = $this->dismissedRecommendations();
        $this->clearRecommendationPreview();
    }

    /** @return array{id: string, title_key: string, description_key: string, token_key: string, current_value: string, suggested_value: string, before_ratio: float, after_ratio: float}|null */
    private function findCurrentRecommendation(
        string $id,
        DesignSystemRecommendations $recommendations,
        TokenValueValidator $tokenValidator,
    ): ?array {
        $system = $this->authorizedSystem('view')->load('themes.tokens');
        $theme = $system->themes->firstWhere('theme_key', $this->themeKey);
        if (! $theme) {
            return null;
        }

        $tokens = $theme->tokens->pluck('value', 'token_key')->all();
        foreach ($this->tokens as $key => $value) {
            $token = $theme->tokens->firstWhere('token_key', $key);
            if ($token && $tokenValidator->accepts($token->input_type, $value)) {
                $tokens[$key] = $value;
            }
        }

        foreach ($recommendations->generate($tokens) as $recommendation) {
            if ($recommendation['id'] === $id) {
                return $recommendation;
            }
        }

        return null;
    }

    private function recommendationSessionKey(): string
    {
        return 'studio.recommendations.dismissed.'.auth()->id().'.'.$this->designSystemId.'.'.$this->themeKey;
    }

    /** @return list<string> */
    private function dismissedRecommendations(): array
    {
        $dismissed = session()->get($this->recommendationSessionKey(), []);
        if (! is_array($dismissed)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            $dismissed,
            static fn (mixed $id): bool => is_string($id) && in_array($id, ['body-contrast', 'button-contrast'], true),
        )));
    }

    private function authorizedSystem(string $ability): DesignSystem
    {
        $system = $this->workspace()->designSystems()
            ->whereNull('archived_at')
            ->with('workspace')
            ->findOrFail($this->designSystemId);
        Gate::authorize($ability, $system);

        return $system;
    }

    private function workspace(): Workspace
    {
        return app(ResolveCurrentWorkspace::class)->handle(auth()->user());
    }

    private function isPersistentProperty(string $property): bool
    {
        return in_array($property, ['name', 'description'], true)
            || $property === 'mobileBreakpoint'
            || str_starts_with($property, 'tokens.')
            || str_starts_with($property, 'tokenReferences.')
            || str_starts_with($property, 'componentValues.');
    }

    private function syncLinkedTokenValues(): void
    {
        foreach ($this->tokenReferences as $semanticKey => $primitiveKey) {
            if ($primitiveKey !== ''
                && isset($this->tokens[$semanticKey], $this->tokens[$primitiveKey])) {
                $this->tokens[$semanticKey] = $this->tokens[$primitiveKey];
            }
        }
    }

    /** @return array{name: string, description: string, mobileBreakpoint: int, tokens: array<string, string>, tokenReferences: array<string, string>, componentValues: array<string, array{name: string, description: string, configuration: array<string, string>, mobile_configuration: array<string, string>, motion_configuration: array{effect: string, duration_token: string}}>} */
    private function captureHistorySnapshot(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'mobileBreakpoint' => $this->mobileBreakpoint,
            'tokens' => $this->tokens,
            'tokenReferences' => $this->tokenReferences,
            'componentValues' => $this->componentValues,
        ];
    }

    /** @param array{name: string, description: string, mobileBreakpoint?: int, tokens: array<string, string>, tokenReferences: array<string, string>, componentValues: array<string, array{name: string, description: string, configuration: array<string, string>, mobile_configuration: array<string, string>, motion_configuration: array{effect: string, duration_token: string}}>} $snapshot */
    private function applyHistorySnapshot(array $snapshot): void
    {
        $this->name = $snapshot['name'];
        $this->description = $snapshot['description'];
        $mobileBreakpoint = $snapshot['mobileBreakpoint'] ?? null;
        $this->mobileBreakpoint = is_int($mobileBreakpoint) && ResponsiveConfiguration::acceptsMobileBreakpoint($mobileBreakpoint)
            ? $mobileBreakpoint
            : ResponsiveConfiguration::DEFAULT_MOBILE_BREAKPOINT_PX;
        $this->tokens = $snapshot['tokens'];
        $this->tokenReferences = $snapshot['tokenReferences'];
        $this->componentValues = $snapshot['componentValues'];
    }

    private function commitPendingHistory(): void
    {
        if ($this->pendingUndoSnapshot !== null) {
            $this->pushHistory($this->undoHistory, $this->pendingUndoSnapshot);
            $this->redoHistory = [];
        }

        $this->pendingUndoSnapshot = null;
    }

    /** @param list<array{name: string, description: string, mobileBreakpoint: int, tokens: array<string, string>, tokenReferences: array<string, string>, componentValues: array<string, array{name: string, description: string, configuration: array<string, string>, mobile_configuration: array<string, string>, motion_configuration: array{effect: string, duration_token: string}}>}> $history
     * @param  array{name: string, description: string, mobileBreakpoint: int, tokens: array<string, string>, tokenReferences: array<string, string>, componentValues: array<string, array{name: string, description: string, configuration: array<string, string>, mobile_configuration: array<string, string>, motion_configuration: array{effect: string, duration_token: string}}>}  $snapshot
     */
    private function pushHistory(array &$history, array $snapshot): void
    {
        $history[] = $snapshot;
        if (count($history) > self::HISTORY_LIMIT) {
            array_shift($history);
        }
    }

    private function applyHistoryStep(string $direction, SaveDesignSystem $saveDesignSystem): void
    {
        if ($this->saveBlocked) {
            return;
        }

        $system = $this->authorizedSystem('update');
        $source = $direction === 'undo' ? $this->undoHistory : $this->redoHistory;
        if ($source === []) {
            return;
        }

        $current = $this->captureHistorySnapshot();
        $target = $source[array_key_last($source)];
        $this->saveStatus = 'studioSavingStatus';
        $saved = false;

        try {
            $this->applyHistorySnapshot($target);
            $this->validate([
                'name' => ['required', 'string', 'max:120'],
                'description' => ['nullable', 'string', 'max:2000'],
                'mobileBreakpoint' => ['required', 'integer', 'between:480,1024'],
                'tokens' => ['required', 'array'],
                'tokens.*' => ['required', 'string', 'max:255'],
                'tokenReferences' => ['present', 'array'],
                'tokenReferences.*' => ['nullable', 'string', 'max:64'],
                'componentValues' => ['required', 'array'],
                'componentValues.*.name' => ['required', 'string', 'max:100'],
                'componentValues.*.description' => ['nullable', 'string', 'max:255'],
                'componentValues.*.configuration' => ['required', 'array'],
                'componentValues.*.configuration.*' => ['required', 'string', 'max:64'],
                'componentValues.*.mobile_configuration' => ['sometimes', 'array'],
                'componentValues.*.mobile_configuration.*' => ['nullable', 'string', 'max:64'],
                'componentValues.*.motion_configuration' => ['sometimes', 'array'],
                'componentValues.*.motion_configuration.effect' => ['required', 'string', 'in:none,lift,press'],
                'componentValues.*.motion_configuration.duration_token' => ['required', 'string', 'in:motion_fast,motion_standard'],
            ]);

            $theme = $system->themes()->where('theme_key', $this->themeKey)->firstOrFail();
            $updated = $saveDesignSystem->handle(
                auth()->user(),
                $system,
                $theme,
                ['name' => trim($this->name), 'description' => trim($this->description) ?: null],
                $this->tokens,
                $this->componentValues,
                $this->lockVersion,
                false,
                [],
                $this->tokenReferences,
                $this->mobileBreakpoint,
            );

            if (! $updated) {
                $this->saveBlocked = true;
                $this->addError('conflict', 'This design system changed in another session. Reload before undoing or redoing changes.');
                $this->saveStatus = 'studioConflictStatus';

                return;
            }

            $this->lockVersion = $updated->lock_version;
            $saved = true;
        } catch (ValidationException $exception) {
            $this->saveStatus = 'studioSaveFailedStatus';

            throw $exception;
        } finally {
            if (! $saved) {
                $this->applyHistorySnapshot($current);
            }
        }

        if ($direction === 'undo') {
            array_pop($this->undoHistory);
            $this->pushHistory($this->redoHistory, $current);
        } else {
            array_pop($this->redoHistory);
            $this->pushHistory($this->undoHistory, $current);
        }

        $this->saveStatus = 'studioSavedStatus';
        $this->dispatch('design-system-autosaved');
    }

    private function persistSections(SectionRegistry $registry, SaveDesignSystemSections $saveSections): void
    {
        $this->saveStatus = 'studioSavingStatus';

        try {
            $validatedSections = $registry->validate($this->sections);
        } catch (ValidationException $exception) {
            $this->saveStatus = 'studioSaveFailedStatus';

            throw $exception;
        }

        $system = $this->authorizedSystem('update');
        $updated = $saveSections->handle($system, $validatedSections, $this->lockVersion);

        if (! $updated) {
            $this->saveBlocked = true;
            $this->addError('conflict', 'This design system changed in another session. Reload before saving more changes.');
            $this->saveStatus = 'studioConflictStatus';

            return;
        }

        $this->sections = $registry->normalize($updated->sections);
        $this->lockVersion = $updated->lock_version;
        $this->saveStatus = 'studioSavedStatus';
        $this->dispatch('design-system-autosaved');
    }
}
