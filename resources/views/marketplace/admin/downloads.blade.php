<x-layouts::app.sidebar :title="__('marketplace_admin.download_history').' · '.__('marketplace_admin.title')">
    <div class="market-page market-admin-page">
        <a class="market-back-link" href="{{ route('marketplace.admin.index') }}"><x-ui.icon name="arrow-left" size="16" class="is-directional" /> {{ __('marketplace_admin.back_to_admin') }}</a>
        <header class="market-header"><div><p class="app-section-label">FORMIQ / {{ __('marketplace_admin.eyebrow') }}</p><h1 class="app-page-title mt-2">{{ __('marketplace_admin.download_history') }}</h1><p class="app-page-intro">{{ __('marketplace_admin.download_history_intro') }}</p></div></header>
        <section class="market-section" aria-labelledby="admin-downloads-heading">
            <div><p class="app-section-label">{{ __('marketplace_admin.download_history') }}</p><h2 id="admin-downloads-heading">{{ __('marketplace_admin.download_requests') }}</h2></div>
            <div class="market-admin-table-wrap"><table class="market-admin-table"><thead><tr><th>{{ __('marketplace_admin.product') }}</th><th>{{ __('marketplace_admin.workspace') }}</th><th>{{ __('marketplace_admin.user') }}</th><th>{{ __('marketplace_admin.version') }}</th><th>{{ __('marketplace_admin.requested_at') }}</th><th>{{ __('marketplace_admin.package_hash') }}</th></tr></thead><tbody>
                @forelse ($downloads as $download)
                    <tr><td>{{ $download->product?->name ?? $download->order->snapshot['name'] }}</td><td>{{ $download->workspace?->name ?? '—' }}</td><td>{{ $download->user?->name ?? __('marketplace_admin.deleted_user') }}</td><td>v{{ $download->productVersion?->version }}</td><td>{{ $download->requested_at->format('M j, Y H:i') }}</td><td><code>{{ $download->package_sha256 }}</code></td></tr>
                @empty
                    <tr><td colspan="6">{{ __('marketplace_admin.no_downloads') }}</td></tr>
                @endforelse
            </tbody></table></div>
            {{ $downloads->links() }}
        </section>
    </div>
</x-layouts::app.sidebar>
