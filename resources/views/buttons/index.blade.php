<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" data-page="buttonCatalog" data-title-i18n="buttonCatalogPageTitle">
    <head>
        @include('partials.head', ['title' => 'Open-source button library'])
        <meta name="description" content="Browse, preview, and copy more than 1,200 open-source CSS and Tailwind buttons." data-i18n-content="buttonCatalogMetaDescription">
    </head>
    <body class="min-h-screen bg-canvas text-ink">
        <header class="border-b border-line bg-surface">
            <div class="mx-auto flex max-w-app flex-wrap items-center justify-between gap-4 px-5 py-4 tablet:px-10">
                <x-app-logo href="{{ route('home') }}" data-i18n-aria="homeLogo" />
                <nav class="flex flex-wrap items-center gap-2" aria-label="Public navigation" data-i18n-aria="buttonPublicNavigation">
                    <a class="ui-button ui-button--quiet ui-button--sm" href="{{ route('home') }}" data-i18n="buttonHome">Home</a>
                    <label for="button-language" class="sr-only" data-i18n="buttonLanguageLabel">Language</label>
                    <select class="ui-field w-32" id="button-language" data-locale-select>
                        <option value="en" lang="en" dir="ltr">English</option>
                        <option value="fr" lang="fr" dir="ltr">Français</option>
                        <option value="ar" lang="ar" dir="rtl">العربية</option>
                    </select>
                    @if (Route::has('login'))
                        <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('login') }}" data-i18n="buttonSignIn">Sign in</a>
                    @endif
                </nav>
            </div>
        </header>

        <main class="mx-auto grid w-full max-w-app min-w-0 gap-8 px-5 py-10 tablet:px-10 tablet:py-14">
            <section class="grid gap-5">
                <div class="grid max-w-reading gap-4">
                    <x-ui.badge tone="accent"><x-ui.icon name="component" size="14" /> <span data-i18n="buttonCollectionBadge">Open-source collection</span></x-ui.badge>
                    <h1 class="m-0 text-display font-semibold tracking-tight" data-i18n="buttonCatalogTitle">Buttons for your next website</h1>
                    <p class="m-0 text-lead text-ink-muted" data-i18n="buttonCatalogIntro">Browse community-made buttons. Preview a style, inspect its source, and copy the code.</p>
                </div>

                <x-ui.card>
                    <form method="GET" action="{{ route('buttons.index') }}" class="grid gap-4 tablet:grid-cols-[minmax(0,1fr)_minmax(12rem,0.45fr)_auto] tablet:items-end">
                        <div class="grid gap-1.5">
                            <label class="ui-label" for="button-search" data-i18n="buttonSearchLabel">Search buttons</label>
                            <input class="ui-field" id="button-search" name="q" type="search" value="{{ $query }}" placeholder="Name, creator, or tag" data-i18n="buttonSearchPlaceholder" autocomplete="off">
                        </div>
                        <div class="grid gap-1.5">
                            <label class="ui-label" for="button-tag" data-i18n="buttonTagsLabel">Popular tags</label>
                            <select class="ui-field" id="button-tag" name="tag">
                                <option value="" data-i18n="buttonAllStyles">All styles</option>
                                @foreach ($popularTags as $tag)
                                    <option value="{{ $tag }}" @selected(strtolower($selectedTag) === strtolower($tag))>{{ $tag }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button class="ui-button ui-button--primary ui-button--md" type="submit" data-i18n="buttonSearchAction">Search</button>
                            @if ($query !== '' || $selectedTag !== '')
                                <a class="ui-button ui-button--quiet ui-button--md" href="{{ route('buttons.index') }}" data-i18n="buttonClear">Clear</a>
                            @endif
                        </div>
                    </form>
                </x-ui.card>
            </section>

            <section class="grid min-w-0 gap-4" aria-labelledby="button-results-heading">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="m-0 text-title font-semibold" id="button-results-heading"><span data-i18n-number="{{ $total }}">{{ number_format($total) }}</span> <span data-i18n="buttonCountLabel">buttons</span></h2>
                        <p class="mb-0 mt-1 text-small text-ink-muted"><span data-i18n="buttonPageLabel">Page</span> {{ $page }} <span data-i18n="buttonPageOfLabel">of</span> {{ $pages }}</p>
                    </div>
                    <p class="m-0 text-caption text-ink-subtle"><span data-i18n="buttonCatalogSnapshotLabel">Catalog snapshot:</span> <code>{{ substr($sourceCommit, 0, 12) }}</code></p>
                </div>

                @if ($items === [])
                    <x-ui.card>
                        <h3 class="m-0 text-small font-semibold" data-i18n="buttonNoMatches">No matching buttons</h3>
                        <p class="mb-0 mt-2 text-small text-ink-muted" data-i18n="buttonNoMatchesHelp">Try another name, creator, or tag.</p>
                    </x-ui.card>
                @else
                    <div class="grid min-w-0 gap-4 tablet:grid-cols-2 wide:grid-cols-3">
                        @foreach ($items as $item)
                            <article class="ui-card grid min-w-0 content-start overflow-hidden p-0">
                                <div class="grid min-w-0 gap-3 p-4">
                                    <div class="flex min-w-0 items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <h3 class="m-0 truncate text-small font-semibold" title="{{ $item['title'] }}">{{ $item['title'] }}</h3>
                                            <p class="mb-0 mt-1 text-caption text-ink-muted"><span data-i18n="buttonBy">By</span> {{ $item['author'] }}</p>
                                        </div>
                                        <a class="shrink-0 text-caption text-ink-muted underline underline-offset-2" href="{{ $item['sourceUrl'] }}" target="_blank" rel="noopener noreferrer" data-i18n="buttonSource">Source</a>
                                    </div>
                                    <div class="overflow-hidden rounded-control border border-line bg-surface-muted">
                                        <iframe
                                            class="block h-44 w-full border-0"
                                            src="{{ route('buttons.preview', ['button' => $item['id']]) }}"
                                            title="Preview: {{ $item['title'] }}"
                                            data-i18n-title="buttonPreviewTitle"
                                            data-i18n-title-value="{{ $item['title'] }}"
                                            loading="lazy"
                                            referrerpolicy="no-referrer"
                                            sandbox="allow-same-origin"
                                        ></iframe>
                                    </div>
                                    @if ($item['tags'] !== [])
                                        <ul class="m-0 flex list-none flex-wrap gap-1.5 p-0" aria-label="Tags" data-i18n-aria="buttonTagsList">
                                            @foreach (array_slice($item['tags'], 0, 5) as $tag)
                                                <li><span class="ui-badge">{{ $tag }}</span></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    <p class="m-0 text-caption text-ink-subtle"><span data-i18n="buttonLicenseLabel">Licensed under MIT</span> · <a class="underline underline-offset-2" href="{{ $item['repositoryUrl'] }}" target="_blank" rel="noopener noreferrer" data-i18n="buttonCreatorSource">View creator source</a></p>
                                    <details class="border-t border-line pt-3">
                                        <summary class="cursor-pointer text-small font-medium" data-i18n="buttonViewCode">View and copy code</summary>
                                        <div class="mt-3 flex flex-wrap items-center gap-2">
                                            <button
                                                class="ui-button ui-button--secondary ui-button--sm"
                                                type="button"
                                                data-copy-target="uiverse-code-{{ $item['id'] }}"
                                                data-i18n="buttonCopyCode"
                                            >Copy code</button>
                                            <span class="sr-only" data-copy-feedback-for="uiverse-code-{{ $item['id'] }}" aria-live="polite"></span>
                                        </div>
                                        <pre class="code-sample mt-3 max-h-80 overflow-auto" id="uiverse-code-{{ $item['id'] }}" dir="ltr" lang="en"><code>{{ $item['code'] }}</code></pre>
                                    </details>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    @if ($pages > 1)
                        <nav class="flex flex-wrap items-center justify-center gap-2 pt-3" aria-label="Button catalog pages" data-i18n-aria="buttonPageNavigation">
                            @if ($page > 1)
                                <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('buttons.index', ['q' => $query ?: null, 'tag' => $selectedTag ?: null, 'page' => $page - 1]) }}" rel="prev" data-i18n="buttonPrevious">Previous</a>
                            @endif
                            @foreach ($pageNumbers as $pageNumber)
                                <a
                                    class="ui-page-button inline-grid place-items-center"
                                    href="{{ route('buttons.index', ['q' => $query ?: null, 'tag' => $selectedTag ?: null, 'page' => $pageNumber]) }}"
                                    @if ($pageNumber === $page) aria-current="page" @endif
                                ><span data-i18n-number="{{ $pageNumber }}">{{ $pageNumber }}</span></a>
                            @endforeach
                            @if ($page < $pages)
                                <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('buttons.index', ['q' => $query ?: null, 'tag' => $selectedTag ?: null, 'page' => $page + 1]) }}" rel="next" data-i18n="buttonNext">Next</a>
                            @endif
                        </nav>
                    @endif
                @endif
            </section>

            <footer class="border-t border-line pt-5 text-small text-ink-muted">
                <p class="m-0"><span data-i18n="buttonAttributionNotice">Button designs belong to their community creators.</span> <a class="underline underline-offset-2" href="https://github.com/uiverse-io/galaxy/blob/{{ $sourceCommit }}/LICENSE" target="_blank" rel="noopener noreferrer" data-i18n="buttonReadLicense">Read the MIT license</a> · <a class="underline underline-offset-2" href="https://uiverse.io/buttons" target="_blank" rel="noopener noreferrer" data-i18n="buttonVisitUiverse">Uiverse</a>.</p>
            </footer>
        </main>
    </body>
</html>
