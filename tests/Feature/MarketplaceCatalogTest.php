<?php

use App\Actions\Workspaces\CreatePersonalWorkspace;
use App\Models\BillingOrder;
use App\Models\MarketplaceAdminActivity;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceDownload;
use App\Models\MarketplaceLicenseAcceptance;
use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductLicense;
use App\Models\MarketplaceProductPackage;
use App\Models\MarketplaceProductVersion;
use App\Models\PlatformSecurityEvent;
use App\Models\User;
use App\Models\WorkspaceEntitlement;
use Database\Seeders\MarketplaceDemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

test('the marketplace catalog requires a verified account', function () {
    $this->get(route('marketplace.index'))->assertRedirect(route('login'));
});

test('unverified accounts cannot access the catalog and Arabic locale sets RTL page direction', function () {
    $unverified = User::factory()->unverified()->create();
    $this->actingAs($unverified)->get(route('marketplace.index'))->assertRedirect(route('verification.notice'));

    $arabicUser = User::factory()->create(['locale' => 'ar']);
    $this->actingAs($arabicUser)
        ->get(route('marketplace.index'))
        ->assertOk()
        ->assertSee('lang="ar"', false)
        ->assertSee('dir="rtl"', false)
        ->assertSee('السوق');
});

test('the curated catalog lists the three original demonstrations and filters published products', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(MarketplaceDemoSeeder::class)->run();

    $category = MarketplaceCategory::query()->where('slug', 'saas-dashboards')->firstOrFail();
    MarketplaceProduct::query()->create([
        'category_id' => $category->getKey(),
        'slug' => 'internal-draft',
        'name' => 'Internal draft',
        'tagline' => 'Not published',
        'description' => 'This item must not appear in the customer catalog.',
        'access_level' => 'premium',
        'price_cents' => 1200,
        'status' => 'draft',
        'is_demo' => false,
        'snapshot' => ['themes' => [], 'components' => []],
        'documentation' => [],
    ]);

    $this->get(route('marketplace.index'))
        ->assertOk()
        ->assertSee('AXIS')
        ->assertSee('PURE')
        ->assertSee('NASS')
        ->assertSee('FORMIQ demo')
        ->assertDontSee('Internal draft')
        ->assertSee('Products with a published private package and license can be downloaded');

    $this->get(route('marketplace.index', ['category' => 'arabic-business']))
        ->assertOk()
        ->assertSee('NASS')
        ->assertDontSee('AXIS');

    $this->get(route('marketplace.index', ['q' => 'beauty']))
        ->assertOk()
        ->assertSee('PURE')
        ->assertDontSee('NASS');

    $this->get(route('marketplace.index', ['sort' => 'name']))
        ->assertOk()
        ->assertSeeInOrder(['AXIS', 'NASS', 'PURE']);

    $this->get(route('marketplace.index', ['access' => 'premium']))
        ->assertOk()
        ->assertSee('No design systems match these filters');
});

test('demo detail pages render real token and component snapshots and an interactive theme preview', function () {
    $this->actingAs(User::factory()->create());
    app(MarketplaceDemoSeeder::class)->run();

    $this->get(route('marketplace.show', 'axis'))
        ->assertOk()
        ->assertSee('Explore the design system')
        ->assertSee('color.primary')
        ->assertSee('#4F46E5')
        ->assertSee('Typography specimen')
        ->assertSee('Button and input')
        ->assertSee('Initial FORMIQ demonstration release.')
        ->assertSee('x-on:market-theme.window', false)
        ->assertSee('market-preview--axis', false)
        ->assertSee('No reuse license, purchase, download, or customer entitlement has been issued');

    $this->get(route('marketplace.show', 'nass'))
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('نظرة عامة على الأعمال')
        ->assertSee('This original demo preview is rendered right to left.');
});

