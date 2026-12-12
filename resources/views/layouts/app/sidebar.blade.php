@php
    $featureFlags = app(\App\Support\FeatureFlags\FeatureFlagManager::class);
    $showInternalReferences = app()->environment(['local', 'testing']);
    $overviewHref = auth()->check() ? route('dashboard') : (Route::has('internal.app-preview') ? route('internal.app-preview') : route('login'));
    $currentWorkspace = auth()->user()?->currentWorkspace;
    $availableWorkspaces = auth()->check()
        ? auth()->user()->workspaces()->orderBy('name')->get()
        : collect();
    $navigationGroups = [
        [
            'title' => __('Workspace'), 'titleKey' => 'workspace', 'open' => true,
            'items' => [
                ['label' => __('Overview'), 'key' => 'overview', 'icon' => 'layout-dashboard', 'href' => $overviewHref, 'available' => true, 'current' => request()->routeIs('dashboard', 'internal.app-preview')],
                ['label' => __('Projects'), 'key' => 'projects', 'icon' => 'folder-kanban', 'href' => route('projects.index'), 'available' => Route::has('projects.index'), 'current' => request()->routeIs('projects.*')],
                ['label' => __('reports.title'), 'key' => 'reports', 'icon' => 'file-text', 'href' => route('reports.index'), 'available' => true, 'current' => request()->routeIs('reports.*')],
                ['label' => __('Team'), 'key' => 'team', 'icon' => 'users', 'href' => route('team.index'), 'available' => Route::has('team.index'), 'current' => request()->routeIs('team.*')],
                ['label' => __('billing.navigation'), 'key' => 'billing', 'icon' => 'credit-card', 'href' => route('billing.index'), 'available' => true, 'current' => request()->routeIs('billing.*')],
            ],
        ],
    ];

    if ($featureFlags->enabled('local_compliance')) {
        $navigationGroups[0]['items'][] = ['label' => __('compliance.navigation'), 'key' => 'compliance', 'icon' => 'shield-check', 'href' => route('compliance.index'), 'available' => true, 'current' => request()->routeIs('compliance.*')];
    }

    $designSystemItems = [
        ['label' => __('Design Studio'), 'key' => 'designStudio', 'icon' => 'layers-2', 'href' => route('studio.index'), 'available' => true, 'current' => request()->routeIs('studio.*', 'design-systems.*')],
        ['label' => __('Button library'), 'key' => 'buttonLibrary', 'icon' => 'palette', 'href' => route('buttons.index'), 'available' => true, 'current' => request()->routeIs('buttons.*')],
    ];

    if ($featureFlags->enabled('marketplace_catalog')) {
        $designSystemItems[] = ['label' => __('marketplace.navigation'), 'key' => 'marketplace', 'icon' => 'store', 'href' => route('marketplace.index'), 'available' => true, 'current' => request()->routeIs('marketplace.*')];
    }

    if ($showInternalReferences) {
        $designSystemItems[] = ['label' => __('Component library'), 'key' => 'componentLibrary', 'icon' => 'book-open-text', 'href' => route('internal.components'), 'available' => true, 'current' => request()->routeIs('internal.components'), 'status' => __('Local reference'), 'statusKey' => 'localOnly'];
    }

    $navigationGroups[] = [
        'title' => __('Design system'), 'titleKey' => 'designSystem', 'open' => true,
        'items' => $designSystemItems,
    ];

    if (Route::has('profile.edit')) {
        $navigationGroups[] = [
            'title' => __('Account'), 'titleKey' => 'accountNavigation', 'open' => true,
            'items' => [
                ['label' => __('Settings'), 'key' => 'settings', 'icon' => 'settings-2', 'href' => route('profile.edit'), 'available' => true, 'current' => request()->routeIs('profile.edit')],
            ],
        ];
    }

    if (auth()->user()?->can('manage-marketplace')) {
        $navigationGroups[] = [
            'title' => __('admin.navigation'), 'titleKey' => null, 'open' => request()->routeIs('admin.*'),
            'items' => [
                ['label' => __('admin.overview'), 'icon' => 'layout-dashboard', 'href' => route('admin.index'), 'available' => true, 'current' => request()->routeIs('admin.index')],
                ['label' => __('admin.activity'), 'icon' => 'clock-3', 'href' => route('admin.activity'), 'available' => true, 'current' => request()->routeIs('admin.activity')],
                ['label' => __('admin_security.nav'), 'icon' => 'shield-alert', 'href' => route('admin.security-events.index'), 'available' => true, 'current' => request()->routeIs('admin.security-events.*')],
                ['label' => __('admin.users'), 'icon' => 'users', 'href' => route('admin.users.index'), 'available' => true, 'current' => request()->routeIs('admin.users.*')],
                ['label' => __('admin.workspaces'), 'icon' => 'layers', 'href' => route('admin.workspaces.index'), 'available' => true, 'current' => request()->routeIs('admin.workspaces.*')],
                ['label' => __('admin.permissions'), 'icon' => 'lock-keyhole', 'href' => route('admin.permissions.index'), 'available' => true, 'current' => request()->routeIs('admin.permissions.*')],
                ['label' => __('admin.platform'), 'icon' => 'settings-2', 'href' => route('admin.platform'), 'available' => true, 'current' => request()->routeIs('admin.platform', 'admin.platform.*')],
                ['label' => __('admin.failed_jobs'), 'icon' => 'circle-alert', 'href' => route('admin.failed-jobs.index'), 'available' => true, 'current' => request()->routeIs('admin.failed-jobs.*')],
                ['label' => __('billing_admin.navigation'), 'icon' => 'credit-card', 'href' => route('admin.billing.index'), 'available' => true, 'current' => request()->routeIs('admin.billing.*')],
            ],
        ];
        $navigationGroups[] = [
            'title' => __('marketplace_admin.navigation'), 'titleKey' => null, 'open' => false,
            'items' => [
                ['label' => __('marketplace_admin.title'), 'icon' => 'store', 'href' => route('marketplace.admin.index'), 'available' => true, 'current' => request()->routeIs('marketplace.admin.*')],
            ],
        ];
    }

    $navigationGroups = [
        ...$navigationGroups,
        [
            'title' => __('Upcoming features'), 'titleKey' => 'upcoming', 'open' => false,
            'items' => [
                ['label' => __('Website Auditor'), 'key' => 'websiteAuditor', 'icon' => 'scan-eye'],
                ['label' => __('Design DNA'), 'key' => 'designDna', 'icon' => 'fingerprint'],
                ['label' => __('Visual Monitoring'), 'key' => 'visualMonitoring', 'icon' => 'monitor-check'],
                ['label' => __('AI Fix Studio'), 'key' => 'aiFixStudio', 'icon' => 'wrench'],
                ['label' => __('AI Exports'), 'key' => 'aiExports', 'icon' => 'download'],
            ],
        ],
    ];

    $commands = [
        ['label' => __('Overview'), 'key' => 'overview', 'icon' => 'layout-dashboard', 'href' => $overviewHref, 'available' => true],
        ['label' => __('Projects'), 'key' => 'projects', 'icon' => 'folder-kanban', 'href' => route('projects.index'), 'available' => Route::has('projects.index')],
        ['label' => __('reports.title'), 'key' => 'reports', 'icon' => 'file-text', 'href' => route('reports.index'), 'available' => true],
        ['label' => __('Team'), 'key' => 'team', 'icon' => 'users', 'href' => route('team.index'), 'available' => Route::has('team.index')],
        ['label' => __('billing.navigation'), 'key' => 'billing', 'icon' => 'credit-card', 'href' => route('billing.index'), 'available' => true],
        ['label' => __('Design Studio'), 'key' => 'designStudio', 'icon' => 'layers-2', 'href' => route('studio.index'), 'available' => true],
        ['label' => __('Button library'), 'key' => 'buttonLibrary', 'icon' => 'palette', 'href' => route('buttons.index'), 'available' => true],
    ];

    if ($featureFlags->enabled('marketplace_catalog')) {
        $commands[] = ['label' => __('marketplace.navigation'), 'key' => 'marketplace', 'icon' => 'store', 'href' => route('marketplace.index'), 'available' => true];
    }

    if ($showInternalReferences) {
        $commands[] = ['label' => __('Component library'), 'key' => 'componentLibrary', 'icon' => 'book-open-text', 'href' => route('internal.components'), 'available' => true];
    }

    if (Route::has('profile.edit')) {
        $commands[] = ['label' => __('Settings'), 'key' => 'settings', 'icon' => 'settings-2', 'href' => route('profile.edit'), 'available' => true];
    }
