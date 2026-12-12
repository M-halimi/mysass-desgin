<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" data-page="home" data-title-i18n="homeTitle">
    <head>
        @include('partials.head', ['title' => 'FORMIQ — Great design deserves a system'])
    </head>
    <body class="marketing-page min-h-screen bg-canvas text-ink">
        <a class="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-dialog focus:rounded-control focus:bg-surface focus:px-4 focus:py-2" href="#main-content" data-i18n="skipToContent">Skip to content</a>

        <header class="marketing-nav" x-data="{ open: false }">
            <x-app-logo href="{{ route('home') }}" data-i18n-aria="homeLogo" />

            <nav class="marketing-nav-links" aria-label="Primary navigation" data-i18n-aria="primaryNavigation">
                <a class="marketing-nav-link" href="#capabilities" data-i18n="navProduct">Product</a>
                <a class="marketing-nav-link" href="#library" data-i18n="navSystems">Design systems</a>
                <a class="marketing-nav-link" href="{{ route('buttons.index') }}" data-i18n="navButtons">Button library</a>
                <a class="marketing-nav-link" href="{{ route('studio.index') }}" data-i18n="navStudio">Design Studio</a>
                <a class="marketing-nav-link" href="#resources" data-i18n="navResources">Resources</a>
                <a class="marketing-nav-link" href="#pricing" data-i18n="navPricing">Pricing</a>
            </nav>

            <div class="marketing-nav-actions">
                <button type="button" class="ui-icon-button" data-theme-toggle data-i18n-aria="switchTheme" aria-label="Switch color theme" title="Switch color theme">
                    <x-ui.icon name="sun" size="18" class="dark:hidden" />
                    <x-ui.icon name="moon" size="18" class="hidden dark:block" />
                </button>

                <x-ui.dropdown align="end" label="Choose interface language" class="marketing-locale" data-locale-menu>
                    <x-slot:trigger>
                        <span class="inline-flex items-center gap-2"><x-ui.icon name="languages" size="16" /><span data-locale-current>EN</span></span>
                    </x-slot:trigger>
                    <button type="button" class="ui-menu-item" role="menuitem" data-locale-choice="en" lang="en" dir="ltr" x-on:click="open = false; $refs.trigger.focus()">English</button>
                    <button type="button" class="ui-menu-item" role="menuitem" data-locale-choice="fr" lang="fr" dir="ltr" x-on:click="open = false; $refs.trigger.focus()">Français</button>
                    <button type="button" class="ui-menu-item" role="menuitem" data-locale-choice="ar" lang="ar" dir="rtl" x-on:click="open = false; $refs.trigger.focus()">العربية</button>
                </x-ui.dropdown>

                @if (Route::has('login'))
                    <a class="marketing-nav-link marketing-sign-in" href="{{ route('login') }}" data-i18n="signIn">Sign in</a>
                @endif
                @if (Route::has('register'))
                    <a class="ui-button ui-button--primary ui-button--md marketing-primary" href="{{ route('register') }}" data-i18n="getStarted">Get started</a>
                @endif

                <div>
                    <button type="button" class="ui-icon-button marketing-menu-toggle" aria-label="Open navigation" aria-controls="mobile-menu" data-i18n-aria="openNavigation" x-ref="menuTrigger" x-bind:aria-expanded="open.toString()" x-on:click="open = ! open">
                        <x-ui.icon name="menu" size="19" />
                    </button>
                    <nav id="mobile-menu" class="marketing-mobile-menu" aria-label="Mobile navigation" x-cloak x-show="open" x-transition.origin.top x-on:click.outside="open = false" x-on:keydown.escape.window="open = false; $refs.menuTrigger.focus()">
                        <a class="marketing-nav-link" href="#capabilities" x-on:click="open = false" data-i18n="navProduct">Product</a>
                        <a class="marketing-nav-link" href="#library" x-on:click="open = false" data-i18n="navSystems">Design systems</a>
                        <a class="marketing-nav-link" href="{{ route('buttons.index') }}" x-on:click="open = false" data-i18n="navButtons">Button library</a>
                        <a class="marketing-nav-link" href="{{ route('studio.index') }}" x-on:click="open = false" data-i18n="navStudio">Design Studio</a>
                        <a class="marketing-nav-link" href="#resources" x-on:click="open = false" data-i18n="navResources">Resources</a>
                        <a class="marketing-nav-link" href="#pricing" x-on:click="open = false" data-i18n="navPricing">Pricing</a>
                        @if (Route::has('login'))
                            <a class="marketing-nav-link" href="{{ route('login') }}" data-i18n="signIn">Sign in</a>
                        @endif
                        @if (Route::has('register'))
                            <a class="ui-button ui-button--primary ui-button--md" href="{{ route('register') }}" data-i18n="getStarted">Get started</a>
                        @endif
                    </nav>
                </div>
            </div>
        </header>

        <main id="main-content">
            <section class="marketing-wrap marketing-hero" aria-labelledby="hero-title">
                <div class="marketing-hero-copy">
                    <span class="marketing-eyebrow"><span class="marketing-eyebrow-mark" aria-hidden="true"></span><span data-i18n="heroEyebrow">Design engineering, with intent</span></span>
                    <h1 class="marketing-hero-title" id="hero-title" data-i18n="heroTitle">Great design deserves a system.</h1>
                    <p data-i18n="heroDescription">Inspect, standardize, and improve digital interfaces with intelligent design systems built for developers and AI.</p>
                    <div class="marketing-hero-actions">
                        <a class="ui-button ui-button--primary ui-button--lg" href="#library"><span data-i18n="exploreSystems">Explore Design Systems</span><x-ui.icon name="arrow-up-right" size="16" class="is-directional" /></a>
                        <a class="ui-button ui-button--secondary ui-button--lg" href="#platform"><span data-i18n="explorePlatform">Explore the Platform</span></a>
                    </div>
                    <span class="marketing-note"><x-ui.icon name="info" size="15" /><span data-i18n="illustrationNote">Product visuals on this page are illustrative. Live scanning is not available.</span></span>
                </div>

                <div class="marketing-hero-art" role="group" aria-label="Illustrative design system workspace preview" data-i18n-aria="studioPreviewLabel">
                    <div class="studio-demo">
                        <div class="studio-demo-bar">
                            <span class="studio-demo-dots" aria-hidden="true"><span></span><span></span><span></span></span>
                            <span class="studio-demo-label"><x-ui.icon name="layers-2" size="13" /><span data-i18n="sampleSystem">Sample system</span></span>
                        </div>
                        <div class="studio-demo-grid">
                            <aside class="studio-demo-rail" aria-label="Sample design system sections" data-i18n-aria="sampleDesignSystemSections">
                                <div class="studio-demo-rail-group">
                                    <span class="studio-demo-rail-title" data-i18n="foundationLabel">Foundations</span>
                                    <span class="studio-demo-rail-item"><x-ui.icon name="palette" size="13" /><span data-i18n="colorsLabel">Colors</span></span>
                                    <span class="studio-demo-rail-item"><x-ui.icon name="type" size="13" /><span data-i18n="typeLabel">Type</span></span>
                                    <span class="studio-demo-rail-item"><x-ui.icon name="columns-3" size="13" /><span data-i18n="spacingLabel">Spacing</span></span>
                                </div>
                                <div class="studio-demo-rail-group">
                                    <span class="studio-demo-rail-title" data-i18n="libraryLabel">Library</span>
                                    <span class="studio-demo-rail-item"><x-ui.icon name="component" size="13" /><span data-i18n="buttonsLabel">Buttons</span></span>
                                    <span class="studio-demo-rail-item"><x-ui.icon name="text-cursor-input" size="13" /><span data-i18n="fieldsLabel">Fields</span></span>
                                </div>
                            </aside>
                            <div class="studio-demo-canvas">
                                <div class="studio-demo-heading">
                                    <div><h2 data-i18n="studioTitle">Interface foundations</h2><p data-i18n="studioSubtitle">A small, connected system preview</p></div>
                                    <span class="studio-demo-label"><span data-i18n="sampleLabel">Sample</span></span>
                                </div>
                                <div class="studio-demo-swatches" aria-label="Illustrative palette" data-i18n-aria="illustrativePalette">
                                    <span class="studio-demo-swatch" style="background:#f8f9f7"></span>
                                    <span class="studio-demo-swatch" style="background:#e3e5e0"></span>
                                    <span class="studio-demo-swatch" style="background:#171817"></span>
                                    <span class="studio-demo-swatch" style="background:#d9fc79"></span>
                                </div>
                                <div class="studio-demo-lower">
                                    <div class="studio-demo-type" lang="en" dir="ltr"><strong>Thoughtful by design.</strong><small>Display / 24px / 1.2</small></div>
                                    <div class="studio-demo-code" lang="en" dir="ltr" aria-label="Illustrative CSS token example">
                                        <code>--color-ink: #171817;</code><code>--color-accent: #d9fc79;</code><code>--radius-control: 8px;</code>
                                    </div>
                                </div>
                                <div class="studio-demo-footer"><span data-i18n="conceptPreview">Illustrative interface concept</span><span><x-ui.icon name="arrow-up-right" size="13" class="is-directional" /></span></div>
                            </div>
                        </div>
                    </div>
                    <div class="analysis-note">
                        <span class="analysis-note-mark"><x-ui.icon name="scan-eye" size="15" /></span>
                        <span><strong data-i18n="analysisConcept">Analysis concept</strong><span data-i18n="analysisConceptNote">A visual direction only — no page was scanned.</span></span>
                    </div>
                </div>
            </section>

            <section class="marketing-section marketing-section--tint" id="capabilities" aria-labelledby="capabilities-title">
                <div class="marketing-section-inner">
                    <header class="marketing-section-heading">
                        <div><span class="marketing-eyebrow"><span class="marketing-eyebrow-mark" aria-hidden="true"></span><span data-i18n="capabilitiesEyebrow">A more deliberate workflow</span></span><h2 id="capabilities-title" data-i18n="capabilitiesTitle">Clarity for every design decision.</h2></div>
                        <p data-i18n="capabilitiesIntro">FORMIQ is being shaped around connected foundations: shared language, visible evidence, and implementation context teams can carry forward.</p>
                    </header>
                    <div class="marketing-capability-grid">
                        <article class="marketing-capability" data-motion-reveal><span class="marketing-capability-icon"><x-ui.icon name="scan-eye" size="19" /></span><h3 data-i18n="capInspectTitle">Inspect interfaces</h3><p data-i18n="capInspectBody">A planned way to reason about visual patterns and the evidence behind them.</p></article>
                        <article class="marketing-capability" data-motion-reveal><span class="marketing-capability-icon"><x-ui.icon name="palette" size="19" /></span><h3 data-i18n="capSystemTitle">Shape a shared system</h3><p data-i18n="capSystemBody">Bring color, type, spacing, and component decisions into one coherent language.</p></article>
                        <article class="marketing-capability" data-motion-reveal><span class="marketing-capability-icon"><x-ui.icon name="component" size="19" /></span><h3 data-i18n="capReviewTitle">Review components</h3><p data-i18n="capReviewBody">Use local previews to compare states, behavior, and implementation examples.</p></article>
                        <article class="marketing-capability" data-motion-reveal><span class="marketing-capability-icon"><x-ui.icon name="square-terminal" size="19" /></span><h3 data-i18n="capHandoffTitle">Prepare clear handoffs</h3><p data-i18n="capHandoffBody">Keep design intent close to code and future developer or AI workflows.</p></article>
                    </div>
                </div>
            </section>

            <section class="marketing-section" id="platform" aria-labelledby="workflow-title">
                <div class="marketing-section-inner">
                    <header class="marketing-section-heading">
                        <div><span class="marketing-eyebrow"><span class="marketing-eyebrow-mark" aria-hidden="true"></span><span data-i18n="workflowEyebrow">Design intelligence workflow</span></span><h2 id="workflow-title" data-i18n="workflowTitle">From observation to shared language.</h2></div>
                        <p data-i18n="workflowIntro">A clear sequence for turning interface decisions into reusable system knowledge. The steps below describe the product direction; they are not active scan features.</p>
                    </header>
                    <div class="workflow-grid">
                        <article class="workflow-step" data-motion-reveal><span class="workflow-number">01 / <span data-i18n="workflowStepOneLabel">Observe</span></span><h3 data-i18n="workflowStepOneTitle">Notice the patterns</h3><p data-i18n="workflowStepOneBody">Identify the colors, type, spacing, and component choices that shape an interface.</p></article>
                        <article class="workflow-step" data-motion-reveal><span class="workflow-number">02 / <span data-i18n="workflowStepTwoLabel">Organize</span></span><h3 data-i18n="workflowStepTwoTitle">Give decisions a home</h3><p data-i18n="workflowStepTwoBody">Connect related choices in a system teams can understand and refine together.</p></article>
                        <article class="workflow-step" data-motion-reveal><span class="workflow-number">03 / <span data-i18n="workflowStepThreeLabel">Apply</span></span><h3 data-i18n="workflowStepThreeTitle">Make implementation clearer</h3><p data-i18n="workflowStepThreeBody">Carry system intent into component previews and future code-ready handoffs.</p></article>
                    </div>
                </div>
            </section>

            <section class="marketing-section marketing-section--tint" id="library" aria-labelledby="library-title">
                <div class="marketing-section-inner">
                    <header class="marketing-section-heading">
                        <div><span class="marketing-eyebrow"><span class="marketing-eyebrow-mark" aria-hidden="true"></span><span data-i18n="libraryEyebrow">System library preview</span></span><h2 id="library-title" data-i18n="libraryTitle">A library built around useful detail.</h2></div>
                        <p data-i18n="libraryIntro">These are illustrative visual directions, not published products or purchasable design systems.</p>
                    </header>
                    <div class="library-preview-grid">
                        <article class="library-preview-card" data-motion-reveal><div class="library-preview-art library-preview-art--editorial" aria-hidden="true"><span class="studio-demo-label" data-i18n="illustrativeDirection">Illustrative direction</span><div class="library-preview-lines"><span></span><span></span><span></span></div><div class="library-preview-colors"><span></span><span></span><span></span><span></span></div></div><div class="library-preview-copy"><h3 data-i18n="libraryCardOneTitle">Editorial clarity</h3><p data-i18n="libraryCardOneBody">A calm foundation for content-rich products.</p></div></article>
                        <article class="library-preview-card" data-motion-reveal><div class="library-preview-art library-preview-art--technical" aria-hidden="true"><span class="studio-demo-label" data-i18n="illustrativeDirection">Illustrative direction</span><div class="library-preview-lines"><span></span><span></span><span></span></div><div class="library-preview-colors"><span></span><span></span><span></span><span></span></div></div><div class="library-preview-copy"><h3 data-i18n="libraryCardTwoTitle">Technical focus</h3><p data-i18n="libraryCardTwoBody">Structured tokens and compact working surfaces.</p></div></article>
                        <article class="library-preview-card" data-motion-reveal><div class="library-preview-art library-preview-art--contrast" aria-hidden="true"><span class="studio-demo-label" data-i18n="illustrativeDirection">Illustrative direction</span><div class="library-preview-lines"><span></span><span></span><span></span></div><div class="library-preview-colors"><span></span><span></span><span></span><span></span></div></div><div class="library-preview-copy"><h3 data-i18n="libraryCardThreeTitle">Quiet contrast</h3><p data-i18n="libraryCardThreeBody">Layered neutral surfaces with selective emphasis.</p></div></article>
                    </div>
                </div>
            </section>

            <section class="marketing-section" id="resources" aria-labelledby="components-title">
                <div class="marketing-section-inner">
                    <header class="marketing-section-heading">
                        <div><span class="marketing-eyebrow"><span class="marketing-eyebrow-mark" aria-hidden="true"></span><span data-i18n="componentsEyebrow">Component practice</span></span><h2 id="components-title" data-i18n="componentsTitle">Try a component in context.</h2></div>
                        <p data-i18n="componentsIntro">Switch between small local previews to see how a shared system can carry through interface controls and implementation notes.</p>
                    </header>
                    <div class="component-demo" x-data="{ activeExample: 'button' }">
                        <div class="component-demo-copy"><h3 data-i18n="componentDemoTitle">A small, working preview</h3><p data-i18n="componentDemoBody">This local interaction changes the preview only. It does not save data or call a service.</p>@if (Route::has('internal.components'))<a class="marketing-nav-link" href="{{ route('internal.components') }}"><span data-i18n="openComponentReference">Open the component reference</span> <x-ui.icon name="arrow-up-right" size="14" class="is-directional" /></a>@endif</div>
                        <div class="component-demo-stage">
                            <div class="component-demo-controls" role="group" aria-label="Choose component preview" data-i18n-aria="componentPreviewChoice">
                                <button type="button" class="ui-button ui-button--secondary ui-button--sm component-demo-control" x-bind:aria-pressed="(activeExample === 'button').toString()" x-on:click="activeExample = 'button'" data-i18n="buttonExample">Button</button>
                                <button type="button" class="ui-button ui-button--secondary ui-button--sm component-demo-control" x-bind:aria-pressed="(activeExample === 'field').toString()" x-on:click="activeExample = 'field'" data-i18n="fieldExample">Form field</button>
                            </div>
                            <div class="component-demo-preview" x-show="activeExample === 'button'">
                                <x-ui.button variant="primary" icon="arrow-up-right"><span data-i18n="previewButtonLabel">Continue</span></x-ui.button>
                                <span class="text-caption text-ink-muted" data-i18n="previewButtonNote">Primary button · default state</span>
                            </div>
                            <div class="component-demo-preview" x-cloak x-show="activeExample === 'field'">
                                <label class="ui-label" for="demo-email" data-i18n="demoEmailLabel">Email address</label><input class="ui-field" id="demo-email" type="email" placeholder="you@example.com" data-i18n="emailPlaceholder" autocomplete="off">
                                <span class="text-caption text-ink-muted" data-i18n="previewFieldNote">Form field · focus to inspect</span>
                            </div>
                            <pre class="component-demo-code" x-show="activeExample === 'button'" lang="en" dir="ltr"><code>&lt;x-ui.button variant="primary" icon="arrow-up-right"&gt;Continue&lt;/x-ui.button&gt;</code></pre>
                            <pre class="component-demo-code" x-cloak x-show="activeExample === 'field'" lang="en" dir="ltr"><code>&lt;x-ui.input label="Email address" type="email" /&gt;</code></pre>
                        </div>
                    </div>
                </div>
            </section>

            <section class="marketing-section marketing-section--dark" aria-labelledby="ai-workflow-title">
                <div class="marketing-section-inner">
                    <header class="marketing-section-heading">
                        <div><span class="marketing-eyebrow"><span class="marketing-eyebrow-mark" aria-hidden="true"></span><span data-i18n="handoffEyebrow">A considered handoff</span></span><h2 id="ai-workflow-title" data-i18n="handoffTitle">Systems that carry context forward.</h2></div>
                        <p data-i18n="handoffIntro">A planned workflow keeps saved design systems readable for people and tools. AI services are not connected; saved systems can be exported as structured packages.</p>
                    </header>
                    <div class="workflow-map" aria-label="Illustrative design system workflow">
                        <article class="workflow-map-item"><span class="workflow-map-index">01 — <span data-i18n="handoffStepOne">Tokens</span></span><h3 data-i18n="handoffTokenTitle">Name the foundations</h3><p data-i18n="handoffTokenBody">Keep color, type, spacing, and other decisions explicit.</p></article>
                        <article class="workflow-map-item"><span class="workflow-map-index">02 — <span data-i18n="handoffStepTwo">Components</span></span><h3 data-i18n="handoffComponentTitle">Connect them to use</h3><p data-i18n="handoffComponentBody">Show how shared values appear in real interface patterns.</p></article>
                        <article class="workflow-map-item"><span class="workflow-map-index">03 — <span data-i18n="handoffStepThree">Context</span></span><h3 data-i18n="handoffContextTitle">Prepare for future tools</h3><p data-i18n="handoffContextBody">Document intent so future exports and AI-assisted work have useful context.</p></article>
                    </div>
                </div>
            </section>

            <section class="marketing-section marketing-section--tint" aria-labelledby="audience-title">
                <div class="marketing-section-inner">
                    <header class="marketing-section-heading">
                        <div><span class="marketing-eyebrow"><span class="marketing-eyebrow-mark" aria-hidden="true"></span><span data-i18n="audienceEyebrow">Made for thoughtful teams</span></span><h2 id="audience-title" data-i18n="audienceTitle">Useful across the people who shape an interface.</h2></div>
                        <p data-i18n="audienceIntro">A shared system can help teams talk about the same decisions with more precision.</p>
                    </header>
                    <div class="use-case-grid">
                        <article class="use-case-card"><div><span class="marketing-eyebrow" data-i18n="agencyLabel">Agencies and studios</span><h3 class="mt-5" data-i18n="agencyTitle">Keep reviews grounded in clear design intent.</h3></div><p data-i18n="agencyBody">Use a consistent vocabulary to explain patterns, compare direction, and hand off work across client teams.</p></article>
                        <article class="use-case-card"><div><span class="marketing-eyebrow" data-i18n="developerLabel">Developers and product teams</span><h3 class="mt-5" data-i18n="developerTitle">Bring the system closer to implementation.</h3></div><p data-i18n="developerBody">Keep component behavior, token names, and practical code examples together as the product foundation grows.</p></article>
                    </div>
                </div>
            </section>

            <section class="marketing-section" id="pricing" aria-labelledby="pricing-title">
                <div class="marketing-section-inner">
                    <header class="marketing-section-heading">
                        <div><span class="marketing-eyebrow"><span class="marketing-eyebrow-mark" aria-hidden="true"></span><span data-i18n="pricingEyebrow">Pricing preview</span></span><h2 id="pricing-title" data-i18n="pricingTitle">Thoughtful plans start with a useful product.</h2></div>
                        <p data-i18n="pricingIntro">Plan names, prices, and paid capabilities are still being defined. There is no checkout or paid service connected to this preview.</p>
                    </header>
                    <div class="pricing-preview">
                        <div><span class="ui-badge ui-badge--accent" data-i18n="pricingStatus">Plans in development</span><h3 class="mt-4" data-i18n="pricingCardTitle">A clear path from first use to team practice.</h3><p data-i18n="pricingCardBody">We will publish plan details when product scope and entitlements are ready. No live pricing is offered yet.</p></div>
                        @if (Route::has('register'))
                            <a class="ui-button ui-button--secondary ui-button--lg" href="{{ route('register') }}"><span data-i18n="previewFoundation">Explore the foundation</span><x-ui.icon name="arrow-up-right" size="16" class="is-directional" /></a>
                        @endif
                    </div>
                </div>
            </section>

            <section class="marketing-section marketing-section--tint" aria-labelledby="faq-title">
                <div class="marketing-section-inner">
                    <header class="marketing-section-heading">
                        <div><span class="marketing-eyebrow"><span class="marketing-eyebrow-mark" aria-hidden="true"></span><span data-i18n="faqEyebrow">Questions, answered plainly</span></span><h2 id="faq-title" data-i18n="faqTitle">What is available today?</h2></div>
                        <p data-i18n="faqIntro">A straightforward view of the current foundation and what remains under development.</p>
                    </header>
                    <div class="faq-list">
                        <details class="faq-item"><summary data-i18n="faqScanQuestion">Can I scan a website right now?</summary><p data-i18n="faqScanAnswer">No. Live browser scanning and audit results are not implemented or available in this build.</p></details>
                        <details class="faq-item"><summary data-i18n="faqProductQuestion">What can I use in this foundation?</summary><p data-i18n="faqProductAnswer">You can explore the account starter flow, workspace shell, theme and language controls, and local component reference.</p></details>
                        <details class="faq-item"><summary data-i18n="faqSystemsQuestion">Are library examples published products?</summary><p data-i18n="faqSystemsAnswer">No. The visual directions here are illustrative previews and cannot be purchased or exported.</p></details>
                        <details class="faq-item"><summary data-i18n="faqAiQuestion">Are AI features or exports connected?</summary><p data-i18n="faqAiAnswer">AI services are not connected. Saved workspace design systems can be exported as structured packages.</p></details>
                    </div>
                </div>
            </section>
        </main>

        <footer class="marketing-footer">
            <div class="marketing-section-inner">
                <div class="marketing-footer-grid">
                    <div class="marketing-footer-brand"><x-app-logo href="{{ route('home') }}" /><p data-i18n="footerDescription">FORMIQ is building a considered workspace for design intelligence and design systems.</p></div>
                    <nav class="marketing-footer-group" aria-label="Product links"><h2 data-i18n="footerProduct">Product</h2><a href="#capabilities" data-i18n="navProduct">Product</a><a href="#library" data-i18n="navSystems">Design systems</a><a href="#pricing" data-i18n="navPricing">Pricing</a></nav>
                    <nav class="marketing-footer-group" aria-label="Resources"><h2 data-i18n="navResources">Resources</h2><a href="{{ route('buttons.index') }}" data-i18n="navButtons">Button library</a><a href="#resources" data-i18n="componentReferenceLink">Component reference</a><a href="#platform" data-i18n="workflowLink">Workflow</a><a href="#faq-title" data-i18n="footerFaq">FAQ</a></nav>
                    <nav class="marketing-footer-group" aria-label="Account"><h2 data-i18n="footerAccount">Account</h2>
                        @if (Route::has('login'))<a href="{{ route('login') }}" data-i18n="signIn">Sign in</a>@endif
                        @if (Route::has('register'))<a href="{{ route('register') }}" data-i18n="getStarted">Get started</a>@endif
                        @if (Route::has('internal.components'))<a href="{{ route('internal.components') }}" data-i18n="openComponentReference">Open the component reference</a>@endif
                    </nav>
                </div>
                <div class="marketing-footer-bottom"><span>© {{ now()->year }} FORMIQ</span><span data-i18n="footerHonesty">Product previews are illustrative; availability is described on this page.</span></div>
            </div>
        </footer>

        @fluxScripts
    </body>
</html>
