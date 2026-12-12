<?php

namespace App\Support\Billing;

use App\Models\BillingOrder;
use App\Models\BillingPlan;
use App\Models\ManualPaymentRecord;
use App\Models\MarketplaceLicenseAcceptance;
use App\Models\MarketplaceProduct;
use App\Models\PlatformAdminActivity;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceCreditAccount;
use App\Models\WorkspaceCreditTransaction;
use App\Models\WorkspaceSubscription;
use App\Support\Admin\PlatformSecurityLogger;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BillingManager
{
    public function __construct(
        private readonly EntitlementManager $entitlements,
        private readonly PlatformSecurityLogger $securityLogger,
    ) {}

    public function assignDefaultFreePlan(Workspace $workspace, User $actor): WorkspaceSubscription
    {
        return DB::transaction(function () use ($workspace, $actor): WorkspaceSubscription {
            $lockedWorkspace = Workspace::query()->whereKey($workspace->getKey())->lockForUpdate()->firstOrFail();
            $activeSubscription = $lockedWorkspace->billingSubscriptions()
                ->where('status', 'active')
                ->where(fn ($query) => $query->whereNull('current_period_end')->orWhere('current_period_end', '>', now()))
                ->lockForUpdate()
                ->first();

            if ($activeSubscription !== null) {
                return $activeSubscription;
            }

            $plan = BillingPlan::query()
                ->where('is_default', true)
                ->where('is_active', true)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($plan->billing_interval === 'free' && $plan->price_minor === 0, 409);

            $now = CarbonImmutable::now();
            $subscription = WorkspaceSubscription::query()->create([
                'workspace_id' => $lockedWorkspace->getKey(),
                'billing_plan_id' => $plan->getKey(),
                'created_by_user_id' => $actor->getKey(),
                'plan_snapshot' => $this->planSnapshot($plan),
                'status' => 'active',
                'starts_at' => $now,
                'current_period_start' => $now,
            ]);

            $lockedWorkspace->activities()->create([
                'actor_user_id' => $actor->getKey(),
                'event' => 'billing.default_free_plan_assigned',
                'subject_type' => WorkspaceSubscription::class,
                'subject_id' => $subscription->getKey(),
                'created_at' => $now,
            ]);

            return $subscription;
        }, attempts: 3);
    }

    public function createPlanOrder(Workspace $workspace, User $user, BillingPlan $plan, string $idempotencyKey): BillingOrder
    {
        return DB::transaction(function () use ($workspace, $user, $plan, $idempotencyKey): BillingOrder {
            $existing = BillingOrder::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                $this->ensureMatchingOrder($existing, (int) $workspace->getKey(), 'plan_subscription', (int) $plan->getKey());

                return $existing;
            }

            $lockedWorkspace = Workspace::query()->whereKey($workspace->getKey())->lockForUpdate()->firstOrFail();
            $existing = BillingOrder::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                $this->ensureMatchingOrder($existing, (int) $lockedWorkspace->getKey(), 'plan_subscription', (int) $plan->getKey());

                return $existing;
            }

            $lockedPlan = BillingPlan::query()->whereKey($plan->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($lockedPlan->is_active, 404);

            $activeSubscription = WorkspaceSubscription::query()
                ->where('workspace_id', $lockedWorkspace->getKey())
                ->where('billing_plan_id', $lockedPlan->getKey())
                ->where('status', 'active')
                ->where(fn ($query) => $query->whereNull('current_period_end')->orWhere('current_period_end', '>', now()))
                ->lockForUpdate()
                ->first();

            if ($lockedPlan->billing_interval === 'free' && $activeSubscription !== null) {
                throw ValidationException::withMessages(['plan' => __('billing.plan_already_active')]);
            }

            if (BillingOrder::query()
                ->where('workspace_id', $lockedWorkspace->getKey())
                ->where('billing_plan_id', $lockedPlan->getKey())
                ->where('kind', 'plan_subscription')
                ->where('status', 'pending_payment')
                ->exists()) {
                throw ValidationException::withMessages(['plan' => __('billing.plan_order_pending')]);
            }

            if ($activeSubscription !== null) {
                $subscription = $activeSubscription;
            } else {
                $subscription = WorkspaceSubscription::query()->create([
                    'workspace_id' => $lockedWorkspace->getKey(),
                    'billing_plan_id' => $lockedPlan->getKey(),
                    'created_by_user_id' => $user->getKey(),
                    'plan_snapshot' => $this->planSnapshot($lockedPlan),
                    'status' => 'pending_payment',
                ]);
            }

            $isFree = $lockedPlan->price_minor === 0;
            if (($lockedPlan->billing_interval === 'free') !== $isFree) {
                throw ValidationException::withMessages(['plan' => __('billing.plan_price_interval_invalid')]);
            }

            $order = BillingOrder::query()->create([
                'workspace_id' => $lockedWorkspace->getKey(),
                'created_by_user_id' => $user->getKey(),
                'billing_plan_id' => $lockedPlan->getKey(),
                'workspace_subscription_id' => $subscription->getKey(),
                'kind' => 'plan_subscription',
                'status' => $isFree ? 'paid' : 'pending_payment',
                'amount_minor' => $lockedPlan->price_minor,
                'currency' => $lockedPlan->currency,
                'snapshot' => $this->planSnapshot($lockedPlan),
                'idempotency_key' => $idempotencyKey,
                'placed_at' => now(),
                'paid_at' => $isFree ? now() : null,
            ]);

            if ($isFree) {
                $this->fulfillPlanOrder($order, $user);
            }

            return $order->refresh();
        }, attempts: 3);
    }

    public function createProductOrder(
        Workspace $workspace,
        User $user,
        MarketplaceProduct $product,
        string $idempotencyKey,
        string $acceptedLicenseHash,
    ): BillingOrder {
        return DB::transaction(function () use ($workspace, $user, $product, $idempotencyKey, $acceptedLicenseHash): BillingOrder {
            $existing = BillingOrder::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                $this->ensureMatchingOrder($existing, (int) $workspace->getKey(), 'marketplace_product', (int) $product->getKey(), $acceptedLicenseHash);

                return $existing;
            }

            $lockedWorkspace = Workspace::query()->whereKey($workspace->getKey())->lockForUpdate()->firstOrFail();
            $existing = BillingOrder::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                $this->ensureMatchingOrder($existing, (int) $lockedWorkspace->getKey(), 'marketplace_product', (int) $product->getKey(), $acceptedLicenseHash);

                return $existing;
            }

            $lockedProduct = MarketplaceProduct::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            $lockedProduct->loadMissing('category');
            abort_unless($lockedProduct->status === 'published' && $lockedProduct->category?->is_active === true && ! $lockedProduct->is_demo, 404);
            if (($lockedProduct->access_level === 'premium' && $lockedProduct->price_cents < 1)
                || ($lockedProduct->access_level === 'free' && $lockedProduct->price_cents !== 0)) {
                throw ValidationException::withMessages(['product' => __('billing.product_price_invalid')]);
            }

            if ($this->entitlements->product($lockedWorkspace, (int) $lockedProduct->getKey())) {
                throw ValidationException::withMessages(['product' => __('billing.product_already_owned')]);
            }

            if ($lockedProduct->price_cents > 0 && BillingOrder::query()
                ->where('workspace_id', $lockedWorkspace->getKey())
                ->where('marketplace_product_id', $lockedProduct->getKey())
                ->where('kind', 'marketplace_product')
                ->where('status', 'pending_payment')
                ->exists()) {
                throw ValidationException::withMessages(['product' => __('billing.product_order_pending')]);
            }

            $version = $lockedProduct->versions()->where('version', $lockedProduct->current_version)->firstOrFail();
            $license = $version->license()->lockForUpdate()->first();
            $package = $version->package()->lockForUpdate()->first();
            if ($license === null || $package === null || $package->disk !== 'marketplace_packages'
                || ! Storage::disk('marketplace_packages')->exists($package->path)) {
                throw ValidationException::withMessages(['product' => __('billing.product_fulfillment_unavailable')]);
            }
            if (! hash_equals(hash('sha256', (string) $license->terms), (string) $license->terms_sha256)
                || ! hash_equals((string) $license->terms_sha256, $acceptedLicenseHash)) {
                throw ValidationException::withMessages(['license' => __('billing.license_changed')]);
            }

            $currency = strtoupper((string) config('billing.default_currency', 'MAD'));
            $isFree = $lockedProduct->price_cents === 0;
            $order = BillingOrder::query()->create([
                'workspace_id' => $lockedWorkspace->getKey(),
                'created_by_user_id' => $user->getKey(),
                'marketplace_product_id' => $lockedProduct->getKey(),
                'marketplace_product_version_id' => $version->getKey(),
                'kind' => 'marketplace_product',
                'status' => $isFree ? 'paid' : 'pending_payment',
                'amount_minor' => $lockedProduct->price_cents,
                'currency' => $currency,
                'snapshot' => [
                    'product_id' => $lockedProduct->getKey(),
                    'slug' => $lockedProduct->slug,
                    'name' => $lockedProduct->name,
                    'version' => $version->version,
                    'price_minor' => $lockedProduct->price_cents,
                    'currency' => $currency,
                    'license' => [
                        'id' => $license->getKey(),
                        'identifier' => $license->identifier,
                        'name' => $license->name,
                        'version' => $license->version_label,
                        'terms' => $license->terms,
                        'terms_sha256' => $license->terms_sha256,
                    ],
                    'package' => [
                        'id' => $package->getKey(),
                        'sha256' => $package->sha256,
                        'size_bytes' => $package->size_bytes,
                    ],
                ],
                'idempotency_key' => $idempotencyKey,
                'placed_at' => now(),
                'paid_at' => $isFree ? now() : null,
            ]);

            MarketplaceLicenseAcceptance::query()->create([
                'billing_order_id' => $order->getKey(),
                'workspace_id' => $lockedWorkspace->getKey(),
                'user_id' => $user->getKey(),
                'product_id' => $lockedProduct->getKey(),
                'product_version_id' => $version->getKey(),
                'license_id' => $license->getKey(),
                'terms_sha256' => $license->terms_sha256,
                'accepted_at' => now(),
            ]);

            if ($isFree) {
                $this->fulfillProductOrder($order, $user);
            }

            return $order->refresh();
        }, attempts: 3);
    }

    public function submitManualPayment(
        Workspace $workspace,
        User $user,
        BillingOrder $billingOrder,
        string $method,
        ?string $reference,
        string $idempotencyKey,
    ): ManualPaymentRecord {
        return DB::transaction(function () use ($workspace, $user, $billingOrder, $method, $reference, $idempotencyKey): ManualPaymentRecord {
            $existing = ManualPaymentRecord::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                if ((int) $existing->billing_order_id !== (int) $billingOrder->getKey()
                    || (int) $existing->submitted_by_user_id !== (int) $user->getKey()
                    || $existing->method !== $method
                    || $existing->reference !== $reference) {
                    throw ValidationException::withMessages(['idempotency_key' => __('billing.idempotency_conflict')]);
                }

                return $existing;
            }

            $order = BillingOrder::query()->whereKey($billingOrder->getKey())->lockForUpdate()->firstOrFail();
            $existing = ManualPaymentRecord::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                if ((int) $existing->billing_order_id !== (int) $order->getKey()
                    || (int) $existing->submitted_by_user_id !== (int) $user->getKey()
                    || $existing->method !== $method
                    || $existing->reference !== $reference) {
                    throw ValidationException::withMessages(['idempotency_key' => __('billing.idempotency_conflict')]);
                }

                return $existing;
            }

            abort_unless($order->workspace_id === $workspace->getKey(), 404);
            abort_unless($order->status === 'pending_payment' && $order->amount_minor > 0, 422);

            if ($order->manualPayments()->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['payment' => __('billing.payment_already_pending')]);
            }

            return ManualPaymentRecord::query()->create([
                'billing_order_id' => $order->getKey(),
                'submitted_by_user_id' => $user->getKey(),
                'amount_minor' => $order->amount_minor,
                'currency' => $order->currency,
                'method' => $method,
                'reference' => $reference,
                'status' => 'pending',
                'idempotency_key' => $idempotencyKey,
            ]);
        }, attempts: 3);
    }

    public function reviewManualPayment(ManualPaymentRecord $manualPayment, User $reviewer, bool $approve): ManualPaymentRecord
    {
        return DB::transaction(function () use ($manualPayment, $reviewer, $approve): ManualPaymentRecord {
            $payment = ManualPaymentRecord::query()->whereKey($manualPayment->getKey())->lockForUpdate()->firstOrFail();
            $order = BillingOrder::query()->whereKey($payment->billing_order_id)->lockForUpdate()->firstOrFail();

            if ($payment->status !== 'pending') {
                throw ValidationException::withMessages(['payment' => __('billing.payment_already_reviewed')]);
            }

            if ($approve && ($order->status !== 'pending_payment'
                || $payment->amount_minor !== $order->amount_minor
                || $payment->currency !== $order->currency)) {
                throw ValidationException::withMessages(['payment' => __('billing.payment_order_mismatch')]);
            }

            $status = $approve ? 'verified' : 'rejected';
            $payment->update([
                'status' => $status,
                'reviewed_by_user_id' => $reviewer->getKey(),
                'reviewed_at' => now(),
            ]);

            if ($approve) {
                $order->update(['status' => 'paid', 'paid_at' => now()]);
                if ($order->kind === 'plan_subscription') {
                    $this->fulfillPlanOrder($order, $reviewer);
                } elseif ($order->kind === 'marketplace_product') {
                    $this->fulfillProductOrder($order, $reviewer);
                }
            }

            PlatformAdminActivity::query()->create([
                'actor_user_id' => $reviewer->getKey(),
                'event' => 'billing.manual_payment_'.$status,
                'subject_type' => 'manual_payment_record',
                'subject_id' => $payment->getKey(),
                'metadata' => [
                    'order_id' => $order->getKey(),
                    'payment_id' => $payment->getKey(),
                    'status' => $status,
                    'amount_minor' => $payment->amount_minor,
                    'currency' => $payment->currency,
                ],
            ]);
            $this->securityLogger->record(
                $reviewer,
                'admin.billing.manual_payment.'.$status,
                ManualPaymentRecord::class,
                (int) $payment->getKey(),
                $order->workspace_id === null ? null : (int) $order->workspace_id,
                ['order_id' => (int) $order->getKey(), 'status' => $status],
            );

            return $payment->refresh();
        }, attempts: 3);
    }

    /** @param array<string, mixed> $metadata */
    public function adjustCredits(
        Workspace $workspace,
        int $amountDelta,
        string $reason,
        string $idempotencyKey,
        ?User $actor = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        array $metadata = [],
    ): WorkspaceCreditTransaction {
        return DB::transaction(function () use ($workspace, $amountDelta, $reason, $idempotencyKey, $actor, $referenceType, $referenceId, $metadata): WorkspaceCreditTransaction {
            $lockedWorkspace = Workspace::query()->whereKey($workspace->getKey())->lockForUpdate()->firstOrFail();
            $existing = WorkspaceCreditTransaction::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                if ((int) $existing->workspace_id !== (int) $lockedWorkspace->getKey()
                    || (int) $existing->amount_delta !== $amountDelta
                    || $existing->reason !== $reason
                    || $existing->reference_type !== $referenceType
                    || ($existing->reference_id === null ? null : (int) $existing->reference_id) !== $referenceId
                    || ($existing->metadata ?? []) != $metadata) {
                    throw ValidationException::withMessages(['idempotency_key' => __('billing.idempotency_conflict')]);
                }

                return $existing;
            }

            $limit = (int) config('billing.maximum_credit_adjustment', 1000000);
            if ($amountDelta === 0 || abs($amountDelta) > $limit) {
                throw ValidationException::withMessages(['amount_delta' => __('billing.credit_adjustment_invalid')]);
            }

            $account = WorkspaceCreditAccount::query()->firstOrCreate(
                ['workspace_id' => $lockedWorkspace->getKey()],
                ['balance' => 0],
            );
            $account = WorkspaceCreditAccount::query()->whereKey($account->getKey())->lockForUpdate()->firstOrFail();
            $newBalance = $account->balance + $amountDelta;

            if ($newBalance < 0) {
                throw ValidationException::withMessages(['amount_delta' => __('billing.insufficient_credits')]);
            }

            if ($newBalance > PHP_INT_MAX) {
                throw ValidationException::withMessages(['amount_delta' => __('billing.credit_balance_too_large')]);
            }

            $account->update(['balance' => $newBalance]);

            $creditTransaction = WorkspaceCreditTransaction::query()->create([
                'workspace_credit_account_id' => $account->getKey(),
                'workspace_id' => $lockedWorkspace->getKey(),
                'actor_user_id' => $actor?->getKey(),
                'amount_delta' => $amountDelta,
                'balance_after' => $newBalance,
                'reason' => $reason,
                'idempotency_key' => $idempotencyKey,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'metadata' => $metadata === [] ? null : $metadata,
            ]);

            if ($actor !== null) {
                $this->securityLogger->record(
                    $actor,
                    'admin.billing.credits.adjusted',
                    WorkspaceCreditTransaction::class,
                    (int) $creditTransaction->getKey(),
                    (int) $lockedWorkspace->getKey(),
                    ['amount_delta' => $amountDelta, 'reason' => $reason],
                );
            }

            return $creditTransaction;
        }, attempts: 3);
    }

    private function fulfillPlanOrder(BillingOrder $order, User $actor): void
    {
        $subscription = WorkspaceSubscription::query()->whereKey($order->workspace_subscription_id)->lockForUpdate()->firstOrFail();
        $workspace = Workspace::query()->whereKey($order->workspace_id)->lockForUpdate()->firstOrFail();
        $now = CarbonImmutable::now();
        $interval = $order->snapshot['billing_interval'];

        if ($subscription->status !== 'active') {
            WorkspaceSubscription::query()
                ->where('workspace_id', $workspace->getKey())
                ->where('status', 'active')
                ->where('id', '!=', $subscription->getKey())
                ->lockForUpdate()
                ->get()
                ->each(fn (WorkspaceSubscription $active) => $active->update([
                    'status' => 'superseded',
                    'current_period_end' => $now,
                ]));
        }

        $periodStart = $subscription->status === 'active' && $subscription->current_period_end !== null
            ? CarbonImmutable::instance($subscription->current_period_end)->max($now)
            : $now;
        $periodEnd = match ($interval) {
            'monthly' => $periodStart->addMonthNoOverflow(),
            'yearly' => $periodStart->addYearNoOverflow(),
            default => null,
        };

        $subscription->update([
            'status' => 'active',
            'plan_snapshot' => $order->snapshot,
            'starts_at' => $subscription->starts_at ?? $periodStart,
            'current_period_start' => $periodStart,
            'current_period_end' => $periodEnd,
            'cancelled_at' => null,
        ]);

        $credits = (int) ($order->snapshot['credits'] ?? 0);
        if ($credits > 0) {
            $this->adjustCredits(
                $workspace,
                $credits,
                'plan_credit_grant',
                'billing-order:'.$order->getKey().':plan-credits',
                $actor,
                'billing_order',
                (int) $order->getKey(),
            );
        }
    }

    private function fulfillProductOrder(BillingOrder $order, User $actor): void
    {
        $workspace = Workspace::query()->whereKey($order->workspace_id)->lockForUpdate()->firstOrFail();
        $productId = (int) ($order->snapshot['product_id'] ?? $order->marketplace_product_id);
        $this->entitlements->grant(
            $workspace,
            'marketplace.product.'.$productId,
            ['product_id' => $productId, 'version' => (int) $order->snapshot['version'], 'order_id' => $order->getKey()],
            'billing_order',
            (int) $order->getKey(),
            'billing-order:'.$order->getKey().':marketplace-product:'.$productId,
            $actor,
        );
    }

    /** @return array<string, mixed> */
    private function planSnapshot(BillingPlan $plan): array
    {
        $entitlements = $plan->entitlements()
            ->get(['key', 'value'])
            ->mapWithKeys(fn ($entitlement): array => [(string) $entitlement->key => $entitlement->value])
            ->all();

        return [
            'plan_id' => $plan->getKey(),
            'key' => $plan->key,
            'name' => $plan->name,
            'billing_interval' => $plan->billing_interval,
            'price_minor' => $plan->price_minor,
            'currency' => $plan->currency,
            'credits' => $plan->credits,
            'entitlements' => $entitlements,
        ];
    }

    private function ensureMatchingOrder(BillingOrder $order, int $workspaceId, string $kind, int $targetId, ?string $acceptedLicenseHash = null): void
    {
        $sameTarget = $kind === 'plan_subscription'
            ? $order->billing_plan_id === $targetId
            : $order->marketplace_product_id === $targetId;

        $sameLicense = $acceptedLicenseHash === null
            || hash_equals((string) data_get($order->snapshot, 'license.terms_sha256', ''), $acceptedLicenseHash);

        if ((int) $order->workspace_id !== $workspaceId || $order->kind !== $kind || ! $sameTarget || ! $sameLicense) {
            throw ValidationException::withMessages(['idempotency_key' => __('billing.idempotency_conflict')]);
        }
    }
}
