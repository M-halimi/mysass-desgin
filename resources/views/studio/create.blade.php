<x-layouts::app.sidebar :title="__('Create design system')">
    <div class="studio-page studio-create-page">
        <x-ui.breadcrumb :items="[['label' => 'Design Studio', 'key' => 'designStudio', 'href' => route('studio.index')], ['label' => 'Create design system', 'key' => 'studioCreateSystem']]" />
        <header class="app-page-header studio-page-heading">
            <div>
                <p class="app-section-label">FORMIQ / {{ $workspace->name }} / <span data-i18n="designStudio">Design Studio</span></p>
                <h1 class="app-page-title" data-i18n="studioCreateSystem">Create design system</h1>
                <p class="app-page-intro" data-i18n="studioCreateIntro">Choose a starting palette and adjust every saved token in the editor.</p>
            </div>
        </header>

        <form action="{{ route('studio.store') }}" method="post" class="studio-create-form">
            @csrf
            <label class="ui-field" for="studio-create-name">
                <span data-i18n="studioSystemName">Design system name</span>
                <input class="ui-input" id="studio-create-name" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="off">
                @error('name')<small class="ui-field-error">{{ $message }}</small>@enderror
            </label>

            <fieldset class="studio-preset-picker">
                <legend data-i18n="studioChoosePreset">Choose a starting point</legend>
                @foreach ($presets as $key => $preset)
                    <label class="studio-preset-option">
                        <input type="radio" name="preset_key" value="{{ $key }}" @checked(old('preset_key', 'saas-tech') === $key) required>
                        <span class="studio-preset-swatches" aria-hidden="true">
                            <i style="--swatch:{{ $preset['colors']['primary'] }}"></i>
                            <i style="--swatch:{{ $preset['colors']['secondary'] }}"></i>
                            <i style="--swatch:{{ $preset['colors']['accent'] }}"></i>
                        </span>
                        <span><strong>{{ $preset['name'] }}</strong><small>{{ $preset['description'] }}</small></span>
                    </label>
                @endforeach
                @error('preset_key')<small class="ui-field-error">{{ $message }}</small>@enderror
            </fieldset>

            <div class="studio-create-actions">
                <a class="ui-button ui-button--secondary ui-button--md" href="{{ route('studio.index') }}" data-i18n="cancel">Cancel</a>
                <button class="ui-button ui-button--primary ui-button--md" type="submit" data-i18n="studioCreateSystem">Create design system</button>
            </div>
        </form>
    </div>
</x-layouts::app.sidebar>
