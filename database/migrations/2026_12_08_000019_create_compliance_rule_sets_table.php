<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_rule_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('design_system_id');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('rule_key');
            $table->unsignedInteger('version');
            $table->string('name', 120);
            $table->string('theme_key', 64);
            $table->json('definition');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['workspace_id', 'rule_key', 'version'], 'compliance_ruleset_scope_version_unique');
            $table->unique(['id', 'workspace_id'], 'compliance_ruleset_id_workspace_unique');
            $table->index(['workspace_id', 'design_system_id', 'theme_key'], 'compliance_ruleset_source_idx');
            $table->foreign(['design_system_id', 'workspace_id'], 'compliance_ruleset_system_workspace_fk')
                ->references(['id', 'workspace_id'])
                ->on('design_systems')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_rule_sets');
    }
};
