<?php

namespace App\Http\Controllers;

use App\Models\BillingOrder;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceDownload;
use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductVersion;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceEntitlement;
use App\Support\Billing\EntitlementManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MarketplaceController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'access' => ['nullable', 'in:free,premium'],
            'sort' => ['nullable', 'in:featured,newest,name'],
            'saved' => ['nullable', 'in:1'],
        ]);

        $products = MarketplaceProduct::query()
            ->with('category')
            ->where('status', 'published')
            ->whereHas('category', fn ($category) => $category->where('is_active', true))
            ->when(isset($filters['q']) && trim($filters['q']) !== '', function ($query) use ($filters): void {
                $term = str_replace(['%', '_'], ['\\%', '\\_'], trim($filters['q']));
                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', '%'.$term.'%')
                        ->orWhere('tagline', 'like', '%'.$term.'%')
                        ->orWhere('description', 'like', '%'.$term.'%');
                });
            })
            ->when(isset($filters['category']), fn ($query) => $query->whereHas('category', fn ($category) => $category
                ->where('slug', $filters['category'])
                ->where('is_active', true)))
            ->when(isset($filters['access']), fn ($query) => $query->where('access_level', $filters['access']))
            ->when(($filters['saved'] ?? null) === '1', fn ($query) => $query->whereHas('favorites', fn ($favorites) => $favorites->where('users.id', $request->user()->getKey())))
            ->when(($filters['sort'] ?? 'featured') === 'newest', fn ($query) => $query->orderByDesc('published_at')->orderByDesc('id'))
            ->when(($filters['sort'] ?? 'featured') === 'name', fn ($query) => $query->orderBy('name')->orderBy('id'))
            ->when(($filters['sort'] ?? 'featured') === 'featured', fn ($query) => $query
                ->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id'))
            ->paginate(12)
            ->withQueryString();

        $categories = MarketplaceCategory::query()
            ->where('is_active', true)
            ->withCount(['products' => fn ($query) => $query->where('status', 'published')])
            ->orderBy('sort_order')
            ->get();
        $favoriteProductIds = $request->user()->favoriteMarketplaceProducts()
            ->pluck('marketplace_products.id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        return view('marketplace.index', compact('products', 'categories', 'filters', 'favoriteProductIds'));
    }

    public function show(Request $request, MarketplaceProduct $product): View
    {
        $this->ensurePublishedProductVisible($product);
        $version = MarketplaceProductVersion::query()
            ->where('product_id', $product->getKey())
            ->where('version', $product->current_version)
            ->with(['license', 'package'])
            ->first();
        abort_if($version === null, 404);
        $versionHistory = $product->versions()->get(['id', 'product_id', 'version', 'notes', 'published_at']);
        $snapshot = $version->snapshot;
        $lightTokens = $snapshot['themes']['light']['tokens'] ?? [];
        $darkTokens = $snapshot['themes']['dark']['tokens'] ?? [];
        $colors = [];

        foreach (['primary', 'accent', 'background', 'surface', 'foreground', 'muted', 'border'] as $token) {
            $colors[$token] = $this->safeColor($lightTokens['color.'.$token]['value'] ?? null, '#ffffff');
            $colors['dark_'.$token] = $this->safeColor($darkTokens['color.'.$token]['value'] ?? null, '#111827');
        }
        $workspace = $request->user()->currentWorkspace;
        $downloadOrder = $workspace instanceof Workspace ? $this->downloadableOrder($workspace, $product, $version) : null;
        $hasProductAccess = $workspace instanceof Workspace
            && app(EntitlementManager::class)->product($workspace, (int) $product->getKey());

        return view('marketplace.show', [
            'product' => $product,
            'version' => $version,
            'license' => $version->license,
            'versionHistory' => $versionHistory,
            'snapshot' => $snapshot,
            'documentation' => $version->documentation,
            'previewColors' => $colors,
            'previewDirection' => ($snapshot['direction'] ?? 'ltr') === 'rtl' ? 'rtl' : 'ltr',
            'previewProductClass' => match ($product->slug) {
                'axis' => 'market-preview--axis',
                'pure' => 'market-preview--pure',
                'nass' => 'market-preview--nass',
                default => 'market-preview--generic',
            },
            'isFavorite' => $request->user()->favoriteMarketplaceProducts()->whereKey($product->getKey())->exists(),
            'canPurchase' => $version->license !== null
                && $version->package !== null
                && ! $product->is_demo
                && $workspace instanceof Workspace
                && Gate::allows('update', $workspace)
                && ! $hasProductAccess,
            'downloadOrder' => $downloadOrder,
            'hasProductAccess' => $hasProductAccess,
        ]);
    }

    public function downloads(Request $request): View
    {
        [$user, $workspace] = $this->workspaceForRequest($request, 'view');
        $orders = BillingOrder::query()
            ->where('workspace_id', $workspace->getKey())
            ->where('kind', 'marketplace_product')
            ->where('status', 'paid')
            ->with(['marketplaceProduct', 'marketplaceProductVersion.package', 'marketplaceLicenseAcceptance.license'])
            ->latest('paid_at')
            ->limit(100)
            ->get();
        $orderIds = $orders->modelKeys();
        $validEntitlements = WorkspaceEntitlement::query()
            ->where('workspace_id', $workspace->getKey())
            ->where('source_type', 'billing_order')
            ->whereIn('source_id', $orderIds)
            ->whereNull('revoked_at')
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->get(['source_id', 'key'])
            ->mapWithKeys(static fn (WorkspaceEntitlement $entitlement): array => [(int) $entitlement->source_id => $entitlement->key]);
        $readyOrders = $orders->filter(fn (BillingOrder $order): bool => $validEntitlements->get((int) $order->getKey()) === 'marketplace.product.'.$order->marketplace_product_id
            && $this->orderHasValidFulfillmentSnapshot($order));
        $downloads = MarketplaceDownload::query()
            ->where('workspace_id', $workspace->getKey())
            ->with(['product', 'productVersion'])
            ->latest('requested_at')
            ->paginate(20, ['*'], 'history')
            ->withQueryString();

        return view('marketplace.downloads', compact('user', 'workspace', 'readyOrders', 'downloads'));
    }

    public function downloadOrder(Request $request, BillingOrder $billingOrder): StreamedResponse
    {
        [$user, $workspace] = $this->workspaceForRequest($request, 'view');
        $order = BillingOrder::query()
            ->whereKey($billingOrder->getKey())
            ->where('workspace_id', $workspace->getKey())
            ->with(['marketplaceProduct', 'marketplaceProductVersion.package', 'marketplaceLicenseAcceptance.license'])
            ->firstOrFail();
        abort_unless($order->kind === 'marketplace_product' && $order->status === 'paid', 404);
        abort_unless($order->marketplaceProduct !== null && $order->marketplaceProductVersion !== null, 404);
        abort_unless($this->orderHasValidFulfillmentSnapshot($order), 404);

        $product = $order->marketplaceProduct;
        $version = $order->marketplaceProductVersion;
        abort_unless((int) $version->getKey() === (int) $order->marketplace_product_version_id, 404);
        abort_unless(WorkspaceEntitlement::query()
            ->where('workspace_id', $workspace->getKey())
            ->where('key', 'marketplace.product.'.$product->getKey())
            ->where('source_type', 'billing_order')
            ->where('source_id', $order->getKey())
            ->whereNull('revoked_at')
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists(), 403);

        $acceptance = $order->marketplaceLicenseAcceptance;
        $license = $acceptance?->license;
        $package = $version->package;
        abort_unless($acceptance !== null && $license !== null && $package !== null, 404);
        abort_unless((int) $acceptance->workspace_id === (int) $workspace->getKey()
            && (int) $acceptance->product_id === (int) $product->getKey()
            && (int) $acceptance->product_version_id === (int) $version->getKey()
            && (int) $acceptance->license_id === (int) $license->getKey()
            && hash_equals((string) $acceptance->terms_sha256, (string) $license->terms_sha256)
            && hash_equals((string) data_get($order->snapshot, 'license.terms_sha256', ''), (string) $license->terms_sha256), 403);
        abort_unless((int) $package->product_id === (int) $product->getKey()
            && (int) $package->product_version_id === (int) $version->getKey()
            && (int) data_get($order->snapshot, 'package.id', 0) === (int) $package->getKey()
            && hash_equals((string) data_get($order->snapshot, 'package.sha256', ''), (string) $package->sha256), 404);
        abort_unless($package->disk === 'marketplace_packages', 404);

        $disk = Storage::disk($package->disk);
        abort_unless($disk->exists($package->path), 404);

        $filename = $product->slug.'-v'.$version->version.'.zip';
        $response = $disk->download($package->path, $filename, [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);

        MarketplaceDownload::query()->create([
            'billing_order_id' => $order->getKey(),
            'workspace_id' => $workspace->getKey(),
            'user_id' => $user->getKey(),
            'product_id' => $product->getKey(),
            'product_version_id' => $version->getKey(),
            'license_id' => $license->getKey(),
            'package_id' => $package->getKey(),
            'package_sha256' => $package->sha256,
            'requested_at' => now(),
        ]);

        return $response;
    }

    public function favorite(Request $request, MarketplaceProduct $product): RedirectResponse
    {
        $this->ensurePublishedProductVisible($product);
        $request->user()->favoriteMarketplaceProducts()->syncWithoutDetaching([$product->getKey()]);

        return back()->with('status', __('marketplace.saved_confirmation'));
    }

    public function unfavorite(Request $request, MarketplaceProduct $product): RedirectResponse
    {
        $this->ensurePublishedProductVisible($product);
        $request->user()->favoriteMarketplaceProducts()->detach($product->getKey());

        return back()->with('status', __('marketplace.removed_confirmation'));
    }

    private function safeColor(mixed $value, string $fallback): string
    {
        return is_string($value) && preg_match('/\A#[a-fA-F0-9]{3,8}\z/', $value) === 1
            ? $value
            : $fallback;
    }

    private function ensurePublishedProductVisible(MarketplaceProduct $product): void
    {
        $product->loadMissing('category');
        abort_unless($product->status === 'published' && $product->category?->is_active === true, 404);
    }

    private function downloadableOrder(Workspace $workspace, MarketplaceProduct $product, MarketplaceProductVersion $version): ?BillingOrder
    {
        $orders = BillingOrder::query()
            ->where('workspace_id', $workspace->getKey())
            ->where('marketplace_product_id', $product->getKey())
            ->where('marketplace_product_version_id', $version->getKey())
            ->where('kind', 'marketplace_product')
            ->where('status', 'paid')
            ->with(['marketplaceProductVersion.package', 'marketplaceLicenseAcceptance.license'])
            ->get();

        foreach ($orders as $order) {
            if ($this->orderHasValidFulfillmentSnapshot($order)
                && WorkspaceEntitlement::query()
                    ->where('workspace_id', $workspace->getKey())
                    ->where('key', 'marketplace.product.'.$product->getKey())
                    ->where('source_type', 'billing_order')
                    ->where('source_id', $order->getKey())
                    ->whereNull('revoked_at')
                    ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                    ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                    ->exists()) {
                return $order;
            }
        }

        return null;
    }

    private function orderHasValidFulfillmentSnapshot(BillingOrder $order): bool
    {
        $acceptance = $order->marketplaceLicenseAcceptance;
        $license = $acceptance?->license;
        $version = $order->marketplaceProductVersion;
        $package = $version?->package;

        return $acceptance !== null
            && $license !== null
            && $package !== null
            && (int) $acceptance->billing_order_id === (int) $order->getKey()
            && (int) $acceptance->workspace_id === (int) $order->workspace_id
            && (int) $acceptance->product_id === (int) $order->marketplace_product_id
            && (int) $acceptance->product_version_id === (int) $order->marketplace_product_version_id
            && (int) $acceptance->license_id === (int) $license->getKey()
            && (int) $license->product_id === (int) $order->marketplace_product_id
            && (int) $license->product_version_id === (int) $order->marketplace_product_version_id
            && (int) $package->product_id === (int) $order->marketplace_product_id
            && (int) $package->product_version_id === (int) $order->marketplace_product_version_id
            && (int) $package->getKey() === (int) data_get($order->snapshot, 'package.id', 0)
            && hash_equals(hash('sha256', (string) $license->terms), (string) $license->terms_sha256)
            && hash_equals((string) $acceptance->terms_sha256, (string) $license->terms_sha256)
            && hash_equals((string) data_get($order->snapshot, 'license.terms_sha256', ''), (string) $license->terms_sha256)
            && hash_equals((string) data_get($order->snapshot, 'package.sha256', ''), (string) $package->sha256);
    }

    /** @return array{User, Workspace} */
    private function workspaceForRequest(Request $request, string $ability): array
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->currentWorkspace instanceof Workspace, 404);
        $workspace = $user->currentWorkspace;
        Gate::authorize($ability, $workspace);

        return [$user, $workspace];
    }
}
