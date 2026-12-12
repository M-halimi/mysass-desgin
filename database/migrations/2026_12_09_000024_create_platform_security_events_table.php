<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_security_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_id')->unique();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('workspace_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 120);
            $table->string('outcome', 16)->default('succeeded');
            $table->string('subject_type', 120)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['event', 'created_at'], 'platform_security_event_name_time_idx');
            $table->index(['actor_user_id', 'created_at'], 'platform_security_actor_time_idx');
            $table->index(['workspace_id', 'created_at'], 'platform_security_workspace_time_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_security_events');
    }
};
