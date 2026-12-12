<x-layouts::app.sidebar :title="__('compliance.title')">
    <div class="grid gap-6">
        <header class="app-page-header workspace-page-header">
            <div>
                <p class="app-section-label">FORMIQ / {{ $workspace->name }}</p>
                <h1 class="app-page-title mt-2">{{ __('compliance.title') }}</h1>
                <p class="app-page-intro">{{ __('compliance.description') }}</p>
            </div>
        </header>

        <x-ui.alert tone="info" role="note">{{ __('compliance.scope_notice') }}</x-ui.alert>
        @if (session('status'))
            <x-ui.alert tone="success" role="status">{{ session('status') }}</x-ui.alert>
        @endif
        @if ($errors->any())
            <x-ui.alert tone="danger" role="alert">{{ __('compliance.review_errors') }}</x-ui.alert>
        @endif

        <section class="grid gap-4" aria-labelledby="compliance-profile-create-title">
            <div>
                <h2 id="compliance-profile-create-title" class="m-0 text-heading font-semibold">{{ __('compliance.create_profile') }}</h2>
                <p class="mt-1 text-small text-ink-muted">{{ __('compliance.profile_help') }}</p>
            </div>
            @forelse ($designSystems as $designSystem)
                <form method="POST" action="{{ route('compliance.profiles.store') }}" class="grid gap-4 rounded-card border border-line bg-surface p-5">
                    @csrf
                    <input type="hidden" name="design_system_id" value="{{ $designSystem->getKey() }}">
                    <h3 class="m-0 text-body font-semibold">{{ $designSystem->name }}</h3>
                    <div class="grid gap-3 tablet:grid-cols-2">
                        <label class="ui-field" for="new-profile-name-{{ $designSystem->getKey() }}">
                            <span>{{ __('compliance.profile_name') }}</span>
                            <input class="ui-input" id="new-profile-name-{{ $designSystem->getKey() }}" name="name" value="{{ old('name') }}" maxlength="120" required>
                            @error('name')<small class="ui-field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="ui-field" for="new-profile-theme-{{ $designSystem->getKey() }}">
                            <span>{{ __('compliance.theme') }}</span>
                            <select class="ui-input" id="new-profile-theme-{{ $designSystem->getKey() }}" name="theme_key" required>
                                @foreach ($designSystem->themes as $theme)
                                    <option value="{{ $theme->theme_key }}" @selected(old('theme_key', 'light') === $theme->theme_key)>{{ $theme->name }} ({{ $theme->theme_key }})</option>
                                @endforeach
                            </select>
                            @error('theme_key')<small class="ui-field-error">{{ $message }}</small>@enderror
                        </label>
                    </div>
                    @include('compliance._rule-fields', ['fieldPrefix' => 'new-'.$designSystem->getKey()])
                    <div>
                        <button class="ui-button ui-button--primary ui-button--md" type="submit">{{ __('compliance.save_profile') }}</button>
                    </div>
                </form>
            @empty
                <x-ui.empty-state :title="__('compliance.no_systems_title')" :description="__('compliance.no_systems_description')" icon="shield-check" />
            @endforelse
        </section>

        <section class="grid gap-4" aria-labelledby="compliance-profiles-title">
            <h2 id="compliance-profiles-title" class="m-0 text-heading font-semibold">{{ __('compliance.profiles') }}</h2>
            @forelse ($ruleSets as $ruleSet)
                <article class="grid min-w-0 gap-4 rounded-card border border-line bg-surface p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="m-0 text-body font-semibold">{{ $ruleSet->name }} · v{{ $ruleSet->version }}</h3>
                            <p class="mt-1 text-small text-ink-muted">{{ $ruleSet->designSystem?->name }} · {{ __('compliance.theme') }}: {{ $ruleSet->theme_key }} · {{ $ruleSet->created_at->format('Y-m-d H:i T') }}</p>
                        </div>
                        <span class="text-caption text-ink-subtle">{{ __('compliance.immutable_version') }}</span>
                    </div>

                    <details>
                        <summary class="cursor-pointer text-small font-semibold">{{ __('compliance.new_profile_version') }}</summary>
                        <form method="POST" action="{{ route('compliance.profiles.versions.store', $ruleSet) }}" class="mt-4 grid gap-4">
                            @csrf
                            @include('compliance._rule-fields', ['fieldPrefix' => 'version-'.$ruleSet->getKey(), 'definition' => $ruleSet->definition, 'normalization' => $ruleSet->definition['normalization'] ?? ['root_font_size_px' => 16]])
                            <div><button class="ui-button ui-button--secondary ui-button--sm" type="submit">{{ __('compliance.save_new_version') }}</button></div>
                        </form>
                    </details>

                    <form method="POST" action="{{ route('compliance.comparisons.store', $ruleSet) }}" class="grid gap-4 border-t border-line pt-4">
                        @csrf
                        <p class="m-0 text-small font-semibold">{{ __('compliance.run_comparison') }}</p>
                        <label class="ui-field" for="source-type-{{ $ruleSet->getKey() }}">
                            <span>{{ __('compliance.actual_source') }}</span>
                            <select class="ui-input" id="source-type-{{ $ruleSet->getKey() }}" name="source_type" required>
                                <option value="imported_tokens">{{ __('compliance.imported_tokens') }}</option>
                                <option value="local_fixture">{{ __('compliance.local_fixture') }}</option>
                            </select>
                        </label>
                        <label class="ui-field" for="actual-json-{{ $ruleSet->getKey() }}">
                            <span>{{ __('compliance.actual_json') }}</span>
                            <textarea class="ui-input font-mono text-caption" id="actual-json-{{ $ruleSet->getKey() }}" name="actual_json" rows="9" maxlength="262144" required>{{ old('actual_json', json_encode(['schema_version' => 1, 'theme_key' => $ruleSet->theme_key, 'tokens' => ['color_primary' => '#2F574B', 'type_body_size' => '16px'], 'measurements' => ['space_medium' => '16px'], 'components' => [['key' => 'button', 'configuration' => ['variant' => 'primary']]]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) }}</textarea>
                            @error('actual_json')<small class="ui-field-error">{{ $message }}</small>@enderror
                            <small class="text-caption text-ink-muted">{{ __('compliance.actual_json_help') }}</small>
                        </label>
                        <div><button class="ui-button ui-button--primary ui-button--sm" type="submit">{{ __('compliance.compare') }}</button></div>
                    </form>
                </article>
            @empty
                <x-ui.empty-state :title="__('compliance.no_profiles_title')" :description="__('compliance.no_profiles_description')" icon="shield-check" />
            @endforelse
        </section>

        <section class="grid gap-4" aria-labelledby="compliance-history-title">
            <h2 id="compliance-history-title" class="m-0 text-heading font-semibold">{{ __('compliance.history') }}</h2>
            @forelse ($comparisons as $comparison)
                <article class="grid min-w-0 gap-3 rounded-card border border-line bg-surface p-5 tablet:grid-cols-[minmax(0,1fr)_auto] tablet:items-center">
                    <div>
                        <h3 class="m-0 text-body font-semibold">{{ $comparison->designSystem?->name }} · {{ $comparison->snapshot['rule_set']['name'] ?? '' }} v{{ $comparison->snapshot['rule_set']['version'] ?? '' }}</h3>
                        <p class="mt-1 text-small text-ink-muted">{{ __('compliance.sources.'.$comparison->source_type) }} · {{ $comparison->generated_at->format('Y-m-d H:i T') }} · {{ $comparison->snapshot['summary']['issue_count'] ?? 0 }} {{ __('compliance.issue_count') }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('compliance.comparisons.show', $comparison) }}">{{ __('compliance.open') }}</a>
                        <a class="ui-button ui-button--quiet ui-button--sm" href="{{ route('compliance.comparisons.download', $comparison) }}">{{ __('compliance.download_json') }}</a>
                    </div>
                </article>
            @empty
                <x-ui.empty-state :title="__('compliance.no_comparisons_title')" :description="__('compliance.no_comparisons_description')" icon="file-search" />
            @endforelse
        </section>
    </div>
</x-layouts::app.sidebar>
