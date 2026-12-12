<x-layouts::app.sidebar :title="__('billing.title')">
    <div class="market-page billing-page">
        <header class="market-header">
            <div><p class="app-section-label">FORMIQ / {{ __('billing.navigation') }}</p><h1 class="app-page-title mt-2">{{ __('billing.title') }}</h1><p class="app-page-intro">{{ __('billing.intro') }}</p></div>
        </header>

        @if (session('status'))<x-ui.alert tone="success" role="status">{{ session('status') }}</x-ui.alert>@endif
        @if ($errors->any())<x-ui.alert tone="error" role="alert">{{ $errors->first() }}</x-ui.alert>@endif

        <x-ui.alert tone="info" role="note">{{ __('billing.currency_note') }}</x-ui.alert>

        <section class="market-section" aria-labelledby="billing-credits-title">
            <div class="market-section-heading"><div><p class="app-section-label">{{ __('billing.title') }}</p><h2 id="billing-credits-title">{{ __('billing.credits_heading') }}</h2></div></div>
            <div class="billing-credit-summary"><strong>{{ number_format($creditAccount?->balance ?? 0) }}</strong><span>{{ __('billing.credit_balance') }}</span></div>
            <h3>{{ __('billing.credit_history') }}</h3>
            @forelse ($creditTransactions as $transaction)
                <div class="billing-history-row"><span>{{ __('billing.credit_reasons.'.$transaction->reason) }}</span><strong>{{ $transaction->amount_delta > 0 ? '+' : '' }}{{ number_format($transaction->amount_delta) }}</strong><small>{{ $transaction->created_at->format('M j, Y H:i') }}</small></div>
            @empty
                <p class="market-admin-help">{{ __('billing.no_credit_history') }}</p>
            @endforelse
        </section>

        <section class="market-section" aria-labelledby="billing-subscriptions-title">
            <div class="market-section-heading"><div><p class="app-section-label">{{ __('billing.title') }}</p><h2 id="billing-subscriptions-title">{{ __('billing.current_plan') }}</h2></div></div>
            @forelse ($subscriptions as $subscription)
                <article class="billing-subscription-card">
                    @php($subscriptionStatus = $subscription->status === 'active' && $subscription->current_period_end?->isPast() ? 'expired' : $subscription->status)
                    <div><strong>{{ $subscription->plan_snapshot['name'] ?? $subscription->plan?->name ?? '—' }}</strong><p>{{ __('billing.subscription_statuses.'.$subscriptionStatus) }}</p></div>
                    <div><span>{{ __('billing.billing_interval') }}:</span> {{ __('billing.intervals.'.($subscription->plan_snapshot['billing_interval'] ?? 'free')) }}</div>
                    @if ($subscription->current_period_end)<time datetime="{{ $subscription->current_period_end->toIso8601String() }}">{{ $subscription->current_period_end->format('M j, Y') }}</time>@endif
                </article>
            @empty
                <p class="market-admin-help">{{ __('billing.no_subscriptions') }}</p>
            @endforelse
        </section>

        <section class="market-section" aria-labelledby="billing-plans-title">
            <div class="market-section-heading"><div><p class="app-section-label">{{ __('billing.title') }}</p><h2 id="billing-plans-title">{{ __('billing.available_plans') }}</h2></div></div>
            <div class="billing-plan-grid">
                @foreach ($plans as $plan)
                    @php($isCurrentPlan = in_array((int) $plan->getKey(), $activePlanIds, true))
                    <article class="billing-plan-card">
                        <div><h3>{{ $plan->name }}</h3>@if ($plan->description)<p>{{ $plan->description }}</p>@endif</div>
                        <p class="billing-plan-price">{{ $plan->price_minor === 0 ? __('billing.free') : number_format($plan->price_minor / 100, 2).' '.$plan->currency }} <span>/ {{ __('billing.intervals.'.$plan->billing_interval) }}</span></p>
                        <p>{{ __('billing.credits') }}: {{ number_format($plan->credits) }}</p>
                        @if ($plan->entitlements->isNotEmpty())
                            <ul>@foreach ($plan->entitlements as $entitlement)<li><code>{{ $entitlement->key }}</code>: {{ is_bool($entitlement->value) ? ($entitlement->value ? __('billing.enabled') : __('billing.disabled')) : (is_scalar($entitlement->value) ? $entitlement->value : json_encode($entitlement->value)) }}</li>@endforeach</ul>
                        @endif
                        @if ($isCurrentPlan && $plan->price_minor === 0)
                            <span class="market-admin-status market-admin-status--published">{{ __('billing.subscription_statuses.active') }}</span>
                        @elseif ($canManageBilling)
                            <form method="POST" action="{{ route('billing.plans.orders.store', $plan) }}">@csrf<input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}"><button class="ui-button ui-button--primary ui-button--sm" type="submit">{{ $isCurrentPlan ? __('billing.renew_plan') : __('billing.choose_plan') }}</button></form>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>

        <section class="market-section" aria-labelledby="billing-orders-title">
            <div class="market-section-heading"><div><p class="app-section-label">{{ __('billing.title') }}</p><h2 id="billing-orders-title">{{ __('billing.orders_heading') }}</h2></div><a href="{{ route('marketplace.downloads') }}">{{ __('marketplace.my_downloads') }}</a></div>
            @forelse ($orders as $order)
                <article class="billing-order-card">
                    <div class="billing-history-row"><div><strong>#{{ $order->getKey() }} · {{ $order->snapshot['name'] ?? $order->snapshot['product_name'] ?? $order->marketplaceProduct?->name ?? $order->plan?->name ?? '—' }}</strong><p>{{ __('billing.order_statuses.'.$order->status) }} · {{ $order->placed_at->format('M j, Y H:i') }}</p></div><strong>{{ number_format($order->amount_minor / 100, 2) }} {{ $order->currency }}</strong></div>
                    @if ($order->kind === 'marketplace_product' && $order->status === 'paid')<a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('marketplace.orders.download', $order) }}">{{ __('marketplace.download_package') }} · v{{ $order->snapshot['version'] ?? '—' }}</a>@endif
                    @if ($order->status === 'pending_payment')
                        @if ($order->manualPayments->contains(fn ($payment) => $payment->status === 'pending'))
                            <x-ui.alert tone="info">{{ __('billing.payment_review_pending') }}</x-ui.alert>
                        @else
                            <div class="billing-manual-payment">
                                <h3>{{ __('billing.manual_payment') }}</h3><p>{{ __('billing.manual_payment_note') }}</p>
                                <form method="POST" action="{{ route('billing.orders.manual-payments.store', $order) }}" class="billing-payment-form">
                                    @csrf<input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                                    <label><span>{{ __('billing.method') }}</span><select name="method" required>@foreach (config('billing.methods', []) as $method)<option value="{{ $method }}">{{ __('billing.methods.'.$method) }}</option>@endforeach</select></label>
                                    <label><span>{{ __('billing.reference') }}</span><input name="reference" maxlength="120" autocomplete="off"><small>{{ __('billing.reference_help') }}</small></label>
                                    <button class="ui-button ui-button--secondary ui-button--sm" type="submit">{{ __('billing.submit_payment') }}</button>
                                </form>
                            </div>
                        @endif
                    @endif
                    @if ($order->manualPayments->isNotEmpty())
                        <div class="billing-payment-history">@foreach ($order->manualPayments as $payment)<p>{{ __('billing.manual_payment') }} · {{ __('billing.payment_statuses.'.$payment->status) }} · {{ __('billing.methods.'.$payment->method) }}@if ($payment->reviewed_at) · {{ $payment->reviewed_at->format('M j, Y') }}@endif</p>@endforeach</div>
                    @endif
                </article>
            @empty
                <p class="market-admin-help">{{ __('billing.no_orders') }}</p>
            @endforelse
            {{ $orders->links() }}
        </section>
    </div>
</x-layouts::app.sidebar>
