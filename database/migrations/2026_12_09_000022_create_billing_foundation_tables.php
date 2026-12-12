<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 64)->unique('billing_plans_key_uq');
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('billing_interval', 16);
            $table->unsignedBigInteger('price_minor')->default(0);
            $table->char('currency', 3)->default('MAD');
            $table->unsignedInteger('credits')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'sort_order'], 'billing_plans_active_sort_idx');
        });

        DB::table('billing_plans')->insert([
            'key' => 'free',
            'name' => 'Free',
            'description' => 'The default no-charge plan.',
            'billing_interval' => 'free',
            'price_minor' => 0,
            'currency' => 'MAD',
            'credits' => 0,
            'is_active' => true,
            'is_default' => true,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('billing_plan_entitlements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('billing_plan_id')->constrained('billing_plans', 'id', 'billing_plan_entitlements_plan_fk')->cascadeOnDelete();
            $table->string('key', 100);
            $table->json('value');
            $table->timestamps();
            $table->unique(['billing_plan_id', 'key'], 'billing_plan_entitlements_plan_key_uq');
        });

        Schema::create('workspace_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->constrained('workspaces', 'id', 'workspace_subscriptions_workspace_fk')->nullOnDelete();
            $table->foreignId('billing_plan_id')->nullable()->constrained('billing_plans', 'id', 'workspace_subscriptions_plan_fk')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users', 'id', 'workspace_subscriptions_creator_fk')->nullOnDelete();
            $table->json('plan_snapshot');
            $table->string('status', 24)->default('pending_payment');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['workspace_id', 'status', 'current_period_end'], 'workspace_subscriptions_access_idx');
        });

        $defaultPlan = DB::table('billing_plans')->where('is_default', true)->first();
        if ($defaultPlan !== null) {
            $snapshot = json_encode([
                'plan_id' => (int) $defaultPlan->id,
                'key' => $defaultPlan->key,
                'name' => $defaultPlan->name,
                'billing_interval' => $defaultPlan->billing_interval,
                'price_minor' => (int) $defaultPlan->price_minor,
                'currency' => $defaultPlan->currency,
                'credits' => (int) $defaultPlan->credits,
                'entitlements' => [],
            ], JSON_THROW_ON_ERROR);

            DB::table('workspaces')->orderBy('id')->chunk(250, static function ($workspaces) use ($defaultPlan, $snapshot): void {
                $now = now();
                $subscriptions = $workspaces->map(static fn ($workspace): array => [
                    'workspace_id' => $workspace->id,
                    'billing_plan_id' => $defaultPlan->id,
                    'created_by_user_id' => $workspace->created_by_user_id,
                    'plan_snapshot' => $snapshot,
                    'status' => 'active',
                    'starts_at' => $now,
                    'current_period_start' => $now,
                    'current_period_end' => null,
                    'cancelled_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                if ($subscriptions !== []) {
                    DB::table('workspace_subscriptions')->insert($subscriptions);
                }
            });
        }

        Schema::create('billing_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->constrained('workspaces', 'id', 'billing_orders_workspace_fk')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users', 'id', 'billing_orders_creator_fk')->nullOnDelete();
            $table->foreignId('billing_plan_id')->nullable()->constrained('billing_plans', 'id', 'billing_orders_plan_fk')->nullOnDelete();
            $table->foreignId('workspace_subscription_id')->nullable()->constrained('workspace_subscriptions', 'id', 'billing_orders_subscription_fk')->nullOnDelete();
            $table->foreignId('marketplace_product_id')->nullable()->constrained('marketplace_products', 'id', 'billing_orders_product_fk')->nullOnDelete();
            $table->foreignId('marketplace_product_version_id')->nullable()->constrained('marketplace_product_versions', 'id', 'billing_orders_version_fk')->nullOnDelete();
            $table->string('kind', 32);
            $table->string('status', 24)->default('pending_payment');
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->json('snapshot');
            $table->string('idempotency_key', 64)->unique('billing_orders_idempotency_uq');
            $table->timestamp('placed_at');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['workspace_id', 'status', 'created_at'], 'billing_orders_workspace_status_idx');
            $table->index(['kind', 'status', 'created_at'], 'billing_orders_kind_status_idx');
        });

        Schema::create('manual_payment_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('billing_order_id')->constrained('billing_orders', 'id', 'manual_payment_order_fk')->restrictOnDelete();
            $table->foreignId('submitted_by_user_id')->nullable()->constrained('users', 'id', 'manual_payment_submitter_fk')->nullOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users', 'id', 'manual_payment_reviewer_fk')->nullOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('method', 24);
            $table->string('reference', 120)->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('reviewed_at')->nullable();
            $table->string('idempotency_key', 64)->unique('manual_payment_idempotency_uq');
            $table->timestamps();
            $table->index(['status', 'created_at'], 'manual_payment_status_created_idx');
            $table->index(['billing_order_id', 'status'], 'manual_payment_order_status_idx');
        });

        Schema::create('workspace_entitlements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->constrained('workspaces', 'id', 'workspace_entitlements_workspace_fk')->nullOnDelete();
            $table->string('key', 100);
            $table->json('value');
            $table->string('source_type', 32);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->foreignId('granted_by_user_id')->nullable()->constrained('users', 'id', 'workspace_entitlements_granter_fk')->nullOnDelete();
            $table->string('idempotency_key', 100)->unique('workspace_entitlements_idempotency_uq');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['workspace_id', 'key', 'revoked_at'], 'workspace_entitlements_lookup_idx');
            $table->index(['source_type', 'source_id'], 'workspace_entitlements_source_idx');
        });

        Schema::create('workspace_credit_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->unique('workspace_credit_accounts_workspace_uq')->constrained('workspaces', 'id', 'workspace_credit_accounts_workspace_fk')->nullOnDelete();
            $table->unsignedBigInteger('balance')->default(0);
            $table->timestamps();
        });

        Schema::create('workspace_credit_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_credit_account_id')->nullable()->constrained('workspace_credit_accounts', 'id', 'workspace_credit_transactions_account_fk')->nullOnDelete();
            $table->foreignId('workspace_id')->nullable()->constrained('workspaces', 'id', 'workspace_credit_transactions_workspace_fk')->nullOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users', 'id', 'workspace_credit_transactions_actor_fk')->nullOnDelete();
            $table->bigInteger('amount_delta');
            $table->unsignedBigInteger('balance_after');
            $table->string('reason', 32);
            $table->string('idempotency_key', 100)->unique('workspace_credit_transactions_idempotency_uq');
            $table->string('reference_type', 48)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['workspace_id', 'created_at'], 'workspace_credit_transactions_history_idx');
            $table->index(['reference_type', 'reference_id'], 'workspace_credit_transactions_reference_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_credit_transactions');
        Schema::dropIfExists('workspace_credit_accounts');
        Schema::dropIfExists('workspace_entitlements');
        Schema::dropIfExists('manual_payment_records');
        Schema::dropIfExists('billing_orders');
        Schema::dropIfExists('workspace_subscriptions');
        Schema::dropIfExists('billing_plan_entitlements');
        Schema::dropIfExists('billing_plans');
    }
};
