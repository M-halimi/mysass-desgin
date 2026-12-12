<x-layouts::app.sidebar :title="__('marketplace.title')">
    <div class="market-page">
        <header class="market-header">
            <div>
                <p class="app-section-label">FORMIQ / {{ __('marketplace.eyebrow') }}</p>
                <h1 class="app-page-title mt-2">{{ __('marketplace.title') }}</h1>
                <p class="app-page-intro">{{ __('marketplace.intro') }}</p>
            </div>
            <span class="ui-badge ui-badge--accent">{{ __('marketplace.curated_badge') }}</span>
        </header>

        <section class="market-disclosure" role="note">
            <x-ui.icon name="info" size="17" />
            <p>{{ __('marketplace.catalog_notice') }}</p>
        </section>

        @if (session('status'))<x-ui.alert tone="success" role="status">{{ session('status') }}</x-ui.alert>@endif
        <nav class="market-library-links" aria-label="{{ __('marketplace.personal_library') }}">
            <a href="{{ route('marketplace.index', ['saved' => 1]) }}" @class(['is-current' => ($filters['saved'] ?? null) === '1'])>{{ __('marketplace.my_favorites') }}</a>
            <a href="{{ route('marketplace.downloads') }}">{{ __('marketplace.my_downloads') }}</a>
            <a href="{{ route('studio.index') }}">{{ __('marketplace.my_design_systems') }}</a>
        </nav>

        <form class="market-filters" action="{{ route('marketplace.index') }}" method="get">
            <label class="market-search">
                <span class="sr-only">{{ __('marketplace.search_label') }}</span>
                <x-ui.icon name="search" size="17" />
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="{{ __('marketplace.search_placeholder') }}">
            </label>
            <label>
                <span class="sr-only">{{ __('marketplace.category_label') }}</span>
                <select name="category" aria-label="{{ __('marketplace.category_label') }}">
                    <option value="">{{ __('marketplace.all_categories') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ __('marketplace.categories.'.$category->slug) }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="sr-only">{{ __('marketplace.access_label') }}</span>
                <select name="access" aria-label="{{ __('marketplace.access_label') }}">
                    <option value="">{{ __('marketplace.all_access') }}</option>
                    <option value="free" @selected(($filters['access'] ?? '') === 'free')>{{ __('marketplace.free') }}</option>
                    <option value="premium" @selected(($filters['access'] ?? '') === 'premium')>{{ __('marketplace.premium') }}</option>
                </select>
            </label>
            <label>
                <span class="sr-only">{{ __('marketplace.sort_label') }}</span>
                <select name="sort" aria-label="{{ __('marketplace.sort_label') }}">
                    <option value="featured" @selected(($filters['sort'] ?? 'featured') === 'featured')>{{ __('marketplace.sort_featured') }}</option>
                    <option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>{{ __('marketplace.sort_newest') }}</option>
                    <option value="name" @selected(($filters['sort'] ?? '') === 'name')>{{ __('marketplace.sort_name') }}</option>
                </select>
            </label>
            <button class="ui-button ui-button--primary ui-button--md" type="submit">{{ __('marketplace.apply_filters') }}</button>
        </form>

        <nav class="market-category-list" aria-label="{{ __('marketplace.categories_label') }}">
            <a href="{{ route('marketplace.index') }}" @class(['is-current' => empty($filters['category'])])>{{ __('marketplace.all_categories') }}</a>
            @foreach ($categories as $category)
                <a href="{{ route('marketplace.index', array_merge(request()->query(), ['category' => $category->slug])) }}" @class(['is-current' => ($filters['category'] ?? '') === $category->slug])>
                    {{ __('marketplace.categories.'.$category->slug) }} <span>{{ $category->products_count }}</span>
                </a>
            @endforeach
        </nav>

        <section class="market-grid" aria-label="{{ __('marketplace.products_label') }}">
            @forelse ($products as $product)
                <article class="market-card">
                    <a class="market-card-preview market-card-preview--{{ $product->slug }}" href="{{ route('marketplace.show', $product) }}" aria-label="{{ __('marketplace.open_product', ['name' => $product->name]) }}">
                        <span class="market-card-preview-brand">{{ $product->name }}</span>
                        <span class="market-card-preview-lines" aria-hidden="true"><i></i><i></i><i></i></span>
                        <span class="market-card-preview-action" aria-hidden="true">{{ __('marketplace.preview_action') }}</span>
                    </a>
                    <div class="market-card-content">
                        <div class="market-card-topline">
                            <span class="market-category-tag">{{ __('marketplace.categories.'.$product->category->slug) }}</span>
                            <span class="market-price-tag">{{ $product->access_level === 'premium' ? __('marketplace.premium') : __('marketplace.free') }}</span>
                        </div>
                        <h2><a href="{{ route('marketplace.show', $product) }}">{{ $product->name }}</a></h2>
                        <p>{{ $product->tagline }}</p>
                        <div class="market-card-footer">
                            <span>{{ __('marketplace.version', ['version' => $product->current_version]) }}</span>
                            @if ($product->is_demo)<span class="market-demo-label">{{ __('marketplace.demo_label') }}</span>@endif
                        </div>
                    <form method="POST" action="{{ in_array($product->getKey(), $favoriteProductIds, true) ? route('marketplace.unfavorite', $product) : route('marketplace.favorite', $product) }}">
                        @csrf
                        @if (in_array($product->getKey(), $favoriteProductIds, true))
                            @method('DELETE')
                            <button class="ui-button ui-button--quiet ui-button--sm" type="submit">{{ __('marketplace.remove_favorite') }}</button>
                        @else
                            @method('PUT')
                            <button class="ui-button ui-button--quiet ui-button--sm" type="submit">{{ __('marketplace.add_favorite') }}</button>
                        @endif
                    </form>
                    </div>
                </article>
            @empty
                <div class="market-empty">
                    <x-ui.icon name="search" size="25" />
                    <h2>{{ __('marketplace.empty_title') }}</h2>
                    <p>{{ ($filters['saved'] ?? null) === '1' ? __('marketplace.empty_favorites') : __('marketplace.empty_description') }}</p>
                    <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('marketplace.index') }}">{{ __('marketplace.clear_filters') }}</a>
                </div>
            @endforelse
        </section>

        <div class="market-pagination">{{ $products->links() }}</div>
    </div>
</x-layouts::app.sidebar>
