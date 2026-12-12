<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('design_system_components', function (Blueprint $table): void {
            $table->json('motion_configuration')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('design_system_components', function (Blueprint $table): void {
            $table->dropColumn('motion_configuration');
        });
    }
};