@endphp

<!doctype html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"
    data-authenticated="{{ auth()->check() ? 'true' : 'false' }}"
    data-preferred-locale="{{ auth()->user()?->locale ?? '' }}"
    data-preferred-theme="{{ auth()->user()?->theme ?? '' }}"
>
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-canvas text-ink {{ request()->routeIs('studio.edit', 'design-systems.edit') ? 'is-studio-editor' : '' }}">
        <a class="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-dialog focus:rounded-control focus:bg-surface focus:px-4 focus:py-2" href="#main-content">Skip to content</a>

        <div class="app-frame" data-app-frame>
            <aside class="app-sidebar" aria-label="Primary navigation" data-i18n-aria="primaryNavigation">
                <div class="mb-5 flex items-center justify-between gap-2">
                    <x-app-logo href="{{ $overviewHref }}" :sidebar="true" />
                    <button type="button" class="app-sidebar-toggle" data-sidebar-toggle data-i18n-aria="collapseSidebar" aria-label="Collapse sidebar" aria-pressed="false" title="Collapse sidebar">
                        <x-ui.icon name="panel-left" size="17" />
                    </button>
                </div>

                <div class="mb-4">
                    <x-ui.dropdown align="start">
                        <x-slot:trigger>
                            <span class="flex w-full items-center gap-3 text-start">
                                <span class="workspace-monogram" aria-hidden="true">F</span>
                                <span class="workspace-copy grid min-w-0 flex-1 gap-0.5">
                                    <span class="truncate text-small font-semibold">{{ $currentWorkspace?->name ?? 'FORMIQ workspace' }}</span>
                                    <span class="text-caption text-ink-subtle">{{ $currentWorkspace ? 'Active workspace' : 'Workspace preview' }}</span>
                                </span>
                                <x-ui.icon name="chevron-down" size="15" class="workspace-copy text-ink-subtle" />
                            </span>
                        </x-slot:trigger>
                        <div class="grid gap-1 p-2 text-start">
                            <p class="m-0 px-2 py-1 text-caption font-semibold uppercase tracking-wide text-ink-muted">Switch workspace</p>
                            @forelse ($availableWorkspaces as $workspaceOption)
                                <form method="POST" action="{{ route('workspaces.switch') }}">
                                    @csrf
                                    <input type="hidden" name="workspace_id" value="{{ $workspaceOption->getKey() }}">
                                    <button class="ui-menu-item w-full" role="menuitem" type="submit" @if ($currentWorkspace?->is($workspaceOption)) aria-current="true" @endif>
                                        <span class="truncate">{{ $workspaceOption->name }}</span>
                                    </button>
                                </form>
                            @empty
                                <p class="m-0 px-2 py-1 text-caption text-ink-muted" data-i18n="workspaceManagementPreview">Sign in to create a workspace.</p>
                            @endforelse
                            @auth
                                <a class="ui-menu-item" role="menuitem" href="{{ route('workspaces.create') }}"><x-ui.icon name="plus" size="16" /> Create team workspace</a>
                            @endauth
                        </div>
                    </x-ui.dropdown>
                </div>

                <nav class="min-h-0 flex-1 overflow-x-hidden overflow-y-auto" aria-label="Workspace sections" data-i18n-aria="workspaceSections">
                    @foreach ($navigationGroups as $group)
                        <x-ui.sidebar-group :title="$group['title']" :title-key="$group['titleKey']" :items="$group['items']" :open="$group['open']" />
                    @endforeach
                </nav>

                <div class="sidebar-footer-copy mt-4 border-t border-line pt-3 text-caption text-ink-subtle">
                    <span class="inline-flex items-center gap-2"><span class="size-1.5 rounded-full bg-accent" aria-hidden="true"></span> Design system foundation</span>
                </div>
            </aside>

            <div class="app-workspace">
                <header class="app-topbar">
                        <x-ui.drawer id="mobile-navigation" title="FORMIQ navigation" title-key="mobileNavigationTitle">
                        <x-slot:trigger>
                            <button type="button" class="ui-icon-button app-mobile-nav" aria-label="Open navigation" data-i18n-aria="openNavigation">
                                <x-ui.icon name="menu" size="20" />
                            </button>
                        </x-slot:trigger>
                        <div class="mb-5"><x-app-logo href="{{ $overviewHref }}" /></div>
                        <nav aria-label="Mobile workspace sections" data-i18n-aria="mobileSections">
                            @foreach ($navigationGroups as $group)
                                <x-ui.sidebar-group :title="$group['title']" :title-key="$group['titleKey']" :items="$group['items']" :open="$group['open']" />
                            @endforeach
                        </nav>
                    </x-ui.drawer>

                    <button type="button" class="topbar-search" data-command-open aria-haspopup="dialog" aria-label="Search or jump to commands" data-i18n-aria="search">
                        <x-ui.icon name="search" size="17" />
                        <span class="topbar-search-label" data-i18n="search">Search or jump to…</span>
                        <kbd class="topbar-search-shortcut ms-auto rounded-sm border border-line px-1.5 py-0.5 text-caption">Ctrl K</kbd>
                    </button>

                    <span class="topbar-spacer"></span>

                    <button type="button" class="ui-icon-button" data-theme-toggle data-i18n-aria="switchTheme" aria-label="Switch color theme" title="Switch color theme">
                        <x-ui.icon name="sun" size="18" class="dark:hidden" />
                        <x-ui.icon name="moon" size="18" class="hidden dark:block" />
                    </button>
                    <x-ui.dropdown align="end" label="Switch interface language" class="app-locale" data-locale-menu>
                        <x-slot:trigger><span class="inline-flex items-center gap-1.5"><x-ui.icon name="languages" size="18" /><span class="sr-only" data-locale-current>EN</span></span></x-slot:trigger>
                        <button type="button" class="ui-menu-item" role="menuitem" data-locale-choice="en" lang="en" dir="ltr" x-on:click="open = false; $refs.trigger.focus()">English</button>
                        <button type="button" class="ui-menu-item" role="menuitem" data-locale-choice="fr" lang="fr" dir="ltr" x-on:click="open = false; $refs.trigger.focus()">Français</button>
                        <button type="button" class="ui-menu-item" role="menuitem" data-locale-choice="ar" lang="ar" dir="rtl" x-on:click="open = false; $refs.trigger.focus()">العربية</button>
                    </x-ui.dropdown>
                    <button type="button" class="ui-icon-button" disabled data-i18n-aria="notifications" aria-label="Notifications are not available yet" title="Notifications are not available yet">
                        <x-ui.icon name="bell" size="18" />
                    </button>

                    <x-ui.dropdown align="end" class="app-user-menu" label="User menu">
                        <x-slot:trigger>
                            <span class="flex items-center gap-2">
                                @auth
                                    <x-ui.avatar :initials="auth()->user()->initials()" :name="auth()->user()->name" size="sm" />
                                    <span class="hidden max-w-28 truncate text-small font-medium tablet:inline">{{ auth()->user()->name }}</span>
                                @else
                                    <x-ui.avatar initials="F" name="FORMIQ preview" size="sm" />
                                @endauth
                                <x-ui.icon name="chevron-down" size="15" class="app-user-menu-chevron text-ink-subtle" />
                            </span>
                        </x-slot:trigger>
                        <div class="p-3 text-start">
                            @auth
                                <p class="m-0 truncate text-small font-semibold">{{ auth()->user()->name }}</p>
                                <p class="mb-2 mt-0.5 truncate text-caption text-ink-muted">{{ auth()->user()->email }}</p>
                                @if (Route::has('profile.edit'))
                                    <a class="ui-menu-item" role="menuitem" href="{{ route('profile.edit') }}"><x-ui.icon name="settings-2" size="16" /> Settings</a>
                                @endif
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button class="ui-menu-item" role="menuitem" type="submit"><x-ui.icon name="log-out" size="16" /> Log out</button>
                                </form>
                            @else
                                <p class="m-0 text-small font-semibold">Local preview</p>
                                <p class="mb-2 mt-0.5 text-caption text-ink-muted">Authentication is provided by the Laravel starter kit.</p>
                                <a class="ui-menu-item" role="menuitem" href="{{ route('login') }}"><x-ui.icon name="user-round" size="16" /> Sign in</a>
                            @endauth
                        </div>
                    </x-ui.dropdown>
                </header>

                <main class="app-main" id="main-content">
                    {{ $slot }}
                </main>
            </div>
        </div>

        <x-ui.command-palette :commands="$commands" />
        @fluxScripts
    </body>
</html>
