<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = 'design_system_tokens';
        $tokenIndexColumns = ['design_system_id', 'workspace_id', 'category'];
        $foreignKeyColumns = ['theme_id', 'design_system_id', 'workspace_id'];
        $foreignKeyName = 'ds_tokens_theme_system_workspace_fk';
        $indexName = 'ds_tokens_system_workspace_category_idx';

        if (! Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table) use ($tokenIndexColumns, $foreignKeyColumns, $foreignKeyName, $indexName) {
                $table->id();
                $table->unsignedBigInteger('design_system_id');
                $table->unsignedBigInteger('workspace_id');
                $table->unsignedBigInteger('theme_id');
                $table->string('token_key', 64);
                $table->string('label', 100);
                $table->string('category', 32);
                $table->string('input_type', 24);
                $table->string('value', 255);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
                $table->unique(['theme_id', 'token_key']);
                $table->index($tokenIndexColumns, $indexName);
                $table->foreign($foreignKeyColumns, $foreignKeyName)
                    ->references(['id', 'design_system_id', 'workspace_id'])
                    ->on('design_system_themes')
                    ->cascadeOnDelete();
            });

            return;
        }

        if (! Schema::hasIndex($tableName, ['theme_id', 'token_key'], 'unique')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unique(['theme_id', 'token_key'], 'ds_tokens_theme_token_unique');
            });
        }

        if (! Schema::hasIndex($tableName, $tokenIndexColumns, 'index')) {
            Schema::table($tableName, function (Blueprint $table) use ($tokenIndexColumns, $indexName) {
                $table->index($tokenIndexColumns, $indexName);
            });
        }

        $foreignKeyExists = false;

        foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
            if (
                $foreignKey['columns'] === $foreignKeyColumns
                && $foreignKey['foreign_table'] === 'design_system_themes'
                && $foreignKey['foreign_columns'] === ['id', 'design_system_id', 'workspace_id']
            ) {
                $foreignKeyExists = true;

                break;
            }
        }

        if (! $foreignKeyExists) {
            Schema::table($tableName, function (Blueprint $table) use ($foreignKeyColumns, $foreignKeyName) {
                $table->foreign($foreignKeyColumns, $foreignKeyName)
                    ->references(['id', 'design_system_id', 'workspace_id'])
                    ->on('design_system_themes')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('design_system_tokens');
    }
};
