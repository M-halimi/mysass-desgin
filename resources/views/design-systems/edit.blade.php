@php
    $firstVisibleSection = collect($sections)->firstWhere('visible', true);
@endphp
<div class="ds-page ds-dev-studio" data-design-system-lab x-data="designSystemLab(@js($previewTokens), @js($componentValues), @js($name), @js($description), @js($viewport), @js($componentState), @js($recommendationPreview), @js($tokenReferences), @js($mobileBreakpoint))" x-init="selectedSectionId = @js($firstVisibleSection['id'] ?? ''); selectedSectionTitle = @js($firstVisibleSection['title'] ?? '')" :data-preview-mode="previewMode" x-on:studio-recommendation-preview.window="recommendationPreview = $event.detail.values || {}">
        @if (session('status'))
            <x-ui.alert tone="success" role="status">{{ session('status') }}</x-ui.alert>
        @endif

        <header class="ds-editor-toolbar" aria-label="FORMIQ Developer Studio">
            <div class="ds-toolbar-project">
                <a class="ds-toolbar-back" href="{{ route('studio.index') }}" aria-label="Back to design systems" data-i18n-aria="studioAllSystems"><x-ui.icon name="arrow-left" size="17" class="is-directional" /></a>
                <div class="ds-toolbar-brand"><span class="ds-toolbar-mark" aria-hidden="true">F</span><span><strong>FORMIQ</strong><small>Developer Studio</small></span></div>
                <span class="ds-toolbar-divider" aria-hidden="true"></span>
                @if ($canEdit)
                    <h1 class="sr-only" x-text="'FORMIQ Developer Studio: ' + systemName">FORMIQ Developer Studio: {{ $name }}</h1>
                    <label class="sr-only" for="design-system-name" data-i18n="designSystemName">Design system name</label>
                    <input class="ds-toolbar-name" id="design-system-name" wire:model.live.debounce.600ms="name" x-model="systemName" type="text" required maxlength="120">
                @else
                    <h1 class="ds-toolbar-name ds-toolbar-name--readonly" x-text="systemName">{{ $name }}</h1>
                @endif
                @if ($canEdit)
                    <span class="ds-save-status" role="status" aria-live="polite" x-text="statusText($wire.saveStatus)" data-i18n="studioSavedStatus">{{ __('All changes saved') }}</span>
                @else
                    <span class="ds-save-status ds-save-status--readonly" data-i18n="studioViewOnly">View only</span>
                @endif
            </div>

            <div class="ds-toolbar-center">
                @if ($canEdit)
                    <div class="ds-undo-redo-controls" role="group" aria-label="Editing history" data-i18n-aria="studioUndoRedoGroup">
                        <button class="ds-toolbar-icon" type="button" wire:click="undo" wire:loading.attr="disabled" @disabled(! $canUndo || $saveBlocked) aria-label="Undo last saved edit" data-i18n-aria="studioUndoActionLabel" title="Undo"><x-ui.icon name="undo-2" size="16" /></button>
                        <button class="ds-toolbar-icon" type="button" wire:click="redo" wire:loading.attr="disabled" @disabled(! $canRedo || $saveBlocked) aria-label="Redo saved edit" data-i18n-aria="studioRedoActionLabel" title="Redo"><x-ui.icon name="redo-2" size="16" /></button>
                    </div>
                @endif
                <div class="ds-theme-switch ds-toolbar-theme" role="group" aria-label="Color theme" data-i18n-aria="theme">
                    @foreach ($themes as $themeOption)
                        <button class="ds-theme-link {{ $themeOption->theme_key === $themeKey ? 'is-current' : '' }}" type="button" wire:click="setTheme('{{ $themeOption->theme_key }}')" wire:loading.attr="disabled" @if ($themeOption->theme_key === $themeKey) aria-pressed="true" @else aria-pressed="false" @endif>
                            <span class="ds-theme-dot ds-theme-dot--{{ $themeOption->mode }}" aria-hidden="true"></span>{{ $themeOption->name }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="ds-toolbar-actions">
                <x-ui.badge tone="accent"><span data-i18n="version">Version</span> {{ $designSystem->revision }}</x-ui.badge>
                @if ($canEdit)
                    <button class="ui-button ui-button--secondary ui-button--sm" type="button" wire:click="publish" wire:loading.attr="disabled"><x-ui.icon name="send" size="15" /><span data-i18n="publishSnapshot">Publish snapshot</span></button>
                @endif
                @if ($canEdit)
                    <button class="ui-button ui-button--secondary ui-button--sm ds-preview-mode-toggle" type="button" @click="previewMode = !previewMode" :aria-pressed="previewMode"><span x-text="statusText(previewMode ? 'studioExitPreviewMode' : 'studioPreviewMode')" data-i18n="studioPreviewMode">Preview</span></button>
                @endif
                @if ($canExport)
                    <a class="ui-button ui-button--primary ui-button--sm" href="{{ route('studio.export', $designSystem) }}"><x-ui.icon name="download" size="15" /><span data-i18n="exportPackage">Export</span></a>
                @endif
                @if ($canEdit)
                    <details class="ds-toolbar-more">
                        <summary aria-label="More design system actions" data-i18n="studioMoreActions" data-i18n-aria="studioMoreActions">More</summary>
                        <div class="ds-toolbar-menu">
                            <form method="POST" action="{{ route('studio.duplicate', $designSystem) }}">
                                @csrf
                                <button type="submit" data-i18n="duplicate">Duplicate</button>
                            </form>
                            @if ($canDelete)
                                <form method="POST" action="{{ route('studio.destroy', $designSystem) }}" data-confirm-submit>
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-danger" type="submit" data-i18n="delete">Delete</button>
                                </form>
                            @endif
                        </div>
                    </details>
                @endif
            </div>
        </header>

        @if ($canEdit)
            <p class="ds-help-text ds-undo-redo-note" data-i18n="studioUndoRedoScope">Undo and redo apply to saved name, description, token, and component edits in this theme, up to 20 changes. Section edits and version restores are separate.</p>
        @endif

        @if ($errors->has('conflict'))<x-ui.alert tone="warning" role="alert">{{ $errors->first('conflict') }} <a href="{{ route('studio.edit', $designSystem) }}?theme={{ $theme->theme_key }}">Reload latest version</a></x-ui.alert>@endif

        @if ($canEdit)
                    <div class="ds-editor-form" data-ds-autosave>
                <div class="ds-lab-layout" data-studio-workbench data-tools-collapsed="false" data-inspector-collapsed="false" wire:ignore.self>
                    <nav class="ds-activity-rail" aria-label="Studio areas" data-i18n-aria="studioActivityAreas">
                        <a href="#ds-sections-title" title="Pages" data-i18n-aria="studioPages" @click="setInspectorTab('layout')"><x-ui.icon name="layout-dashboard" size="17" /><span class="sr-only" data-i18n="studioPages">Pages</span></a>
                        <a href="#ds-studio-rail-links" title="Layers" aria-current="page" data-i18n-aria="studioLayers"><x-ui.icon name="layers-2" size="17" /><span class="sr-only" data-i18n="studioLayers">Layers</span></a>
                        <a href="#ds-sections-title" title="Insert" data-i18n-aria="studioInsert" @click="setInspectorTab('layout')"><x-ui.icon name="plus" size="17" /><span class="sr-only" data-i18n="studioInsert">Insert</span></a>
                        <a href="{{ route('buttons.index') }}" title="Assets" data-i18n-aria="studioAssets"><x-ui.icon name="component" size="17" /><span class="sr-only" data-i18n="studioAssets">Assets</span></a>
                        <a href="#ds-token-layers-title" title="Tokens" data-i18n-aria="studioTokens"><x-ui.icon name="palette" size="17" /><span class="sr-only" data-i18n="studioTokens">Tokens</span></a>
                    </nav>
                    <nav class="ds-studio-rail" aria-label="Studio tools" data-i18n-aria="studioTools">
                        <div class="ds-studio-rail-header">
                            <p class="app-section-label" data-i18n="studioNavigator">NAVIGATOR</p>
                            <span class="ds-node-count"><span>{{ count($sections) + $designSystem->components->count() }}</span> <span data-i18n="studioNodes">nodes</span></span>
                            <button class="ds-studio-rail-toggle" type="button" data-studio-tools-toggle aria-expanded="true" aria-controls="ds-studio-rail-links" aria-label="Toggle navigator" data-i18n-aria="studioToggleTools" wire:ignore.self><x-ui.icon name="panel-left" size="16" /><span data-i18n="studioToggleTools">Toggle tools</span></button>
                        </div>
                        <div class="ds-studio-rail-links" id="ds-studio-rail-links" wire:ignore.self>
                            <details class="ds-layer-group" open>
                                <summary><x-ui.icon name="chevron-down" size="13" /><span data-i18n="studioSections">Sections</span></summary>
                                @forelse ($sections as $section)
                                    <details class="ds-layer-item" open>
                                        <summary><x-ui.icon name="layers-2" size="13" /><span>{{ $section['title'] }}</span><x-ui.icon name="{{ $section['visible'] ? 'eye' : 'eye-off' }}" size="13" /></summary>
                                        <a href="#studio-section-title-{{ $section['id'] }}" :aria-current="selectedSectionId === @js($section['id']) ? 'location' : null" :class="{ 'is-selected': selectedSectionId === @js($section['id']) }" @click="selectSection(@js($section['id']), @js($section['title'])); setInspectorTab('layout')">{{ $section['title'] }}</a>
                                        <a href="#studio-section-body-{{ $section['id'] }}" @click="selectSection(@js($section['id']), @js($section['title'])); setInspectorTab('layout')" data-i18n="studioSectionCopy">Supporting copy</a>
                                    </details>
                                @empty
                                    <p class="ds-navigator-empty" data-i18n="studioSectionEmpty">No sections yet. Add one to build a preview.</p>
                                @endforelse
                            </details>
                            <details class="ds-layer-group" open>
                                <summary><x-ui.icon name="chevron-down" size="13" /><span data-i18n="studioComponents">Components</span></summary>
                                @foreach ($designSystem->components->sortBy('sort_order') as $component)
                                    <a class="ds-layer-component" href="#ds-component-{{ $component->component_key }}" @click="selectComponent(@js(ucfirst($component->component_key)))"><x-ui.icon name="component" size="13" /><span>{{ ucfirst($component->component_key) }}</span></a>
                                @endforeach
                            </details>
                            <details class="ds-layer-group">
                                <summary><x-ui.icon name="chevron-right" size="13" /><span data-i18n="studioFoundations">Foundations</span></summary>
                                <a href="#ds-token-layers-title" @click="inspectorTab = 'design'" data-i18n="studioTokenLayers">Token layers</a>
                                <a href="#ds-colors-title" @click="inspectorTab = 'design'" data-i18n="colorLab">Color lab</a>
                                <a href="#ds-type-title" @click="inspectorTab = 'design'" data-i18n="typographyLab">Typography lab</a>
                                <a href="#ds-versions-title" @click="inspectorTab = 'design'" data-i18n="historyLabel">Version history</a>
                            </details>
                        </div>
                    </nav>

                    <dialog class="studio-inspector ds-inspector-dialog" id="ds-studio-inspector" data-studio-inspector open wire:ignore.self aria-labelledby="ds-studio-inspector-title">
                        <header class="ds-inspector-header">
                            <div><p class="app-section-label" data-i18n="studioGlobalLabel">DESIGN TOKENS</p><h2 id="ds-studio-inspector-title"><span x-show="!selectedSectionTitle" data-i18n="studioPropertiesPanel">Properties</span><span x-show="selectedSectionTitle" x-text="selectedSectionTitle" x-cloak></span></h2></div>
                            <button class="ds-inspector-close" type="button" data-studio-inspector-close aria-label="Close properties" data-i18n-aria="studioCloseProperties"><x-ui.icon name="x" size="17" /><span class="sr-only" data-i18n="studioCloseProperties">Close properties</span></button>
                        </header>
                        <div class="ds-inspector-tabs" role="group" aria-label="Property groups" data-i18n-aria="studioPropertyGroups">
                            <button type="button" :aria-pressed="inspectorTab === 'design'" :class="{ 'is-active': inspectorTab === 'design' }" @click="setInspectorTab('design')" data-i18n="studioPropertiesDesign">Design</button>
                            <button type="button" :aria-pressed="inspectorTab === 'layout'" :class="{ 'is-active': inspectorTab === 'layout' }" @click="setInspectorTab('layout')" data-i18n="studioPropertiesLayout">Layout</button>
                            <button type="button" :aria-pressed="inspectorTab === 'interact'" :class="{ 'is-active': inspectorTab === 'interact' }" @click="setInspectorTab('interact')" data-i18n="studioPropertiesInteract">Interact</button>
                            <button type="button" :aria-pressed="inspectorTab === 'code'" :class="{ 'is-active': inspectorTab === 'code' }" @click="setInspectorTab('code')" data-i18n="studioPropertiesCode">Code</button>
                        </div>
                        <div class="ds-labs">
                        <section class="ds-form-card ds-system-details" aria-labelledby="ds-details-title" x-show="inspectorTab === 'design'" x-cloak>
                            <div class="ds-section-heading"><div><p class="app-section-label" data-i18n="workspaceDesignSystem">WORKSPACE DESIGN SYSTEM</p><h2 id="ds-details-title" data-i18n="systemDetails">System details</h2></div></div>
                            <label class="ui-field" for="design-system-description"><span data-i18n="description">Description</span><input class="ui-input" id="design-system-description" wire:model.live.debounce.600ms="description" x-model="systemDescription" type="text" maxlength="2000"></label>
                            @error('name')<p class="ui-field-error">{{ $message }}</p>@enderror
                            @error('description')<p class="ui-field-error">{{ $message }}</p>@enderror
                            @if ($canEdit)
                                <details class="ds-import-panel">
                                    <summary data-i18n="importTokensJson">Import theme tokens from JSON</summary>
                                    <form class="ds-import-form" method="POST" action="{{ route('studio.import', ['designSystem' => $designSystem, 'theme' => $theme]) }}" enctype="multipart/form-data">
                                        @csrf
                                        <input type="hidden" name="lock_version" value="{{ $designSystem->lock_version }}">
                                        <label class="ui-field" for="design-system-token-import"><span data-i18n="importTokensJson">Import theme tokens from JSON</span>
                                            <input class="ui-input" id="design-system-token-import" type="file" name="import_file" accept=".json,application/json" required>
                                        </label>
                                        <p class="ds-help-text" data-i18n="importTokenFormat">Choose a token file from an exported package. Only supported values for the selected theme are imported.</p>
                                        @error('import_file')<p class="ui-field-error" role="alert">{{ $message }}</p>@enderror
                                        <button class="ui-button ui-button--secondary ui-button--sm" type="submit" data-i18n="importTokens">Import tokens</button>
                                    </form>
                                </details>
                            @endif
                        </section>
                        <section class="ds-form-card ds-sections-builder" aria-labelledby="ds-sections-title" x-show="inspectorTab === 'layout'" x-cloak>
                            <div class="ds-section-heading"><div><p class="app-section-label" data-i18n="studioSectionPreviewLabel">SECTION BUILDER</p><h2 id="ds-sections-title" data-i18n="studioSectionBuilder">Page structure</h2></div><x-ui.icon name="layers-2" size="18" /></div>
                            <p class="ds-help-text" data-i18n="studioSectionBuilderNote">Arrange reusable preview sections. This does not create a website or publish a page.</p>
                            <div class="ds-section-add-row">
                                <label class="ui-field" for="studio-new-section-type"><span data-i18n="studioSectionTypeLabel">Section type</span>
                                    <select class="ui-input" id="studio-new-section-type" wire:model.live="newSectionType">
                                        @foreach ($sectionTypes as $type => $label)
                                            <option value="{{ $type }}" data-i18n="studioSectionType{{ str($type)->studly() }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <button class="ui-button ui-button--secondary ui-button--sm" type="button" wire:click="addSection" @disabled($sectionLimitReached)><x-ui.icon name="plus" size="15" /><span data-i18n="studioAddSection">Add section</span></button>
                            </div>
                            @error('newSectionType')<p class="ui-field-error" role="alert">{{ $message }}</p>@enderror
                            @error('sections')<p class="ui-field-error" role="alert">{{ $message }}</p>@enderror
                            @error('conflict')<p class="ui-field-error" role="alert">{{ $message }}</p>@enderror
                            <ol class="ds-section-list">
                                @forelse ($sections as $index => $section)
                                    <li class="ds-section-item" wire:key="ds-section-{{ $section['id'] }}">
                                        <div class="ds-section-item-heading">
                                            <span class="ds-section-type-label" data-i18n="studioSectionType{{ str($section['type'])->studly() }}">{{ $sectionTypes[$section['type']] }}</span>
                                            <div class="ds-section-item-actions" role="group" aria-label="Section order">
                                                <button class="ui-button ui-button--quiet ui-button--sm" type="button" aria-label="Move section up" data-i18n-aria="studioMoveSectionUp" wire:click="moveSection({{ $index }}, -1)" @disabled($index === 0)>↑</button>
                                                <button class="ui-button ui-button--quiet ui-button--sm" type="button" aria-label="Move section down" data-i18n-aria="studioMoveSectionDown" wire:click="moveSection({{ $index }}, 1)" @disabled($index === count($sections) - 1)>↓</button>
                                                <button class="ui-button ui-button--quiet ui-button--sm text-danger" type="button" aria-label="Remove section" data-i18n-aria="studioRemoveSection" wire:click="removeSection('{{ $section['id'] }}')"><x-ui.icon name="trash-2" size="14" /></button>
                                            </div>
                                        </div>
                                        <label class="ui-field" for="studio-section-title-{{ $section['id'] }}"><span data-i18n="studioSectionTitle">Title</span><input class="ui-input" id="studio-section-title-{{ $section['id'] }}" wire:model.live.blur="sections.{{ $index }}.title" @input="if (selectedSectionId === @js($section['id'])) selectedSectionTitle = $event.target.value" type="text" maxlength="100"></label>
                                        @error('sections.'.$index.'.title')<small class="ui-field-error" role="alert">{{ $message }}</small>@enderror
                                        <label class="ui-field" for="studio-section-body-{{ $section['id'] }}"><span data-i18n="studioSectionCopy">Supporting copy</span><textarea class="ui-input" id="studio-section-body-{{ $section['id'] }}" wire:model.live.blur="sections.{{ $index }}.body" rows="3" maxlength="320"></textarea></label>
                                        @error('sections.'.$index.'.body')<small class="ui-field-error" role="alert">{{ $message }}</small>@enderror
                                        <label class="ui-field" for="studio-section-variant-{{ $section['id'] }}"><span data-i18n="studioSectionStyle">Preview style</span>
                                            <select class="ui-input" id="studio-section-variant-{{ $section['id'] }}" wire:model.live="sections.{{ $index }}.variant">
                                                <option value="plain" data-i18n="studioSectionStylePlain">Plain</option>
                                                <option value="surface" data-i18n="studioSectionStyleSurface">Surface</option>
                                                <option value="accent" data-i18n="studioSectionStyleAccent">Accent</option>
                                            </select>
                                        </label>
                                        <label class="ui-check-field" for="studio-section-visible-{{ $section['id'] }}"><input id="studio-section-visible-{{ $section['id'] }}" type="checkbox" wire:model.live="sections.{{ $index }}.visible"><span data-i18n="studioSectionVisible">Show in preview</span></label>
                                    </li>
                                @empty
                                    <li class="ds-section-empty" data-i18n="studioSectionEmpty">No sections yet. Add one to build a preview.</li>
                                @endforelse
                            </ol>
                            @if ($sectionLimitReached)<p class="ds-help-text" data-i18n="studioSectionLimit">A design system can contain up to 16 sections.</p>@endif
                        </section>
                        <section class="ds-form-card" aria-labelledby="ds-token-layers-title" x-show="inspectorTab === 'design'" x-cloak>
                            <div class="ds-section-heading"><div><p class="app-section-label" data-i18n="studioTokenLayersEyebrow">TOKEN LAYERS</p><h2 id="ds-token-layers-title" data-i18n="studioTokenLayers">Token layers</h2></div><x-ui.icon name="layers" size="18" /></div>
                            <p class="ds-help-text" data-i18n="studioTokenLayersHelp">Primitive tokens hold editable source values. Semantic tokens can use a matching primitive or keep a custom value.</p>
                            <div class="ds-token-grid ds-token-grid--two">
                                @foreach ($semanticTokens as $token)
                                    <label class="ui-field" for="token-reference-{{ $token->token_key }}"><span>{{ $token->label }} <small data-i18n="studioSemanticToken">Semantic</small></span>
                                        <select class="ui-input" id="token-reference-{{ $token->token_key }}" wire:model.live.debounce.600ms="tokenReferences.{{ $token->token_key }}" x-model="tokenReferences.{{ $token->token_key }}">
                                            <option value="" data-i18n="studioCustomToken">Custom value</option>
                                            @foreach ($primitiveTokensByCategory->get($token->category, collect())->where('input_type', $token->input_type) as $primitive)<option value="{{ $primitive->token_key }}">{{ $primitive->label }}</option>@endforeach
                                        </select>
                                    </label>
                                @endforeach
                            </div>
                        </section>

                        <section class="ds-form-card" aria-labelledby="ds-colors-title" x-show="inspectorTab === 'design'" x-cloak>
                            <div class="ds-section-heading"><div><p class="app-section-label" data-i18n="colorLab">COLOR LAB</p><h2 id="ds-colors-title" data-i18n="colorTokens">Color tokens</h2></div><x-ui.icon name="palette" size="18" /></div>
                            <div class="ds-color-workbench" data-ds-color-workbench>
                                <label class="ui-field" for="ds-color-token-choice"><span data-i18n="studioColorTokenChoice">Color token</span><select class="ui-input" id="ds-color-token-choice" data-ds-color-token-choice>@foreach ($colorTokens as $token)<option value="{{ $token->token_key }}" @selected($token->token_key === 'color_primary')>{{ $token->label }}</option>@endforeach</select></label>
                                <label class="ui-field" for="ds-color-format"><span data-i18n="studioColorFormat">Color format</span><select class="ui-input" id="ds-color-format" data-ds-color-format><option value="hex">HEX</option><option value="rgb">RGB</option><option value="hsl">HSL</option><option value="oklch">OKLCH</option></select></label>
                                <label class="ui-field ds-color-value-field" for="ds-color-value"><span data-i18n="studioColorValue">Color value</span><input class="ui-input" id="ds-color-value" data-ds-color-value type="text" autocomplete="off" autocapitalize="off" spellcheck="false" aria-describedby="ds-color-status"></label>
                                <p class="ds-color-status" id="ds-color-status" data-ds-color-status role="status" aria-live="polite"></p>
                                <div class="ds-generated-shades"><h3 data-i18n="studioGeneratedShades">Generated shades</h3><div class="ds-color-shade-grid">@foreach (['50', '100', '200', '300', '400', '500', '600', '700', '800', '900', '950'] as $shade)<button class="ds-color-shade" type="button" data-ds-shade-step="{{ $shade }}" title="{{ $shade }}">{{ $shade }}</button>@endforeach</div></div>
                            </div>
                            <div class="ds-token-grid">
                                @foreach ($allColorTokens as $token)
                                    @php
                                        $tokenColorValue = $tokens[$token->token_key] ?? $token->value;
                                        $tokenOpacity = preg_match('/\A#[0-9a-fA-F]{8}\z/', $tokenColorValue) === 1 ? (int) round(hexdec(substr($tokenColorValue, 7, 2)) / 255 * 100) : 100;
                                    @endphp
                                    <div class="ds-token-field">
                                        <label class="ds-color-token-name" for="token-{{ $token->token_key }}">{{ $token->label }}</label>
                                        <div class="ds-color-token-control">
                                            <input class="ui-input" id="token-{{ $token->token_key }}" type="text" autocomplete="off" autocapitalize="off" spellcheck="false" wire:model.live.debounce.600ms="tokens.{{ $token->token_key }}" x-model="tokens.{{ $token->token_key }}" data-ds-token="{{ $token->token_key }}" data-ds-token-type="{{ $token->input_type }}" @disabled(filled($tokenReferences[$token->token_key] ?? null))>
                                            <label class="ds-color-picker-control"><span class="sr-only" data-i18n="studioChooseColor">Choose base color</span><input type="color" value="{{ substr($tokenColorValue, 0, 7) }}" data-ds-color-picker="{{ $token->token_key }}" @disabled(filled($tokenReferences[$token->token_key] ?? null))></label>
                                        </div>
                                        <label class="ds-color-opacity-control" for="token-opacity-{{ $token->token_key }}"><span data-i18n="studioColorOpacity">Opacity</span><input id="token-opacity-{{ $token->token_key }}" type="range" min="0" max="100" step="1" value="{{ $tokenOpacity }}" data-ds-color-opacity="{{ $token->token_key }}" @disabled(filled($tokenReferences[$token->token_key] ?? null))><output data-ds-opacity-output="{{ $token->token_key }}">{{ $tokenOpacity }}%</output></label>
                                        <output class="ds-color-token-value" data-ds-token-value-output="{{ $token->token_key }}">{{ $tokenColorValue }}</output>
                                        @error('tokens.'.$token->token_key)<small class="ui-field-error">{{ $message }}</small>@enderror
                                    </div>
                                @endforeach
                            </div>
                        </section>

                        <section class="ds-form-card" aria-labelledby="ds-type-title" x-show="inspectorTab === 'design'" x-cloak>
                            <div class="ds-section-heading"><div><p class="app-section-label" data-i18n="typographyLab">TYPOGRAPHY LAB</p><h2 id="ds-type-title" data-i18n="typography">Typography</h2></div><x-ui.icon name="type" size="18" /></div>
                            <p class="ds-help-text" data-i18n="studioResponsiveTypeNote">Stepped mode changes at 48rem. Fluid mode scales smoothly from the mobile sizes to desktop sizes between 320px and 768px.</p>
                            <div class="ds-token-grid ds-token-grid--two">
                                @foreach ($tokensByCategory->get('typography', collect()) as $token)
                                    <label class="ui-field" for="token-{{ $token->token_key }}"><span @if ($token->token_key === 'type_body_size_mobile') data-i18n="studioMobileBodySize" @elseif ($token->token_key === 'type_heading_size_mobile') data-i18n="studioMobileHeadingSize" @elseif ($token->token_key === 'type_body_weight') data-i18n="studioBodyWeight" @elseif ($token->token_key === 'type_heading_weight') data-i18n="studioHeadingWeight" @elseif ($token->token_key === 'type_scale_mode') data-i18n="studioScaleMode" @endif>{{ $token->label }}</span>
                                        @if ($token->input_type === 'font_family')
                                            <select class="ui-input" id="token-{{ $token->token_key }}" wire:model.live.debounce.600ms="tokens.{{ $token->token_key }}" x-model="tokens.{{ $token->token_key }}" data-ds-token="{{ $token->token_key }}" data-ds-token-type="{{ $token->input_type }}" @disabled(filled($tokenReferences[$token->token_key] ?? null))>
                                                @foreach (\App\Support\DesignSystems\FontCatalog::options($token->value) as $fontOption)
                                                    <option value="{{ $fontOption['value'] }}" data-i18n="{{ $fontOption['label_key'] }}" @selected($token->value === $fontOption['value'])>{{ $fontOption['label_key'] }}</option>
                                                @endforeach
                                            </select>
                                        @elseif ($token->input_type === 'font_weight')
                                            <select class="ui-input" id="token-{{ $token->token_key }}" wire:model.live.debounce.600ms="tokens.{{ $token->token_key }}" x-model="tokens.{{ $token->token_key }}" data-ds-token="{{ $token->token_key }}" data-ds-token-type="{{ $token->input_type }}" @disabled(filled($tokenReferences[$token->token_key] ?? null))>
                                                @foreach (['300', '400', '500', '600', '700', '800', '900'] as $fontWeight)<option value="{{ $fontWeight }}">{{ $fontWeight }}</option>@endforeach
                                            </select>
                                        @elseif ($token->input_type === 'scale_mode')
                                            <select class="ui-input" id="token-{{ $token->token_key }}" wire:model.live.debounce.600ms="tokens.{{ $token->token_key }}" x-model="tokens.{{ $token->token_key }}" data-ds-token="{{ $token->token_key }}" data-ds-token-type="{{ $token->input_type }}" @disabled(filled($tokenReferences[$token->token_key] ?? null))>
                                                <option value="stepped" data-i18n="studioTypeScaleStepped">Stepped</option>
                                                <option value="fluid" data-i18n="studioTypeScaleFluid">Fluid</option>
                                            </select>
                                        @else
                                            <input class="ui-input" id="token-{{ $token->token_key }}" wire:model.live.debounce.600ms="tokens.{{ $token->token_key }}" x-model="tokens.{{ $token->token_key }}" type="text" data-ds-token="{{ $token->token_key }}" data-ds-token-type="{{ $token->input_type }}" @disabled(filled($tokenReferences[$token->token_key] ?? null))>
                                        @endif
                                        @error('tokens.'.$token->token_key)<small class="ui-field-error">{{ $message }}</small>@enderror
                                    </label>
                                @endforeach
                            </div>
                            <aside class="ds-font-license-note" aria-labelledby="studio-font-license-title">
                                <h3 id="studio-font-license-title" data-i18n="studioFontCatalogTitle">Font catalog and licenses</h3>
                                <p data-i18n="studioFontLicenseNote">The bundled Noto families are self-hosted under SIL Open Font License 1.1. Design system ZIP exports reference family names but do not include font binaries. Other choices use fonts supplied by the visitor’s operating system.</p>
                                <ul>
                                    <li><a href="{{ asset('licenses/OFL-1.1-Noto.txt') }}" data-i18n="studioFontNotoLicense">Noto Sans license (SIL OFL 1.1)</a></li>
                                    <li><a href="{{ asset('licenses/OFL-1.1-Noto-Arabic.txt') }}" data-i18n="studioFontArabicLicense">Noto Sans Arabic license (SIL OFL 1.1)</a></li>
                                </ul>
                            </aside>
                            <div class="ds-type-sample" data-ds-type-sample><span data-i18n="typeSampleLabel">Type sample</span><strong data-ds-type-heading>{{ __('Designed with intent.') }}</strong><p data-ds-type-body>{{ __('Clear, consistent type helps every interface feel connected.') }}</p></div>
                            <div class="ds-type-scale-preview" role="group" aria-label="Type scale preview" data-i18n-aria="studioTypeScalePreview">
                                <div class="ds-type-scale-controls">
                                    <label class="ui-field" for="ds-type-scale-ratio"><span data-i18n="studioScaleRatio">Scale ratio</span><select class="ui-input" id="ds-type-scale-ratio" data-ds-type-scale-ratio>@foreach ([1.067, 1.125, 1.2, 1.25, 1.333, 1.414, 1.5] as $ratio)<option value="{{ $ratio }}">{{ number_format($ratio, 3) }}</option>@endforeach</select></label>
                                    <p class="ds-help-text" data-i18n="studioTypeScaleNote">Choose a ratio to set the saved heading size from the body size. The preview interpolates the other steps from those saved sizes.</p>
                                </div>
                                <ol class="ds-type-scale-list">
                                    <li><span>H1</span><strong data-ds-type-scale-step="3" data-i18n="studioTypeScaleSample">Clear design</strong></li>
                                    <li><span>H2</span><strong data-ds-type-scale-step="2" data-i18n="studioTypeScaleSample">Clear design</strong></li>
                                    <li><span>H3</span><strong data-ds-type-scale-step="1" data-i18n="studioTypeScaleSample">Clear design</strong></li>
                                    <li><span data-i18n="studioTypeScaleBody">Body</span><strong data-ds-type-scale-step="0" data-i18n="studioTypeScaleSample">Clear design</strong></li>
                                    <li><span data-i18n="studioTypeScaleCaption">Caption</span><strong data-ds-type-scale-step="-1" data-i18n="studioTypeScaleSample">Clear design</strong></li>
                                </ol>
                            </div>
                        </section>

                        <section class="ds-form-card" aria-labelledby="ds-component-title" x-show="inspectorTab === 'design'" x-cloak>
                            <div class="ds-section-heading"><div><p class="app-section-label" data-i18n="componentLab">COMPONENT LAB</p><h2 id="ds-component-title" data-i18n="components">Components</h2></div><x-ui.icon name="component" size="18" /></div>
                            <div class="ds-component-editor-grid">
                                @foreach ($designSystem->components->sortBy('sort_order') as $component)
                                    @php
                                        $componentConfig = $componentValues[$component->component_key]['configuration'];
                                        $componentDefinition = $componentDefinitions[$component->component_key];
                                    @endphp
                                    <fieldset class="ds-component-editor" id="ds-component-{{ $component->component_key }}">
                                        <legend>{{ ucfirst($component->component_key) }}</legend>
                                        <label class="ui-field" for="component-{{ $component->component_key }}-name"><span data-i18n="componentName">Component name</span><input class="ui-input" id="component-{{ $component->component_key }}-name" wire:model.live.debounce.600ms="componentValues.{{ $component->component_key }}.name" x-model="components.{{ $component->component_key }}.name" maxlength="100" required></label>
                                        <label class="ui-field" for="component-{{ $component->component_key }}-description"><span data-i18n="description">Description</span><input class="ui-input" id="component-{{ $component->component_key }}-description" wire:model.live.debounce.600ms="componentValues.{{ $component->component_key }}.description" x-model="components.{{ $component->component_key }}.description" maxlength="255"></label>
                                        @foreach ($componentDefinition['fields'] as $field => $category)
                                            @php
                                                $selectedToken = $componentConfig[$field];
                                                $options = $category === 'radius' ? $radiusTokens : ($category === 'shadow' ? $shadowTokens : $colorTokens);
                                            @endphp
                                            <label class="ui-field" for="component-{{ $component->component_key }}-{{ $field }}"><span>{{ str($field)->replace('_token', '')->replace('_', ' ')->title() }}</span><select class="ui-input" id="component-{{ $component->component_key }}-{{ $field }}" wire:model.live.debounce.600ms="componentValues.{{ $component->component_key }}.configuration.{{ $field }}" x-model="components.{{ $component->component_key }}.configuration.{{ $field }}" data-ds-component-config="{{ $component->component_key }}">@foreach ($options as $option)<option value="{{ $option->token_key }}">{{ $option->label }}</option>@endforeach</select></label>
                                        @endforeach
                                        <label class="ui-field" for="component-{{ $component->component_key }}-variant">
                                            <span data-i18n="componentVariant">Component variant</span>
                                            <select class="ui-input" id="component-{{ $component->component_key }}-variant" wire:model.live.debounce.600ms="componentValues.{{ $component->component_key }}.configuration.variant" x-model="components.{{ $component->component_key }}.configuration.variant">
                                                @foreach ($componentDefinition['variants'] as $variant)<option value="{{ $variant }}" data-i18n="{{ $component->component_key }}Variant{{ str($variant)->studly() }}">{{ str($variant)->headline() }}</option>@endforeach
                                            </select>
                                        </label>
                                        <label class="ui-field" for="component-{{ $component->component_key }}-motion-effect">
                                            <span data-i18n="componentMotionEffect">Motion effect</span>
                                            <select class="ui-input" id="component-{{ $component->component_key }}-motion-effect" wire:model.live.debounce.600ms="componentValues.{{ $component->component_key }}.motion_configuration.effect" x-model="components.{{ $component->component_key }}.motion_configuration.effect">
                                                @foreach ($componentMotionEffects as $effect => $labelKey)<option value="{{ $effect }}" data-i18n="{{ $labelKey }}">{{ ['none' => 'None', 'lift' => 'Lift on hover or focus', 'press' => 'Press on active'][$effect] }}</option>@endforeach
                                            </select>
                                        </label>
                                        <label class="ui-field" for="component-{{ $component->component_key }}-motion-duration">
                                            <span data-i18n="componentMotionDuration">Transition duration</span>
                                            <select class="ui-input" id="component-{{ $component->component_key }}-motion-duration" wire:model.live.debounce.600ms="componentValues.{{ $component->component_key }}.motion_configuration.duration_token" x-model="components.{{ $component->component_key }}.motion_configuration.duration_token">
                                                @foreach ($motionDurationTokens as $token)<option value="{{ $token->token_key }}">{{ $token->label }} ({{ $token->value }})</option>@endforeach
                                            </select>
                                        </label>
                                        <p class="ds-help-text" data-i18n="componentMotionReducedHelp">Effects use safe presets and respect reduced-motion preferences.</p>
                                        @error('componentValues.'.$component->component_key.'.motion_configuration.effect')<small class="ui-field-error" role="alert">{{ $message }}</small>@enderror
                                        @error('components.'.$component->component_key.'.motion_configuration')<small class="ui-field-error" role="alert">{{ $message }}</small>@enderror
                                        <details class="ds-component-mobile-overrides">
                                            <summary data-i18n="studioMobileComponentOverrides">Mobile token overrides</summary>
                                            <p class="ds-help-text" data-i18n="studioMobileComponentOverridesHelp">These semantic token choices apply in the mobile preview and below the saved breakpoint in package CSS.</p>
                                            <label class="ui-field" for="studio-mobile-breakpoint"><span data-i18n="studioMobileBreakpoint">Mobile breakpoint</span><span class="studio-range-control"><input class="ui-input" id="studio-mobile-breakpoint" type="range" min="480" max="1024" step="16" wire:model.live.debounce.600ms="mobileBreakpoint" x-model="mobileBreakpoint" aria-describedby="studio-mobile-breakpoint-help"><output x-text="mobileBreakpoint + 'px'">{{ $mobileBreakpoint }}px</output></span></label>
                                            <small class="ds-help-text" id="studio-mobile-breakpoint-help" data-i18n="studioMobileBreakpointHelp">Choose a width from 480px to 1024px. Existing systems default to 768px.</small>
                                            @error('mobileBreakpoint')<small class="ui-field-error" role="alert">{{ $message }}</small>@enderror
                                            <div class="ds-token-grid">
                                                @foreach ($componentDefinition['fields'] as $field => $category)
                                                    @php
                                                        $options = $category === 'radius' ? $radiusTokens : ($category === 'shadow' ? $shadowTokens : $colorTokens);
                                                    @endphp
                                                    <label class="ui-field" for="component-{{ $component->component_key }}-mobile-{{ $field }}"><span>{{ str($field)->replace('_token', '')->replace('_', ' ')->title() }} <small data-i18n="studioMobileOverride">Mobile</small></span>
                                                        <select class="ui-input" id="component-{{ $component->component_key }}-mobile-{{ $field }}" wire:model.live.debounce.600ms="componentValues.{{ $component->component_key }}.mobile_configuration.{{ $field }}" x-model="components.{{ $component->component_key }}.mobile_configuration.{{ $field }}">
                                                            <option value="" data-i18n="studioUseDesktopToken">Use desktop token</option>
                                                            @foreach ($options as $option)<option value="{{ $option->token_key }}">{{ $option->label }}</option>@endforeach
                                                        </select>
                                                        @error('componentValues.'.$component->component_key.'.mobile_configuration.'.$field)<small class="ui-field-error">{{ $message }}</small>@enderror
                                                    </label>
                                                @endforeach
                                            </div>
                                        </details>
                                        @if ($component->component_key === 'button')
                                            <aside class="ds-component-accessibility" aria-labelledby="studio-component-accessibility-title" aria-live="polite">
                                                <strong id="studio-component-accessibility-title" data-i18n="studioComponentAccessibility">Accessibility information</strong>
                                                <p><span data-i18n="studioButtonTokenContrast">Configured button text contrast</span><strong data-ds-component-contrast="button" x-text="componentTextContrast('button') === null ? '—' : componentTextContrast('button').toFixed(2) + ' : 1'">{{ $componentButtonContrast !== null ? number_format($componentButtonContrast, 2).' : 1' : __('Unavailable') }}</strong></p>
                                                <span class="ui-badge ui-badge--warning" x-show="componentTextContrast('button') === null" x-cloak data-i18n="unavailable">Unavailable</span>
                                                <span class="ui-badge ui-badge--success" x-show="componentTextContrast('button') !== null && componentTextContrast('button') >= 4.5" x-cloak data-i18n="studioComponentContrastPass">Pass - WCAG AA text</span>
                                                <span class="ui-badge ui-badge--warning" x-show="componentTextContrast('button') !== null && componentTextContrast('button') < 4.5" x-cloak data-i18n="studioComponentContrastFail">Below 4.5 : 1</span>
                                                <p class="ds-help-text" data-i18n="studioComponentContrastScope">Uses the selected desktop or mobile button tokens. This text-color check is limited to a 4.5:1 contrast ratio and is not a full accessibility audit.</p>
                                            </aside>
                                        @endif
                                        @error('componentValues.'.$component->component_key.'.name')<small class="ui-field-error">{{ $message }}</small>@enderror
                                    </fieldset>
                                @endforeach
                            </div>
                            <div class="ds-component-library-callout">
                                <div><strong data-i18n="studioButtonLibrary">Button Library</strong> <span aria-label="Catalog examples">(<span data-i18n-number="{{ $buttonLibrary['count'] }}">{{ $buttonLibrary['count'] }}</span>)</span><p data-i18n="studioButtonLibraryDescription">Browse the pinned, read-only community catalog. Each example opens in an isolated preview.</p></div>
                                <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('buttons.index') }}" data-i18n="studioExploreButtonLibrary">Explore examples</a>
                            </div>
                        </section>

                        <section class="ds-form-card" aria-labelledby="ds-shape-title" x-show="inspectorTab === 'layout'" x-cloak>
                            <div class="ds-section-heading"><div><p class="app-section-label" data-i18n="shapeSpacingLab">SHAPE & SPACING LAB</p><h2 id="ds-shape-title" data-i18n="shapeSpacing">Shape and spacing</h2></div><x-ui.icon name="columns-3" size="18" /></div>
                            <div class="ds-token-grid ds-token-grid--two">
                                @foreach ($tokensByCategory->get('radius', collect())->merge($tokensByCategory->get('spacing', collect())) as $token)
                                    <label class="ui-field" for="token-{{ $token->token_key }}"><span>{{ $token->label }}</span><input class="ui-input" id="token-{{ $token->token_key }}" wire:model.live.debounce.600ms="tokens.{{ $token->token_key }}" x-model="tokens.{{ $token->token_key }}" type="text" data-ds-token-type="{{ $token->input_type }}" @disabled(filled($tokenReferences[$token->token_key] ?? null))>@error('tokens.'.$token->token_key)<small class="ui-field-error">{{ $message }}</small>@enderror</label>
                                @endforeach
                            </div>
                        </section>

                        <section class="ds-form-card" aria-labelledby="ds-state-preview-title" x-show="inspectorTab === 'interact'" x-cloak>
                            <div class="ds-section-heading"><div><p class="app-section-label" data-i18n="componentLab">COMPONENT LAB</p><h2 id="ds-state-preview-title" data-i18n="studioComponentStatePreview">Component state preview</h2></div><x-ui.icon name="mouse-pointer-click" size="18" /></div>
                            <div class="ds-preview-control-group ds-preview-control-group--states" role="group" aria-label="Preview component" data-i18n-aria="studioPreviewComponent">
                                <button class="ui-button ui-button--quiet ui-button--sm" type="button" @click="selectStatePreviewComponent('button')" :aria-pressed="componentStateTarget === 'button'" data-i18n="studioPreviewButton">Button</button>
                                <button class="ui-button ui-button--quiet ui-button--sm" type="button" @click="selectStatePreviewComponent('input')" :aria-pressed="componentStateTarget === 'input'" data-i18n="studioPreviewInput">Input</button>
                                <button class="ui-button ui-button--quiet ui-button--sm" type="button" @click="selectStatePreviewComponent('card')" :aria-pressed="componentStateTarget === 'card'" data-i18n="studioPreviewCard">Card</button>
                            </div>
                            <div class="ds-preview-control-group ds-preview-control-group--states" role="group" aria-label="Component interaction state" data-i18n-aria="studioComponentInteractionState">
                                @foreach ($componentDefinitions['button']['states'] as $state)
                                    <button class="ui-button ui-button--quiet ui-button--sm" type="button" @click="setComponentPreviewState('{{ $state }}')" :aria-pressed="componentState === '{{ $state }}'" data-i18n="state{{ str($state)->studly() }}">{{ str($state)->headline() }}</button>
                                @endforeach
                            </div>
                            <p class="ds-help-text" data-i18n="studioStatePreviewLocal">The selected state affects one preview component and is not saved.</p>
                        </section>

                        <section class="ds-form-card" aria-labelledby="ds-effects-title" x-show="inspectorTab === 'interact'" x-cloak>
                            <div class="ds-section-heading"><div><p class="app-section-label" data-i18n="effectsLab">EFFECTS LAB</p><h2 id="ds-effects-title" data-i18n="shadowGradient">Shadow and gradient</h2></div><x-ui.icon name="sparkles" size="18" /></div>
                            <div class="ds-token-grid ds-token-grid--two">
                                @foreach ($tokensByCategory->get('shadow', collect())->merge($tokensByCategory->get('gradient', collect())) as $token)
                                    <label class="ui-field" for="token-{{ $token->token_key }}"><span>{{ $token->label }}</span>
                                        @if ($token->input_type === 'shadow')
                                            <select class="ui-input" id="token-{{ $token->token_key }}" wire:model.live.debounce.600ms="tokens.{{ $token->token_key }}" x-model="tokens.{{ $token->token_key }}" data-ds-token-type="{{ $token->input_type }}" @disabled(filled($tokenReferences[$token->token_key] ?? null))>@foreach (['none', '0 1px 2px rgba(0, 0, 0, 0.08)', '0 8px 24px rgba(25, 36, 30, 0.12)', '0 16px 40px rgba(0, 0, 0, 0.24)'] as $shadow)<option value="{{ $shadow }}">{{ $shadow === 'none' ? __('None') : $shadow }}</option>@endforeach</select>
                                        @elseif ($token->input_type === 'angle')
                                            <select class="ui-input" id="token-{{ $token->token_key }}" wire:model.live.debounce.600ms="tokens.{{ $token->token_key }}" x-model="tokens.{{ $token->token_key }}" data-ds-token-type="{{ $token->input_type }}" @disabled(filled($tokenReferences[$token->token_key] ?? null))>@foreach (['0deg', '45deg', '90deg', '135deg', '180deg', '225deg', '270deg', '315deg'] as $angle)<option value="{{ $angle }}">{{ $angle }}</option>@endforeach</select>
                                        @else
                                            <input class="ui-input" id="token-{{ $token->token_key }}" wire:model.live.debounce.600ms="tokens.{{ $token->token_key }}" x-model="tokens.{{ $token->token_key }}" type="color" data-ds-token-type="{{ $token->input_type }}" @disabled(filled($tokenReferences[$token->token_key] ?? null))>
                                        @endif
                                        @error('tokens.'.$token->token_key)<small class="ui-field-error">{{ $message }}</small>@enderror
                                    </label>
                                @endforeach
                            </div>
                        </section>

                        <section class="ds-form-card" aria-labelledby="ds-motion-title" x-show="inspectorTab === 'interact'" x-cloak>
                            <div class="ds-section-heading"><div><p class="app-section-label" data-i18n="motionLab">MOTION LAB</p><h2 id="ds-motion-title" data-i18n="motionTokens">Motion tokens</h2></div><x-ui.icon name="move" size="18" /></div>
                            <div class="ds-token-grid ds-token-grid--two">
                                @foreach ($tokensByCategory->get('motion', collect()) as $token)
                                    <label class="ui-field" for="token-{{ $token->token_key }}"><span>{{ $token->label }}</span><input class="ui-input" id="token-{{ $token->token_key }}" wire:model.live.debounce.600ms="tokens.{{ $token->token_key }}" x-model="tokens.{{ $token->token_key }}" type="text" data-ds-token-type="{{ $token->input_type }}" autocomplete="off" @disabled(filled($tokenReferences[$token->token_key] ?? null))>@error('tokens.'.$token->token_key)<small class="ui-field-error">{{ $message }}</small>@enderror</label>
                                @endforeach
                            </div>
                            <p class="ds-help-text" data-i18n="motionSafeNote">Duration and easing accept a small validated CSS subset.</p>
                        </section>

                        <section class="ds-form-card ds-contrast-card" aria-labelledby="ds-contrast-title" x-show="inspectorTab === 'design'" x-cloak>
                            <div class="ds-section-heading"><div><p class="app-section-label" data-i18n="contrastLab">CONTRAST LAB</p><h2 id="ds-contrast-title" data-i18n="contrastChecks">Contrast checks</h2></div><x-ui.icon name="contrast" size="18" /></div>
                            <div class="ds-contrast-grid">
                                @foreach ([['label' => 'Body text / background', 'ratio' => $bodyContrast, 'first' => 'color_foreground', 'second' => 'color_background'], ['label' => 'Button text / button', 'ratio' => $buttonContrast, 'first' => 'color_on_primary', 'second' => 'color_primary']] as $check)
                                    <div class="ds-contrast-result" data-ds-contrast-card data-first-token="{{ $check['first'] }}" data-second-token="{{ $check['second'] }}">
                                        <span>{{ $check['label'] }}</span>
                                        <strong x-text="contrastRatio('{{ $check['first'] }}', '{{ $check['second'] }}')">{{ $check['ratio'] ? number_format($check['ratio'], 2).' : 1' : __('Unavailable') }}</strong>
                                        <span class="ui-badge" :class="contrastPasses('{{ $check['first'] }}', '{{ $check['second'] }}') ? 'ui-badge--success' : 'ui-badge--warning'" x-text="contrastPasses('{{ $check['first'] }}', '{{ $check['second'] }}') ? @js(__('Pass · WCAG AA text')) : @js(__('Below 4.5 : 1'))">{{ $check['ratio'] !== null && $check['ratio'] >= 4.5 ? __('Pass · WCAG AA text') : __('Below 4.5 : 1') }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <p class="ds-help-text" data-i18n="contrastMethod">Calculated from saved sRGB hex tokens using the WCAG relative-luminance formula. This is a token check, not a full accessibility audit.</p>
                            <section class="ds-recommendations" aria-labelledby="ds-recommendations-title" aria-live="polite">
                                <div class="ds-section-heading"><div><p class="app-section-label" data-i18n="studioRecommendationsEyebrow">DESIGN INTELLIGENCE</p><h3 id="ds-recommendations-title" data-i18n="studioRecommendationsTitle">Local recommendations</h3></div><x-ui.icon name="sparkles" size="17" /></div>
                                @forelse ($recommendations as $recommendation)
                                    <article class="ds-recommendation-card" data-recommendation-id="{{ $recommendation['id'] }}">
                                        <div class="ds-recommendation-heading"><strong data-i18n="{{ $recommendation['title_key'] }}">{{ $recommendation['id'] === 'body-contrast' ? 'Improve body text contrast' : 'Improve button label contrast' }}</strong><span class="ui-badge ui-badge--warning"><span data-i18n="studioRecommendationBefore">Before:</span> {{ number_format($recommendation['before_ratio'], 2) }} : 1</span></div>
                                        <p data-i18n="{{ $recommendation['description_key'] }}">The current text pair is below the 4.5:1 contrast target.</p>
                                        <div class="ds-recommendation-values"><code>{{ $recommendation['token_key'] }}: {{ $recommendation['current_value'] }} → {{ $recommendation['suggested_value'] }}</code><span><span data-i18n="studioRecommendationAfter">After:</span> {{ number_format($recommendation['after_ratio'], 2) }} : 1</span></div>
                                        <div class="ds-recommendation-actions">
                                            <button class="ui-button ui-button--secondary ui-button--sm" type="button" wire:click="previewRecommendation('{{ $recommendation['id'] }}')" data-i18n="studioRecommendationPreview">Preview</button>
                                            @if ($canEdit)
                                                <button class="ui-button ui-button--primary ui-button--sm" type="button" wire:click="applyRecommendation('{{ $recommendation['id'] }}')" data-i18n="studioRecommendationApply">Apply</button>
                                            @endif
                                            <button class="ui-button ui-button--quiet ui-button--sm" type="button" wire:click="dismissRecommendation('{{ $recommendation['id'] }}')" data-i18n="studioRecommendationDismiss">Dismiss</button>
                                        </div>
                                        @if ($previewRecommendationId === $recommendation['id'])
                                            <div class="ds-recommendation-preview-note" role="status"><span data-i18n="studioRecommendationPreviewOnly">Preview only. Saved tokens stay unchanged.</span><button class="ui-button ui-button--quiet ui-button--sm" type="button" wire:click="clearRecommendationPreview" data-i18n="studioRecommendationClearPreview">Clear preview</button></div>
                                        @endif
                                    </article>
                                @empty
                                    <p class="ds-recommendation-empty" data-i18n="studioRecommendationsEmpty">No local color recommendations. Both checked text pairs meet the 4.5:1 target.</p>
                                @endforelse
                                <p class="ds-help-text" data-i18n="studioRecommendationsScope">These suggestions use the saved theme tokens only. They are not an accessibility audit or certification.</p>
                            </section>
                        </section>
                        <section class="ds-form-card ds-code-panel" aria-labelledby="ds-code-title" x-show="inspectorTab === 'code'" x-cloak>
                            <div class="ds-section-heading"><div><p class="app-section-label" data-i18n="studioCodePreview">SAVED TOKENS</p><h2 id="ds-code-title" data-i18n="studioPropertiesCode">Code</h2></div><x-ui.icon name="square-terminal" size="18" /></div>
                            <p class="ds-help-text" data-i18n="studioCodeReadOnly">Read-only snapshot of the current theme tokens.</p>
                            <pre class="ds-code-preview">{{ json_encode(['theme' => $theme->theme_key, 'tokens' => $tokens], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                            <section class="ds-component-export" aria-labelledby="studio-component-export-title">
                                <div class="ds-section-heading"><div><p class="app-section-label" data-i18n="studioComponentExportEyebrow">COMPONENT EXPORT</p><h3 id="studio-component-export-title" data-i18n="studioComponentExportTitle">Copy component code</h3></div></div>
                                <label class="ui-field" for="studio-component-export-key"><span data-i18n="studioExportComponent">Component</span>
                                    <select class="ui-input" id="studio-component-export-key" x-model="componentExportKey">
                                        @foreach ($componentValues as $componentKey => $componentValue)<option value="{{ $componentKey }}">{{ ucfirst($componentKey) }}</option>@endforeach
                                    </select>
                                </label>
                                <div class="ds-preview-control-group ds-component-export-formats" role="group" aria-label="Component export format" data-i18n-aria="studioComponentExportFormat">
                                    <button class="ui-button ui-button--secondary ui-button--sm" type="button" @click="setComponentExportFormat('css')" :aria-pressed="componentExportFormat === 'css'" data-i18n="studioExportCss">CSS</button>
                                    <button class="ui-button ui-button--secondary ui-button--sm" type="button" @click="setComponentExportFormat('tailwind')" :aria-pressed="componentExportFormat === 'tailwind'" data-i18n="studioExportTailwind">Tailwind CSS v4</button>
                                    <button class="ui-button ui-button--secondary ui-button--sm" type="button" @click="setComponentExportFormat('json')" :aria-pressed="componentExportFormat === 'json'" data-i18n="studioExportJson">JSON</button>
                                </div>
                                <p class="ds-help-text" data-i18n="studioComponentExportScope">Generated from the current component token mappings. CSS requires theme.css; Tailwind CSS v4 requires tailwind-theme.css. Saving changes remains available through the Studio editor.</p>
                                <pre class="ds-code-preview ds-component-export-code" id="studio-component-export-code" x-text="componentExportText(componentExportKey, componentExportFormat)">{{ json_encode(['schema_version' => 1, 'component_key' => 'button', 'configuration' => $componentValues['button']['configuration']], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                <div class="ds-component-export-copy">
                                    <button class="ui-button ui-button--secondary ui-button--sm" type="button" data-copy-target="studio-component-export-code" data-i18n="studioCopyComponentCode">Copy code</button>
                                    <span role="status" aria-live="polite" data-copy-feedback-for="studio-component-export-code"></span>
                                </div>
                            </section>
                            @if ($canExport)
                                <a class="ui-button ui-button--primary ui-button--sm" href="{{ route('studio.export', $designSystem) }}"><x-ui.icon name="download" size="15" /><span data-i18n="exportPackage">Export package</span></a>
                            @endif
                        </section>
                        </div>
                    </dialog>

                    <aside class="ds-preview-column">
                        <section class="ds-preview-card" aria-labelledby="ds-preview-title">
                            <div class="ds-section-heading"><div><p class="app-section-label" data-i18n="livePreview">LIVE PREVIEW</p><h2 id="ds-preview-title" data-i18n="studioCanvas">Preview canvas</h2></div></div>
                            <div class="ds-preview-controls">
                                <button class="ui-button ui-button--secondary ui-button--sm ds-inspector-open" type="button" data-studio-inspector-toggle aria-controls="ds-studio-inspector" aria-expanded="true" aria-haspopup="dialog" data-i18n-aria="studioOpenProperties" wire:ignore.self><x-ui.icon name="settings-2" size="15" /><span data-i18n="studioOpenProperties">Properties</span></button>
                                <div class="ds-preview-control-group" role="group" aria-label="Preview width">
                                    @foreach (['desktop', 'tablet', 'mobile'] as $device)
                                        <button class="ui-button ui-button--secondary ui-button--sm" type="button" @click="setPreviewPreset('{{ $device }}'); $wire.setViewport('{{ $device }}')" :aria-pressed="viewport === '{{ $device }}'" data-i18n="preview{{ str($device)->studly() }}">{{ str($device)->headline() }}</button>
                                    @endforeach
                                </div>
                                <label class="ds-preview-width-control" for="studio-preview-width">
                                    <span data-i18n="studioPreviewWidth">Preview width</span>
                                    <output aria-live="polite" x-text="previewWidth + ' px'">{{ ['desktop' => 1280, 'tablet' => 768, 'mobile' => 375][$viewport] ?? 1280 }} px</output>
                                    <input class="ui-input" id="studio-preview-width" type="range" min="320" max="1440" step="1" :value="previewWidth" :aria-valuetext="previewWidth + ' pixels'" @input="setPreviewWidth($event.target.value)" data-i18n-aria="studioPreviewWidth" aria-label="Preview width">
                                </label>
                            </div>
                            @php
                                $visiblePreviewSections = collect($sections)->where('visible', true)->values();
                            @endphp
                            <div class="ds-sample-canvas" data-ds-preview data-theme-mode="{{ $theme->mode }}" data-ds-type-scale-mode="{{ $tokens['type_scale_mode'] ?? 'stepped' }}" :data-ds-type-scale-mode="tokens.type_scale_mode" :class="'ds-preview-viewport--' + viewport" :style="canvasStyles">
                                <article class="studio-preview ds-product-page" data-studio-theme="{{ $theme->mode }}" aria-label="Sample product page preview" data-i18n-aria="studioPagePreview" style="--studio-primary:var(--ds-color-primary,var(--color-accent));--studio-secondary:var(--ds-color-secondary,var(--color-surface));--studio-accent:var(--ds-color-accent,var(--color-accent));--studio-on-primary:var(--ds-color-on-primary,#fff);--studio-on-secondary:var(--ds-color-on-secondary,#fff);--studio-light-background:var(--ds-color-background,#fff);--studio-light-foreground:var(--ds-color-foreground,#17211b);--studio-light-surface:var(--ds-color-surface,#f5f7fa);--studio-light-border:var(--ds-color-border,#dfe4ea);--studio-dark-background:var(--ds-color-background,#10131a);--studio-dark-foreground:var(--ds-color-foreground,#f2f4fa);--studio-dark-surface:var(--ds-color-surface,#191d26);--studio-dark-border:var(--ds-color-border,#343a46);--studio-font-heading:var(--ds-type-heading-font-family,var(--font-sans));--studio-font-body:var(--ds-type-body-font-family,var(--font-sans));--studio-base-size:var(--ds-type-body-size,1rem);--studio-button-background:var(--ds-color-primary,var(--color-accent));--studio-button-foreground:var(--ds-color-on-primary,#fff);--studio-button-radius:var(--ds-radius-button,var(--radius-control));--studio-input-radius:var(--ds-radius-input,var(--radius-control));--studio-input-focus:var(--ds-color-primary,var(--color-focus));--studio-card-radius:var(--ds-radius-card,var(--radius-control));--studio-card-shadow:var(--ds-shadow-card,0 8px 24px rgb(0 0 0 / .12));--studio-gradient-from:var(--ds-gradient-from,var(--ds-color-primary));--studio-gradient-to:var(--ds-gradient-to,var(--ds-color-accent));--studio-gradient-angle:var(--ds-gradient-angle,135deg);--studio-motion-standard:var(--ds-motion-standard,220ms);--ease-standard:var(--ds-motion-easing,ease)">
                                    <header class="studio-preview-header">
                                        <div class="studio-preview-brand"><span class="studio-preview-brand-mark" aria-hidden="true">{{ str($name)->substr(0, 1)->upper() }}</span><span x-text="systemName.toUpperCase()">{{ str($name)->upper() }}</span></div>
                                    </header>
                                    @forelse ($visiblePreviewSections as $section)
                                        @include('design-systems.partials.preview-section', ['section' => $section, 'sectionTypes' => $sectionTypes])
                                    @empty
                                        <p class="ds-page-section-empty" data-i18n="studioSectionEmptyPreview">Add a section to see it in this preview.</p>
                                    @endforelse
                                    <section class="studio-preview-components" aria-label="Component samples" data-i18n-aria="studioComponents">
                                        <h3 data-i18n="studioComponents">Components</h3>
                                        <div class="studio-preview-component-samples" :style="{ '--studio-input-radius': cssVar(componentToken('input', 'radius_token')), '--studio-input-focus': cssVar(componentToken('input', 'focus_token')), '--studio-card-radius': cssVar(componentToken('card', 'radius_token')), '--studio-card-shadow': cssVar(componentToken('card', 'shadow_token')) }">
                                            <button class="studio-preview-button ds-sample-button" type="button" :data-studio-variant="componentVariantFor('button')" :class="'ds-state--' + previewStateFor('button') + ' ds-motion--' + components.button.motion_configuration.effect" :disabled="previewStateFor('button') === 'disabled'" :aria-busy="previewStateFor('button') === 'loading'" :style="{ '--studio-button-background': cssVar(componentToken('button', 'background_token')), '--studio-button-foreground': cssVar(componentToken('button', 'foreground_token')), '--studio-button-radius': cssVar(componentToken('button', 'radius_token')), '--studio-motion-standard': cssVar(components.button.motion_configuration.duration_token), transitionTimingFunction: cssVar('motion_easing') }" data-i18n="studioProductHeroAction">Learn more</button>
                                            <label><span x-text="components.input.name">{{ $componentValues['input']['name'] }}</span><input class="ds-sample-input" :type="componentVariantFor('input')" value="sample@formiq.io" readonly :disabled="previewStateFor('input') === 'disabled'" :aria-invalid="previewStateFor('input') === 'error'" :aria-busy="previewStateFor('input') === 'loading'" :class="'ds-state--' + previewStateFor('input') + ' ds-motion--' + components.input.motion_configuration.effect" :style="{ borderColor: cssVar(componentToken('input', 'border_token')), outlineColor: cssVar(componentToken('input', 'focus_token')), transitionDuration: cssVar(components.input.motion_configuration.duration_token), transitionTimingFunction: cssVar('motion_easing') }"></label>
                                            <article class="ds-sample-content-card" :data-studio-variant="componentVariantFor('card')" :aria-disabled="previewStateFor('card') === 'disabled'" :aria-busy="previewStateFor('card') === 'loading'" :class="'ds-state--' + previewStateFor('card') + ' ds-motion--' + components.card.motion_configuration.effect" :style="{ background: cssVar(componentToken('card', 'background_token')), borderColor: componentVariantFor('card') === 'plain' ? 'transparent' : cssVar(componentToken('card', 'border_token')), borderWidth: componentVariantFor('card') === 'outlined' ? '2px' : '1px', borderRadius: cssVar(componentToken('card', 'radius_token')), boxShadow: ['plain', 'outlined'].includes(componentVariantFor('card')) ? 'none' : cssVar(componentToken('card', 'shadow_token')), transitionDuration: cssVar(components.card.motion_configuration.duration_token), transitionTimingFunction: cssVar('motion_easing') }"><span data-i18n="cardPreviewEyebrow">DESIGN SYSTEM</span><strong x-text="systemName">{{ $name }}</strong><p data-i18n="cardPreviewBody">A consistent set of tokens and component rules.</p></article>
                                            <div class="studio-preview-gradient"><span data-i18n="gradientLab">Gradient preview</span></div>
                                        </div>
                                    </section>
                                </article>
                            </div>
                            <p class="ds-help-text" data-i18n="previewSafety">Preview output uses validated token values and structured component settings. User-authored scripts or HTML are not executed.</p>
                        </section>

                        <section class="ds-preview-card" aria-labelledby="ds-versions-title">
                            <div class="ds-section-heading"><div><p class="app-section-label" data-i18n="history">HISTORY</p><h2 id="ds-versions-title" data-i18n="versionHistory">Version history</h2></div></div>
                            <ol class="ds-version-list">
                                @foreach ($designSystem->versions->take(8) as $version)
                                    <li><span class="ds-version-number">v{{ $version->version }}</span><span class="ds-version-meta"><strong>{{ $version->name }} · <span data-i18n="{{ $version->status === 'published' ? 'published' : 'draft' }}">{{ ucfirst($version->status) }}</span></strong><small>{{ $version->created_at->diffForHumans() }}@if ($version->notes) · {{ $version->notes }} @endif · {{ $version->creator?->name ?? __('Former member') }}</small></span>@if ($canEdit)<button class="ui-button ui-button--quiet ui-button--sm" type="button" wire:click="restoreVersion({{ $version->getKey() }})" wire:loading.attr="disabled" data-i18n="restoreVersion">Restore</button>@endif</li>
                                @endforeach
                            </ol>
                            <p class="ds-help-text" data-i18n="versionImmutableNote">Each save records a structured snapshot. Existing snapshots are not edited by later saves.</p>
                        </section>
                    </aside>
                </div>

                <form class="ds-save-bar" wire:submit="save">
                    <p data-i18n="saveVersionNote">Save a named draft checkpoint or publish an immutable snapshot.</p>
                    <label class="ui-field" for="version-name"><span data-i18n="studioVersionName">Snapshot name</span><input class="ui-input" id="version-name" wire:model="versionName" type="text" maxlength="120" placeholder="e.g. Spring refresh"></label>
                    <label class="ui-field" for="version-notes"><span data-i18n="studioVersionNotes">Notes</span><input class="ui-input" id="version-notes" wire:model="versionNotes" type="text" maxlength="1000" placeholder="What changed?"></label>
                    <button class="ui-button ui-button--primary ui-button--md" type="submit" wire:loading.attr="disabled"><x-ui.icon name="bookmark-plus" size="16" /><span data-i18n="saveVersion">Save draft snapshot</span></button>
                </form>
            </div>
        @else
            <div class="ds-readonly-note"><x-ui.icon name="eye" size="16" /><span data-i18n="readOnlyDesignSystem">You can preview this design system but your workspace role cannot change it.</span></div>
            <section class="ds-preview-card" aria-labelledby="ds-preview-title">
                <div class="ds-section-heading"><div><p class="app-section-label" data-i18n="livePreview">LIVE PREVIEW</p><h2 id="ds-preview-title" data-i18n="studioCanvas">Preview canvas</h2></div></div>
                <div class="ds-sample-canvas" data-ds-preview data-theme-mode="{{ $theme->mode }}" data-ds-type-scale-mode="stepped" style="{{ $cssVariables }}">
                    <article class="studio-preview ds-product-page" data-studio-theme="{{ $theme->mode }}" aria-label="Sample product page preview" data-i18n-aria="studioPagePreview">
                        <header class="studio-preview-header"><div class="studio-preview-brand"><span class="studio-preview-brand-mark" aria-hidden="true">{{ str($designSystem->name)->substr(0, 1)->upper() }}</span><span>{{ str($designSystem->name)->upper() }}</span></div></header>
                        @forelse (collect($sections)->where('visible', true) as $section)
                            @include('design-systems.partials.preview-section', ['section' => $section, 'sectionTypes' => $sectionTypes])
                        @empty
                            <p class="ds-page-section-empty" data-i18n="studioSectionEmptyPreview">Add a section to see it in this preview.</p>
                        @endforelse
                    </article>
                </div>
            </section>
        @endif
        <footer class="ds-editor-statusbar">
            <span><i class="ds-status-indicator" aria-hidden="true"></i>FORMIQ</span>
            <span>{{ $workspace->name }} <span aria-hidden="true">/</span> {{ __('Design system') }}</span>
            <span><span data-i18n="version">Version</span> {{ $designSystem->revision }}</span>
            @if ($canEdit)
                <span class="ds-statusbar-state" x-text="statusText($wire.saveStatus)">{{ __('All changes saved') }}</span>
            @else
                <span class="ds-statusbar-state ds-statusbar-state--readonly" data-i18n="studioViewOnly">View only</span>
            @endif
        </footer>
    </div>
</div>
