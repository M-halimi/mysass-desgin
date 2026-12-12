<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('design_system_components', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('design_system_id');
            $table->unsignedBigInteger('workspace_id');
            $table->string('component_key', 48);
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->json('configuration');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['design_system_id', 'component_key']);
            $table->foreign(['design_system_id', 'workspace_id'])
                ->references(['id', 'workspace_id'])
                ->on('design_systems')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('design_system_components');
    }
};
