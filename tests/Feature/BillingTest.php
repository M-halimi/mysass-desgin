<?php

use App\Actions\Workspaces\CreatePersonalWorkspace;
use App\Enums\WorkspaceRole;
use App\Models\BillingOrder;
use App\Models\BillingPlan;
use App\Models\ManualPaymentRecord;
use App\Models\MarketplaceDownload;
use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductLicense;
use App\Models\MarketplaceProductPackage;
use App\Models\PlatformAdminActivity;
use App\Models\PlatformSecurityEvent;
use App\Models\User;
use App\Models\WorkspaceCreditTransaction;
use App\Models\WorkspaceSubscription;
use App\Support\Billing\BillingManager;
use App\Support\Billing\EntitlementManager;
use Database\Seeders\MarketplaceDemoSeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->workspace = app(CreatePersonalWorkspace::class)->handle($this->owner);
    $this->freePlan = BillingPlan::query()->where('key', 'free')->firstOrFail();
});

function billingPaidPlan(array $attributes = []): BillingPlan
{
    return BillingPlan::query()->create($attributes + [
        'key' => 'pro-'.Str::lower(Str::random(8)),
        'name' => 'Pro',
        'description' => 'Paid workspace plan.',
        'billing_interval' => 'monthly',
        'price_minor' => 9900,
        'currency' => 'MAD',
        'credits' => 50,
        'is_active' => true,
        'is_default' => false,
        'sort_order' => 10,
    ]);
}

function billingAdmin(): User
{
    $administrator = User::factory()->create();
    config(['admin.platform_emails' => [strtolower($administrator->email)]]);

    return $administrator;
}

test('billing pages require workspace access and only workspace managers can order', function () {
    $this->get(route('billing.index'))->assertRedirect(route('login'));

    $viewer = User::factory()->create();
    $this->workspace->memberships()->create([
        'user_id' => $viewer->getKey(),
        'role' => WorkspaceRole::ClientViewer,
        'joined_at' => now(),
    ]);
    $viewer->forceFill(['current_workspace_id' => $this->workspace->getKey()])->save();

    $this->actingAs($viewer)
        ->get(route('billing.index'))
        ->assertOk()
        ->assertSee('Plans and billing');

    $this->post(route('billing.plans.orders.store', $this->freePlan), ['idempotency_key' => (string) Str::uuid()])
        ->assertForbidden();
});

test('new workspaces receive the default free plan without a payment record', function () {
    $subscription = WorkspaceSubscription::query()->sole();

    expect($subscription->billing_plan_id)->toBe($this->freePlan->getKey())
        ->and($subscription->status)->toBe('active')
        ->and($subscription->plan_snapshot['key'])->toBe('free')
        ->and($subscription->current_period_end)->toBeNull()
        ->and(BillingOrder::query()->count())->toBe(0)
        ->and(ManualPaymentRecord::query()->count())->toBe(0);

    $this->actingAs($this->owner)
        ->post(route('billing.plans.orders.store', $this->freePlan), ['idempotency_key' => (string) Str::uuid()])
        ->assertSessionHasErrors('plan');
});

