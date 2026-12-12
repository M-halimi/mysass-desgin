<x-layouts::app :title="__('Overview')">
    @php
        $hasComponentLibrary = Route::has('internal.components');
        $hasProfileSettings = Route::has('profile.edit');
        $availableFeatureCount = 1 + (int) $hasComponentLibrary + (int) $hasProfileSettings;
    @endphp

    <div class="workspace-home">
        <x-ui.breadcrumb :items="[['label' => 'Workspace', 'key' => 'workspace'], ['label' => 'Overview', 'key' => 'overview']]" />

        <header class="app-page-header workspace-page-header">
            <div>
                <p class="app-section-label">FORMIQ / <span data-i18n="workspace">Workspace</span></p>
                <h1 class="app-page-title mt-2" data-i18n="overviewPage">Workspace overview</h1>
                <p class="app-page-intro" data-i18n="workspaceIntro">A quiet place to explore the FORMIQ foundation and its shared design language.</p>
            </div>
            <x-ui.badge tone="accent"><x-ui.icon name="layers-2" size="14" /> <span data-i18n="foundationBadge">Foundation preview</span></x-ui.badge>
        </header>

        <section class="workspace-start-card" aria-labelledby="start-here-title">
            <div class="workspace-start-mark" aria-hidden="true"><x-ui.icon name="component" size="24" /></div>
            <div class="workspace-start-copy">
                <p class="marketing-eyebrow"><span class="marketing-eyebrow-mark" aria-hidden="true"></span><span data-i18n="availableNowTitle">Available in this foundation</span></p>
                <h2 id="start-here-title" data-i18n="startHereTitle">Start with the design foundation</h2>
                <p data-i18n="startHereBody">Review the color, typography, and component decisions that shape the current FORMIQ interface.</p>
                <div class="workspace-start-actions">
                    @if ($hasComponentLibrary)
                        <a class="ui-button ui-button--primary ui-button--md" href="{{ route('internal.components') }}"><span data-i18n="viewComponentLibrary">Explore the component library</span><x-ui.icon name="arrow-up-right" size="15" class="is-directional" /></a>
                    @endif
                    <a class="ui-button ui-button--secondary ui-button--md" href="{{ route('studio.index') }}"><span data-i18n="openDesignStudio">Open Design Studio</span><x-ui.icon name="arrow-up-right" size="15" class="is-directional" /></a>
                    @if ($hasProfileSettings)
                        <a class="ui-button ui-button--secondary ui-button--md" href="{{ route('profile.edit') }}"><span data-i18n="reviewAccount">Review account settings</span></a>
                    @endif
                </div>
            </div>
            <div class="workspace-start-index" aria-hidden="true">F<span>/</span>01</div>
        </section>

        <div class="workspace-home-grid">
            <section aria-labelledby="available-title">
                <div class="workspace-section-heading">
                    <div><p class="app-section-label">FORMIQ / FOUNDATION</p><h2 id="available-title" data-i18n="availableNowTitle">Available in this foundation</h2></div>
                    <span class="workspace-section-count" aria-hidden="true">{{ str_pad((string) $availableFeatureCount, 2, '0', STR_PAD_LEFT) }}</span>
                </div>

                <div class="workspace-feature-list">
                    <a class="workspace-feature-row" href="{{ route('studio.index') }}">
                        <span class="workspace-feature-icon"><x-ui.icon name="layers-2" size="19" /></span>
                        <span class="workspace-feature-copy"><strong data-i18n="designStudio">Design Studio</strong><span data-i18n="designStudioBody">Create workspace design systems, edit tokens and themes, and preview supported components.</span></span>
                        <x-ui.icon name="arrow-up-right" size="16" class="workspace-feature-arrow is-directional" />
                    </a>
                    @if ($hasComponentLibrary)
                        <a class="workspace-feature-row" href="{{ route('internal.components') }}">
                            <span class="workspace-feature-icon"><x-ui.icon name="book-open-text" size="19" /></span>
                            <span class="workspace-feature-copy"><strong data-i18n="componentReferenceTitle">Component reference</strong><span data-i18n="componentReferenceBody">Browse semantic tokens, responsive components, interaction states, and code examples.</span></span>
                            <x-ui.icon name="arrow-up-right" size="16" class="workspace-feature-arrow is-directional" />
                        </a>
                    @endif

                    @if ($hasProfileSettings)
                        <a class="workspace-feature-row" href="{{ route('profile.edit') }}">
                            <span class="workspace-feature-icon"><x-ui.icon name="user-round" size="19" /></span>
                            <span class="workspace-feature-copy"><strong data-i18n="accountTitle">Your account</strong><span data-i18n="accountBody">Manage the profile and security options provided by the Laravel starter kit.</span></span>
                            <x-ui.icon name="arrow-up-right" size="16" class="workspace-feature-arrow is-directional" />
                        </a>
                    @endif
                </div>

                <p class="workspace-honesty-note"><x-ui.icon name="info" size="15" /><span data-i18n="noLiveData">No projects or audit results are connected to this preview.</span></p>
            </section>

            <aside class="workspace-upcoming-card" aria-labelledby="upcoming-title">
                <div class="workspace-section-heading">
                    <div><p class="app-section-label" data-i18n="productDirection">PRODUCT DIRECTION</p><h2 id="upcoming-title" data-i18n="upcomingTitle">Upcoming product areas</h2></div>
                    <x-ui.badge><span data-i18n="comingSoon">Planned</span></x-ui.badge>
                </div>
                <p class="workspace-upcoming-description" data-i18n="upcomingDescription">These areas are part of the product direction but are not active in this foundation.</p>
                <div class="workspace-upcoming-list">
                    @foreach ([['scan-eye', 'websiteAuditor', 'Website Auditor'], ['fingerprint', 'designDna', 'Design DNA'], ['shield-check', 'compliance', 'Compliance'], ['wrench', 'aiFixStudio', 'AI Fix Studio']] as [$icon, $key, $label])
                        <span><x-ui.icon :name="$icon" size="15" /><span data-i18n="{{ $key }}">{{ $label }}</span></span>
                    @endforeach
                </div>
            </aside>
        </div>
    </div>
</x-layouts::app>
