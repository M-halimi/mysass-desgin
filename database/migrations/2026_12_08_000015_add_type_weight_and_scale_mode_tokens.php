<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $themes = DB::table('design_system_themes')
            ->select(['id as theme_id', 'design_system_id', 'workspace_id'])
            ->orderBy('id')
            ->get();

        foreach ($themes as $theme) {
            $lastSortOrder = (int) (DB::table('design_system_tokens')
                ->where('theme_id', $theme->theme_id)
                ->max('sort_order') ?? 0);
            $firstSortOrder = min(65532, $lastSortOrder + 1);
            $now = now();

            DB::table('design_system_tokens')->insertOrIgnore([
                [
                    'design_system_id' => $theme->design_system_id,
                    'workspace_id' => $theme->workspace_id,
                    'theme_id' => $theme->theme_id,
                    'token_key' => 'type_body_weight',
                    'label' => 'Body weight',
                    'category' => 'typography',
                    'input_type' => 'font_weight',
                    'value' => '400',
                    'sort_order' => $firstSortOrder,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'design_system_id' => $theme->design_system_id,
                    'workspace_id' => $theme->workspace_id,
                    'theme_id' => $theme->theme_id,
                    'token_key' => 'type_heading_weight',
                    'label' => 'Heading weight',
                    'category' => 'typography',
                    'input_type' => 'font_weight',
                    'value' => '700',
                    'sort_order' => min(65533, $firstSortOrder + 1),
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'design_system_id' => $theme->design_system_id,
                    'workspace_id' => $theme->workspace_id,
                    'theme_id' => $theme->theme_id,
                    'token_key' => 'type_scale_mode',
                    'label' => 'Responsive scale mode',
                    'category' => 'typography',
                    'input_type' => 'scale_mode',
                    'value' => 'stepped',
                    'sort_order' => min(65534, $firstSortOrder + 2),
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }
    }

    public function down(): void
    {
        // Keep these additive token rows: users may have edited their typography settings.
    }
};
