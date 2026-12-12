<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = 'design_system_tokens';
        if (! Schema::hasTable($tableName)
            || ! Schema::hasTable('design_system_themes')
            || ! Schema::hasColumn($tableName, 'layer')
            || ! Schema::hasColumn($tableName, 'reference_token_key')) {
            return;
        }

        DB::transaction(function () use ($tableName): void {
            foreach (DB::table('design_system_themes')->orderBy('id')->get() as $theme) {
                $semanticTokens = DB::table($tableName)
                    ->where('theme_id', $theme->id)
                    ->where('layer', 'semantic')
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();
                $sortOrder = (int) DB::table($tableName)
                    ->where('theme_id', $theme->id)
                    ->max('sort_order');

                foreach ($semanticTokens as $token) {
                    $existingReference = $token->reference_token_key;
                    if (is_string($existingReference)) {
                        $existingTarget = DB::table($tableName)
                            ->where('theme_id', $theme->id)
                            ->where('token_key', $existingReference)
                            ->where('layer', 'primitive')
                            ->first();
                        if ($existingTarget
                            && $existingTarget->category === $token->category
                            && $existingTarget->input_type === $token->input_type) {
                            continue;
                        }
                    }

                    $primitiveKey = 'primitive_'.$token->token_key;
                    if (mb_strlen($primitiveKey) > 64) {
                        $primitiveKey = 'primitive_'.mb_substr($token->token_key, 0, 44).'_'.substr(hash('sha256', $token->token_key), 0, 8);
                    }

                    $candidate = $primitiveKey;
                    $suffix = 1;
                    while (DB::table($tableName)->where('theme_id', $theme->id)->where('token_key', $candidate)->exists()) {
                        $basePrimitiveKey = mb_substr($primitiveKey, 0, 54);
                        $candidate = $basePrimitiveKey.'_'.substr(hash('sha256', $token->token_key.'_'.$suffix), 0, 8);
                        $suffix++;
                    }
                    $primitiveKey = $candidate;

                    DB::table($tableName)->insert([
                        'design_system_id' => $token->design_system_id,
                        'workspace_id' => $token->workspace_id,
                        'theme_id' => $token->theme_id,
                        'token_key' => $primitiveKey,
                        'label' => mb_substr('Primitive '.$token->label, 0, 100),
                        'category' => $token->category,
                        'input_type' => $token->input_type,
                        'value' => $token->value,
                        'sort_order' => ++$sortOrder,
                        'layer' => 'primitive',
                        'reference_token_key' => null,
                        'created_at' => $token->created_at,
                        'updated_at' => $token->updated_at,
                    ]);

                    DB::table($tableName)
                        ->where('id', $token->id)
                        ->update(['reference_token_key' => $primitiveKey]);
                }
            }
        });
    }

    public function down(): void
    {
        // Retain primitive values and mappings so a code rollback cannot discard user edits.
    }
};
