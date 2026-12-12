<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('design_system_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('design_system_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('schema_version')->default(1);
            $table->string('report_type', 48)->default('design_system_snapshot');
            $table->string('title', 160);
            $table->char('source_hash', 64);
            $table->json('snapshot');
            $table->timestamp('generated_at')->useCurrent();

            $table->index(['workspace_id', 'generated_at'], 'ds_reports_workspace_generated_idx');
            $table->index(['workspace_id', 'design_system_id', 'generated_at'], 'ds_reports_source_history_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('design_system_reports');
    }
};
