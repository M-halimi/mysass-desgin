<x-layouts::app.sidebar :title="__('billing_admin.title')">
    <div class="market-page billing-admin-page">
        <header class="market-header"><div><p class="app-section-label">FORMIQ / {{ __('admin.navigation') }}</p><h1 class="app-page-title mt-2">{{ __('billing_admin.title') }}</h1><p class="app-page-intro">{{ __('billing_admin.intro') }}</p></div></header>
        @if (session('status'))<x-ui.alert tone="success" role="status">{{ session('status') }}</x-ui.alert>@endif
        @if ($errors->any())<x-ui.alert tone="error" role="alert">{{ $errors->first() }}</x-ui.alert>@endif
        <div class="platform-admin-stats">
            @foreach ($metrics as $key => $value)<article class="platform-admin-stat"><p>{{ __('billing_admin.metrics.'.$key) }}</p><strong>{{ number_format($value) }}</strong></article>@endforeach
        </div>

        <section class="market-section" aria-labelledby="billing-admin-plans-title">
            <div class="market-section-heading"><div><p class="app-section-label">{{ __('billing_admin.title') }}</p><h2 id="billing-admin-plans-title">{{ __('billing_admin.plans') }}</h2></div></div>
            <article class="billing-plan-admin-card">
                <h3>{{ __('billing_admin.new_plan') }}</h3>
                <form method="POST" action="{{ route('admin.billing.plans.store') }}" class="billing-plan-admin-form">
                    @csrf
                    <label><span>{{ __('billing_admin.plan_key') }}</span><input name="key" maxlength="64" pattern="[a-z0-9][a-z0-9_-]*" required></label>
                    <label><span>{{ __('billing_admin.plan_name') }}</span><input name="name" maxlength="120" required></label>
                    <label><span>{{ __('billing_admin.billing_interval') }}</span><select name="billing_interval" required>@foreach (config('billing.intervals', []) as $interval)<option value="{{ $interval }}">{{ __('billing_admin.intervals.'.$interval) }}</option>@endforeach</select></label>
                    <label><span>{{ __('billing_admin.price_minor') }}</span><input name="price_minor" type="number" min="0" max="100000000000" value="0" required></label>
                    <label><span>{{ __('billing_admin.currency') }}</span><input name="currency" value="{{ strtoupper((string) config('billing.default_currency', 'MAD')) }}" minlength="3" maxlength="3" pattern="[A-Z]{3}" required></label>
                    <label><span>{{ __('billing_admin.credits') }}</span><input name="credits" type="number" min="0" max="1000000" value="0" required></label>
                    <label><span>{{ __('billing_admin.sort_order') }}</span><input name="sort_order" type="number" min="0" max="65535" value="10" required></label>
                    <label class="billing-form-wide"><span>{{ __('billing_admin.description') }}</span><textarea name="description" maxlength="1000" rows="2"></textarea></label>
                    <label class="billing-form-wide"><span>{{ __('billing_admin.entitlements_json') }}</span><textarea name="entitlements_json" maxlength="10000" rows="3" placeholder="{&quot;projects&quot;: 5, &quot;exports&quot;: true}"></textarea><small>{{ __('billing_admin.entitlements_help') }}</small></label>
                    <input type="hidden" name="is_active" value="0"><label class="billing-admin-checkbox"><input type="checkbox" name="is_active" value="1" checked>{{ __('billing_admin.active') }}</label>
                    <button class="ui-button ui-button--primary ui-button--sm" type="submit">{{ __('billing_admin.save_plan') }}</button>
                </form>
            </article>
            <div class="billing-plan-admin-list">
                @forelse ($plans as $plan)
                    <article class="billing-plan-admin-card">
                        <div class="billing-plan-admin-heading"><div><h3>{{ $plan->name }} <code>{{ $plan->key }}</code></h3><p>{{ number_format($plan->price_minor / 100, 2) }} {{ $plan->currency }} · {{ __('billing_admin.intervals.'.$plan->billing_interval) }} · {{ number_format($plan->credits) }} {{ __('billing.credits') }} · {{ $plan->orders_count }} {{ __('billing_admin.orders') }} · {{ $plan->subscriptions_count }} {{ __('billing_admin.subscriptions') }}</p></div><span class="market-admin-status {{ $plan->is_active ? 'market-admin-status--published' : 'market-admin-status--archived' }}">{{ $plan->is_active ? __('billing_admin.active') : __('marketplace_admin.archived') }}</span></div>
                        <form method="POST" action="{{ route('admin.billing.plans.update', $plan) }}" class="billing-plan-admin-form">
                            @csrf @method('PUT')
                            <input type="hidden" name="key" value="{{ $plan->key }}">
                            <label><span>{{ __('billing_admin.plan_name') }}</span><input name="name" value="{{ $plan->name }}" maxlength="120" required></label>
                            <label><span>{{ __('billing_admin.billing_interval') }}</span><select name="billing_interval" required>@foreach (config('billing.intervals', []) as $interval)<option value="{{ $interval }}" @selected($plan->billing_interval === $interval)>{{ __('billing_admin.intervals.'.$interval) }}</option>@endforeach</select></label>
                            <label><span>{{ __('billing_admin.price_minor') }}</span><input name="price_minor" type="number" min="0" max="100000000000" value="{{ $plan->price_minor }}" required></label>
                            <label><span>{{ __('billing_admin.currency') }}</span><input name="currency" value="{{ $plan->currency }}" minlength="3" maxlength="3" pattern="[A-Z]{3}" required></label>
                            <label><span>{{ __('billing_admin.credits') }}</span><input name="credits" type="number" min="0" max="1000000" value="{{ $plan->credits }}" required></label>
                            <label><span>{{ __('billing_admin.sort_order') }}</span><input name="sort_order" type="number" min="0" max="65535" value="{{ $plan->sort_order }}" required></label>
                            <label class="billing-form-wide"><span>{{ __('billing_admin.description') }}</span><textarea name="description" maxlength="1000" rows="2">{{ $plan->description }}</textarea></label>
                            <label class="billing-form-wide"><span>{{ __('billing_admin.entitlements_json') }}</span><textarea name="entitlements_json" maxlength="10000" rows="3">{{ json_encode($plan->entitlements->mapWithKeys(fn ($entitlement) => [$entitlement->key => $entitlement->value])->all(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</textarea><small>{{ __('billing_admin.entitlements_help') }}</small></label>
                            <input type="hidden" name="is_active" value="0"><label class="billing-admin-checkbox"><input type="checkbox" name="is_active" value="1" @checked($plan->is_active)>{{ __('billing_admin.active') }}</label>
                            <button class="ui-button ui-button--secondary ui-button--sm" type="submit">{{ __('billing_admin.update_plan') }}</button>
                        </form>
                    </article>
                @empty
                    <p>{{ __('billing_admin.no_plans') }}</p>
                @endforelse
            </div>
        </section>

        <section class="market-section" aria-labelledby="billing-admin-payments-title">
            <div class="market-section-heading"><div><p class="app-section-label">{{ __('billing_admin.title') }}</p><h2 id="billing-admin-payments-title">{{ __('billing_admin.pending_payments') }}</h2></div></div>
            <x-ui.alert tone="info" role="note">{{ __('billing_admin.owner_review_note') }}</x-ui.alert>
            <form class="market-filters" method="GET" action="{{ route('admin.billing.index') }}">
                <label class="market-search"><span class="sr-only">{{ __('admin.search') }}</span><input name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="{{ __('billing_admin.search_placeholder') }}"></label>
                <label><span class="sr-only">{{ __('billing_admin.payment_statuses.pending') }}</span><select name="payment_status"><option value="">{{ __('billing_admin.all_statuses') }}</option>@foreach (['pending', 'verified', 'rejected'] as $status)<option value="{{ $status }}" @selected(($filters['payment_status'] ?? '') === $status)>{{ __('billing_admin.payment_statuses.'.$status) }}</option>@endforeach</select></label>
                <label><span class="sr-only">{{ __('billing_admin.order_statuses.pending_payment') }}</span><select name="order_status"><option value="">{{ __('billing_admin.all_statuses') }}</option>@foreach (['pending_payment', 'paid', 'cancelled'] as $status)<option value="{{ $status }}" @selected(($filters['order_status'] ?? '') === $status)>{{ __('billing_admin.order_statuses.'.$status) }}</option>@endforeach</select></label>
                <button class="ui-button ui-button--secondary ui-button--sm" type="submit">{{ __('billing_admin.filter') }}</button>
            </form>
            <div class="platform-admin-table-wrap"><table class="platform-admin-table"><thead><tr><th>{{ __('billing_admin.order') }}</th><th>{{ __('billing_admin.workspace') }}</th><th>{{ __('billing_admin.customer') }}</th><th>{{ __('billing_admin.amount') }}</th><th>{{ __('billing_admin.method') }}</th><th>{{ __('billing_admin.reference') }}</th><th>{{ __('billing_admin.status') }}</th><th>{{ __('billing_admin.placed_at') }}</th><th>{{ __('admin.actions') }}</th></tr></thead><tbody>
                @forelse ($payments as $payment)
                    <tr><td>#{{ $payment->billing_order_id }}</td><td>{{ $payment->order->workspace?->name ?? __('admin.deleted_context') }}</td><td>{{ $payment->submitter?->name ?? __('admin.system_actor') }}</td><td>{{ number_format($payment->amount_minor / 100, 2) }} {{ $payment->currency }}</td><td>{{ __('billing.methods.'.$payment->method) }}</td><td>{{ $payment->reference ?: '—' }}</td><td>{{ __('billing_admin.payment_statuses.'.$payment->status) }}</td><td>{{ $payment->created_at->format('M j, Y H:i') }}</td><td>@if ($payment->status === 'pending')<form method="POST" action="{{ route('admin.billing.payments.review', $payment) }}" class="billing-review-actions">@csrf @method('PATCH')<button class="ui-button ui-button--primary ui-button--sm" name="decision" value="verify">{{ __('billing_admin.verify') }}</button><button class="ui-button ui-button--quiet ui-button--sm" name="decision" value="reject">{{ __('billing_admin.reject') }}</button></form>@else {{ $payment->reviewed_at?->format('M j, Y H:i') }} @endif</td></tr>
                @empty
                    <tr><td colspan="9">{{ __('billing_admin.no_payments') }}</td></tr>
                @endforelse
            </tbody></table></div>{{ $payments->links() }}
        </section>

        <section class="market-section" aria-labelledby="billing-admin-orders-title">
            <div class="market-section-heading"><div><p class="app-section-label">{{ __('billing_admin.title') }}</p><h2 id="billing-admin-orders-title">{{ __('billing_admin.orders') }}</h2></div></div>
            <div class="platform-admin-table-wrap"><table class="platform-admin-table"><thead><tr><th>{{ __('billing_admin.order') }}</th><th>{{ __('billing_admin.workspace') }}</th><th>{{ __('billing_admin.item') }}</th><th>{{ __('billing_admin.amount') }}</th><th>{{ __('billing_admin.status') }}</th><th>{{ __('billing_admin.placed_at') }}</th></tr></thead><tbody>
                @forelse ($orders as $order)<tr><td>#{{ $order->id }}</td><td>{{ $order->workspace_name ?? __('admin.deleted_context') }}</td><td>{{ $order->plan_name ?? $order->product_name ?? '—' }}</td><td>{{ number_format($order->amount_minor / 100, 2) }} {{ $order->currency }}</td><td>{{ __('billing_admin.order_statuses.'.$order->status) }}</td><td>{{ \Illuminate\Support\Carbon::parse($order->placed_at)->format('M j, Y H:i') }}</td></tr>@empty<tr><td colspan="6">{{ __('billing_admin.no_orders') }}</td></tr>@endforelse
            </tbody></table></div>{{ $orders->links() }}
        </section>

        <section class="market-section" aria-labelledby="billing-admin-subscriptions-title">
            <div class="market-section-heading"><div><p class="app-section-label">{{ __('billing_admin.title') }}</p><h2 id="billing-admin-subscriptions-title">{{ __('billing_admin.subscriptions') }}</h2></div></div>
            <div class="platform-admin-table-wrap"><table class="platform-admin-table"><thead><tr><th>{{ __('billing_admin.workspace') }}</th><th>{{ __('billing_admin.item') }}</th><th>{{ __('billing_admin.status') }}</th><th>{{ __('billing_admin.placed_at') }}</th><th>{{ __('billing.current_plan') }}</th></tr></thead><tbody>
                @forelse ($subscriptions as $subscription)<tr><td>{{ $subscription->workspace_name ?? __('admin.deleted_context') }}</td><td>{{ $subscription->plan_name ?? '—' }}</td><td>{{ __('billing.subscription_statuses.'.$subscription->status) }}</td><td>{{ $subscription->starts_at ? \Illuminate\Support\Carbon::parse($subscription->starts_at)->format('M j, Y') : '—' }}</td><td>{{ $subscription->current_period_end ? \Illuminate\Support\Carbon::parse($subscription->current_period_end)->format('M j, Y') : '—' }}</td></tr>@empty<tr><td colspan="5">{{ __('billing_admin.no_subscriptions') }}</td></tr>@endforelse
            </tbody></table></div>{{ $subscriptions->links() }}
        </section>

        <section class="market-section" aria-labelledby="billing-admin-credits-title">
            <div class="market-section-heading"><div><p class="app-section-label">{{ __('billing_admin.title') }}</p><h2 id="billing-admin-credits-title">{{ __('billing_admin.credits') }}</h2></div></div>
            <form method="POST" action="{{ route('admin.billing.credits.adjust') }}" class="billing-credit-adjust-form">
                @csrf<input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                <label><span>{{ __('billing_admin.choose_workspace') }}</span><select name="workspace_id" required><option value="">—</option>@foreach ($workspaces as $workspace)<option value="{{ $workspace->getKey() }}">{{ $workspace->name }}</option>@endforeach</select></label>
                <label><span>{{ __('billing_admin.credit_delta') }}</span><input type="number" name="amount_delta" min="-1000000" max="1000000" required></label>
                <label><span>{{ __('billing_admin.reason') }}</span><select name="reason" required>@foreach (['manual_adjustment', 'promotional_grant'] as $reason)<option value="{{ $reason }}">{{ __('billing_admin.reasons.'.$reason) }}</option>@endforeach</select></label>
                <button class="ui-button ui-button--secondary ui-button--sm" type="submit">{{ __('billing_admin.adjust_credits') }}</button>
            </form>
        </section>
    </div>
</x-layouts::app.sidebar>