test('paid plan payment stays locked until an administrator verifies an exact manual record', function () {
    $plan = billingPaidPlan(['credits' => 125]);
    $plan->entitlements()->createMany([
        ['key' => 'exports', 'value' => true],
        ['key' => 'projects.max', 'value' => 8],
    ]);

    $this->actingAs($this->owner)
        ->post(route('billing.plans.orders.store', $plan), ['idempotency_key' => $orderKey = (string) Str::uuid()])
        ->assertRedirect(route('billing.index'));

    $order = BillingOrder::query()->sole();
    $subscription = WorkspaceSubscription::query()->where('billing_plan_id', $plan->getKey())->sole();
    expect($order->status)->toBe('pending_payment')
        ->and($order->snapshot['entitlements'])->toBe(['exports' => true, 'projects.max' => 8])
        ->and($subscription->status)->toBe('pending_payment')
        ->and(app(EntitlementManager::class)->has($this->workspace, 'exports'))->toBeFalse()
        ->and($this->workspace->creditAccount)->toBeNull();

    $this->post(route('billing.orders.manual-payments.store', $order), [
        'method' => 'bank_transfer',
        'reference' => 'bank-confirmation-1042',
        'idempotency_key' => $paymentKey = (string) Str::uuid(),
    ])->assertRedirect(route('billing.index'));

    $payment = ManualPaymentRecord::query()->sole();
    expect($payment->status)->toBe('pending')
        ->and($payment->amount_minor)->toBe(9900)
        ->and($payment->currency)->toBe('MAD')
        ->and(app(EntitlementManager::class)->has($this->workspace, 'exports'))->toBeFalse();

    $administrator = billingAdmin();
    $this->actingAs($administrator)
        ->patch(route('admin.billing.payments.review', $payment), ['decision' => 'verify'])
        ->assertRedirect();

    $order->refresh();
    $subscription->refresh();
    $payment->refresh();
    expect($order->status)->toBe('paid')
        ->and($subscription->status)->toBe('active')
        ->and($subscription->plan_snapshot['entitlements'])->toBe(['exports' => true, 'projects.max' => 8])
        ->and($payment->status)->toBe('verified')
        ->and($this->workspace->fresh()->creditAccount->balance)->toBe(125)
        ->and($this->workspace->creditTransactions()->count())->toBe(1)
        ->and(app(EntitlementManager::class)->has($this->workspace, 'exports'))->toBeTrue()
        ->and(app(EntitlementManager::class)->has($this->workspace, 'projects.max'))->toBeTrue();

    $plan->entitlements()->where('key', 'exports')->update(['value' => json_encode(false, JSON_THROW_ON_ERROR)]);
    expect($subscription->fresh()->plan_snapshot['entitlements']['exports'])->toBeTrue();

    $this->actingAs($administrator)
        ->patch(route('admin.billing.payments.review', $payment), ['decision' => 'verify'])
        ->assertSessionHasErrors('payment');

    expect(PlatformAdminActivity::query()->where('event', 'billing.manual_payment_verified')->sole()->metadata)
        ->not->toHaveKey('reference');
    expect(PlatformSecurityEvent::query()->where('event', 'admin.billing.manual_payment.verified')->sole()->metadata)
        ->toMatchArray(['status' => 'verified'])
        ->not->toHaveKey('reference');

    $this->assertDatabaseHas('billing_orders', ['idempotency_key' => $orderKey, 'status' => 'paid']);
    $this->assertDatabaseHas('manual_payment_records', ['idempotency_key' => $paymentKey, 'status' => 'verified']);
});

test('pending orders are unique per target and idempotency keys cannot change payment details', function () {
    $plan = billingPaidPlan();
    $this->actingAs($this->owner)
        ->post(route('billing.plans.orders.store', $plan), ['idempotency_key' => (string) Str::uuid()])
        ->assertRedirect();
    $order = BillingOrder::query()->sole();

    $this->post(route('billing.plans.orders.store', $plan), ['idempotency_key' => (string) Str::uuid()])
        ->assertSessionHasErrors('plan');

    $paymentKey = (string) Str::uuid();
    $this->post(route('billing.orders.manual-payments.store', $order), [
        'method' => 'bank_transfer', 'reference' => 'transfer-a', 'idempotency_key' => $paymentKey,
    ])->assertRedirect();

    $this->post(route('billing.orders.manual-payments.store', $order), [
        'method' => 'cash', 'reference' => 'transfer-a', 'idempotency_key' => $paymentKey,
    ])->assertSessionHasErrors('idempotency_key');

    expect(ManualPaymentRecord::query()->count())->toBe(1);
});

test('renewal terms do not change an active subscription until the renewal payment is verified', function () {
    $plan = billingPaidPlan(['credits' => 50]);
    $plan->entitlements()->create(['key' => 'exports', 'value' => true]);
    $this->actingAs($this->owner)
        ->post(route('billing.plans.orders.store', $plan), ['idempotency_key' => (string) Str::uuid()]);
    $firstOrder = BillingOrder::query()->sole();
    $this->post(route('billing.orders.manual-payments.store', $firstOrder), [
        'method' => 'bank_transfer', 'reference' => 'first-transfer', 'idempotency_key' => (string) Str::uuid(),
    ]);
    $firstPayment = ManualPaymentRecord::query()->sole();
    $administrator = billingAdmin();
    $this->actingAs($administrator)->patch(route('admin.billing.payments.review', $firstPayment), ['decision' => 'verify']);

    $subscription = WorkspaceSubscription::query()->where('billing_plan_id', $plan->getKey())->sole();
    $firstPeriodEnd = $subscription->current_period_end;
    $plan->update(['price_minor' => 11000, 'credits' => 20]);
    $plan->entitlements()->where('key', 'exports')->update(['value' => json_encode(false, JSON_THROW_ON_ERROR)]);

    $this->actingAs($this->owner)
        ->post(route('billing.plans.orders.store', $plan), ['idempotency_key' => (string) Str::uuid()]);
    $renewal = BillingOrder::query()->where('status', 'pending_payment')->sole();
    expect($renewal->workspace_subscription_id)->toBe($subscription->getKey())
        ->and($subscription->fresh()->plan_snapshot['entitlements']['exports'])->toBeTrue()
        ->and($this->workspace->fresh()->creditAccount->balance)->toBe(50)
        ->and(app(EntitlementManager::class)->has($this->workspace, 'exports'))->toBeTrue();

    $this->post(route('billing.orders.manual-payments.store', $renewal), [
        'method' => 'cash', 'reference' => 'renewal-receipt', 'idempotency_key' => (string) Str::uuid(),
    ]);
    $renewalPayment = ManualPaymentRecord::query()->latest('id')->firstOrFail();
    $this->actingAs($administrator)
        ->patch(route('admin.billing.payments.review', $renewalPayment), ['decision' => 'verify']);

    expect($subscription->fresh()->plan_snapshot['entitlements']['exports'])->toBeFalse()
        ->and($subscription->fresh()->current_period_end->greaterThan($firstPeriodEnd))->toBeTrue()
        ->and($this->workspace->fresh()->creditAccount->balance)->toBe(70)
        ->and(app(EntitlementManager::class)->has($this->workspace, 'exports'))->toBeFalse();
});