test('unpublished products and missing current versions are not exposed', function () {
    $this->actingAs(User::factory()->create());
    app(MarketplaceDemoSeeder::class)->run();
    $product = MarketplaceProduct::query()->where('slug', 'axis')->firstOrFail();

    $product->forceFill(['status' => 'draft'])->save();
    $this->get(route('marketplace.show', 'axis'))->assertNotFound();

    $product->forceFill(['status' => 'published', 'current_version' => 99])->save();
    $this->get(route('marketplace.show', 'axis'))->assertNotFound();

    $product->forceFill(['current_version' => 1])->save();
    $product->category()->update(['is_active' => false]);
    $this->get(route('marketplace.show', 'axis'))->assertNotFound();
    $this->get(route('marketplace.index'))->assertDontSee('AXIS');
});

test('preview colors are validated before being placed into CSS custom properties', function () {
    $this->actingAs(User::factory()->create());
    app(MarketplaceDemoSeeder::class)->run();
    $product = MarketplaceProduct::query()->where('slug', 'axis')->firstOrFail();
    $version = $product->versions()->where('version', 1)->firstOrFail();
    $snapshot = $version->snapshot;
    $snapshot['themes']['light']['tokens']['color.primary']['value'] = '#fff;--unsafe:yes';
    $version->forceFill(['snapshot' => $snapshot])->save();

    $this->get(route('marketplace.show', 'axis'))
        ->assertOk()
        ->assertSee('--market-primary: #ffffff', false)
        ->assertDontSee('--market-primary: #fff;--unsafe:yes', false);
});

test('demo seeding is idempotent and does not create customer purchases', function () {
    app(MarketplaceDemoSeeder::class)->run();
    app(MarketplaceDemoSeeder::class)->run();

    expect(MarketplaceCategory::query()->count())->toBe(3)
        ->and(MarketplaceProduct::query()->count())->toBe(3)
        ->and(MarketplaceProductVersion::query()->count())->toBe(3)
        ->and(MarketplaceProduct::query()->where('is_demo', true)->count())->toBe(3);

    expect(Schema::hasTable('purchases'))->toBeFalse()
        ->and(Schema::hasTable('marketplace_downloads'))->toBeTrue()
        ->and(MarketplaceDownload::query()->count())->toBe(0);
});

test('favorites are private to each user and support idempotent save and remove actions', function () {
    app(MarketplaceDemoSeeder::class)->run();
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $product = MarketplaceProduct::query()->where('slug', 'axis')->firstOrFail();

    $this->actingAs($owner)->put(route('marketplace.favorite', $product))->assertRedirect();
    $this->put(route('marketplace.favorite', $product))->assertRedirect();

    expect($owner->favoriteMarketplaceProducts()->count())->toBe(1);

    $this->actingAs($otherUser)
        ->get(route('marketplace.index', ['saved' => 1]))
        ->assertOk()
        ->assertSee('You have not saved any marketplace systems yet.')
        ->assertDontSee('AXIS');

    $this->actingAs($owner)
        ->get(route('marketplace.index', ['saved' => 1]))
        ->assertOk()
        ->assertSee('AXIS');

    $this->delete(route('marketplace.unfavorite', $product))->assertRedirect();
    expect($owner->favoriteMarketplaceProducts()->count())->toBe(0);
});

test('marketplace administration requires an explicitly configured verified administrator', function () {
    $administrator = User::factory()->create();
    config(['admin.platform_emails' => []]);

    $this->actingAs($administrator)->get(route('marketplace.admin.index'))->assertForbidden();
    $this->get(route('marketplace.admin.downloads'))->assertForbidden();

    config(['admin.platform_emails' => [strtolower($administrator->email)]]);
    $this->get(route('marketplace.admin.index'))
        ->assertOk()
        ->assertSee('Marketplace administration')
        ->assertSee('Categories')
        ->assertSee('Recent changes');
    $this->get(route('marketplace.admin.downloads'))->assertOk()->assertSee('Download requests');
});

