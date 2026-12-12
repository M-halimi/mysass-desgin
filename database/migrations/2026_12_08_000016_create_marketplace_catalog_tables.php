<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('name', 120);
            $table->string('description', 255)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('marketplace_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('marketplace_categories')->restrictOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('slug', 140)->unique();
            $table->string('name', 120);
            $table->string('tagline', 180);
            $table->text('description');
            $table->string('access_level', 20)->default('free');
            $table->unsignedInteger('price_cents')->default(0);
            $table->string('status', 20)->default('draft');
            $table->boolean('is_demo')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedInteger('current_version')->default(1);
            $table->json('snapshot');
            $table->json('documentation');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'is_demo', 'sort_order'], 'marketplace_products_catalog_idx');
            $table->index(['category_id', 'status', 'sort_order'], 'marketplace_products_category_idx');
        });

        Schema::create('marketplace_product_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('marketplace_products')->cascadeOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version');
            $table->string('notes', 255)->nullable();
            $table->json('snapshot');
            $table->json('documentation');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'version'], 'marketplace_product_version_unique');
            $table->index(['product_id', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_product_versions');
        Schema::dropIfExists('marketplace_products');
        Schema::dropIfExists('marketplace_categories');
    }
};