test('a rejected payment can be resubmitted and a second pending payment is blocked', function () {
    $plan = billingPaidPlan();
    $this->actingAs($this->owner)
        ->post(route('billing.plans.orders.store', $plan), ['idempotency_key' => (string) Str::uuid()]);
    $order = BillingOrder::query()->sole();
    $submit = fn (string $key) => $this->post(route('billing.orders.manual-payments.store', $order), [
        'method' => 'cash', 'reference' => 'receipt-22', 'idempotency_key' => $key,
    ]);

    $submit((string) Str::uuid())->assertRedirect();
    $firstPayment = ManualPaymentRecord::query()->sole();
    $administrator = billingAdmin();

    $this->actingAs($administrator)
        ->patch(route('admin.billing.payments.review', $firstPayment), ['decision' => 'reject'])
        ->assertRedirect();

    $this->actingAs($this->owner);
    $submit((string) Str::uuid())->assertRedirect();
    expect(ManualPaymentRecord::query()->count())->toBe(2)
        ->and(ManualPaymentRecord::query()->where('status', 'pending')->count())->toBe(1)
        ->and($order->fresh()->status)->toBe('pending_payment')
        ->and($this->workspace->creditAccount)->toBeNull();
});

test('verified marketplace orders grant a workspace scoped product entitlement', function () {
    app(MarketplaceDemoSeeder::class)->run();
    $product = MarketplaceProduct::query()->where('slug', 'axis')->firstOrFail();
    $product->forceFill(['is_demo' => false, 'access_level' => 'premium', 'price_cents' => 2450])->save();
    $version = $product->versions()->where('version', 1)->firstOrFail();
    $terms = 'Use the package in one workspace.';
    $license = MarketplaceProductLicense::query()->create([
        'product_id' => $product->getKey(),
        'product_version_id' => $version->getKey(),
        'identifier' => 'FORMIQ-TEST',
        'name' => 'Test workspace license',
        'version_label' => '1.0',
        'terms' => $terms,
        'terms_sha256' => hash('sha256', $terms),
    ]);
    Storage::fake('marketplace_packages');
    $path = 'products/'.$product->getKey().'/versions/'.$version->getKey().'/package.zip';
    Storage::disk('marketplace_packages')->put($path, "PK\x03\x04 test package");
    MarketplaceProductPackage::query()->create([
        'product_id' => $product->getKey(),
        'product_version_id' => $version->getKey(),
        'disk' => 'marketplace_packages',
        'path' => $path,
        'size_bytes' => 18,
        'sha256' => hash('sha256', "PK\x03\x04 test package"),
    ]);
    $this->actingAs($this->owner)
        ->post(route('marketplace.orders.store', $product), [
            'idempotency_key' => (string) Str::uuid(),
            'license_hash' => $license->terms_sha256,
            'accept_license' => '1',
        ])
        ->assertRedirect(route('billing.index'));

    $order = BillingOrder::query()->sole();
    expect($order->amount_minor)->toBe(2450)
        ->and($order->snapshot['version'])->toBe(1)
        ->and($order->snapshot['license']['terms'])->toBe($terms)
        ->and($order->marketplaceLicenseAcceptance->terms_sha256)->toBe($license->terms_sha256)
        ->and(app(EntitlementManager::class)->product($this->workspace, (int) $product->getKey()))->toBeFalse();
    $this->get(route('marketplace.orders.download', $order))->assertNotFound();

    $this->post(route('billing.orders.manual-payments.store', $order), [
        'method' => 'mobile_wallet', 'reference' => null, 'idempotency_key' => (string) Str::uuid(),
    ])->assertRedirect();
    $payment = ManualPaymentRecord::query()->sole();
    $administrator = billingAdmin();
    $this->actingAs($administrator)
        ->patch(route('admin.billing.payments.review', $payment), ['decision' => 'verify'])
        ->assertRedirect();

    expect(app(EntitlementManager::class)->product($this->workspace, (int) $product->getKey()))->toBeTrue()
        ->and($this->workspace->billingEntitlements()->count())->toBe(1)
        ->and($this->workspace->billingEntitlements()->sole()->value)->toBe([
            'product_id' => $product->getKey(), 'version' => 1, 'order_id' => $order->getKey(),
        ]);
    $this->actingAs($this->owner)
        ->get(route('marketplace.orders.download', $order))
        ->assertOk()
        ->assertDownload('axis-v1.zip');
    expect(MarketplaceDownload::query()->count())->toBe(1);
});

