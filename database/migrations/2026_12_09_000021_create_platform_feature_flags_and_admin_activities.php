<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_feature_flags', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique('platform_feature_flags_key_uq');
            $table->boolean('enabled')->default(false);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        DB::table('platform_feature_flags')->insert([
            ['key' => 'marketplace_catalog', 'enabled' => true, 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'local_compliance', 'enabled' => true, 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'live_scanning', 'enabled' => false, 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'ai_provider_calls', 'enabled' => false, 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'live_payment_processing', 'enabled' => false, 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'live_visual_monitoring', 'enabled' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::create('platform_admin_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 100);
            $table->string('subject_type', 100)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['event', 'created_at'], 'platform_admin_activity_event_idx');
            $table->index(['subject_type', 'subject_id'], 'platform_admin_activity_subject_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_admin_activities');
        Schema::dropIfExists('platform_feature_flags');
    }
};
