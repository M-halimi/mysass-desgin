<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = 'design_system_tokens';
        if (! Schema::hasTable($tableName)) {
            return;
        }

        $addLayer = ! Schema::hasColumn($tableName, 'layer');
        $addReference = ! Schema::hasColumn($tableName, 'reference_token_key');
        if ($addLayer || $addReference) {
            Schema::table($tableName, function (Blueprint $table) use ($addLayer, $addReference): void {
                if ($addLayer) {
                    $table->string('layer', 16)->default('semantic');
                }
                if ($addReference) {
                    $table->string('reference_token_key', 64)->nullable();
                }
            });
        }

        $indexName = 'ds_tokens_theme_reference_idx';
        if (! Schema::hasIndex($tableName, ['theme_id', 'reference_token_key'], 'index')) {
            Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
                $table->index(['theme_id', 'reference_token_key'], $indexName);
            });
        }

        $foreignKeyColumns = ['theme_id', 'reference_token_key'];
        $foreignKeyExists = collect(Schema::getForeignKeys($tableName))->contains(
            fn (array $foreignKey): bool => $foreignKey['columns'] === $foreignKeyColumns
                && $foreignKey['foreign_table'] === $tableName
                && $foreignKey['foreign_columns'] === ['theme_id', 'token_key'],
        );
        if (! $foreignKeyExists) {
            Schema::table($tableName, function (Blueprint $table) use ($foreignKeyColumns): void {
                $table->foreign($foreignKeyColumns, 'ds_tokens_theme_reference_fk')
                    ->references(['theme_id', 'token_key'])
                    ->on('design_system_tokens')
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Retain layer metadata and user-selected references when application code is rolled back.
    }
};
