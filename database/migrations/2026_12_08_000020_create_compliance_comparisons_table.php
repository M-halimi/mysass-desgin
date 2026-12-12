<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_comparisons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('design_system_id');
            $table->unsignedBigInteger('compliance_rule_set_id');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source_type', 32);
            $table->char('baseline_hash', 64);
            $table->char('actual_hash', 64);
            $table->json('snapshot');
            $table->timestamp('generated_at')->useCurrent();
            $table->index(['workspace_id', 'generated_at'], 'compliance_result_workspace_date_idx');
            $table->index(['workspace_id', 'design_system_id', 'generated_at'], 'compliance_result_system_date_idx');
            $table->foreign(['design_system_id', 'workspace_id'], 'compliance_result_system_workspace_fk')
                ->references(['id', 'workspace_id'])
                ->on('design_systems')
                ->cascadeOnDelete();
            $table->foreign(['compliance_rule_set_id', 'workspace_id'], 'compliance_result_ruleset_workspace_fk')
                ->references(['id', 'workspace_id'])
                ->on('compliance_rule_sets')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_comparisons');
    }
};
