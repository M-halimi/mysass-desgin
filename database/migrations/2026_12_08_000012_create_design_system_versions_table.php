<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('design_system_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('design_system_id');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version');
            $table->string('name', 120)->default('Snapshot');
            $table->text('notes')->nullable();
            $table->json('snapshot');
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign(['design_system_id', 'workspace_id'], 'design_system_versions_system_workspace_fk')
                ->references(['id', 'workspace_id'])
                ->on('design_systems')
                ->cascadeOnDelete();
            $table->unique(['design_system_id', 'version']);
            $table->index(
                ['workspace_id', 'design_system_id', 'created_at'],
                'ds_versions_workspace_system_created_idx',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('design_system_versions');
    }
};