test('marketplace admins manage categories and version product drafts through publish and archive', function () {
    app(MarketplaceDemoSeeder::class)->run();
    Storage::fake('marketplace_packages');
    $administrator = User::factory()->create();
    config(['admin.platform_emails' => [strtolower($administrator->email)]]);
    $this->actingAs($administrator);

    $this->post(route('marketplace.admin.categories.store'), [
        'slug' => 'admin-managed',
        'name' => 'Admin managed',
        'description' => 'Created through the platform admin.',
        'sort_order' => 40,
    ])->assertRedirect();

    $category = MarketplaceCategory::query()->where('slug', 'admin-managed')->firstOrFail();
    expect(MarketplaceAdminActivity::query()->where('event', 'category.created')->exists())->toBeTrue();

    $this->put(route('marketplace.admin.categories.update', $category), [
        'slug' => 'admin-managed',
        'name' => 'Admin managed updated',
        'description' => 'Updated by the platform admin.',
        'sort_order' => 41,
        'is_active' => '1',
    ])->assertRedirect();
    $category->refresh();
    expect($category->name)->toBe('Admin managed updated')
        ->and($category->is_active)->toBeTrue();

    $axis = MarketplaceProduct::query()->where('slug', 'axis')->firstOrFail();
    $snapshotJson = json_encode($axis->snapshot, JSON_THROW_ON_ERROR);
    $documentationJson = json_encode($axis->documentation, JSON_THROW_ON_ERROR);
    $productData = [
        'category_id' => $category->getKey(),
        'slug' => 'admin-system',
        'name' => 'Admin system',
        'tagline' => 'An administrator curated product.',
        'description' => 'A complete draft product for marketplace release tests.',
        'access_level' => 'free',
        'price_cents' => 0,
        'sort_order' => 20,
        'is_featured' => 1,
        'snapshot_json' => $snapshotJson,
        'documentation_json' => $documentationJson,
    ];

    $this->post(route('marketplace.admin.products.store'), $productData)
        ->assertRedirect(route('marketplace.admin.products.edit', 'admin-system'));
    $product = MarketplaceProduct::query()->where('slug', 'admin-system')->firstOrFail();
    expect($product->status)->toBe('draft')
        ->and($product->versions()->count())->toBe(0);

    $this->get(route('marketplace.admin.products.edit', $product))
        ->assertOk()
        ->assertSee('Design-system snapshot')
        ->assertSee('schema_version');

    $license = [
        'license_identifier' => 'FORMIQ-TEST',
        'license_name' => 'Test workspace license',
        'license_version' => '1.0',
        'license_terms' => 'Use this package for the licensed workspace only.',
    ];
    $this->post(route('marketplace.admin.products.publish', $product), ['release_notes' => 'First release.', ...$license])
        ->assertRedirect(route('marketplace.admin.products.edit', $product));
    $product->refresh();
    expect($product->status)->toBe('published')
        ->and($product->current_version)->toBe(1)
        ->and($product->versions()->count())->toBe(1)
        ->and($product->versions()->firstOrFail()->license->terms_sha256)->toBe(hash('sha256', $license['license_terms']));

    $version = $product->versions()->where('version', 1)->firstOrFail();
    $nonAdmin = User::factory()->create();
    $this->actingAs($nonAdmin)->post(route('marketplace.admin.versions.package.store', $version), [
        'package' => UploadedFile::fake()->create('forbidden.zip', 8, 'application/zip'),
    ])->assertForbidden();
    $this->actingAs($administrator);
    $this->post(route('marketplace.admin.versions.package.store', $version), [
        'package' => UploadedFile::fake()->create('admin-system.zip', 12, 'application/zip'),
    ])->assertRedirect();
    $version->refresh()->load('package');
    expect($version->package)->not->toBeNull()
        ->and(Storage::disk('marketplace_packages')->exists($version->package->path))->toBeTrue()
        ->and(PlatformSecurityEvent::query()->where('event', 'admin.marketplace.package.uploaded')->sole()->metadata['version'])->toBe(1);

    $this->get(route('marketplace.show', $product))->assertOk()->assertSee('Admin system');

    $this->put(route('marketplace.admin.products.update', $product), [
        ...$productData,
        'slug' => $product->slug,
        'name' => 'Admin system revised',
    ])->assertRedirect(route('marketplace.admin.products.edit', $product));
    $product->refresh();
    expect($product->status)->toBe('draft');
    $this->get(route('marketplace.show', $product))->assertNotFound();

    $updatedLicense = [...$license, 'license_version' => '2.0', 'license_terms' => 'Second release license terms.'];
    $this->post(route('marketplace.admin.products.publish', $product), ['release_notes' => 'Second release.', ...$updatedLicense])
        ->assertRedirect(route('marketplace.admin.products.edit', $product));
    $product->refresh();
    expect($product->current_version)->toBe(2)
        ->and($product->versions()->count())->toBe(2)
        ->and($product->versions()->where('version', 1)->firstOrFail()->license->terms)->toBe($license['license_terms'])
        ->and($product->versions()->where('version', 2)->firstOrFail()->license->terms)->toBe($updatedLicense['license_terms']);

    $this->post(route('marketplace.admin.products.archive', $product))->assertRedirect();
    $product->refresh();
    expect($product->status)->toBe('archived')
        ->and(MarketplaceAdminActivity::query()->where('product_id', $product->getKey())->count())->toBe(6);

    $this->from(route('marketplace.admin.index'))
        ->delete(route('marketplace.admin.categories.destroy', $category))
        ->assertSessionHasErrors('category');

    $this->post(route('marketplace.admin.categories.store'), [
        'slug' => 'unused-category',
        'name' => 'Unused category',
        'description' => 'Safe to remove.',
        'sort_order' => 99,
    ])->assertRedirect();
    $emptyCategory = MarketplaceCategory::query()->where('slug', 'unused-category')->firstOrFail();
    $this->delete(route('marketplace.admin.categories.destroy', $emptyCategory))->assertRedirect();
    expect(MarketplaceCategory::query()->whereKey($emptyCategory->getKey())->exists())->toBeFalse();

    expect(MarketplaceAdminActivity::query()->where('event', 'product.published')->count())->toBe(2)
        ->and(MarketplaceAdminActivity::query()->where('event', 'product.archived')->count())->toBe(1);
});

