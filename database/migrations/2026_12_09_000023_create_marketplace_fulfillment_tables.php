<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_product_licenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('marketplace_products', 'id', 'market_licenses_product_fk')->restrictOnDelete();
            $table->foreignId('product_version_id')->unique('market_licenses_version_uq')->constrained('marketplace_product_versions', 'id', 'market_licenses_version_fk')->restrictOnDelete();
            $table->string('identifier', 100);
            $table->string('name', 160);
            $table->string('version_label', 40);
            $table->longText('terms');
            $table->char('terms_sha256', 64);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users', 'id', 'market_licenses_creator_fk')->nullOnDelete();
            $table->timestamps();
            $table->index(['product_id', 'created_at'], 'market_licenses_product_idx');
        });

        Schema::create('marketplace_product_packages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('marketplace_products', 'id', 'market_packages_product_fk')->restrictOnDelete();
            $table->foreignId('product_version_id')->unique('market_packages_version_uq')->constrained('marketplace_product_versions', 'id', 'market_packages_version_fk')->restrictOnDelete();
            $table->string('disk', 64);
            $table->string('path', 255)->unique('market_packages_path_uq');
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256', 64);
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users', 'id', 'market_packages_uploader_fk')->nullOnDelete();
            $table->timestamps();
            $table->index(['product_id', 'created_at'], 'market_packages_product_idx');
        });

        Schema::create('marketplace_license_acceptances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('billing_order_id')->unique('market_acceptances_order_uq')->constrained('billing_orders', 'id', 'market_acceptances_order_fk')->restrictOnDelete();
            $table->foreignId('workspace_id')->nullable()->constrained('workspaces', 'id', 'market_acceptances_workspace_fk')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users', 'id', 'market_acceptances_user_fk')->nullOnDelete();
            $table->foreignId('product_id')->constrained('marketplace_products', 'id', 'market_acceptances_product_fk')->restrictOnDelete();
            $table->foreignId('product_version_id')->constrained('marketplace_product_versions', 'id', 'market_acceptances_version_fk')->restrictOnDelete();
            $table->foreignId('license_id')->constrained('marketplace_product_licenses', 'id', 'market_acceptances_license_fk')->restrictOnDelete();
            $table->char('terms_sha256', 64);
            $table->timestamp('accepted_at');
            $table->timestamps();
            $table->index(['workspace_id', 'accepted_at'], 'market_acceptances_workspace_idx');
        });

        Schema::create('marketplace_downloads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('billing_order_id')->constrained('billing_orders', 'id', 'market_downloads_order_fk')->restrictOnDelete();
            $table->foreignId('workspace_id')->nullable()->constrained('workspaces', 'id', 'market_downloads_workspace_fk')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users', 'id', 'market_downloads_user_fk')->nullOnDelete();
            $table->foreignId('product_id')->constrained('marketplace_products', 'id', 'market_downloads_product_fk')->restrictOnDelete();
            $table->foreignId('product_version_id')->constrained('marketplace_product_versions', 'id', 'market_downloads_version_fk')->restrictOnDelete();
            $table->foreignId('license_id')->constrained('marketplace_product_licenses', 'id', 'market_downloads_license_fk')->restrictOnDelete();
            $table->foreignId('package_id')->constrained('marketplace_product_packages', 'id', 'market_downloads_package_fk')->restrictOnDelete();
            $table->char('package_sha256', 64);
            $table->timestamp('requested_at');
            $table->timestamps();
            $table->index(['workspace_id', 'requested_at'], 'market_downloads_workspace_idx');
            $table->index(['user_id', 'requested_at'], 'market_downloads_user_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_downloads');
        Schema::dropIfExists('marketplace_license_acceptances');
        Schema::dropIfExists('marketplace_product_packages');
        Schema::dropIfExists('marketplace_product_licenses');
    }
};