test('credit ledger is atomic, idempotent, bounded, and cannot debit below zero', function () {
    $billing = app(BillingManager::class);
    $first = $billing->adjustCredits($this->workspace, 100, 'promotional_grant', $grantKey = (string) Str::uuid(), $this->owner);
    $replayed = $billing->adjustCredits($this->workspace, 100, 'promotional_grant', $grantKey, $this->owner);

    expect($replayed->getKey())->toBe($first->getKey())
        ->and($this->workspace->creditAccount()->firstOrFail()->balance)->toBe(100)
        ->and(WorkspaceCreditTransaction::query()->count())->toBe(1);

    expect(fn () => $billing->adjustCredits($this->workspace, 90, 'promotional_grant', $grantKey, $this->owner))
        ->toThrow(ValidationException::class);
    expect(fn () => $billing->adjustCredits($this->workspace, -101, 'usage_debit', (string) Str::uuid()))
        ->toThrow(ValidationException::class);
    expect(fn () => $billing->adjustCredits($this->workspace, 1000001, 'promotional_grant', (string) Str::uuid()))
        ->toThrow(ValidationException::class);

    $debit = $billing->adjustCredits($this->workspace, -30, 'usage_debit', (string) Str::uuid());
    expect($debit->balance_after)->toBe(70)
        ->and($this->workspace->creditAccount()->firstOrFail()->balance)->toBe(70)
        ->and(WorkspaceCreditTransaction::query()->count())->toBe(2);
});

test('only platform administrators can manage billing and the default plan stays free', function () {
    config(['admin.platform_emails' => []]);
    $this->actingAs($this->owner)->get(route('admin.billing.index'))->assertForbidden();

    $administrator = billingAdmin();
    $this->actingAs($administrator)->get(route('admin.billing.index'))->assertOk()->assertSee('Manual payments');

    $this->put(route('admin.billing.plans.update', $this->freePlan), [
        'key' => $this->freePlan->key,
        'name' => 'Free',
        'billing_interval' => 'monthly',
        'price_minor' => 100,
        'currency' => 'MAD',
        'credits' => 0,
        'is_active' => '1',
        'sort_order' => 0,
        'entitlements_json' => '{}',
    ])->assertSessionHasErrors('billing_interval');

    $this->post(route('admin.billing.plans.store'), [
        'key' => 'team',
        'name' => 'Team',
        'billing_interval' => 'monthly',
        'price_minor' => 2400,
        'currency' => 'MAD',
        'credits' => 15,
        'is_active' => '1',
        'sort_order' => 20,
        'entitlements_json' => '{}',
    ])->assertRedirect();

    expect(BillingPlan::query()->where('key', 'team')->sole()->entitlements()->count())->toBe(0);
});

test('billing page hides payment references from customers and renders French and Arabic', function () {
    $plan = billingPaidPlan();
    $this->actingAs($this->owner)->post(route('billing.plans.orders.store', $plan), ['idempotency_key' => (string) Str::uuid()]);
    $order = BillingOrder::query()->sole();
    $this->post(route('billing.orders.manual-payments.store', $order), [
        'method' => 'bank_transfer', 'reference' => 'private-reference-991', 'idempotency_key' => (string) Str::uuid(),
    ]);

    $this->get(route('billing.index'))->assertOk()->assertDontSee('private-reference-991');

    $this->owner->forceFill(['locale' => 'fr'])->save();
    $this->get(route('billing.index'))->assertOk()->assertSee('Offres et facturation');

    $this->owner->forceFill(['locale' => 'ar'])->save();
    $this->get(route('billing.index'))
        ->assertOk()
        ->assertSee('lang="ar"', false)
        ->assertSee('dir="rtl"', false)
        ->assertSee('الباقات والفوترة');
});