test('marketplace product content validation rejects invalid JSON and demo edits are forbidden', function () {
    app(MarketplaceDemoSeeder::class)->run();
    $administrator = User::factory()->create();
    config(['admin.platform_emails' => [strtolower($administrator->email)]]);
    $this->actingAs($administrator);
    $category = MarketplaceCategory::query()->where('slug', 'saas-dashboards')->firstOrFail();
    $demo = MarketplaceProduct::query()->where('slug', 'axis')->firstOrFail();

    $this->get(route('marketplace.admin.products.edit', $demo))
        ->assertOk()
        ->assertSee('Curated demo is read only');

    $this->put(route('marketplace.admin.products.update', $demo), [])->assertForbidden();

    $validSnapshot = json_encode($demo->snapshot, JSON_THROW_ON_ERROR);
    $validDocumentation = json_encode($demo->documentation, JSON_THROW_ON_ERROR);
    $payload = [
        'category_id' => $category->getKey(),
        'slug' => 'invalid-system',
        'name' => 'Invalid system',
        'tagline' => 'Invalid structured input.',
        'description' => 'This request should not be persisted.',
        'access_level' => 'free',
        'price_cents' => 0,
        'sort_order' => 10,
        'snapshot_json' => '{not json',
        'documentation_json' => $validDocumentation,
    ];

    $this->from(route('marketplace.admin.products.create'))
        ->post(route('marketplace.admin.products.store'), $payload)
        ->assertSessionHasErrors('snapshot_json');

    $this->from(route('marketplace.admin.products.create'))
        ->post(route('marketplace.admin.products.store'), [...$payload, 'snapshot_json' => $validSnapshot, 'documentation_json' => '{not json'])
        ->assertSessionHasErrors('documentation_json');

    expect(MarketplaceProduct::query()->where('slug', 'invalid-system')->exists())->toBeFalse();
});

