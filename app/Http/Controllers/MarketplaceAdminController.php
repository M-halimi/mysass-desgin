<?php

namespace App\Http\Controllers;

use App\Models\MarketplaceAdminActivity;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceDownload;
use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductVersion;
use App\Models\User;
use App\Support\Admin\PlatformSecurityLogger;
use App\Support\Marketplace\MarketplacePackageManager;
use Illuminate\Contracts\Validation\InvokableRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use JsonException;

class MarketplaceAdminController extends Controller
{
    public function __construct(private readonly PlatformSecurityLogger $securityLogger) {}

    public function index(Request $request): View
    {
        Gate::authorize('manage-marketplace');
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:draft,review,published,archived'],
            'category' => ['nullable', 'integer', 'exists:marketplace_categories,id'],
        ]);

        $products = MarketplaceProduct::query()
            ->with('category')
            ->withCount('versions')
            ->when(isset($filters['q']) && trim($filters['q']) !== '', function (Builder $query) use ($filters): void {
                $term = str_replace(['%', '_'], ['\\%', '\\_'], trim($filters['q']));
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('name', 'like', '%'.$term.'%')
                        ->orWhere('slug', 'like', '%'.$term.'%');
                });
            })
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('status', $filters['status']))
            ->when(isset($filters['category']), fn (Builder $query) => $query->where('category_id', $filters['category']))
            ->orderBy('sort_order')
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        $categories = MarketplaceCategory::query()
            ->withCount('products')
            ->orderBy('sort_order')
            ->get();
        $activities = MarketplaceAdminActivity::query()
            ->with(['actor:id,name', 'product:id,name,slug', 'category:id,name,slug'])
            ->latest()
            ->limit(25)
            ->get();

        return view('marketplace.admin.index', compact('products', 'categories', 'activities', 'filters'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        Gate::authorize('manage-marketplace');
        $data = $request->validate([
            'slug' => ['required', 'string', 'alpha_dash:ascii', 'max:100', 'unique:marketplace_categories,slug'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ]);

        $category = DB::transaction(function () use ($request, $data): MarketplaceCategory {
            $category = MarketplaceCategory::query()->create([...$data, 'is_active' => true]);
            $this->recordActivity($request->user(), 'category.created', category: $category, metadata: ['slug' => $category->slug]);

            return $category;
        });

        return back()->with('status', __('marketplace_admin.category_created'));
    }

    public function updateCategory(Request $request, MarketplaceCategory $category): RedirectResponse
    {
        Gate::authorize('manage-marketplace');
        $data = $request->validate([
            'slug' => ['required', 'string', 'alpha_dash:ascii', 'max:100', Rule::unique('marketplace_categories', 'slug')->ignore($category->getKey())],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ]);
        DB::transaction(function () use ($request, $category, $data): void {
            $lockedCategory = MarketplaceCategory::query()->whereKey($category->getKey())->lockForUpdate()->firstOrFail();
            $lockedCategory->update($data);
            $this->recordActivity($request->user(), 'category.updated', category: $lockedCategory, metadata: ['slug' => $lockedCategory->slug, 'is_active' => $lockedCategory->is_active]);
        });

        return back()->with('status', __('marketplace_admin.category_updated'));
    }

    public function destroyCategory(Request $request, MarketplaceCategory $category): RedirectResponse
    {
        Gate::authorize('manage-marketplace');
        DB::transaction(function () use ($request, $category): void {
            $lockedCategory = MarketplaceCategory::query()->whereKey($category->getKey())->lockForUpdate()->firstOrFail();
            if ($lockedCategory->products()->exists()) {
                throw ValidationException::withMessages(['category' => __('marketplace_admin.category_in_use')]);
            }

            $slug = $lockedCategory->slug;
            $lockedCategory->delete();
            $this->recordActivity($request->user(), 'category.deleted', metadata: ['slug' => $slug]);
        });

        return back()->with('status', __('marketplace_admin.category_deleted'));
    }

    public function createProduct(): View
    {
        Gate::authorize('manage-marketplace');

        return view('marketplace.admin.product', [
            'product' => null,
            'categories' => MarketplaceCategory::query()->orderBy('sort_order')->get(),
            'snapshotJson' => $this->defaultSnapshotJson(),
            'documentationJson' => $this->defaultDocumentationJson(),
        ]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        Gate::authorize('manage-marketplace');
        $data = $this->validateProductInput($request);
        $product = DB::transaction(function () use ($request, $data): MarketplaceProduct {
            $category = MarketplaceCategory::query()->whereKey($data['attributes']['category_id'])->lockForUpdate()->firstOrFail();
            abort_unless($category->is_active, 422, __('marketplace_admin.active_category_required'));
            $product = MarketplaceProduct::query()->create([
                ...$data['attributes'],
                'created_by_user_id' => $request->user()->getKey(),
                'status' => 'draft',
                'is_demo' => false,
                'is_featured' => (bool) ($data['attributes']['is_featured'] ?? false),
                'current_version' => 0,
                'snapshot' => $data['snapshot'],
                'documentation' => $data['documentation'],
            ]);
            $this->recordActivity($request->user(), 'product.created', product: $product, metadata: ['slug' => $product->slug, 'status' => 'draft']);

            return $product;
        });

        return redirect()->route('marketplace.admin.products.edit', $product)->with('status', __('marketplace_admin.product_created'));
    }

    public function editProduct(MarketplaceProduct $product): View
    {
        Gate::authorize('manage-marketplace');

        return view('marketplace.admin.product', [
            'product' => $product->load(['category', 'versions.license', 'versions.package']),
            'categories' => MarketplaceCategory::query()->orderBy('sort_order')->get(),
            'snapshotJson' => $this->prettyJson($product->snapshot),
            'documentationJson' => $this->prettyJson($product->documentation),
        ]);
    }

    public function updateProduct(Request $request, MarketplaceProduct $product): RedirectResponse
    {
        Gate::authorize('manage-marketplace');
        abort_if($product->is_demo, 403, __('marketplace_admin.demo_read_only'));
        $data = $this->validateProductInput($request, $product);
        $updatedProduct = DB::transaction(function () use ($request, $product, $data): MarketplaceProduct {
            $lockedProduct = MarketplaceProduct::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            abort_if($lockedProduct->is_demo, 403, __('marketplace_admin.demo_read_only'));
            $category = MarketplaceCategory::query()->whereKey($data['attributes']['category_id'])->lockForUpdate()->firstOrFail();
            abort_unless($category->is_active, 422, __('marketplace_admin.active_category_required'));
            $lockedProduct->update([
                ...$data['attributes'],
                'status' => 'draft',
                'published_at' => null,
                'is_featured' => (bool) ($data['attributes']['is_featured'] ?? false),
                'snapshot' => $data['snapshot'],
                'documentation' => $data['documentation'],
            ]);
            $this->recordActivity($request->user(), 'product.updated_as_draft', product: $lockedProduct, metadata: ['slug' => $lockedProduct->slug, 'status' => 'draft']);

            return $lockedProduct;
        });

        return redirect()->route('marketplace.admin.products.edit', $updatedProduct)->with('status', __('marketplace_admin.product_saved_as_draft'));
    }

    public function publishProduct(Request $request, MarketplaceProduct $product): RedirectResponse
    {
        Gate::authorize('manage-marketplace');
        abort_if($product->is_demo, 403, __('marketplace_admin.demo_read_only'));
        $data = $request->validate([
            'release_notes' => ['nullable', 'string', 'max:255'],
            'license_identifier' => ['required', 'string', 'alpha_dash:ascii', 'max:100'],
            'license_name' => ['required', 'string', 'max:160'],
            'license_version' => ['required', 'string', 'max:40'],
            'license_terms' => ['required', 'string', 'max:30000'],
        ]);
        $licenseTerms = trim($data['license_terms']);
        if ($licenseTerms === '') {
            throw ValidationException::withMessages(['license_terms' => __('marketplace_admin.license_terms_required')]);
        }

        DB::transaction(function () use ($request, $product, $data, $licenseTerms): void {
            $lockedProduct = MarketplaceProduct::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            abort_if($lockedProduct->is_demo, 403, __('marketplace_admin.demo_read_only'));
            abort_unless(in_array($lockedProduct->status, ['draft', 'review'], true), 422, __('marketplace_admin.publish_draft_only'));
            $category = MarketplaceCategory::query()->whereKey($lockedProduct->category_id)->lockForUpdate()->firstOrFail();
            abort_unless($category->is_active, 422, __('marketplace_admin.active_category_required'));
            $version = ((int) $lockedProduct->versions()->max('version')) + 1;
            $publishedAt = now();
            $versionRow = $lockedProduct->versions()->create([
                'created_by_user_id' => $request->user()->getKey(),
                'version' => $version,
                'notes' => $data['release_notes'] ?? null,
                'snapshot' => $lockedProduct->snapshot,
                'documentation' => $lockedProduct->documentation,
                'published_at' => $publishedAt,
            ]);
            $versionRow->license()->create([
                'product_id' => $lockedProduct->getKey(),
                'identifier' => $data['license_identifier'],
                'name' => $data['license_name'],
                'version_label' => $data['license_version'],
                'terms' => $licenseTerms,
                'terms_sha256' => hash('sha256', $licenseTerms),
                'created_by_user_id' => $request->user()->getKey(),
            ]);
            $lockedProduct->update([
                'status' => 'published',
                'current_version' => $version,
                'published_at' => $publishedAt,
            ]);
            $this->recordActivity($request->user(), 'product.published', product: $lockedProduct, metadata: ['slug' => $lockedProduct->slug, 'version' => $version]);
        });

        return redirect()->route('marketplace.admin.products.edit', $product)->with('status', __('marketplace_admin.product_published'));
    }

    public function uploadPackage(Request $request, MarketplaceProductVersion $version, MarketplacePackageManager $packages): RedirectResponse
    {
        Gate::authorize('manage-marketplace');
        $data = $request->validate([
            'package' => ['required', 'file', 'mimes:zip', 'extensions:zip', 'max:51200'],
        ]);
        abort_unless($data['package'] instanceof UploadedFile, 422);

        $packages->upload($version, $data['package'], $request->user());

        return back()->with('status', __('marketplace_admin.package_uploaded'));
    }

    public function downloads(): View
    {
        Gate::authorize('manage-marketplace');
        $downloads = MarketplaceDownload::query()
            ->with(['workspace', 'user', 'product', 'productVersion'])
            ->latest('requested_at')
            ->paginate(50)
            ->withQueryString();

        return view('marketplace.admin.downloads', compact('downloads'));
    }

    public function archiveProduct(Request $request, MarketplaceProduct $product): RedirectResponse
    {
        Gate::authorize('manage-marketplace');
        abort_if($product->is_demo, 403, __('marketplace_admin.demo_read_only'));
        DB::transaction(function () use ($request, $product): void {
            $lockedProduct = MarketplaceProduct::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            abort_if($lockedProduct->is_demo, 403, __('marketplace_admin.demo_read_only'));
            abort_unless($lockedProduct->status === 'published', 422, __('marketplace_admin.published_required'));
            $lockedProduct->update(['status' => 'archived']);
            $this->recordActivity($request->user(), 'product.archived', product: $lockedProduct, metadata: ['slug' => $lockedProduct->slug]);
        });

        return back()->with('status', __('marketplace_admin.product_archived'));
    }

    public function destroyProduct(Request $request, MarketplaceProduct $product): RedirectResponse
    {
        Gate::authorize('manage-marketplace');
        abort_if($product->is_demo, 403, __('marketplace_admin.demo_read_only'));
        DB::transaction(function () use ($request, $product): void {
            $lockedProduct = MarketplaceProduct::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            abort_if($lockedProduct->is_demo, 403, __('marketplace_admin.demo_read_only'));
            abort_unless($lockedProduct->status === 'draft' && ! $lockedProduct->versions()->exists(), 422, __('marketplace_admin.product_delete_restricted'));
            $slug = $lockedProduct->slug;
            $lockedProduct->delete();
            $this->recordActivity($request->user(), 'product.deleted', metadata: ['slug' => $slug]);
        });

        return redirect()->route('marketplace.admin.index')->with('status', __('marketplace_admin.product_deleted'));
    }

    /** @return array{attributes: array<string, mixed>, snapshot: array<string, mixed>, documentation: array<string, mixed>} */
    private function validateProductInput(Request $request, ?MarketplaceProduct $product = null): array
    {
        $uniqueSlug = Rule::unique('marketplace_products', 'slug');
        if ($product !== null) {
            $uniqueSlug->ignore($product->getKey());
        }

        $attributes = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('marketplace_categories', 'id')->where('is_active', true)],
            'slug' => ['required', 'string', 'alpha_dash:ascii', 'max:140', $uniqueSlug],
            'name' => ['required', 'string', 'max:120'],
            'tagline' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:5000'],
            'access_level' => ['required', Rule::in(['free', 'premium'])],
            'price_cents' => ['required', 'integer', 'min:0', 'max:100000000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:1000000'],
            'is_featured' => ['sometimes', 'boolean'],
            'snapshot_json' => ['required', 'string', 'max:262144'],
            'documentation_json' => ['required', 'string', 'max:32768'],
        ]);

        $isPremium = $attributes['access_level'] === 'premium';
        $price = (int) $attributes['price_cents'];
        if (($isPremium && $price < 1) || (! $isPremium && $price !== 0)) {
            throw ValidationException::withMessages(['price_cents' => __('marketplace_admin.price_access_mismatch')]);
        }

        $snapshot = $this->decodeAndValidateJson(
            $attributes['snapshot_json'],
            'snapshot_json',
            [
                'schema_version' => ['required', 'integer', 'in:1'],
                'direction' => ['required', Rule::in(['ltr', 'rtl'])],
                'themes' => ['required', 'array'],
                'themes.light' => ['required', 'array'],
                'themes.light.tokens' => ['required', 'array', 'max:256'],
                'themes.dark' => ['required', 'array'],
                'themes.dark.tokens' => ['required', 'array', 'max:256'],
                'themes.*.tokens.*.category' => ['required', 'string', 'max:32'],
                'themes.*.tokens.*.type' => ['required', Rule::in(['color', 'text', 'number', 'dimension'])],
                'themes.*.tokens.*.value' => ['required', 'string', 'max:255'],
                'components' => ['required', 'array', 'max:60'],
                'components.*.key' => ['required', 'string', 'alpha_dash:ascii', 'max:64'],
                'components.*.name' => ['required', 'string', 'max:100'],
                'components.*.description' => ['nullable', 'string', 'max:500'],
                'components.*.configuration' => ['nullable', 'array', 'max:40'],
                'navigation' => ['sometimes', 'array', 'max:24'],
                'navigation.*' => ['string', 'max:80'],
                'typography' => ['sometimes', 'array'],
                'typography.family' => ['sometimes', 'string', 'max:100'],
                'preview_copy' => ['sometimes', 'array', 'max:24'],
                'preview_copy.*' => ['string', 'max:1000'],
            ],
        );
        $documentation = $this->decodeAndValidateJson(
            $attributes['documentation_json'],
            'documentation_json',
            [
                'overview' => ['required', 'string', 'max:255'],
                'design_principles' => ['required', 'array', 'min:1', 'max:12'],
                'design_principles.*' => ['required', 'string', 'max:1000'],
                'tokens' => ['required', 'string', 'max:2000'],
                'components' => ['required', 'string', 'max:2000'],
                'direction' => ['required', 'string', 'max:500'],
                'license' => ['required', 'string', 'max:2000'],
            ],
        );

        unset($attributes['snapshot_json'], $attributes['documentation_json']);

        return compact('attributes', 'snapshot', 'documentation');
    }

    /**
     * @param  array<string, array<int, string|ValidationRule|InvokableRule>>  $rules
     * @return array<string, mixed>
     */
    private function decodeAndValidateJson(string $json, string $field, array $rules): array
    {
        try {
            $decoded = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages([$field => __('marketplace_admin.invalid_json')]);
        }

        if (! is_array($decoded)) {
            throw ValidationException::withMessages([$field => __('marketplace_admin.json_object_required')]);
        }

        return Validator::make($decoded, $rules)->validate();
    }

    /** @param array<string, string|int|bool|null> $metadata */
    private function recordActivity(
        User $actor,
        string $event,
        ?MarketplaceProduct $product = null,
        ?MarketplaceCategory $category = null,
        array $metadata = [],
    ): void {
        MarketplaceAdminActivity::query()->create([
            'actor_user_id' => $actor->getKey(),
            'product_id' => $product?->getKey(),
            'category_id' => $category?->getKey(),
            'event' => $event,
            'metadata' => $metadata,
        ]);
        $subject = $product ?? $category;
        $this->securityLogger->record(
            $actor,
            'admin.marketplace.'.$event,
            $subject === null ? null : $subject::class,
            $subject === null ? null : (int) $subject->getKey(),
            metadata: $metadata,
        );
    }

    /** @param array<string, mixed> $value */
    private function prettyJson(array $value): string
    {
        return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function defaultSnapshotJson(): string
    {
        return $this->prettyJson([
            'schema_version' => 1,
            'direction' => 'ltr',
            'themes' => [
                'light' => ['name' => 'Light', 'mode' => 'light', 'tokens' => [
                    'color.primary' => ['category' => 'color', 'type' => 'color', 'value' => '#315F86'],
                    'color.accent' => ['category' => 'color', 'type' => 'color', 'value' => '#D9FC79'],
                    'color.background' => ['category' => 'color', 'type' => 'color', 'value' => '#F8F9F7'],
                    'color.surface' => ['category' => 'color', 'type' => 'color', 'value' => '#FFFFFF'],
                    'color.foreground' => ['category' => 'color', 'type' => 'color', 'value' => '#171817'],
                    'color.muted' => ['category' => 'color', 'type' => 'color', 'value' => '#555B54'],
                    'color.border' => ['category' => 'color', 'type' => 'color', 'value' => '#E3E5E0'],
                ]],
                'dark' => ['name' => 'Dark', 'mode' => 'dark', 'tokens' => [
                    'color.primary' => ['category' => 'color', 'type' => 'color', 'value' => '#8EC2E8'],
                    'color.accent' => ['category' => 'color', 'type' => 'color', 'value' => '#D9FC79'],
                    'color.background' => ['category' => 'color', 'type' => 'color', 'value' => '#101110'],
                    'color.surface' => ['category' => 'color', 'type' => 'color', 'value' => '#191B19'],
                    'color.foreground' => ['category' => 'color', 'type' => 'color', 'value' => '#F0F1ED'],
                    'color.muted' => ['category' => 'color', 'type' => 'color', 'value' => '#B6BBB3'],
                    'color.border' => ['category' => 'color', 'type' => 'color', 'value' => '#30332F'],
                ]],
            ],
            'components' => [[
                'key' => 'button',
                'name' => 'Primary button',
                'description' => 'A visible primary action.',
                'configuration' => ['variant' => 'primary', 'height_px' => 44],
            ]],
        ]);
    }

    private function defaultDocumentationJson(): string
    {
        return $this->prettyJson([
            'overview' => 'A curated, versioned design system.',
            'design_principles' => ['Use semantic tokens consistently across themes.'],
            'tokens' => 'Use semantic color and typography tokens consistently.',
            'components' => 'Keep component behavior accessible and predictable.',
            'direction' => 'LTR preview.',
            'license' => 'No reuse license has been assigned.',
        ]);
    }
}
