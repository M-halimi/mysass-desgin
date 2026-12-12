<?php

namespace App\Support\Billing;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceEntitlement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EntitlementManager
{
    /** @param array<string, mixed> $value */
    public function grant(
        Workspace $workspace,
        string $key,
        array $value,
        string $sourceType,
        ?int $sourceId,
        string $idempotencyKey,
        ?User $actor = null,
        ?\DateTimeInterface $expiresAt = null,
    ): WorkspaceEntitlement {
        return DB::transaction(function () use ($workspace, $key, $value, $sourceType, $sourceId, $idempotencyKey, $actor, $expiresAt): WorkspaceEntitlement {
            Workspace::query()->whereKey($workspace->getKey())->lockForUpdate()->firstOrFail();

            $existing = WorkspaceEntitlement::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                $sameExpiry = $existing->expires_at?->format('U.u') === $expiresAt?->format('U.u');

                if ((int) $existing->workspace_id !== (int) $workspace->getKey()
                    || $existing->key !== $key
                    || $existing->value != $value
                    || $existing->source_type !== $sourceType
                    || ($existing->source_id === null ? null : (int) $existing->source_id) !== $sourceId
                    || ! $sameExpiry) {
                    throw ValidationException::withMessages(['idempotency_key' => __('billing.idempotency_conflict')]);
                }

                return $existing;
            }

            if (WorkspaceEntitlement::query()
                ->where('workspace_id', $workspace->getKey())
                ->where('key', $key)
                ->whereNull('revoked_at')
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->exists()) {
                throw ValidationException::withMessages(['entitlement' => __('billing.entitlement_already_granted')]);
            }

            return WorkspaceEntitlement::query()->create([
                'workspace_id' => $workspace->getKey(),
                'key' => $key,
                'value' => $value,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'granted_by_user_id' => $actor?->getKey(),
                'idempotency_key' => $idempotencyKey,
                'starts_at' => now(),
                'expires_at' => $expiresAt,
            ]);
        }, attempts: 3);
    }

    public function has(Workspace $workspace, string $key): bool
    {
        $directGrant = WorkspaceEntitlement::query()
            ->where('workspace_id', $workspace->getKey())
            ->where('key', $key)
            ->whereNull('revoked_at')
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest('id')
            ->first(['value']);

        if ($directGrant !== null && $this->valueAllows($directGrant->value)) {
            return true;
        }

        return $this->subscriptionHas($workspace, $key);
    }

    public function product(Workspace $workspace, int $productId): bool
    {
        return $this->has($workspace, 'marketplace.product.'.$productId);
    }

    private function subscriptionHas(Workspace $workspace, string $key): bool
    {
        $subscriptions = $workspace->billingSubscriptions()
            ->where('status', 'active')
            ->where(fn ($query) => $query->whereNull('current_period_end')->orWhere('current_period_end', '>', now()))
            ->get(['plan_snapshot']);

        foreach ($subscriptions as $subscription) {
            $value = $subscription->plan_snapshot['entitlements'][$key] ?? null;
            if ($this->valueAllows($value)) {
                return true;
            }
        }

        return false;
    }

    private function valueAllows(mixed $value): bool
    {
        return $value === true
            || (is_int($value) && $value > 0)
            || (is_float($value) && $value > 0)
            || (is_string($value) && $value !== '')
            || (is_array($value) && $value !== []);
    }
}
