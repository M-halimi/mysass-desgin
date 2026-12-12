<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $themes = DB::table('design_system_themes as themes')
            ->leftJoin('design_system_tokens as body', function ($join): void {
                $join->on('body.theme_id', '=', 'themes.id')
                    ->where('body.token_key', '=', 'type_body_size');
            })
            ->leftJoin('design_system_tokens as heading', function ($join): void {
                $join->on('heading.theme_id', '=', 'themes.id')
                    ->where('heading.token_key', '=', 'type_heading_size');
            })
            ->select([
                'themes.id as theme_id',
                'themes.design_system_id',
                'themes.workspace_id',
                'body.value as body_size',
                'heading.value as heading_size',
            ])
            ->orderBy('themes.id')
            ->get();

        foreach ($themes as $theme) {
            $lastSortOrder = (int) (DB::table('design_system_tokens')
                ->where('theme_id', $theme->theme_id)
                ->max('sort_order') ?? 0);
            $firstSortOrder = min(65534, $lastSortOrder + 1);

            DB::table('design_system_tokens')->insertOrIgnore([
                [
                    'design_system_id' => $theme->design_system_id,
                    'workspace_id' => $theme->workspace_id,
                    'theme_id' => $theme->theme_id,
                    'token_key' => 'type_body_size_mobile',
                    'label' => 'Mobile body size',
                    'category' => 'typography',
                    'input_type' => 'font_size',
                    'value' => $this->scaledSize(is_string($theme->body_size) ? $theme->body_size : null, 0.9375, '16px'),
                    'sort_order' => $firstSortOrder,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'design_system_id' => $theme->design_system_id,
                    'workspace_id' => $theme->workspace_id,
                    'theme_id' => $theme->theme_id,
                    'token_key' => 'type_heading_size_mobile',
                    'label' => 'Mobile heading size',
                    'category' => 'typography',
                    'input_type' => 'font_size',
                    'value' => $this->scaledSize(is_string($theme->heading_size) ? $theme->heading_size : null, 0.875, '32px'),
                    'sort_order' => min(65535, $firstSortOrder + 1),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }
    }

    public function down(): void
    {
        // Keep these additive token rows: users may have edited their mobile sizes.
    }

    private function scaledSize(?string $value, float $factor, string $fallback): string
    {
        $size = $this->parseSize($value) ?? $this->parseSize($fallback);
        if ($size === null) {
            return $fallback;
        }

        [$number, $unit] = $size;
        $pixelsPerUnit = $unit === 'rem' ? 16 : 1;
        $minimum = 8 / $pixelsPerUnit;
        $maximum = 128 / $pixelsPerUnit;
        $scaled = min($maximum, max($minimum, $number * $factor));
        $normalized = rtrim(rtrim(number_format($scaled, 2, '.', ''), '0'), '.');

        return $normalized.$unit;
    }

    /** @return array{0: float, 1: 'px'|'rem'}|null */
    private function parseSize(?string $value): ?array
    {
        if ($value === null || preg_match('/\A(\d{1,4}(?:\.\d{1,2})?)(px|rem)\z/', $value, $matches) !== 1) {
            return null;
        }

        return [(float) $matches[1], $matches[2]];
    }
};
