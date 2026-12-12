<x-layouts::app.sidebar :title="__('marketplace.my_downloads').' · '.__('marketplace.title')">
    <div class="market-page market-admin-page">
        <a class="market-back-link" href="{{ route('marketplace.index') }}"><x-ui.icon name="arrow-left" size="16" class="is-directional" /> {{ __('marketplace.back_to_catalog') }}</a>
        <header class="market-header">
            <div><p class="app-section-label">{{ __('marketplace.personal_library') }}</p><h1 class="app-page-title mt-2">{{ __('marketplace.my_downloads') }}</h1><p class="app-page-intro">{{ __('marketplace.downloads_intro', ['workspace' => $workspace->name]) }}</p></div>
        </header>
        @if (session('status'))<x-ui.alert tone="success" role="status">{{ session('status') }}</x-ui.alert>@endif

        <section class="market-section" aria-labelledby="ready-downloads-heading">
            <div><p class="app-section-label">{{ __('marketplace.ready_packages') }}</p><h2 id="ready-downloads-heading">{{ __('marketplace.ready_packages') }}</h2></div>
            <div class="market-admin-product-list">
                @forelse ($readyOrders as $order)
                    <article class="market-admin-product-row">
                        <div class="market-admin-product-copy"><h3>{{ $order->marketplaceProduct?->name ?? $order->snapshot['name'] }}</h3><p>{{ __('marketplace.version') }} · v{{ $order->snapshot['version'] }} · {{ $order->marketplaceLicenseAcceptance?->license?->name }}</p><small>{{ __('marketplace.purchased_on') }} · {{ $order->paid_at?->format('M j, Y') }}</small></div>
                        <a class="ui-button ui-button--primary ui-button--sm" href="{{ route('marketplace.orders.download', $order) }}">{{ __('marketplace.download_package') }}</a>
                    </article>
                @empty
                    <p class="market-admin-help">{{ __('marketplace.no_ready_packages') }}</p>
                @endforelse
            </div>
        </section>

        <section class="market-section" aria-labelledby="download-history-heading">
            <div><p class="app-section-label">{{ __('marketplace.download_history') }}</p><h2 id="download-history-heading">{{ __('marketplace.download_history') }}</h2></div>
            <ol class="market-admin-activity-list">
                @forelse ($downloads as $download)
                    <li><span class="market-version-dot" aria-hidden="true"></span><div><strong>{{ $download->product?->name ?? $download->order->snapshot['name'] }} · v{{ $download->productVersion?->version }}</strong><p>{{ __('marketplace.license') }}: {{ $download->license->name }} · {{ $download->package_sha256 }}</p></div><time datetime="{{ $download->requested_at->toIso8601String() }}">{{ $download->requested_at->format('M j, Y H:i') }}</time><a href="{{ route('marketplace.orders.download', $download->order) }}">{{ __('marketplace.download_again') }}</a></li>
                @empty
                    <li>{{ __('marketplace.no_download_history') }}</li>
                @endforelse
            </ol>
            {{ $downloads->links() }}
        </section>
    </div>
</x-layouts::app.sidebar>
