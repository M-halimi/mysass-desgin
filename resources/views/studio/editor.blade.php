<x-layouts::app.sidebar :title="$designSystem->name.' · '.__('Design Studio')">
    @php
        $tokenValues = $tokens;
        $fontStacks = [
            'noto-sans' => 'var(--font-sans)',
            'noto-sans-arabic' => 'var(--font-arabic)',
        ];
        $shadows = [
            'none' => 'none',
            'soft' => '0 8px 24px rgb(20 29 23 / 0.10)',
            'medium' => '0 16px 36px rgb(20 29 23 / 0.16)',
            'strong' => '0 22px 48px rgb(20 29 23 / 0.24)',
        ];
        $previewTokens = [
            'primary' => $tokenValues['colors']['primary'],
            'secondary' => $tokenValues['colors']['secondary'],
            'accent' => $tokenValues['colors']['accent'],
            'background' => $tokenValues['colors']['light']['background'],
            'foreground' => $tokenValues['colors']['light']['foreground'],
        ];
        $pathId = static fn (string $path): string => 'studio-'.str_replace('.', '-', $path);
        $colorFields = [
            'primary' => 'studioColorPrimary',
            'secondary' => 'studioColorSecondary',
            'accent' => 'studioColorAccent',
            'on_primary' => 'studioColorOnPrimary',
            'on_secondary' => 'studioColorOnSecondary',
        ];
    @endphp

    <div class="studio-page" data-design-studio
        data-studio-update-url="{{ route('studio.update', $designSystem) }}"
        data-studio-csrf="{{ csrf_token() }}"
        data-studio-lock-version="{{ $designSystem->lock_version }}"
        data-studio-tokens='@json($tokenValues)'
        data-studio-can-edit="{{ $canEdit ? 'true' : 'false' }}">
        <header class="app-page-header studio-page-heading">
            <div>
                <p class="app-section-label">FORMIQ / {{ $workspace->name }} / <span data-i18n="designSystem">Design system</span></p>
                <h1 class="app-page-title mt-2">{{ $designSystem->name }}</h1>
                <p class="app-page-intro" data-i18n="studioIntro">Shape a workspace design system with live preview controls.</p>
            </div>
            <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('studio.index') }}"><x-ui.icon name="arrow-left" size="15" class="is-directional" /><span data-i18n="studioAllSystems">All systems</span></a>
        </header>

        <section class="studio-toolbar" aria-label="Design Studio toolbar" data-i18n-aria="studioToolbar">
            <div class="studio-project-label">
                @if ($canEdit)
                    <label class="sr-only" for="studio-system-name" data-i18n="studioSystemName">Design system name</label>
                    <input id="studio-system-name" class="studio-name-input" type="text" maxlength="120" value="{{ $designSystem->name }}" data-studio-name>
                    <span><i class="studio-unsaved-dot" aria-hidden="true"></i><span data-studio-save-status role="status" aria-live="polite" data-i18n="studioSavedStatus">All changes saved</span></span>
                @else
                    <strong>{{ $designSystem->name }}</strong>
                    <span data-i18n="studioReadOnly">You can view this workspace system but cannot edit it.</span>
                @endif
            </div>
            <div class="studio-toolbar-controls">
                <div class="studio-viewport-controls" role="group" aria-label="Preview size" data-i18n-aria="studioViewportLabel">
                    <button type="button" class="studio-viewport-button" data-studio-viewport-choice="desktop" aria-pressed="true" data-i18n="studioDesktop">Desktop</button>
                    <button type="button" class="studio-viewport-button" data-studio-viewport-choice="tablet" aria-pressed="false" data-i18n="studioTablet">Tablet</button>
                    <button type="button" class="studio-viewport-button" data-studio-viewport-choice="mobile" aria-pressed="false" data-i18n="studioMobile">Mobile</button>
                </div>
                <button type="button" class="studio-theme-toggle" data-studio-theme-toggle aria-label="Toggle preview theme" data-i18n-aria="studioToggleTheme" aria-pressed="false">
                    <x-ui.icon name="sun" size="16" /><span data-i18n="studioTheme">Theme</span>
                </button>
            </div>
        </section>

        <div class="studio-workbench">
            <nav class="studio-tools" aria-label="Design labs" data-i18n-aria="studioTools">
                <section class="studio-tool-group">
                    <h2 data-i18n="studioFoundations">Foundations</h2>
                    <div class="studio-tool-list">
                        <a class="studio-tool-item studio-tool-link" href="#studio-lab-colors" data-i18n="studioColors">Colors</a>
                        <a class="studio-tool-item studio-tool-link" href="#studio-lab-theme" data-i18n="studioTheme">Theme</a>
                        <a class="studio-tool-item studio-tool-link" href="#studio-lab-typography" data-i18n="studioTypography">Typography</a>
                        <a class="studio-tool-item studio-tool-link" href="#studio-lab-spacing" data-i18n="studioSpacing">Spacing</a>
                    </div>
                </section>
                <section class="studio-tool-group">
                    <h2 data-i18n="studioComponents">Components</h2>
                    <div class="studio-tool-list">
                        <a class="studio-tool-item studio-tool-link" href="#studio-lab-button" data-i18n="studioButtonLab">Button</a>
                        <a class="studio-tool-item studio-tool-link" href="#studio-lab-input" data-i18n="studioInputLab">Input</a>
                        <a class="studio-tool-item studio-tool-link" href="#studio-lab-card" data-i18n="studioCardLab">Card</a>
                        <a class="studio-tool-item studio-tool-link" href="#studio-lab-effects" data-i18n="studioEffects">Effects</a>
                        <a class="studio-tool-item studio-tool-link" href="#studio-lab-contrast" data-i18n="studioContrast">Contrast</a>
                    </div>
                </section>
            </nav>

            <section class="studio-canvas-region" aria-labelledby="studio-canvas-title">
                <div class="studio-canvas-toolbar">
                    <h2 id="studio-canvas-title" data-i18n="studioCanvas">Preview canvas</h2>
                    <span class="studio-canvas-caption"><i class="studio-canvas-dot" aria-hidden="true"></i><span data-i18n="studioResponsivePreview">Responsive preview</span></span>
                </div>
                <div class="studio-canvas-scroll">
                    <div class="studio-canvas-frame" data-studio-canvas data-studio-viewport="desktop">
                        <article class="studio-preview" data-studio-preview data-studio-theme="light" aria-label="Sample design system preview" data-i18n-aria="studioPreview"
                            style="--studio-primary:{{ $previewTokens['primary'] }};--studio-secondary:{{ $previewTokens['secondary'] }};--studio-accent:{{ $previewTokens['accent'] }};--studio-on-primary:{{ $tokenValues['colors']['on_primary'] }};--studio-on-secondary:{{ $tokenValues['colors']['on_secondary'] }};--studio-light-background:{{ $tokenValues['colors']['light']['background'] }};--studio-light-foreground:{{ $tokenValues['colors']['light']['foreground'] }};--studio-light-surface:{{ $tokenValues['colors']['light']['surface'] }};--studio-light-border:{{ $tokenValues['colors']['light']['border'] }};--studio-dark-background:{{ $tokenValues['colors']['dark']['background'] }};--studio-dark-foreground:{{ $tokenValues['colors']['dark']['foreground'] }};--studio-dark-surface:{{ $tokenValues['colors']['dark']['surface'] }};--studio-dark-border:{{ $tokenValues['colors']['dark']['border'] }};--studio-font-heading:{{ $fontStacks[$tokenValues['typography']['heading']] }};--studio-font-body:{{ $fontStacks[$tokenValues['typography']['body']] }};--studio-base-size:{{ $tokenValues['typography']['base_size_px'] }}px;--studio-gradient-angle:{{ $tokenValues['gradient']['angle'] }}deg;--studio-gradient-from:var(--studio-{{ $tokenValues['gradient']['from'] }});--studio-gradient-to:var(--studio-{{ $tokenValues['gradient']['to'] }});--studio-button-height:{{ $tokenValues['components']['button']['height_px'] }}px;--studio-input-height:{{ $tokenValues['components']['input']['height_px'] }}px;--studio-button-radius:{{ $tokenValues['radius'][$tokenValues['components']['button']['radius']] }}px;--studio-input-radius:{{ $tokenValues['radius'][$tokenValues['components']['input']['radius']] }}px;--studio-card-radius:{{ $tokenValues['radius'][$tokenValues['components']['card']['radius']] }}px;--studio-card-shadow:{{ $shadows[$tokenValues['components']['card']['shadow']] }};--studio-space-unit:{{ $tokenValues['spacing']['unit_px'] }}px">
                            <header class="studio-preview-header">
                                <a class="studio-preview-brand" href="#studio-preview" aria-label="Sample system home" data-i18n-aria="studioSampleHome"><span class="studio-preview-brand-mark">{{ str($designSystem->settings['sample_name'] ?? $designSystem->name)->substr(0, 1)->upper() }}</span><span>{{ str($designSystem->settings['sample_name'] ?? $designSystem->name)->upper() }}</span></a>
                                <nav aria-label="Sample page navigation" data-i18n-aria="studioSampleNavigation"><a href="#studio-preview-components" data-i18n="studioPreviewNavWork">Work</a><a href="#studio-preview-components" data-i18n="studioPreviewNavAbout">About</a></nav>
                                <button class="studio-preview-button" type="button" data-studio-preview-button data-i18n="studioPreviewNavAction">Start a project</button>
                            </header>
                            <section class="studio-preview-hero" id="studio-preview">
                                <div class="studio-preview-hero-copy">
                                    <span class="studio-preview-eyebrow"><i aria-hidden="true"></i><span data-i18n="studioPreviewEyebrow">Independent digital studio</span></span>
                                    <h2 data-i18n="studioPreviewHeroTitle">Make every interface feel considered.</h2>
                                    <p data-i18n="studioPreviewHeroBody">A thoughtful system gives clear direction to every product detail, from the first button to the whole experience.</p>
                                    <div class="studio-preview-actions">
                                        <button class="studio-preview-button" type="button" data-studio-preview-button data-i18n="studioPreviewPrimaryAction">Explore the system</button>
                                        <button class="studio-preview-button studio-preview-button--secondary" type="button" data-i18n="studioPreviewSecondaryAction">View our work</button>
                                    </div>
                                </div>
                                <div class="studio-preview-art" aria-hidden="true"><div class="studio-preview-art-card studio-preview-art-card--back"></div><div class="studio-preview-art-card studio-preview-art-card--front"><i></i><b></b><span></span></div></div>
                            </section>
                            <section class="studio-preview-features" id="studio-preview-components" aria-labelledby="studio-preview-features-title">
                                <div class="studio-preview-section-heading"><div><span class="studio-preview-eyebrow" data-i18n="studioPreviewSectionLabel">A consistent foundation</span><h3 id="studio-preview-features-title" data-i18n="studioPreviewSectionTitle">Small choices, working together.</h3></div><p data-i18n="studioPreviewSectionBody">Shared decisions make each page easier to build and easier to recognize.</p></div>
                                <div class="studio-preview-card-grid">
                                    <article class="studio-preview-card"><span>01</span><h4 data-i18n="studioPreviewCardOneTitle">Clear by design</h4><p data-i18n="studioPreviewCardOneBody">Keep the important details easy to find.</p></article>
                                    <article class="studio-preview-card"><span>02</span><h4 data-i18n="studioPreviewCardTwoTitle">Made to adapt</h4><p data-i18n="studioPreviewCardTwoBody">Carry a consistent rhythm across screens.</p></article>
                                    <article class="studio-preview-card"><span>03</span><h4 data-i18n="studioPreviewCardThreeTitle">Ready to build</h4><p data-i18n="studioPreviewCardThreeBody">Bring design choices closer to implementation.</p></article>
                                </div>
                                <div class="studio-preview-component-samples">
                                    <label><span data-i18n="studioInputLab">Input</span><input type="text" value="name@example.com" readonly aria-label="Sample input" data-i18n-aria="studioSampleInput" data-studio-preview-input></label>
                                    <article data-studio-preview-card><span data-i18n="studioCardLab">Card</span><strong data-i18n="studioSampleCardTitle">A reusable surface</strong><p data-i18n="studioSampleCardBody">A card using the current radius and shadow.</p></article>
                                    <div class="studio-preview-gradient" data-studio-preview-gradient><span data-i18n="studioGradient">Gradient</span></div>
                                </div>
                            </section>
                        </article>
                    </div>
                </div>
            </section>

            <aside class="studio-inspector" aria-label="Design token labs" data-i18n-aria="studioLabs">
                <div class="studio-inspector-heading"><div><p class="app-section-label" data-i18n="studioGlobalLabel">DESIGN TOKENS</p><h2 data-i18n="studioLabHeading">Design labs</h2></div><x-ui.icon name="palette" size="17" /></div>
                <p class="studio-inspector-note" data-i18n="studioGlobalNote">Changes update the preview and save to this workspace.</p>

                <section class="studio-lab-section" id="studio-lab-colors" aria-labelledby="studio-colors-heading">
                    <h3 id="studio-colors-heading" data-i18n="studioColors">Colors</h3>
                    <div class="studio-token-grid">
                        @foreach ($colorFields as $key => $labelKey)
                            @php($path = 'colors.'.$key)
                            <label class="studio-color-field" for="{{ $pathId($path) }}"><span data-i18n="{{ $labelKey }}">{{ str($key)->replace('_', ' ')->title() }}</span><span class="studio-color-control"><input id="{{ $pathId($path) }}" type="color" value="{{ strtolower($tokenValues['colors'][$key]) }}" data-studio-path="{{ $path }}" @disabled(! $canEdit)><output>{{ strtoupper($tokenValues['colors'][$key]) }}</output></span></label>
                        @endforeach
                    </div>
                    <details class="studio-token-details">
                        <summary data-i18n="studioNeutral">Neutral scale</summary>
                        <div class="studio-token-grid">
                            @foreach ($tokenValues['colors']['neutral'] as $step => $value)
                                @php($path = 'colors.neutral.'.$step)
                                <label class="studio-color-field" for="{{ $pathId($path) }}"><span><span data-i18n="studioNeutral">Neutral</span> {{ $step }}</span><span class="studio-color-control"><input id="{{ $pathId($path) }}" type="color" value="{{ strtolower($value) }}" data-studio-path="{{ $path }}" @disabled(! $canEdit)><output>{{ strtoupper($value) }}</output></span></label>
                            @endforeach
                        </div>
                    </details>
                    <details class="studio-token-details">
                        <summary data-i18n="studioFeedbackColors">Feedback colors</summary>
                        <div class="studio-token-grid">
                            @foreach (['success' => 'studioSuccess', 'warning' => 'studioWarning', 'error' => 'studioError', 'information' => 'studioInformation'] as $key => $labelKey)
                                @php($path = 'colors.state.'.$key)
                                <label class="studio-color-field" for="{{ $pathId($path) }}"><span data-i18n="{{ $labelKey }}">{{ ucfirst($key) }}</span><span class="studio-color-control"><input id="{{ $pathId($path) }}" type="color" value="{{ strtolower($tokenValues['colors']['state'][$key]) }}" data-studio-path="{{ $path }}" @disabled(! $canEdit)><output>{{ strtoupper($tokenValues['colors']['state'][$key]) }}</output></span></label>
                            @endforeach
                        </div>
                    </details>
                </section>

                <section class="studio-lab-section" id="studio-lab-theme" aria-labelledby="studio-theme-heading">
                    <h3 id="studio-theme-heading" data-i18n="studioTheme">Theme</h3>
                    @foreach (['light' => 'studioLightTheme', 'dark' => 'studioDarkTheme'] as $mode => $labelKey)
                        <details class="studio-token-details" @if ($mode === 'light') open @endif>
                            <summary data-i18n="{{ $labelKey }}">{{ ucfirst($mode) }} theme</summary>
                            <div class="studio-token-grid">
                                @foreach (['background' => 'studioColorBackground', 'foreground' => 'studioColorForeground', 'surface' => 'studioColorSurface', 'border' => 'studioColorBorder'] as $key => $colorLabel)
                                    @php($path = 'colors.'.$mode.'.'.$key)
                                    <label class="studio-color-field" for="{{ $pathId($path) }}"><span data-i18n="{{ $colorLabel }}">{{ ucfirst($key) }}</span><span class="studio-color-control"><input id="{{ $pathId($path) }}" type="color" value="{{ strtolower($tokenValues['colors'][$mode][$key]) }}" data-studio-path="{{ $path }}" @disabled(! $canEdit)><output>{{ strtoupper($tokenValues['colors'][$mode][$key]) }}</output></span></label>
                                @endforeach
                            </div>
                        </details>
                    @endforeach
                </section>

                <section class="studio-lab-section" id="studio-lab-typography" aria-labelledby="studio-type-heading">
                    <h3 id="studio-type-heading" data-i18n="studioTypography">Typography</h3>
                    @foreach (['heading' => 'studioFontHeading', 'body' => 'studioFontBody'] as $key => $labelKey)
                        @php($path = 'typography.'.$key)
                        <label class="studio-field" for="{{ $pathId($path) }}"><span data-i18n="{{ $labelKey }}">{{ ucfirst($key).' font' }}</span><select id="{{ $pathId($path) }}" data-studio-path="{{ $path }}" @disabled(! $canEdit)><option value="noto-sans" @selected($tokenValues['typography'][$key] === 'noto-sans')>Noto Sans</option><option value="noto-sans-arabic" @selected($tokenValues['typography'][$key] === 'noto-sans-arabic')>Noto Sans Arabic</option></select></label>
                    @endforeach
                    <label class="studio-field" for="studio-base-type-size"><span data-i18n="studioBaseTypeSize">Base size</span><span class="studio-range-control"><input id="studio-base-type-size" type="range" min="14" max="20" step="1" value="{{ $tokenValues['typography']['base_size_px'] }}" data-studio-path="typography.base_size_px" @disabled(! $canEdit)><output>{{ $tokenValues['typography']['base_size_px'] }} px</output></span></label>
                    <label class="studio-field" for="studio-type-scale"><span data-i18n="studioTypeScale">Type scale</span><span class="studio-range-control"><input id="studio-type-scale" type="range" min="1.1" max="1.5" step="0.05" value="{{ $tokenValues['typography']['scale_ratio'] }}" data-studio-path="typography.scale_ratio" @disabled(! $canEdit)><output>{{ $tokenValues['typography']['scale_ratio'] }}</output></span></label>
                </section>

                <section class="studio-lab-section" id="studio-lab-spacing" aria-labelledby="studio-spacing-heading">
                    <h3 id="studio-spacing-heading" data-i18n="studioSpacing">Spacing and radius</h3>
                    <label class="studio-field" for="studio-spacing-unit"><span data-i18n="studioSpacingUnit">Spacing unit</span><span class="studio-range-control"><input id="studio-spacing-unit" type="range" min="2" max="8" step="1" value="{{ $tokenValues['spacing']['unit_px'] }}" data-studio-path="spacing.unit_px" @disabled(! $canEdit)><output>{{ $tokenValues['spacing']['unit_px'] }} px</output></span></label>
                    <div class="studio-token-grid">
                        @foreach ($tokenValues['spacing']['scale'] as $index => $value)
                            <label class="studio-field" for="studio-spacing-{{ $index }}"><span><span data-i18n="studioSpacingStep">Step</span> {{ $index + 1 }}</span><input class="ui-input" id="studio-spacing-{{ $index }}" type="number" min="0" max="128" step="1" value="{{ $value }}" data-studio-path="spacing.scale.{{ $index }}" @disabled(! $canEdit)></label>
                        @endforeach
                    </div>
                    <div class="studio-token-grid">
                        @foreach (['sm' => 'studioRadiusSmall', 'md' => 'studioRadiusMedium', 'lg' => 'studioRadiusLarge'] as $key => $labelKey)
                            <label class="studio-field" for="studio-radius-{{ $key }}"><span data-i18n="{{ $labelKey }}">{{ ucfirst($key).' radius' }}</span><span class="studio-range-control"><input id="studio-radius-{{ $key }}" type="range" min="0" max="{{ $key === 'lg' ? 48 : 32 }}" step="1" value="{{ $tokenValues['radius'][$key] }}" data-studio-path="radius.{{ $key }}" @disabled(! $canEdit)><output>{{ $tokenValues['radius'][$key] }} px</output></span></label>
                        @endforeach
                    </div>
                </section>

                <section class="studio-lab-section" id="studio-lab-components" aria-labelledby="studio-components-heading">
                    <h3 id="studio-components-heading" data-i18n="studioComponents">Components</h3>
                    <fieldset class="studio-component-lab" id="studio-lab-button">
                        <legend data-i18n="studioButtonLab">Button</legend>
                        <label class="studio-field" for="studio-button-variant"><span data-i18n="studioButtonVariant">Variant</span><select id="studio-button-variant" data-studio-path="components.button.variant" @disabled(! $canEdit)><option value="primary" @selected($tokenValues['components']['button']['variant'] === 'primary') data-i18n="studioVariantPrimary">Primary</option><option value="secondary" @selected($tokenValues['components']['button']['variant'] === 'secondary') data-i18n="studioVariantSecondary">Secondary</option><option value="outline" @selected($tokenValues['components']['button']['variant'] === 'outline') data-i18n="studioVariantOutline">Outline</option></select></label>
                        <label class="studio-field" for="studio-button-height"><span data-i18n="studioButtonHeight">Button height</span><span class="studio-range-control"><input id="studio-button-height" type="range" min="32" max="56" step="1" value="{{ $tokenValues['components']['button']['height_px'] }}" data-studio-path="components.button.height_px" @disabled(! $canEdit)><output>{{ $tokenValues['components']['button']['height_px'] }} px</output></span></label>
                        <label class="studio-field" for="studio-button-radius"><span data-i18n="studioRadius">Radius</span><select id="studio-button-radius" data-studio-path="components.button.radius" @disabled(! $canEdit)>@foreach (['sm', 'md', 'lg'] as $radius)<option value="{{ $radius }}" @selected($tokenValues['components']['button']['radius'] === $radius)>{{ ucfirst($radius) }}</option>@endforeach</select></label>
                    </fieldset>
                    <fieldset class="studio-component-lab" id="studio-lab-input">
                        <legend data-i18n="studioInputLab">Input</legend>
                        <label class="studio-field" for="studio-input-height"><span data-i18n="studioInputHeight">Input height</span><span class="studio-range-control"><input id="studio-input-height" type="range" min="32" max="64" step="1" value="{{ $tokenValues['components']['input']['height_px'] }}" data-studio-path="components.input.height_px" @disabled(! $canEdit)><output>{{ $tokenValues['components']['input']['height_px'] }} px</output></span></label>
                        <label class="studio-field" for="studio-input-radius"><span data-i18n="studioRadius">Radius</span><select id="studio-input-radius" data-studio-path="components.input.radius" @disabled(! $canEdit)>@foreach (['sm', 'md', 'lg'] as $radius)<option value="{{ $radius }}" @selected($tokenValues['components']['input']['radius'] === $radius)>{{ ucfirst($radius) }}</option>@endforeach</select></label>
                        <label class="studio-field" for="studio-input-focus"><span data-i18n="studioInputFocus">Focus color</span><select id="studio-input-focus" data-studio-path="components.input.focus_color" @disabled(! $canEdit)>@foreach (['primary', 'secondary', 'accent'] as $color)<option value="{{ $color }}" @selected($tokenValues['components']['input']['focus_color'] === $color)>{{ ucfirst($color) }}</option>@endforeach</select></label>
                    </fieldset>
                    <fieldset class="studio-component-lab" id="studio-lab-card">
                        <legend data-i18n="studioCardLab">Card</legend>
                        <label class="studio-field" for="studio-card-radius"><span data-i18n="studioRadius">Radius</span><select id="studio-card-radius" data-studio-path="components.card.radius" @disabled(! $canEdit)>@foreach (['sm', 'md', 'lg'] as $radius)<option value="{{ $radius }}" @selected($tokenValues['components']['card']['radius'] === $radius)>{{ ucfirst($radius) }}</option>@endforeach</select></label>
                        <label class="studio-field" for="studio-card-shadow"><span data-i18n="studioCardShadow">Shadow</span><select id="studio-card-shadow" data-studio-path="components.card.shadow" @disabled(! $canEdit)><option value="none" @selected($tokenValues['components']['card']['shadow'] === 'none') data-i18n="studioShadowNone">None</option><option value="soft" @selected($tokenValues['components']['card']['shadow'] === 'soft') data-i18n="studioShadowSoft">Soft</option><option value="medium" @selected($tokenValues['components']['card']['shadow'] === 'medium') data-i18n="studioShadowMedium">Medium</option><option value="strong" @selected($tokenValues['components']['card']['shadow'] === 'strong') data-i18n="studioShadowStrong">Strong</option></select></label>
                    </fieldset>
                </section>

                <section class="studio-lab-section" id="studio-lab-effects" aria-labelledby="studio-effects-heading">
                    <h3 id="studio-effects-heading" data-i18n="studioEffects">Gradient and shadow</h3>
                    <label class="studio-field" for="studio-gradient-angle"><span data-i18n="studioGradientAngle">Gradient angle</span><span class="studio-range-control"><input id="studio-gradient-angle" type="range" min="0" max="360" step="1" value="{{ $tokenValues['gradient']['angle'] }}" data-studio-path="gradient.angle" @disabled(! $canEdit)><output>{{ $tokenValues['gradient']['angle'] }}°</output></span></label>
                    @foreach (['from' => 'studioGradientStart', 'to' => 'studioGradientEnd'] as $key => $labelKey)
                        <label class="studio-field" for="studio-gradient-{{ $key }}"><span data-i18n="{{ $labelKey }}">{{ ucfirst($key).' color' }}</span><select id="studio-gradient-{{ $key }}" data-studio-path="gradient.{{ $key }}" @disabled(! $canEdit)>@foreach (['primary', 'secondary', 'accent'] as $color)<option value="{{ $color }}" @selected($tokenValues['gradient'][$key] === $color)>{{ ucfirst($color) }}</option>@endforeach</select></label>
                    @endforeach
                    <label class="studio-field" for="studio-motion-fast"><span data-i18n="studioMotionFast">Fast motion</span><span class="studio-range-control"><input id="studio-motion-fast" type="range" min="0" max="500" step="10" value="{{ $tokenValues['motion']['fast_ms'] }}" data-studio-path="motion.fast_ms" @disabled(! $canEdit)><output>{{ $tokenValues['motion']['fast_ms'] }} ms</output></span></label>
                    <label class="studio-field" for="studio-motion-standard"><span data-i18n="studioMotionStandard">Standard motion</span><span class="studio-range-control"><input id="studio-motion-standard" type="range" min="0" max="1000" step="20" value="{{ $tokenValues['motion']['standard_ms'] }}" data-studio-path="motion.standard_ms" @disabled(! $canEdit)><output>{{ $tokenValues['motion']['standard_ms'] }} ms</output></span></label>
                    <label class="studio-check-field" for="studio-respect-motion"><input id="studio-respect-motion" type="checkbox" value="1" data-studio-path="motion.respect_reduced_motion" @checked($tokenValues['motion']['respect_reduced_motion']) @disabled(! $canEdit)><span data-i18n="studioRespectMotion">Respect reduced-motion preferences</span></label>
                </section>

                <section class="studio-lab-section" id="studio-lab-contrast" aria-labelledby="studio-contrast-heading">
                    <h3 id="studio-contrast-heading" data-i18n="studioContrast">Contrast</h3>
                    <p class="studio-tool-note" data-i18n="studioContrastNote">Local contrast ratios use the WCAG relative-luminance formula. They are a design aid, not a site audit.</p>
                    <div class="studio-contrast-row"><span data-i18n="studioContrastLight">Light text / background</span><output data-studio-contrast="light">—</output></div>
                    <div class="studio-contrast-row"><span data-i18n="studioContrastDark">Dark text / background</span><output data-studio-contrast="dark">—</output></div>
                    <div class="studio-contrast-row"><span data-i18n="studioContrastButton">Primary button</span><output data-studio-contrast="button">—</output></div>
                    <small data-i18n="studioContrastThreshold">Body text target: 4.5:1</small>
                </section>

                @if ($canEdit)
                    <button type="button" class="studio-reset-button" data-studio-reset data-i18n="studioResetColors">Reset to saved values</button>
                    @if ($canDelete)
                        <form action="{{ route('studio.destroy', $designSystem) }}" method="post" data-confirm-submit class="studio-delete-form">@csrf @method('delete')<button type="submit" class="ui-button ui-button--quiet ui-button--sm text-danger" data-i18n="delete">Delete</button></form>
                    @endif
                    <section class="studio-version-panel" aria-labelledby="studio-version-heading">
                        <div class="studio-inspector-heading"><div><p class="app-section-label" data-i18n="studioHistoryLabel">HISTORY</p><h2 id="studio-version-heading" data-i18n="studioVersions">Saved versions</h2></div><x-ui.icon name="history" size="17" /></div>
                        <form action="{{ route('studio.versions.store', $designSystem) }}" method="post" class="studio-version-form">
                            @csrf
                            <input type="hidden" name="lock_version" value="{{ $designSystem->lock_version }}" data-studio-version-lock>
                            <label><span data-i18n="studioVersionName">Version name</span><input type="text" name="name" maxlength="120" placeholder="e.g. Spring refresh"></label>
                            <label><span data-i18n="studioVersionNotes">Notes</span><textarea name="notes" rows="2" maxlength="1000" placeholder="What changed?"></textarea></label>
                            <button type="submit" class="ui-button ui-button--secondary ui-button--sm"><x-ui.icon name="bookmark-plus" size="15" /><span data-i18n="studioSaveVersion">Save version</span></button>
                        </form>
                        <ol class="studio-version-list">
                            @forelse ($designSystem->versions as $version)
                                <li>
                                    <div><strong>v{{ $version->version_number }} · {{ $version->name }}</strong><small><bdi>{{ $version->created_at->diffForHumans() }}</bdi>@if ($version->notes) · {{ $version->notes }} @endif</small></div>
                                    <form action="{{ route('studio.versions.restore', [$designSystem, $version]) }}" method="post" data-confirm-submit>@csrf<button type="submit" class="ui-button ui-button--quiet ui-button--sm" data-i18n="studioRestoreVersion">Restore</button></form>
                                </li>
                            @empty
                                <li class="studio-version-empty" data-i18n="studioNoVersions">No saved versions yet.</li>
                            @endforelse
                        </ol>
                    </section>
                @endif
            </aside>
        </div>

        <p class="studio-honesty-note"><x-ui.icon name="info" size="15" /><span data-i18n="studioPersistenceNote">Tokens are saved to this workspace. Saved versions are immutable snapshots that you can restore.</span></p>
    </div>
</x-layouts::app.sidebar>
