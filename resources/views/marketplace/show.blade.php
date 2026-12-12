<x-layouts::app.sidebar :title="$product->name.' · '.__('marketplace.title')">
    <div class="market-page market-detail">
        <a class="market-back-link" href="{{ route('marketplace.index') }}"><x-ui.icon name="arrow-left" size="16" class="is-directional" /> {{ __('marketplace.back_to_catalog') }}</a>
        <header class="market-detail-header">
            <div>
                <div class="market-detail-tags">
                    <span class="market-category-tag">{{ __('marketplace.categories.'.$product->category->slug) }}</span>
                    @if ($product->is_demo)<span class="market-demo-label">{{ __('marketplace.demo_label') }}</span>@endif
                    <span class="market-price-tag">{{ $product->access_level === 'premium' ? __('marketplace.premium') : __('marketplace.free') }}</span>
                </div>
                <h1 class="app-page-title mt-3">{{ $product->name }}</h1>
                <p class="market-detail-tagline">{{ $product->tagline }}</p>
                <p class="market-detail-description">{{ $product->description }}</p>
            </div>
            <div class="market-detail-version">
                <span>{{ __('marketplace.current_version') }}</span>
                <strong>v{{ $version->version }}</strong>
                <small>{{ $version->published_at?->format('M j, Y') }}</small>
            </div>
        </header>

        @if ($product->is_demo)
            <section class="market-disclosure" role="note">
                <x-ui.icon name="info" size="17" />
                <p>{{ __('marketplace.demo_license_notice') }}</p>
            </section>
        @elseif ($product->access_level === 'premium')
            <section class="market-disclosure" role="note">
                <x-ui.icon name="info" size="17" />
                <p>{{ __('marketplace.premium_purchase_note') }}</p>
            </section>
        @endif
        @if (session('status'))<x-ui.alert tone="success" role="status">{{ session('status') }}</x-ui.alert>@endif
        @if ($errors->any())<x-ui.alert tone="error" role="alert">{{ $errors->first() }}</x-ui.alert>@endif
        <form method="POST" action="{{ $isFavorite ? route('marketplace.unfavorite', $product) : route('marketplace.favorite', $product) }}">
            @csrf
            @if ($isFavorite)
                @method('DELETE')
                <button class="ui-button ui-button--secondary ui-button--sm" type="submit">{{ __('marketplace.remove_favorite') }}</button>
            @else
                @method('PUT')
                <button class="ui-button ui-button--secondary ui-button--sm" type="submit">{{ __('marketplace.add_favorite') }}</button>
            @endif
        </form>
        @if ($canPurchase && $license)
            <section class="market-section market-license-purchase" aria-labelledby="market-license-title">
                <div><p class="app-section-label">{{ __('marketplace.license') }}</p><h2 id="market-license-title">{{ $license->name }} · {{ $license->identifier }} v{{ $license->version_label }}</h2></div>
                <details class="market-license-details"><summary>{{ __('marketplace.read_license_terms') }}</summary><pre>{{ $license->terms }}</pre></details>
                <form method="POST" action="{{ route('marketplace.orders.store', $product) }}" class="billing-product-order-form">
                    @csrf<input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}"><input type="hidden" name="license_hash" value="{{ $license->terms_sha256 }}">
                    <label><input type="checkbox" name="accept_license" value="1" required> {{ __('marketplace.accept_license', ['name' => $license->name]) }}</label>
                    @if ($product->price_cents > 0)<span>{{ __('billing.price') }}: {{ number_format($product->price_cents / 100, 2) }} {{ strtoupper((string) config('billing.default_currency', 'MAD')) }}</span>@else<span>{{ __('marketplace.free_product_note') }}</span>@endif
                    <button class="ui-button ui-button--primary ui-button--sm" type="submit">{{ $product->price_cents > 0 ? __('billing.start_product_order') : __('marketplace.get_free_package') }}</button>
                </form>
            </section>
        @elseif ($downloadOrder)
            <a class="ui-button ui-button--primary ui-button--sm" href="{{ route('marketplace.orders.download', $downloadOrder) }}">{{ __('marketplace.download_package') }} · v{{ $downloadOrder->snapshot['version'] }}</a>
        @elseif ($hasProductAccess)
            <p class="market-admin-help">{{ __('marketplace.owned_download_history') }} <a href="{{ route('marketplace.downloads') }}">{{ __('marketplace.my_downloads') }}</a></p>
        @elseif (! $product->is_demo && ($version->license === null || $version->package === null))
            <p class="market-admin-help">{{ __('marketplace.fulfillment_unavailable') }}</p>
        @endif

        <section class="market-section" aria-labelledby="market-preview-heading">
            <div class="market-section-heading">
                <div><p class="app-section-label">{{ __('marketplace.live_preview') }}</p><h2 id="market-preview-heading">{{ __('marketplace.system_preview') }}</h2></div>
                <div class="market-theme-controls" role="group" aria-label="{{ __('marketplace.preview_theme') }}">
                    <button type="button" class="ui-button ui-button--secondary ui-button--sm" x-data @click="$dispatch('market-theme', { dark: false })">{{ __('marketplace.light_theme') }}</button>
                    <button type="button" class="ui-button ui-button--secondary ui-button--sm" x-data @click="$dispatch('market-theme', { dark: true })">{{ __('marketplace.dark_theme') }}</button>
                </div>
            </div>
            <div
                class="market-preview {{ $previewProductClass }}"
                dir="{{ $previewDirection }}"
                x-data="{ dark: false }"
                x-on:market-theme.window="dark = $event.detail.dark"
                x-bind:class="dark ? 'market-preview--dark' : ''"
                style="--market-primary: {{ $previewColors['primary'] }}; --market-accent: {{ $previewColors['accent'] }}; --market-background: {{ $previewColors['background'] }}; --market-surface: {{ $previewColors['surface'] }}; --market-foreground: {{ $previewColors['foreground'] }}; --market-muted: {{ $previewColors['muted'] }}; --market-border: {{ $previewColors['border'] }}; --market-dark-primary: {{ $previewColors['dark_primary'] }}; --market-dark-accent: {{ $previewColors['dark_accent'] }}; --market-dark-background: {{ $previewColors['dark_background'] }}; --market-dark-surface: {{ $previewColors['dark_surface'] }}; --market-dark-foreground: {{ $previewColors['dark_foreground'] }}; --market-dark-muted: {{ $previewColors['dark_muted'] }}; --market-dark-border: {{ $previewColors['dark_border'] }};"
            >
                <aside class="market-preview-sidebar">
                    <strong>{{ $product->name }}</strong>
                    <nav aria-label="{{ __('marketplace.preview_navigation') }}">
                        @foreach (($snapshot['navigation'] ?? []) as $item)<span>{{ $item }}</span>@endforeach
                    </nav>
                </aside>
                <div class="market-preview-main">
                    <div class="market-preview-topbar"><span>{{ $snapshot['preview_copy']['heading'] ?? $product->name }}</span><span class="market-preview-avatar" aria-hidden="true">{{ $product->name[0] }}</span></div>
                    <div class="market-preview-content">
                        <div class="market-preview-heading"><p>{{ __('marketplace.preview_sample') }}</p><h3>{{ $snapshot['preview_copy']['heading'] ?? $product->name }}</h3><span>{{ $snapshot['preview_copy']['body'] ?? $product->tagline }}</span></div>
                        <div class="market-preview-stats">
                            <article class="market-preview-card"><small>{{ $snapshot['preview_copy']['metric'] ?? __('marketplace.sample_metric') }}</small><strong>{{ $snapshot['preview_copy']['value'] ?? '—' }}</strong><span>{{ $snapshot['preview_copy']['card'] ?? '' }}</span></article>
                            <article class="market-preview-card market-preview-card--accent"><small>{{ __('marketplace.sample_component') }}</small><button type="button">{{ $snapshot['preview_copy']['button'] ?? __('marketplace.preview_action') }}</button><label><span>{{ __('marketplace.sample_input') }}</span><input type="text" value="{{ $snapshot['preview_copy']['body'] ?? '' }}" readonly></label></article>
                        </div>
                        <div class="market-preview-swatches" aria-label="{{ __('marketplace.color_tokens') }}">
                            @foreach (['primary', 'accent', 'background', 'surface', 'foreground'] as $color)
                                <span><i style="--swatch: {{ $previewColors[$color] }}"></i><small>{{ $color }}</small></span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="market-detail-columns">
            <section class="market-section" aria-labelledby="market-tokens-heading">
                <p class="app-section-label">{{ __('marketplace.foundations') }}</p><h2 id="market-tokens-heading">{{ __('marketplace.design_tokens') }}</h2>
                <div class="market-token-list">
                    @foreach (($snapshot['themes']['light']['tokens'] ?? []) as $token => $definition)
                        <div><code>{{ $token }}</code><span>{{ $definition['value'] ?? '' }}</span></div>
                    @endforeach
                </div>
                <div class="market-type-specimen"><span>{{ __('marketplace.typography_specimen') }}</span><strong>{{ $snapshot['typography']['family'] ?? 'System UI' }}</strong><p>{{ $snapshot['preview_copy']['heading'] ?? $product->name }}</p><small>{{ $snapshot['preview_copy']['body'] ?? $product->tagline }}</small></div>
            </section>
            <section class="market-section" aria-labelledby="market-components-heading">
                <p class="app-section-label">{{ __('marketplace.component_library') }}</p><h2 id="market-components-heading">{{ __('marketplace.components') }}</h2>
                <div class="market-component-list">
                    @foreach (($snapshot['components'] ?? []) as $component)
                        <article><div><strong>{{ $component['name'] ?? '' }}</strong><p>{{ $component['description'] ?? '' }}</p></div><small>{{ implode(' · ', array_keys($component['configuration'] ?? [])) }}</small></article>
                    @endforeach
                </div>
            </section>
        </div>

        <section class="market-section" aria-labelledby="market-documentation-heading">
            <p class="app-section-label">{{ __('marketplace.documentation') }}</p><h2 id="market-documentation-heading">{{ __('marketplace.system_notes') }}</h2>
            <p class="market-documentation-intro">{{ $documentation['overview'] ?? '' }}</p>
            <div class="market-doc-grid">
                <article><h3>{{ __('marketplace.design_principles') }}</h3><ul>@foreach (($documentation['design_principles'] ?? []) as $principle)<li>{{ $principle }}</li>@endforeach</ul></article>
                <article><h3>{{ __('marketplace.token_guidance') }}</h3><p>{{ $documentation['tokens'] ?? '' }}</p><h3>{{ __('marketplace.component_guidance') }}</h3><p>{{ $documentation['components'] ?? '' }}</p></article>
                <article><h3>{{ __('marketplace.direction_support') }}</h3><p>{{ $documentation['direction'] ?? '' }}</p><h3>{{ __('marketplace.license_status') }}</h3><p>{{ $documentation['license'] ?? '' }}</p></article>
            </div>
        </section>

        <section class="market-section" aria-labelledby="market-versions-heading">
            <p class="app-section-label">{{ __('marketplace.release_history') }}</p><h2 id="market-versions-heading">{{ __('marketplace.product_versions') }}</h2>
            <ol class="market-version-list">
                @foreach ($versionHistory as $release)
                    <li><span class="market-version-dot" aria-hidden="true"></span><div><strong>v{{ $release->version }}</strong><p>{{ $release->notes ?: __('marketplace.release_no_notes') }}</p></div><time datetime="{{ $release->published_at?->toDateString() }}">{{ $release->published_at?->format('M j, Y') }}</time></li>
                @endforeach
            </ol>
        </section>
    </div>
</x-layouts::app.sidebar>
