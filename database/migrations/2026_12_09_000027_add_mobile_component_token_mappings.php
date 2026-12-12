<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('design_system_components')
            || Schema::hasColumn('design_system_components', 'mobile_configuration')) {
            return;
        }

        Schema::table('design_system_components', function (Blueprint $table): void {
            $table->json('mobile_configuration')->nullable();
        });
    }

    public function down(): void
    {
        // Preserve saved user configuration when rolling back application code.
    }
};
