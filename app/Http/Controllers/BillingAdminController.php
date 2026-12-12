<?php

namespace App\Http\Controllers;

use App\Models\BillingPlan;
use App\Models\ManualPaymentRecord;
use App\Models\Workspace;
use App\Support\Admin\PlatformSecurityLogger;
use App\Support\Billing\BillingManager;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BillingAdminController extends Controller
{
    public function __construct(private readonly PlatformSecurityLogger $securityLogger) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'payment_status' => ['nullable', 'in:pending,verified,rejected'],
            'order_status' => ['nullable', 'in:pending_payment,paid,cancelled'],
        ]);
        $term = trim((string) ($filters['q'] ?? ''));
        $payments = ManualPaymentRecord::query()
            ->with(['order.workspace', 'order.plan', 'order.marketplaceProduct', 'submitter'])
            ->when(isset($filters['payment_status']), fn ($query) => $query->where('status', $filters['payment_status']))
            ->when($term !== '', function ($query) use ($term): void {
                $escaped = str_replace(['%', '_'], ['\\%', '\\_'], $term);
                $query->whereHas('order', fn ($order) => $order->where('id', ctype_digit($term) ? (int) $term : -1)
                    ->orWhereHas('workspace', fn ($workspace) => $workspace->where('name', 'like', '%'.$escaped.'%')));
            })
            ->latest()
            ->paginate(15, ['*'], 'payments')
            ->withQueryString();
        $orders = DB::table('billing_orders')
            ->leftJoin('workspaces', 'workspaces.id', '=', 'billing_orders.workspace_id')
            ->leftJoin('billing_plans', 'billing_plans.id', '=', 'billing_orders.billing_plan_id')
            ->leftJoin('marketplace_products', 'marketplace_products.id', '=', 'billing_orders.marketplace_product_id')
            ->select(['billing_orders.id', 'billing_orders.kind', 'billing_orders.status', 'billing_orders.amount_minor', 'billing_orders.currency', 'billing_orders.placed_at', 'workspaces.name as workspace_name', 'billing_plans.name as plan_name', 'marketplace_products.name as product_name'])
            ->when(isset($filters['order_status']), fn (Builder $query) => $query->where('billing_orders.status', $filters['order_status']))
            ->when($term !== '', function (Builder $query) use ($term): void {
                $escaped = str_replace(['%', '_'], ['\\%', '\\_'], $term);
                $query->where(function (Builder $query) use ($term, $escaped): void {
                    if (ctype_digit($term)) {
                        $query->where('billing_orders.id', (int) $term);
                    }
                    $query->orWhere('workspaces.name', 'like', '%'.$escaped.'%')
                        ->orWhere('marketplace_products.name', 'like', '%'.$escaped.'%')
                        ->orWhere('billing_plans.name', 'like', '%'.$escaped.'%');
                });
            })
            ->orderByDesc('billing_orders.placed_at')
            ->paginate(15, ['*'], 'orders')
            ->withQueryString();
        $plans = BillingPlan::query()->withCount(['orders', 'subscriptions'])->with('entitlements')->orderBy('sort_order')->orderBy('id')->get();
        $subscriptions = DB::table('workspace_subscriptions')
            ->leftJoin('workspaces', 'workspaces.id', '=', 'workspace_subscriptions.workspace_id')
            ->leftJoin('billing_plans', 'billing_plans.id', '=', 'workspace_subscriptions.billing_plan_id')
            ->select(['workspace_subscriptions.id', 'workspace_subscriptions.status', 'workspace_subscriptions.starts_at', 'workspace_subscriptions.current_period_end', 'workspaces.name as workspace_name', 'billing_plans.name as plan_name'])
            ->latest('workspace_subscriptions.created_at')
            ->paginate(15, ['*'], 'subscriptions')
            ->withQueryString();
        $workspaces = Workspace::query()->orderBy('name')->get(['id', 'name']);
        $metrics = [
            'plans' => BillingPlan::query()->count(),
            'pending_payments' => ManualPaymentRecord::query()->where('status', 'pending')->count(),
            'verified_payments' => ManualPaymentRecord::query()->where('status', 'verified')->count(),
            'orders' => DB::table('billing_orders')->count(),
            'subscriptions' => DB::table('workspace_subscriptions')->count(),
        ];

        return view('admin.billing', compact('filters', 'payments', 'orders', 'plans', 'subscriptions', 'workspaces', 'metrics'));
    }

    public function storePlan(Request $request): RedirectResponse
    {
        Gate::authorize('access-admin');
        $data = $this->validatedPlan($request);
        $key = $data['key'];
        $entitlements = $data['entitlements_json'];
        unset($data['key'], $data['entitlements_json']);

        DB::transaction(function () use ($request, $data, $key, $entitlements): void {
            $plan = BillingPlan::query()->create($data + ['key' => $key, 'is_default' => false]);
            $this->replaceEntitlements($plan, $entitlements);
            $this->securityLogger->record(
                $request->user(),
                'admin.billing_plan.created',
                BillingPlan::class,
                (int) $plan->getKey(),
                metadata: ['key' => $key, 'price_minor' => (int) $plan->price_minor, 'currency' => (string) $plan->currency],
            );
        });

        return back()->with('status', __('billing.plan_created'));
    }

    public function updatePlan(Request $request, BillingPlan $plan): RedirectResponse
    {
        Gate::authorize('access-admin');
        $data = $this->validatedPlan($request, $plan);
        $entitlements = $data['entitlements_json'];
        unset($data['key'], $data['entitlements_json']);
        if ($plan->is_default && ! $data['is_active']) {
            throw ValidationException::withMessages(['is_active' => __('billing.default_plan_must_remain_active')]);
        }

        DB::transaction(function () use ($request, $data, $plan, $entitlements): void {
            $lockedPlan = BillingPlan::query()->whereKey($plan->getKey())->lockForUpdate()->firstOrFail();
            $lockedPlan->update($data);
            $this->replaceEntitlements($lockedPlan, $entitlements);
            $this->securityLogger->record(
                $request->user(),
                'admin.billing_plan.updated',
                BillingPlan::class,
                (int) $lockedPlan->getKey(),
                metadata: ['key' => (string) $lockedPlan->key, 'price_minor' => (int) $lockedPlan->price_minor, 'currency' => (string) $lockedPlan->currency, 'is_active' => (bool) $lockedPlan->is_active],
            );
        }, attempts: 3);

        return back()->with('status', __('billing.plan_updated'));
    }

    public function reviewPayment(Request $request, ManualPaymentRecord $manualPayment, BillingManager $billing): RedirectResponse
    {
        Gate::authorize('access-admin');
        $data = $request->validate(['decision' => ['required', Rule::in(['verify', 'reject'])]]);
        $billing->reviewManualPayment($manualPayment, $request->user(), $data['decision'] === 'verify');

        return back()->with('status', $data['decision'] === 'verify' ? __('billing.payment_verified') : __('billing.payment_rejected'));
    }

    public function adjustCredits(Request $request, BillingManager $billing): RedirectResponse
    {
        Gate::authorize('access-admin');
        $data = $request->validate([
            'workspace_id' => ['required', 'integer', 'exists:workspaces,id'],
            'amount_delta' => ['required', 'integer', 'min:-1000000', 'max:1000000', 'not_in:0'],
            'reason' => ['required', Rule::in(['manual_adjustment', 'promotional_grant'])],
            'idempotency_key' => ['required', 'uuid'],
        ]);
        $workspace = Workspace::query()->whereKey($data['workspace_id'])->firstOrFail();
        $billing->adjustCredits($workspace, (int) $data['amount_delta'], $data['reason'], $data['idempotency_key'], $request->user());

        return back()->with('status', __('billing.credits_adjusted'));
    }

    /** @return array<string, mixed> */
    private function validatedPlan(Request $request, ?BillingPlan $plan = null): array
    {
        $intervals = config('billing.intervals', []);
        $data = $request->validate([
            'key' => [$plan === null ? 'required' : 'sometimes', 'string', 'max:64', 'regex:/^[a-z0-9][a-z0-9_-]*$/', Rule::unique('billing_plans', 'key')->ignore($plan?->getKey())],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'billing_interval' => ['required', Rule::in(is_array($intervals) ? $intervals : [])],
            'price_minor' => ['required', 'integer', 'min:0', 'max:100000000000'],
            'currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/'],
            'credits' => ['required', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'entitlements_json' => ['nullable', 'string', 'json', 'max:10000'],
        ]);

        $isFree = $data['billing_interval'] === 'free';
        if ($isFree !== ((int) $data['price_minor'] === 0)) {
            throw ValidationException::withMessages(['price_minor' => __('billing.plan_price_interval_invalid')]);
        }
        if ($plan?->is_default && ! $isFree) {
            throw ValidationException::withMessages(['billing_interval' => __('billing.default_plan_must_remain_free')]);
        }

        $entitlements = $this->decodeEntitlements($data['entitlements_json'] ?? null);
        $data['entitlements_json'] = $entitlements;

        return $data;
    }

    /** @return array<string, bool|int|string> */
    private function decodeEntitlements(?string $json): array
    {
        if ($json === null || trim($json) === '') {
            return [];
        }

        $decoded = json_decode($json);
        if (! $decoded instanceof \stdClass) {
            throw ValidationException::withMessages(['entitlements_json' => __('billing.entitlements_object_required')]);
        }
        $values = (array) $decoded;

        foreach ($values as $key => $value) {
            if (! is_string($key)
                || preg_match('/\A[a-z][a-z0-9_.-]{0,99}\z/', $key) !== 1
                || (! is_bool($value) && ! is_int($value) && ! is_string($value))
                || (is_int($value) && ($value < 0 || $value > 1000000))
                || (is_string($value) && mb_strlen($value) > 120)) {
                throw ValidationException::withMessages(['entitlements_json' => __('billing.entitlements_invalid')]);
            }
        }

        return $values;
    }

    /** @param array<string, bool|int|string> $entitlements */
    private function replaceEntitlements(BillingPlan $plan, array $entitlements): void
    {
        $plan->entitlements()->delete();
        foreach ($entitlements as $key => $value) {
            $plan->entitlements()->create(['key' => $key, 'value' => $value]);
        }
    }
}
