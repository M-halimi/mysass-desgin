<x-layouts::app.sidebar :title="($product?->name ?? __('marketplace_admin.create_product')).' · '.__('marketplace_admin.title')">
    <div class="market-page market-admin-page">
        <a class="market-back-link" href="{{ route('marketplace.admin.index') }}"><x-ui.icon name="arrow-left" size="16" class="is-directional" /> {{ __('marketplace_admin.back_to_admin') }}</a>
        <header class="market-header">
            <div>
                <p class="app-section-label">FORMIQ / {{ __('marketplace_admin.eyebrow') }}</p>
                <h1 class="app-page-title mt-2">{{ $product ? __('marketplace_admin.edit_product') : __('marketplace_admin.create_product') }}</h1>
                <p class="app-page-intro">{{ __('marketplace_admin.product_form_intro') }}</p>
            </div>
            @if ($product)<span class="market-admin-status market-admin-status--{{ $product->status }}">{{ __('marketplace_admin.statuses.'.$product->status) }}</span>@endif
        </header>

        @if (session('status'))<x-ui.alert tone="success" role="status">{{ session('status') }}</x-ui.alert>@endif
        @if ($product?->is_demo)<x-ui.alert tone="info" title="{{ __('marketplace_admin.demo_read_only_title') }}">{{ __('marketplace_admin.demo_read_only') }}</x-ui.alert>@endif
        @if ($errors->any())<x-ui.alert tone="danger" title="{{ __('marketplace_admin.review_errors') }}"><ul class="mb-0 ps-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></x-ui.alert>@endif

        @if (! $product?->is_demo)
            <form class="market-admin-product-form" method="POST" action="{{ $product ? route('marketplace.admin.products.update', $product) : route('marketplace.admin.products.store') }}">
                @csrf
                @if ($product)@method('PUT')@endif
                <section class="market-section">
                    <div><p class="app-section-label">{{ __('marketplace_admin.product_details') }}</p><h2>{{ __('marketplace_admin.product_details') }}</h2></div>
                    <div class="market-admin-fields">
                        <label><span>{{ __('marketplace_admin.product_name') }}</span><input name="name" maxlength="120" required value="{{ old('name', $product?->name) }}"></label>
                        <label><span>{{ __('marketplace_admin.slug') }}</span><input name="slug" maxlength="140" pattern="[A-Za-z0-9_-]+" required value="{{ old('slug', $product?->slug) }}"></label>
                        <label><span>{{ __('marketplace_admin.tagline') }}</span><input name="tagline" maxlength="180" required value="{{ old('tagline', $product?->tagline) }}"></label>
                        <label><span>{{ __('marketplace_admin.category') }}</span><select name="category_id" required>@foreach ($categories as $category)<option value="{{ $category->getKey() }}" @selected((string) old('category_id', $product?->category_id) === (string) $category->getKey())>{{ $category->name }}{{ $category->is_active ? '' : ' · '.__('marketplace_admin.inactive') }}</option>@endforeach</select></label>
                        <label class="market-admin-field-wide"><span>{{ __('marketplace_admin.description') }}</span><textarea name="description" rows="4" maxlength="5000" required>{{ old('description', $product?->description) }}</textarea></label>
                        <label><span>{{ __('marketplace_admin.access_level') }}</span><select name="access_level"><option value="free" @selected(old('access_level', $product?->access_level ?? 'free') === 'free')>{{ __('marketplace.free') }}</option><option value="premium" @selected(old('access_level', $product?->access_level) === 'premium')>{{ __('marketplace.premium') }}</option></select></label>
                        <label><span>{{ __('marketplace_admin.price_minor') }}</span><input type="number" name="price_cents" min="0" max="100000000" required value="{{ old('price_cents', $product?->price_cents ?? 0) }}"></label>
                        <label><span>{{ __('marketplace_admin.sort_order') }}</span><input type="number" name="sort_order" min="0" max="1000000" required value="{{ old('sort_order', $product?->sort_order ?? 100) }}"></label>
                        <label class="market-admin-active"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product?->is_featured ?? false))> {{ __('marketplace_admin.featured') }}</label>
                    </div>
                </section>

                <section class="market-section">
                    <div><p class="app-section-label">{{ __('marketplace_admin.structured_content') }}</p><h2>{{ __('marketplace_admin.snapshot') }}</h2><p class="market-admin-help">{{ __('marketplace_admin.snapshot_help') }}</p></div>
                    <label class="market-admin-json"><span>{{ __('marketplace_admin.snapshot_json') }}</span><textarea name="snapshot_json" rows="28" spellcheck="false" required>{{ old('snapshot_json', $snapshotJson) }}</textarea></label>
                    <label class="market-admin-json"><span>{{ __('marketplace_admin.documentation_json') }}</span><textarea name="documentation_json" rows="16" spellcheck="false" required>{{ old('documentation_json', $documentationJson) }}</textarea></label>
                    <div class="market-admin-actions">
                        <button class="ui-button ui-button--primary ui-button--md" type="submit">{{ $product ? __('marketplace_admin.save_as_draft') : __('marketplace_admin.create_draft') }}</button>
                        <a class="ui-button ui-button--quiet ui-button--md" href="{{ route('marketplace.admin.index') }}">{{ __('marketplace_admin.cancel') }}</a>
                    </div>
                </section>
            </form>
        @endif

        @if ($product)
            <section class="market-section">
                <div><p class="app-section-label">{{ __('marketplace_admin.release_history') }}</p><h2>{{ __('marketplace_admin.versions') }}</h2></div>
                @if ($product->versions->isNotEmpty())
                    <ol class="market-version-list">@foreach ($product->versions as $version)<li><span class="market-version-dot" aria-hidden="true"></span><div><strong>v{{ $version->version }}</strong><p>{{ $version->notes }}</p><small>{{ $version->license?->name ?? __('marketplace_admin.license_missing') }} · {{ $version->package ? __('marketplace_admin.package_available') : __('marketplace_admin.package_missing') }}</small></div><time datetime="{{ $version->published_at?->toDateString() }}">{{ $version->published_at?->format('M j, Y') }}</time></li>@endforeach</ol>
                @else
                    <p>{{ __('marketplace_admin.no_versions') }}</p>
                @endif
                @if (! $product->is_demo && $product->status !== 'published')
                    <form class="market-admin-publish-form" method="POST" action="{{ route('marketplace.admin.products.publish', $product) }}">
                        @csrf
                        <label><span>{{ __('marketplace_admin.release_notes') }}</span><input name="release_notes" maxlength="255" value="{{ old('release_notes') }}"></label>
                        <label><span>{{ __('marketplace_admin.license_identifier') }}</span><input name="license_identifier" maxlength="100" required value="{{ old('license_identifier') }}"></label>
                        <label><span>{{ __('marketplace_admin.license_name') }}</span><input name="license_name" maxlength="160" required value="{{ old('license_name') }}"></label>
                        <label><span>{{ __('marketplace_admin.license_version') }}</span><input name="license_version" maxlength="40" required value="{{ old('license_version', '1.0') }}"></label>
                        <label class="market-admin-field-wide"><span>{{ __('marketplace_admin.license_terms') }}</span><textarea name="license_terms" rows="10" maxlength="30000" required>{{ old('license_terms') }}</textarea><small>{{ __('marketplace_admin.license_terms_help') }}</small></label>
                        <button class="ui-button ui-button--primary ui-button--sm" type="submit" @disabled(! $product->category->is_active)>{{ __('marketplace_admin.publish_new_version') }}</button>
                    </form>
                @endif
                @php($currentVersion = $product->versions->firstWhere('version', $product->current_version))
                @if (! $product->is_demo && $product->status === 'published' && $currentVersion)
                    @if ($currentVersion->license)
                        <details class="market-license-details">
                            <summary>{{ __('marketplace_admin.view_license_terms') }} · {{ $currentVersion->license->identifier }} v{{ $currentVersion->license->version_label }}</summary>
                            <pre>{{ $currentVersion->license->terms }}</pre>
                        </details>
                    @endif
                    @if (! $currentVersion->package && $currentVersion->license)
                        <form class="market-admin-publish-form" method="POST" enctype="multipart/form-data" action="{{ route('marketplace.admin.versions.package.store', $currentVersion) }}">
                            @csrf
                            <label class="market-admin-field-wide"><span>{{ __('marketplace_admin.upload_package') }}</span><input type="file" name="package" accept=".zip,application/zip" required><small>{{ __('marketplace_admin.package_upload_help') }}</small></label>
                            <button class="ui-button ui-button--secondary ui-button--sm" type="submit">{{ __('marketplace_admin.upload_package') }}</button>
                        </form>
                    @elseif ($currentVersion->package)
                        <p class="market-admin-help">{{ __('marketplace_admin.package_fingerprint', ['size' => number_format($currentVersion->package->size_bytes / 1024, 1), 'hash' => $currentVersion->package->sha256]) }}</p>
                    @endif
                @endif
                @if (! $product->is_demo && $product->status === 'published')
                    <form method="POST" action="{{ route('marketplace.admin.products.archive', $product) }}">@csrf<button class="ui-button ui-button--quiet ui-button--sm" type="submit">{{ __('marketplace_admin.archive') }}</button></form>
                @endif
                @if (! $product->is_demo && $product->status === 'draft' && $product->versions->isEmpty())
                    <form method="POST" action="{{ route('marketplace.admin.products.destroy', $product) }}" data-confirm-submit>@csrf @method('DELETE')<button class="ui-button ui-button--danger ui-button--sm" type="submit">{{ __('marketplace_admin.delete') }}</button></form>
                @endif
            </section>
        @endif
    </div>
</x-layouts::app.sidebar>
