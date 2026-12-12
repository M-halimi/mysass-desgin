<x-layouts::app.sidebar :title="__('marketplace_admin.title')">
    <div class="market-page market-admin-page">
        <header class="market-header">
            <div>
                <p class="app-section-label">FORMIQ / {{ __('marketplace_admin.eyebrow') }}</p>
                <h1 class="app-page-title mt-2">{{ __('marketplace_admin.title') }}</h1>
                <p class="app-page-intro">{{ __('marketplace_admin.intro') }}</p>
            </div>
            <div class="market-admin-row-actions"><a class="ui-button ui-button--secondary ui-button--md" href="{{ route('marketplace.admin.downloads') }}">{{ __('marketplace_admin.download_history') }}</a><a class="ui-button ui-button--primary ui-button--md" href="{{ route('marketplace.admin.products.create') }}"><x-ui.icon name="plus" size="16" /> {{ __('marketplace_admin.create_product') }}</a></div>
        </header>

        @if (session('status'))<x-ui.alert tone="success" role="status">{{ session('status') }}</x-ui.alert>@endif
        @if ($errors->any())<x-ui.alert tone="danger" title="{{ __('marketplace_admin.review_errors') }}"><ul class="mb-0 ps-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></x-ui.alert>@endif

        <section class="market-section" aria-labelledby="market-admin-products">
            <div class="market-section-heading"><div><p class="app-section-label">{{ __('marketplace_admin.catalog') }}</p><h2 id="market-admin-products">{{ __('marketplace_admin.products') }}</h2></div></div>
            <form class="market-filters" method="GET" action="{{ route('marketplace.admin.index') }}">
                <label class="market-search"><span class="sr-only">{{ __('marketplace_admin.search') }}</span><x-ui.icon name="search" size="17" /><input name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="{{ __('marketplace_admin.search_placeholder') }}"></label>
                <label><span class="sr-only">{{ __('marketplace_admin.status') }}</span><select name="status"><option value="">{{ __('marketplace_admin.all_statuses') }}</option>@foreach (['draft', 'review', 'published', 'archived'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('marketplace_admin.statuses.'.$status) }}</option>@endforeach</select></label>
                <label><span class="sr-only">{{ __('marketplace_admin.category') }}</span><select name="category"><option value="">{{ __('marketplace_admin.all_categories') }}</option>@foreach ($categories as $category)<option value="{{ $category->getKey() }}" @selected((string) ($filters['category'] ?? '') === (string) $category->getKey())>{{ __('marketplace.categories.'.$category->slug) }}</option>@endforeach</select></label>
                <button class="ui-button ui-button--secondary ui-button--md" type="submit">{{ __('marketplace_admin.filter') }}</button>
            </form>

            <div class="market-admin-product-list">
                @forelse ($products as $product)
                    <article class="market-admin-product-row">
                        <div class="market-admin-product-copy">
                            <div class="market-detail-tags"><span class="market-category-tag">{{ __('marketplace.categories.'.$product->category->slug) }}</span><span class="market-admin-status market-admin-status--{{ $product->status }}">{{ __('marketplace_admin.statuses.'.$product->status) }}</span>@if ($product->is_demo)<span class="market-demo-label">{{ __('marketplace.demo_label') }}</span>@endif</div>
                            <h3><a href="{{ route('marketplace.admin.products.edit', $product) }}">{{ $product->name }}</a></h3>
                            <p>{{ $product->tagline }}</p>
                            <small>{{ $product->slug }} · {{ $product->versions_count }} {{ __('marketplace_admin.versions') }} · {{ $product->access_level === 'premium' ? __('marketplace.premium') : __('marketplace.free') }}</small>
                        </div>
                        <div class="market-admin-row-actions">
                            <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('marketplace.admin.products.edit', $product) }}">{{ __('marketplace_admin.edit') }}</a>
                            @if ($product->status === 'published' && ! $product->is_demo)
                                <form method="POST" action="{{ route('marketplace.admin.products.archive', $product) }}">@csrf<button class="ui-button ui-button--quiet ui-button--sm" type="submit">{{ __('marketplace_admin.archive') }}</button></form>
                            @endif
                        </div>
                    </article>
                @empty
                    <x-ui.empty-state :title="__('marketplace_admin.no_products')" :description="__('marketplace_admin.no_products_help')" icon="store" />
                @endforelse
            </div>
            {{ $products->links() }}
        </section>

        <section class="market-section" aria-labelledby="market-admin-categories">
            <div><p class="app-section-label">{{ __('marketplace_admin.catalog') }}</p><h2 id="market-admin-categories">{{ __('marketplace_admin.categories') }}</h2></div>
            <form class="market-admin-category-create" method="POST" action="{{ route('marketplace.admin.categories.store') }}">
                @csrf
                <label><span>{{ __('marketplace_admin.category_name') }}</span><input name="name" maxlength="120" required value="{{ old('name') }}"></label>
                <label><span>{{ __('marketplace_admin.category_slug') }}</span><input name="slug" maxlength="100" pattern="[A-Za-z0-9_-]+" required value="{{ old('slug') }}"></label>
                <label><span>{{ __('marketplace_admin.category_description') }}</span><input name="description" maxlength="255" value="{{ old('description') }}"></label>
                <label><span>{{ __('marketplace_admin.sort_order') }}</span><input type="number" min="0" max="65535" name="sort_order" required value="{{ old('sort_order', 100) }}"></label>
                <button class="ui-button ui-button--secondary ui-button--sm" type="submit">{{ __('marketplace_admin.add_category') }}</button>
            </form>
            <div class="market-admin-category-list">
                @foreach ($categories as $category)
                    <form class="market-admin-category-row" method="POST" action="{{ route('marketplace.admin.categories.update', $category) }}">
                        @csrf @method('PUT')
                        <label><span class="sr-only">{{ __('marketplace_admin.category_name') }}</span><input name="name" maxlength="120" required value="{{ $category->name }}"></label>
                        <label><span class="sr-only">{{ __('marketplace_admin.category_slug') }}</span><input name="slug" maxlength="100" required value="{{ $category->slug }}"></label>
                        <label><span class="sr-only">{{ __('marketplace_admin.category_description') }}</span><input name="description" maxlength="255" value="{{ $category->description }}"></label>
                        <label><span class="sr-only">{{ __('marketplace_admin.sort_order') }}</span><input type="number" min="0" max="65535" name="sort_order" required value="{{ $category->sort_order }}"></label>
                        <label class="market-admin-active"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($category->is_active)> {{ __('marketplace_admin.active') }}</label>
                        <button class="ui-button ui-button--secondary ui-button--sm" type="submit">{{ __('marketplace_admin.save_category') }}</button>
                        @if ($category->products_count === 0)
                            <button class="ui-button ui-button--quiet ui-button--sm" type="submit" formmethod="POST" formaction="{{ route('marketplace.admin.categories.destroy', $category) }}" formnovalidate name="_method" value="DELETE" onclick="return confirm('{{ __('marketplace_admin.confirm_delete_category') }}')">{{ __('marketplace_admin.delete') }}</button>
                        @endif
                    </form>
                @endforeach
            </div>
        </section>

        <section class="market-section" aria-labelledby="market-admin-activity">
            <div><p class="app-section-label">{{ __('marketplace_admin.audit_log') }}</p><h2 id="market-admin-activity">{{ __('marketplace_admin.recent_activity') }}</h2></div>
            <ol class="market-admin-activity-list">
                @forelse ($activities as $activity)
                    <li><span class="market-version-dot" aria-hidden="true"></span><div><strong>{{ str($activity->event)->replace('.', ' ')->headline() }}</strong><p>{{ $activity->actor?->name ?? __('marketplace_admin.deleted_administrator') }}@if ($activity->product) · {{ $activity->product->name }}@elseif ($activity->category) · {{ $activity->category->name }}@endif</p></div><time datetime="{{ $activity->created_at?->toIso8601String() }}">{{ $activity->created_at?->format('M j, Y H:i') }}</time></li>
                @empty
                    <li>{{ __('marketplace_admin.no_activity') }}</li>
                @endforelse
            </ol>
        </section>
    </div>
</x-layouts::app.sidebar>
