<?php

namespace App\Http\Controllers;

use App\Models\BillingOrder;
use App\Models\BillingPlan;
use App\Models\MarketplaceProduct;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Billing\BillingManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->currentWorkspace instanceof Workspace, 404);
        $workspace = $user->currentWorkspace;
        Gate::authorize('view', $workspace);

        $plans = BillingPlan::query()
            ->with('entitlements')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('price_minor')
            ->get();
        $orders = $workspace->billingOrders()
            ->with(['plan', 'subscription.plan', 'marketplaceProduct', 'manualPayments' => fn ($query) => $query->latest()])
            ->latest('placed_at')
            ->paginate(10, ['*'], 'orders')
            ->withQueryString();
        $subscriptions = $workspace->billingSubscriptions()
            ->with('plan')
            ->latest('created_at')
            ->limit(10)
            ->get();
        $activePlanIds = $workspace->billingSubscriptions()
            ->where('status', 'active')
            ->where(fn ($query) => $query->whereNull('current_period_end')->orWhere('current_period_end', '>', now()))
            ->pluck('billing_plan_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
        $creditAccount = $workspace->creditAccount;
        $creditTransactions = $workspace->creditTransactions()->latest()->limit(10)->get();
        $canManageBilling = Gate::allows('update', $workspace);

        return view('billing.index', compact('workspace', 'plans', 'orders', 'subscriptions', 'activePlanIds', 'creditAccount', 'creditTransactions', 'canManageBilling'));
    }

    public function createPlanOrder(Request $request, BillingPlan $plan, BillingManager $billing): RedirectResponse
    {
        [$user, $workspace] = $this->manageableWorkspace($request);
        abort_unless($plan->is_active, 404);
        $data = $request->validate(['idempotency_key' => ['required', 'uuid']]);
        $order = $billing->createPlanOrder($workspace, $user, $plan, $data['idempotency_key']);

        $message = $order->status === 'paid' ? __('billing.plan_activated') : __('billing.order_created');

        return redirect()->route('billing.index')->with('status', $message);
    }

    public function createProductOrder(Request $request, MarketplaceProduct $product, BillingManager $billing): RedirectResponse
    {
        [$user, $workspace] = $this->manageableWorkspace($request);
        $data = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'license_hash' => ['required', 'string', 'size:64', 'regex:/\A[a-f0-9]{64}\z/'],
            'accept_license' => ['required', 'accepted'],
        ]);
        $order = $billing->createProductOrder($workspace, $user, $product, $data['idempotency_key'], $data['license_hash']);

        return redirect()->route($order->status === 'paid' ? 'marketplace.downloads' : 'billing.index')->with('status', $order->status === 'paid'
            ? __('billing.free_product_activated')
            : __('billing.order_created'));
    }

    public function submitManualPayment(Request $request, BillingOrder $billingOrder, BillingManager $billing): RedirectResponse
    {
        [$user, $workspace] = $this->manageableWorkspace($request);
        abort_unless($billingOrder->workspace_id === $workspace->getKey(), 404);
        $methods = config('billing.methods', []);
        $data = $request->validate([
            'method' => ['required', 'string', 'in:'.implode(',', is_array($methods) ? $methods : [])],
            'reference' => ['nullable', 'string', 'max:120'],
            'idempotency_key' => ['required', 'uuid'],
        ]);

        $billing->submitManualPayment(
            $workspace,
            $user,
            $billingOrder,
            $data['method'],
            isset($data['reference']) ? trim($data['reference']) : null,
            $data['idempotency_key'],
        );

        return redirect()->route('billing.index')->with('status', __('billing.payment_submitted'));
    }

    /** @return array{User, Workspace} */
    private function manageableWorkspace(Request $request): array
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->currentWorkspace instanceof Workspace, 404);
        $workspace = $user->currentWorkspace;
        Gate::authorize('update', $workspace);

        return [$user, $workspace];
    }
}