test('a free package requires current license acceptance and is downloaded privately with workspace history', function () {
    app(MarketplaceDemoSeeder::class)->run();
    Storage::fake('marketplace_packages');
    $product = MarketplaceProduct::query()->where('slug', 'axis')->firstOrFail();
    $product->forceFill(['is_demo' => false, 'access_level' => 'free', 'price_cents' => 0])->save();
    $version = $product->versions()->where('version', 1)->firstOrFail();
    $terms = "FORMIQ test license\nUse within the purchasing workspace.";
    $license = MarketplaceProductLicense::query()->create([
        'product_id' => $product->getKey(),
        'product_version_id' => $version->getKey(),
        'identifier' => 'FORMIQ-TEST',
        'name' => 'Workspace test license',
        'version_label' => '1.0',
        'terms' => $terms,
        'terms_sha256' => hash('sha256', $terms),
    ]);
    $path = 'products/'.$product->getKey().'/versions/'.$version->getKey().'/test-package.zip';
    $bytes = "PK\x03\x04 private package fixture";
    Storage::disk('marketplace_packages')->put($path, $bytes);
    MarketplaceProductPackage::query()->create([
        'product_id' => $product->getKey(),
        'product_version_id' => $version->getKey(),
        'disk' => 'marketplace_packages',
        'path' => $path,
        'size_bytes' => strlen($bytes),
        'sha256' => hash('sha256', $bytes),
    ]);

    $owner = User::factory()->create();
    $workspace = app(CreatePersonalWorkspace::class)->handle($owner);
    $this->actingAs($owner)
        ->get(route('marketplace.show', $product))
        ->assertOk()
        ->assertSee($terms)
        ->assertSee('I have read and accept Workspace test license for this workspace order.');

    $this->from(route('marketplace.show', $product))
        ->post(route('marketplace.orders.store', $product), [
            'idempotency_key' => (string) Str::uuid(),
            'license_hash' => str_repeat('0', 64),
            'accept_license' => '1',
        ])
        ->assertSessionHasErrors('license');
    expect(BillingOrder::query()->count())->toBe(0);

    $this->post(route('marketplace.orders.store', $product), [
        'idempotency_key' => (string) Str::uuid(),
        'license_hash' => $license->terms_sha256,
        'accept_license' => '1',
    ])->assertRedirect(route('marketplace.downloads'));

    $order = BillingOrder::query()->sole();
    expect($order->status)->toBe('paid')
        ->and($order->amount_minor)->toBe(0)
        ->and(MarketplaceLicenseAcceptance::query()->count())->toBe(1)
        ->and($order->marketplaceLicenseAcceptance->terms_sha256)->toBe($license->terms_sha256)
        ->and(WorkspaceEntitlement::query()->where('workspace_id', $workspace->getKey())->where('key', 'marketplace.product.'.$product->getKey())->exists())->toBeTrue();

    $this->get(route('marketplace.downloads'))->assertOk()->assertSee('AXIS')->assertSee('Ready packages');
    $this->get(route('marketplace.orders.download', $order))
        ->assertOk()
        ->assertDownload('axis-v1.zip')
        ->assertHeader('Content-Type', 'application/zip')
        ->assertHeader('Cache-Control', 'max-age=0, no-store, private')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect(MarketplaceDownload::query()->count())->toBe(1)
        ->and(MarketplaceDownload::query()->sole()->package_sha256)->toBe(hash('sha256', $bytes));

    $license->forceFill(['terms' => $terms.' Changed after acceptance.'])->save();
    $this->get(route('marketplace.orders.download', $order))->assertNotFound();
    $license->forceFill(['terms' => $terms])->save();
    $otherUser = User::factory()->create();
    $this->actingAs($otherUser)->get(route('marketplace.orders.download', $order))->assertNotFound();
    expect(MarketplaceDownload::query()->count())->toBe(1);
});
