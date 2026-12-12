<x-layouts::app :title="__('Component library')">
    <div class="grid grid-cols-1 min-w-0 gap-7" lang="en" dir="ltr">
        <x-ui.breadcrumb :items="[['label' => 'Workspace', 'key' => 'workspace'], ['label' => 'Component library']]" />

        <header class="app-page-header">
            <div>
                <p class="app-section-label" data-i18n="internalReference">FORMIQ / Internal reference</p>
                <h1 class="app-page-title mt-2">Component library</h1>
                <p class="app-page-intro">A local reference for shared tokens, component variants, interaction states, and writing directions. No product data is shown here.</p>
            </div>
            <x-ui.badge tone="info"><x-ui.icon name="book-open-text" size="14" /> <span data-i18n="localDevelopmentOnly">Local development only</span></x-ui.badge>
        </header>

        <div class="showcase-layout">
            <nav class="showcase-toc" aria-label="Component reference sections">
                <h2 data-i18n="pageContents">On this page</h2>
                <a href="#colors" data-i18n="foundationsSection">Foundations and color</a>
                <a href="#typography" data-i18n="typographySection">Typography</a>
                <a href="#layout-tokens" data-i18n="layoutSection">Spacing and layout</a>
                <a href="#buttons" data-i18n="buttonsSection">Buttons</a>
                <a href="#forms" data-i18n="formsSection">Forms</a>
                <a href="#feedback" data-i18n="feedbackSection">Feedback</a>
                <a href="#shell" data-i18n="navigationSection">Navigation</a>
                <a href="#data-display" data-i18n="dataSection">Data display</a>
                <a href="#overlays" data-i18n="overlaysSection">Overlays</a>
                <a href="#tabs" data-i18n="interactionsSection">Interaction states</a>
                <a href="#directions" data-i18n="directionsSection">Writing directions</a>
            </nav>
            <div class="showcase-content">
                <header class="showcase-intro">
                    <div><h2>FORMIQ component reference</h2><p>Foundations, component anatomy, interactive states, and copyable Blade examples. Every preview is local and contains no product data.</p></div>
                    <span class="ui-badge ui-badge--accent">Version 0.1 · Foundation</span>
                </header>

        <section id="colors" class="showcase-section">
            <div class="mb-4">
                <h2 class="m-0 text-title font-semibold">Color tokens</h2>
                <p class="mb-0 mt-1 text-small text-ink-muted">Semantic names adapt to the selected theme. Accent is reserved for primary actions and small points of emphasis.</p>
            </div>
            <div class="showcase-grid showcase-grid--three">
                @foreach ([['Canvas', 'canvas'], ['Surface', 'surface'], ['Raised surface', 'surface-raised'], ['Muted surface', 'surface-muted'], ['Primary text', 'ink'], ['Secondary text', 'ink-muted'], ['Border', 'line'], ['Accent', 'accent'], ['Success', 'success-soft'], ['Warning', 'warning-soft'], ['Danger', 'danger-soft'], ['Information', 'info-soft']] as [$label, $token])
                    <div class="showcase-token">
                        <span class="showcase-swatch bg-{{ $token }}"></span>
                        <span>{{ $label }} <code>--color-{{ $token }}</code></span>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 grid grid-cols-1 gap-4 tablet:grid-cols-2">
                <div class="ui-card grid gap-3 p-4">
                    <h3 class="m-0 text-small font-semibold">Semantic feedback</h3>
                    <x-ui.alert tone="success" title="Ready">The selected action completed.</x-ui.alert>
                    <x-ui.alert tone="warning" title="Needs review">Some information may be incomplete.</x-ui.alert>
                </div>
                <div class="dark ui-card grid gap-3 bg-canvas p-4 text-ink">
                    <h3 class="m-0 text-small font-semibold">Dark surface preview</h3>
                    <p class="m-0 text-small text-ink-muted">The same semantic tokens resolve against a dark palette.</p>
                    <x-ui.button variant="primary" icon="arrow-up-right">Primary action</x-ui.button>
                </div>
            </div>
        </section>

        <section id="typography" class="showcase-section">
            <div class="mb-4">
                <h2 class="m-0 text-title font-semibold">Typography</h2>
                <p class="mb-0 mt-1 text-small text-ink-muted">Self-hosted Noto Sans families support Latin and Arabic glyphs. Body copy uses a readable line height; code and URLs stay left-to-right.</p>
            </div>
            <x-ui.card padding="none">
                <div class="grid gap-0 divide-y divide-line">
                    <div class="flex flex-wrap items-baseline justify-between gap-3 p-4"><span class="text-caption text-ink-muted">Display / 40 px</span><span class="text-display font-semibold tracking-tight">Design intelligence</span></div>
                    <div class="flex flex-wrap items-baseline justify-between gap-3 p-4"><span class="text-caption text-ink-muted">Title / 24 px</span><span class="text-title font-semibold">Component systems</span></div>
                    <div class="flex flex-wrap items-baseline justify-between gap-3 p-4"><span class="text-caption text-ink-muted">Lead / 18 px</span><span class="text-lead">Build with clarity and evidence.</span></div>
                    <div class="flex flex-wrap items-baseline justify-between gap-3 p-4"><span class="text-caption text-ink-muted">Body / 15 px</span><span class="text-body">Shared language for product teams.</span></div>
                    <div class="flex flex-wrap items-baseline justify-between gap-3 p-4"><span class="text-caption text-ink-muted">Caption / 12 px</span><span class="text-caption">Last updated · just now</span></div>
                </div>
            </x-ui.card>
            <div class="showcase-grid mt-4">
                <div class="ui-card p-5" lang="ar" dir="rtl">
                    <p class="mb-2 mt-0 text-caption text-ink-subtle">Arabic / RTL</p>
                    <p class="m-0 font-arabic text-lead font-semibold">ابنِ نظام تصميم واضحًا وقابلًا للقياس.</p>
                    <p class="mb-0 mt-2 font-arabic text-small text-ink-muted">واجهة عربية من اليمين إلى اليسار مع قراءة طبيعية للأرقام.</p>
                </div>
                <div class="ui-card p-5" lang="en" dir="ltr">
                    <p class="mb-2 mt-0 text-caption text-ink-subtle">Latin / LTR</p>
                    <p class="m-0 text-lead font-semibold">Design systems with measured intent.</p>
                    <p class="mb-0 mt-2 text-small text-ink-muted">A neutral, technical interface with short and useful feedback.</p>
                </div>
            </div>
        </section>

        <section id="layout-tokens" class="showcase-section">
            <div class="mb-4">
                <h2 class="m-0 text-title font-semibold">Spacing, layout, radius, and elevation</h2>
                <p class="mb-0 mt-1 text-small text-ink-muted">A compact 4 px spacing rhythm, task-focused workspace proportions, restrained corner radii, and quiet surfaces.</p>
            </div>
            <div class="showcase-grid">
                <x-ui.card>
                    <h3 class="mb-4 mt-0 text-small font-semibold">Spacing scale</h3>
                    <div class="grid gap-3">
                        @foreach ([['1', '4 px', 'w-1'], ['2', '8 px', 'w-2'], ['3', '12 px', 'w-3'], ['4', '16 px', 'w-4'], ['6', '24 px', 'w-6'], ['8', '32 px', 'w-8'], ['12', '48 px', 'w-12'], ['16', '64 px', 'w-16'], ['24', '96 px', 'w-24']] as [$step, $value, $width])
                            <div class="flex items-center gap-3 text-caption text-ink-muted"><code class="w-8">{{ $step }}</code><span class="h-2 rounded-pill bg-accent {{ $width }}"></span><span>{{ $value }}</span></div>
                        @endforeach
                    </div>
                </x-ui.card>
                <x-ui.card>
                    <h3 class="mb-4 mt-0 text-small font-semibold">Corner and elevation tokens</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="showcase-token"><span class="h-12 rounded-control border border-line bg-surface-muted"></span><span>Control · 8 px</span></div>
                        <div class="showcase-token"><span class="h-12 rounded-card border border-line bg-surface-muted"></span><span>Card · 12 px</span></div>
                        <div class="showcase-token"><span class="h-12 rounded-panel border border-line bg-surface-muted"></span><span>Panel · 16 px</span></div>
                        <div class="showcase-token"><span class="h-12 rounded-control bg-surface shadow-quiet"></span><span>Quiet elevation</span></div>
                        <div class="showcase-token"><span class="h-12 rounded-control bg-surface shadow-menu"></span><span>Menu elevation</span></div>
                        <div class="showcase-token"><span class="h-12 rounded-control bg-surface shadow-dialog"></span><span>Dialog elevation</span></div>
                    </div>
                </x-ui.card>
                <x-ui.card class="tablet:col-span-2">
                    <div class="mb-4"><h3 class="mb-1 mt-0 text-small font-semibold">Studio workspace layout</h3><p class="m-0 text-caption text-ink-muted">Illustrative proportions for a future authoring surface; no editor behavior is active.</p></div>
                    <div class="app-layout-demo" aria-label="Illustrative design system workspace layout">
                        <div class="app-layout-demo-rail"><span>System</span><span>Tokens</span><span>Components</span></div>
                        <div class="app-layout-demo-canvas"><span>Preview canvas</span><span class="app-layout-demo-preview"><i></i><i></i><i></i></span></div>
                        <div class="app-layout-demo-properties"><span>Properties</span><span></span><span></span></div>
                    </div>
                </x-ui.card>
            </div>
        </section>

        <section id="buttons" class="showcase-section">
            <div class="mb-4">
                <h2 class="m-0 text-title font-semibold">Buttons</h2>
                <p class="mb-0 mt-1 text-small text-ink-muted">Primary, secondary, quiet, and destructive tones with compact, default, large, icon, loading, and disabled states.</p>
            </div>
            <x-ui.card>
                <div class="grid gap-5">
                    <div class="showcase-row">
                        <x-ui.button variant="primary">Primary action</x-ui.button>
                        <x-ui.button variant="secondary">Secondary</x-ui.button>
                        <x-ui.button variant="quiet">Quiet action</x-ui.button>
                        <x-ui.button variant="danger">Remove</x-ui.button>
                    </div>
                    <div class="showcase-row">
                        <x-ui.button size="sm">Compact</x-ui.button>
                        <x-ui.button size="md">Default size</x-ui.button>
                        <x-ui.button size="lg">Large action</x-ui.button>
                        <x-ui.button icon="arrow-up-right" icon-position="end">With icon</x-ui.button>
                        <x-ui.button loading>Saving</x-ui.button>
                        <x-ui.button disabled>Disabled</x-ui.button>
                        <x-ui.icon-button label="More actions"><x-ui.icon name="ellipsis" /></x-ui.icon-button>
                    </div>
                    <div>
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <span class="text-caption text-ink-muted">Copyable Blade example</span>
                            <x-ui.button size="sm" variant="quiet" icon="copy" data-copy-target="button-example">Copy example</x-ui.button>
                        </div>
                        <pre id="button-example" class="code-sample"><code>{{ '<x-ui.button variant="primary" icon="arrow-up-right">Continue</x-ui.button>' }}</code></pre>
                        <span class="sr-only" aria-live="polite" data-copy-feedback-for="button-example"></span>
                    </div>
                </div>
            </x-ui.card>
        </section>

        <section id="forms" class="showcase-section">
            <div class="mb-4">
                <h2 class="m-0 text-title font-semibold">Form controls</h2>
                <p class="mb-0 mt-1 text-small text-ink-muted">Labels, hints, errors, native form semantics, and keyboard focus states.</p>
            </div>
            <x-ui.card>
                <div class="showcase-grid">
                    <x-ui.input label="Email address" type="email" placeholder="you@example.com" hint="Use your work email." />
                    <x-ui.input label="Project name" value="Northstar" error="A project with this name already exists." />
                    <x-ui.textarea label="Description" placeholder="Describe the design system…" hint="Keep the description short and specific." />
                    <x-ui.select label="Interface language" hint="Direction updates with the language preference.">
                        <option>English — LTR</option>
                        <option>العربية — RTL</option>
                        <option>Français — LTR</option>
                    </x-ui.select>
                    <fieldset class="grid gap-3 border-0 p-0">
                        <legend class="ui-label mb-2">Notifications</legend>
                        <x-ui.checkbox label="Product updates" description="Occasional product announcements." checked />
                        <x-ui.checkbox label="Usage reminders" description="Disabled state example." disabled />
                    </fieldset>
                    <fieldset class="grid gap-3 border-0 p-0">
                        <legend class="ui-label mb-2">Preferred preview</legend>
                        <x-ui.radio name="preview-theme" label="Light theme" checked />
                        <x-ui.radio name="preview-theme" label="Dark theme" />
                    </fieldset>
                    <div class="grid content-start gap-3">
                        <x-ui.switch label="Enable design hints" description="A local, interactive switch example." checked />
                        <x-ui.switch label="Disabled setting" description="This control cannot be changed." disabled />
                    </div>
                </div>
            </x-ui.card>
            <div class="showcase-copy-example mt-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span class="text-caption text-ink-muted">Copyable Blade example</span>
                    <x-ui.button size="sm" variant="quiet" icon="copy" data-copy-target="input-example">Copy example</x-ui.button>
                </div>
                <pre id="input-example" class="code-sample"><code>{{ '<x-ui.input label="Email address" type="email" hint="Use your work email." />' }}</code></pre>
                <span class="sr-only" aria-live="polite" data-copy-feedback-for="input-example"></span>
            </div>
        </section>

        <section id="feedback" class="showcase-section">
            <div class="mb-4">
                <h2 class="m-0 text-title font-semibold">Badges and feedback</h2>
                <p class="mb-0 mt-1 text-small text-ink-muted">Every status combines a label with its tone; color is not the only signal.</p>
            </div>
            <div class="grid gap-4">
                <x-ui.card>
                    <div class="showcase-row">
                        <x-ui.badge>Neutral</x-ui.badge>
                        <x-ui.badge tone="accent" dot>Current</x-ui.badge>
                        <x-ui.badge tone="success" dot>Ready</x-ui.badge>
                        <x-ui.badge tone="warning" dot>Needs review</x-ui.badge>
                        <x-ui.badge tone="danger" dot>Unavailable</x-ui.badge>
                        <x-ui.badge tone="info" dot>Information</x-ui.badge>
                    </div>
                </x-ui.card>
                <div class="showcase-grid">
                    <x-ui.alert tone="info" title="Information">The component reference is available only in local and test environments.</x-ui.alert>
                    <x-ui.alert tone="success" title="Saved">This message is an example state; it does not represent persisted product data.</x-ui.alert>
                    <x-ui.alert tone="warning" title="Review required">A warning uses text, an icon, and a semantic color.</x-ui.alert>
                    <x-ui.alert tone="danger" title="Action unavailable">The control cannot continue until its dependency exists.</x-ui.alert>
                </div>
            </div>
        </section>

        <section id="menus" class="showcase-section">
            <div class="mb-4">
                <h2 class="m-0 text-title font-semibold">Menus, tooltips, and commands</h2>
                <p class="mb-0 mt-1 text-small text-ink-muted">Use the menu button or press Ctrl K / Command K to open the local command palette.</p>
            </div>
            <x-ui.card>
                <div class="showcase-row">
                    <x-ui.dropdown>
                        <x-slot:trigger>Open dropdown <x-ui.icon name="chevron-down" size="15" /></x-slot:trigger>
                        <button type="button" role="menuitem" class="ui-menu-item"><x-ui.icon name="user-round" size="16" /> Account</button>
                        <button type="button" role="menuitem" class="ui-menu-item"><x-ui.icon name="settings-2" size="16" /> Preferences</button>
                        <button type="button" role="menuitem" class="ui-menu-item" disabled><x-ui.icon name="download" size="16" /> Export unavailable</button>
                    </x-ui.dropdown>

                    <x-ui.tooltip text="A short contextual hint appears on hover and keyboard focus.">
                        Focus or hover for a tooltip
                    </x-ui.tooltip>

                    <button type="button" class="ui-button ui-button--quiet ui-button--md" data-command-open><x-ui.icon name="command" size="16" /> Open command palette</button>
                </div>
            </x-ui.card>
        </section>

        <section id="overlays" class="showcase-section">
            <div class="mb-4">
                <h2 class="m-0 text-title font-semibold">Dialogs and drawers</h2>
                <p class="mb-0 mt-1 text-small text-ink-muted">Native dialog semantics provide modal focus behavior, Escape handling, and focus return.</p>
            </div>
            <x-ui.card>
                <div class="showcase-row">
                    <x-ui.dialog id="example-dialog" title="Review design tokens" description="Confirm the local preview before continuing.">
                        <x-slot:trigger><button type="button" class="ui-button ui-button--secondary ui-button--md">Open dialog</button></x-slot:trigger>
                        <p class="m-0 text-small text-ink-muted">This dialog demonstrates a focused task with a short description and explicit actions.</p>
                        <x-slot:footer>
                            <form method="dialog"><button class="ui-button ui-button--quiet ui-button--md" type="submit">Cancel</button></form>
                            <form method="dialog"><button class="ui-button ui-button--primary ui-button--md" type="submit">Done</button></form>
                        </x-slot:footer>
                    </x-ui.dialog>
                    <x-ui.drawer id="example-drawer" title="Preview settings" description="A side panel for secondary controls.">
                        <x-slot:trigger><button type="button" class="ui-button ui-button--secondary ui-button--md">Open drawer</button></x-slot:trigger>
                        <div class="grid gap-5">
                            <x-ui.switch label="Dark preview" description="Theme preference is saved locally." />
                            <x-ui.select label="Locale"><option>English</option><option>العربية</option></x-ui.select>
                        </div>
                    </x-ui.drawer>
                </div>
            </x-ui.card>
        </section>

        <section id="tabs" class="showcase-section">
            <div class="mb-4">
                <h2 class="m-0 text-title font-semibold">Tabs and accordion</h2>
                <p class="mb-0 mt-1 text-small text-ink-muted">Tabs support arrow-key movement; accordion sections use native details and summary elements.</p>
            </div>
            <x-ui.card>
                <x-ui.tabs :tabs="[
                    ['label' => 'Overview', 'content' => 'A concise summary for this section.'],
                    ['label' => 'Tokens', 'content' => 'Semantic tokens power the component library.'],
                    ['label' => 'Accessibility', 'content' => 'Keyboard interaction and visible focus are part of each component contract.'],
                ]" />
                <div class="mt-5">
                    <x-ui.accordion title="How does the theme switcher work?" open>
                        It stores a light or dark preference locally in the browser and applies semantic tokens without a server request.
                    </x-ui.accordion>
                    <x-ui.accordion title="Are scan results shown here?">
                        No. Browser scanning and product data are unavailable in this approved foundation slice.
                    </x-ui.accordion>
                </div>
                <div class="showcase-copy-example mt-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <span class="text-caption text-ink-muted">Copyable Blade example</span>
                        <x-ui.button size="sm" variant="quiet" icon="copy" data-copy-target="tabs-example">Copy example</x-ui.button>
                    </div>
                    <pre id="tabs-example" class="code-sample"><code>&lt;x-ui.tabs :tabs="['Overview', 'Tokens']" /&gt;</code></pre>
                    <span class="sr-only" aria-live="polite" data-copy-feedback-for="tabs-example"></span>
                </div>
            </x-ui.card>
        </section>

        <section id="data-display" class="showcase-section">
            <div class="mb-4">
                <h2 class="m-0 text-title font-semibold">Tables, pagination, and navigation</h2>
                <p class="mb-0 mt-1 text-small text-ink-muted">The following rows are labelled component examples and do not represent live data.</p>
            </div>
            <x-ui.card>
                <x-ui.table caption="Example component rows — not product data" label="Example component table">
                    <thead><tr><th scope="col">Component</th><th scope="col">Variant</th><th scope="col">State</th></tr></thead>
                    <tbody>
                        <tr><td>Button</td><td>Primary</td><td><x-ui.badge tone="success">Ready</x-ui.badge></td></tr>
                        <tr><td>Input</td><td>Default</td><td><x-ui.badge tone="info">Documented</x-ui.badge></td></tr>
                        <tr><td>Dialog</td><td>Modal</td><td><x-ui.badge tone="accent">Interactive</x-ui.badge></td></tr>
                    </tbody>
                </x-ui.table>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-4">
                    <x-ui.breadcrumb :items="[['label' => 'Design'], ['label' => 'Components'], ['label' => 'Tables']]" />
                    <x-ui.pagination :pages="4" :current-page="2" />
                </div>
            </x-ui.card>
        </section>

        <section id="states" class="showcase-section">
            <div class="mb-4">
                <h2 class="m-0 text-title font-semibold">Avatars, loading, skeletons, and empty states</h2>
                <p class="mb-0 mt-1 text-small text-ink-muted">Motion respects reduced-motion preferences. Empty states explain the available next step.</p>
            </div>
            <div class="showcase-grid">
                <x-ui.card>
                    <div class="showcase-row">
                        <x-ui.avatar initials="FH" name="FORMIQ member" size="sm" />
                        <x-ui.avatar initials="LM" name="Leila Mansour" />
                        <x-ui.avatar initials="AK" name="Amine Kabbaj" size="lg" />
                    </div>
                    <div class="mt-5 grid gap-3">
                        <x-ui.loading label="Loading component preview" />
                        <x-ui.skeleton width="65%" />
                        <x-ui.skeleton shape="block" />
                    </div>
                </x-ui.card>
                <x-ui.card padding="none">
                    <x-ui.empty-state title="No components saved" description="Saved design components will appear here when that module becomes available." icon="component">
                        <x-ui.button variant="secondary" disabled>Save component unavailable</x-ui.button>
                    </x-ui.empty-state>
                </x-ui.card>
            </div>
        </section>

        <section id="shell" class="showcase-section">
            <div class="mb-4">
                <h2 class="m-0 text-title font-semibold">Navigation group</h2>
                <p class="mb-0 mt-1 text-small text-ink-muted">Grouped sidebar navigation expands and collapses with native keyboard behavior.</p>
            </div>
            <x-ui.card class="max-w-xl">
                <x-ui.sidebar-group title="Workspace example" :items="[
                    ['label' => 'Component library', 'icon' => 'book-open-text', 'href' => route('internal.components'), 'available' => true, 'current' => true],
                    ['label' => 'Projects', 'icon' => 'folder-kanban'],
                    ['label' => 'Website Auditor', 'icon' => 'scan-eye'],
                ]" />
            </x-ui.card>
        </section>

        <section id="directions" class="showcase-section">
            <div class="mb-4">
                <h2 class="m-0 text-title font-semibold">RTL and LTR layout preview</h2>
                <p class="mb-0 mt-1 text-small text-ink-muted">Logical spacing and mirrored directional icons support both writing directions.</p>
            </div>
            <div class="showcase-grid">
                <div class="ui-card p-5" lang="en" dir="ltr">
                    <p class="m-0 text-caption text-ink-subtle">LTR</p>
                    <div class="mt-3 flex items-center justify-between gap-3"><span class="text-small">System navigation</span><x-ui.icon name="chevron-right" size="18" class="is-directional" /></div>
                    <div class="mt-4"><x-ui.input label="Workspace name" value="Northstar" /></div>
                    <code class="isolate-ltr mt-3 block text-caption">https://example.test/design-system</code>
                </div>
                <div class="ui-card p-5" lang="ar" dir="rtl">
                    <p class="m-0 text-caption text-ink-subtle">RTL</p>
                    <div class="mt-3 flex items-center justify-between gap-3"><span class="font-arabic text-small">التنقل داخل النظام</span><x-ui.icon name="chevron-right" size="18" class="is-directional" /></div>
                    <div class="mt-4"><x-ui.input label="اسم مساحة العمل" value="Northstar" /></div>
                    <code class="isolate-ltr mt-3 block text-caption">https://example.test/design-system</code>
                </div>
            </div>
        </section>
            </div>
        </div>
    </div>
</x-layouts::app>
