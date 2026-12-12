<div class="ds-page ds-onboarding-page">
        <x-ui.breadcrumb :items="[['label' => 'Design Studio', 'key' => 'designStudio', 'href' => route('studio.index')], ['label' => 'Create']]" />
        <header class="app-page-header">
            <div>
                <p class="app-section-label">FORMIQ / {{ $workspace->name }}</p>
                <h1 class="app-page-title mt-2" data-i18n="createDesignSystem">Create design system</h1>
                <p class="app-page-intro" data-i18n="createDesignSystemIntro">Choose an editable market preset and set the design direction for this workspace.</p>
            </div>
        </header>

        <form class="ds-form-card ds-onboarding-form" wire:submit="create">
            <div class="ds-onboarding-details">
                <label class="ui-field" for="design-system-name"><span data-i18n="designSystemName">Name</span>
                    <input class="ui-input" id="design-system-name" wire:model="name" type="text" required maxlength="120" autocomplete="off" autofocus>
                    @error('name')<span class="ui-field-error">{{ $message }}</span>@enderror
                </label>
                <label class="ui-field" for="design-system-description"><span data-i18n="description">Description</span>
                    <textarea class="ui-input" id="design-system-description" wire:model="description" rows="2" maxlength="2000"></textarea>
                    @error('description')<span class="ui-field-error">{{ $message }}</span>@enderror
                </label>
            </div>

            <fieldset class="ds-preset-fieldset">
                <legend data-i18n="studioChoosePreset">Choose a starting preset</legend>
                @error('presetKey')<span class="ui-field-error" role="alert">{{ $message }}</span>@enderror
                <div class="ds-preset-grid">
                    @foreach ($presets as $key => $preset)
                        <label class="ds-preset-option">
                            <input type="radio" wire:model="presetKey" value="{{ $key }}" required>
                            <span class="ds-preset-colors" aria-hidden="true">
                                @foreach (['primary', 'secondary', 'accent'] as $color)
                                    <i style="--preset-color: {{ $preset['colors'][$color] }}"></i>
                                @endforeach
                            </span>
                            <span class="ds-preset-copy"><small>{{ $preset['category'] }}</small><strong>{{ $preset['name'] }}</strong><span>{{ $preset['description'] }}</span></span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <section class="ds-onboarding-preferences" aria-labelledby="studio-preferences-heading">
                <div class="ds-section-heading"><div><p class="app-section-label" data-i18n="studioDirectionLabel">DESIGN DIRECTION</p><h2 id="studio-preferences-heading" data-i18n="studioPreferencesHeading">Tune the starting point</h2></div></div>
                <div class="ds-onboarding-preference-grid">
                    <label class="ui-field" for="studio-brand-personality"><span data-i18n="studioBrandPersonality">Brand personality</span>
                        <select class="ui-input" id="studio-brand-personality" wire:model="brandPersonality" required>
                            @foreach (['bold', 'calm', 'playful', 'refined', 'trustworthy', 'minimal'] as $value)<option value="{{ $value }}" data-i18n="studioPersonality{{ str($value)->studly() }}">{{ str($value)->headline() }}</option>@endforeach
                        </select>
                    </label>
                    <label class="ui-field" for="studio-visual-direction"><span data-i18n="studioVisualDirection">Visual direction</span>
                        <select class="ui-input" id="studio-visual-direction" wire:model="visualDirection" required>
                            @foreach (['editorial', 'geometric', 'organic', 'technical', 'classic'] as $value)<option value="{{ $value }}" data-i18n="studioVisual{{ str($value)->studly() }}">{{ str($value)->headline() }}</option>@endforeach
                        </select>
                    </label>
                    <label class="ui-field" for="studio-color-scheme"><span data-i18n="studioColorScheme">Preferred color scheme</span>
                        <select class="ui-input" id="studio-color-scheme" wire:model="colorScheme" required>
                            @foreach (['warm', 'cool', 'neutral', 'high_contrast'] as $value)<option value="{{ $value }}" data-i18n="studioScheme{{ str($value)->studly() }}">{{ str($value)->replace('_', ' ')->headline() }}</option>@endforeach
                        </select>
                    </label>
                    <label class="ui-field" for="studio-application-type"><span data-i18n="studioApplicationType">Product type</span>
                        <select class="ui-input" id="studio-application-type" wire:model="applicationType" required>
                            @foreach (['marketing_site', 'web_application', 'ecommerce', 'dashboard', 'portfolio', 'content_platform'] as $value)<option value="{{ $value }}" data-i18n="studioProduct{{ str($value)->studly() }}">{{ str($value)->replace('_', ' ')->headline() }}</option>@endforeach
                        </select>
                    </label>
                    <label class="ui-field" for="studio-theme-mode"><span data-i18n="studioThemeMode">Theme coverage</span>
                        <select class="ui-input" id="studio-theme-mode" wire:model="themeMode" required>
                            @foreach (['dual', 'light', 'dark'] as $value)<option value="{{ $value }}" data-i18n="studioTheme{{ str($value)->studly() }}">{{ str($value)->headline() }}</option>@endforeach
                        </select>
                    </label>
                </div>
            </section>

            <div class="ds-form-note"><x-ui.icon name="info" size="16" /><p data-i18n="studioPresetNote">The preset seeds editable Light and Dark tokens, typography, spacing, radius, motion values, and a preview section list. This does not publish or export anything.</p></div>
            <div class="ds-form-actions">
                <a class="ui-button ui-button--secondary ui-button--md" href="{{ route('studio.index') }}" data-i18n="cancel">Cancel</a>
                <button class="ui-button ui-button--primary ui-button--md" type="submit"><x-ui.icon name="sparkles" size="16" /><span data-i18n="createDesignSystem">Create design system</span></button>
            </div>
        </form>
</div>
