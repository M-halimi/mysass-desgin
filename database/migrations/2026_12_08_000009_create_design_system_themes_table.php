<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('design_system_themes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('design_system_id');
            $table->unsignedBigInteger('workspace_id');
            $table->string('theme_key', 32);
            $table->string('name', 80);
            $table->string('mode', 16);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['id', 'design_system_id', 'workspace_id']);
            $table->unique(['design_system_id', 'theme_key']);
            $table->foreign(['design_system_id', 'workspace_id'])
                ->references(['id', 'workspace_id'])
                ->on('design_systems')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('design_system_themes');
    }
};
