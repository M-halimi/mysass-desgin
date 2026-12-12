<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_admin_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('marketplace_products')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('marketplace_categories')->nullOnDelete();
            $table->string('event', 80);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['event', 'created_at'], 'marketplace_admin_activity_event_idx');
            $table->index(['product_id', 'created_at'], 'marketplace_admin_activity_product_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_admin_activities');
    }
};
