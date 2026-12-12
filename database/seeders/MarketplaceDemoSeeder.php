<?php

namespace Database\Seeders;

use App\Models\MarketplaceCategory;
use App\Models\MarketplaceProduct;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MarketplaceDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $categories = collect([
                ['slug' => 'saas-dashboards', 'name' => 'SaaS and dashboards', 'description' => 'Product interfaces, analytics, and workspace tools.', 'sort_order' => 10],
                ['slug' => 'beauty-commerce', 'name' => 'Beauty and commerce', 'description' => 'Editorial storefronts and product-led commerce.', 'sort_order' => 20],
                ['slug' => 'arabic-business', 'name' => 'Arabic business', 'description' => 'Business interfaces designed for Arabic RTL workflows.', 'sort_order' => 30],
            ])->mapWithKeys(fn (array $category): array => [
                $category['slug'] => MarketplaceCategory::query()->updateOrCreate(['slug' => $category['slug']], $category + ['is_active' => true]),
            ]);

            foreach ($this->products() as $product) {
                $category = $categories->get($product['category']);
                $attributes = $product['attributes'];
                $snapshot = $product['snapshot'];
                $documentation = $product['documentation'];
                $publishedAt = now()->startOfDay();

                $record = MarketplaceProduct::query()->updateOrCreate(
                    ['slug' => $attributes['slug']],
                    [
                        ...$attributes,
                        'category_id' => $category->getKey(),
                        'created_by_user_id' => null,
                        'status' => 'published',
                        'is_demo' => true,
                        'is_featured' => true,
                        'access_level' => 'free',
                        'price_cents' => 0,
                        'current_version' => 1,
                        'snapshot' => $snapshot,
                        'documentation' => $documentation,
                        'published_at' => $publishedAt,
                    ],
                );

                $record->versions()->updateOrCreate(
                    ['version' => 1],
                    [
                        'created_by_user_id' => null,
                        'notes' => 'Initial FORMIQ demonstration release.',
                        'snapshot' => $snapshot,
                        'documentation' => $documentation,
                        'published_at' => $publishedAt,
                    ],
                );
            }
        });
    }

    /** @return list<array{category: string, attributes: array<string, mixed>, snapshot: array<string, mixed>, documentation: array<string, mixed>}> */
    private function products(): array
    {
        return [
            $this->product(
                'saas-dashboards',
                ['slug' => 'axis', 'name' => 'AXIS', 'tagline' => 'A precise system for modern SaaS and dashboards.', 'description' => 'AXIS pairs a confident indigo palette with compact, data-first components for subscription products and operational dashboards.'],
                'axis', 'ltr', 'Inter',
                ['primary' => '#4F46E5', 'secondary' => '#0F172A', 'accent' => '#06B6D4', 'background' => '#F8FAFC', 'surface' => '#FFFFFF', 'foreground' => '#172033', 'muted' => '#64748B', 'border' => '#DCE3EE', 'success' => '#15803D', 'warning' => '#B45309', 'danger' => '#B91C1C', 'radius' => '12px', 'space' => '8px'],
                ['Dashboard', 'Usage', 'Projects', 'Settings'],
                ['heading' => 'Workspace overview', 'body' => 'See how your product is growing.', 'metric' => 'Monthly active users', 'value' => '12,840', 'button' => 'View report', 'card' => 'Usage is up 12% this month.'],
                ['type' => 'analytics dashboard', 'tokens' => 'Color, typography, spacing, radius, and state tokens.', 'components' => 'Buttons, inputs, cards, badges, and navigation.', 'rtl' => 'LTR layout preview.'],
            ),
            $this->product(
                'beauty-commerce',
                ['slug' => 'pure', 'name' => 'PURE', 'tagline' => 'A quiet, tactile language for premium beauty commerce.', 'description' => 'PURE uses warm mineral neutrals, rose accents, and generous editorial spacing for skincare and beauty storefronts.'],
                'pure', 'ltr', 'Georgia',
                ['primary' => '#8C4B5A', 'secondary' => '#403337', 'accent' => '#E6B7A8', 'background' => '#FBF8F5', 'surface' => '#FFFFFF', 'foreground' => '#342B2B', 'muted' => '#75696A', 'border' => '#E9DEDA', 'success' => '#49735A', 'warning' => '#A46A2E', 'danger' => '#A53E42', 'radius' => '18px', 'space' => '10px'],
                ['Shop', 'Ingredients', 'Our story', 'Journal'],
                ['heading' => 'Care, thoughtfully made', 'body' => 'A simple ritual, grounded in gentle ingredients.', 'metric' => 'Daily moisture', 'value' => '01 / 03', 'button' => 'Explore the ritual', 'card' => 'A lightweight daily moisturizer for all skin types.'],
                ['type' => 'beauty ecommerce', 'tokens' => 'Warm neutral color, editorial typography, generous spacing, and soft radius tokens.', 'components' => 'Editorial buttons, product cards, form fields, and product labels.', 'rtl' => 'LTR storefront preview.'],
            ),
            $this->product(
                'arabic-business',
                ['slug' => 'nass', 'name' => 'NASS', 'tagline' => 'A business system built for Arabic-first RTL products.', 'description' => 'NASS brings legible Arabic typography, balanced green tones, and right-to-left navigation to business and service interfaces.'],
                'nass', 'rtl', 'Noto Sans Arabic',
                ['primary' => '#146B5B', 'secondary' => '#183B36', 'accent' => '#C58C45', 'background' => '#F5F8F6', 'surface' => '#FFFFFF', 'foreground' => '#19312D', 'muted' => '#5D716C', 'border' => '#D9E5E0', 'success' => '#28724B', 'warning' => '#9A641E', 'danger' => '#B13B3B', 'radius' => '14px', 'space' => '8px'],
                ['الرئيسية', 'العملاء', 'الفواتير', 'الإعدادات'],
                ['heading' => 'نظرة عامة على الأعمال', 'body' => 'تابع مؤشرات عملك من مساحة واحدة.', 'metric' => 'إجمالي الفواتير', 'value' => '٢٤٬٨٠٠ د.م.', 'button' => 'عرض التقرير', 'card' => 'ارتفعت المدفوعات بنسبة ٨٪ هذا الشهر.'],
                ['type' => 'Arabic business workspace', 'tokens' => 'Arabic-first typography, semantic colors, spacing, and component radius.', 'components' => 'RTL navigation, metric cards, buttons, and Arabic form fields.', 'rtl' => 'This original demo preview is rendered right to left.'],
            ),
        ];
    }

    /**
     * @param  array{slug: string, name: string, tagline: string, description: string}  $attributes
     * @param  array{primary: string, secondary: string, accent: string, background: string, surface: string, foreground: string, muted: string, border: string, success: string, warning: string, danger: string, radius: string, space: string}  $colors
     * @param  list<string>  $navigation
     * @param  array{heading: string, body: string, metric: string, value: string, button: string, card: string}  $copy
     * @param  array{type: string, tokens: string, components: string, rtl: string}  $documentation
     * @return array{category: string, attributes: array<string, mixed>, snapshot: array<string, mixed>, documentation: array<string, mixed>}
     */
    private function product(string $category, array $attributes, string $key, string $direction, string $font, array $colors, array $navigation, array $copy, array $documentation): array
    {
        $tokens = [];
        foreach (['primary', 'secondary', 'accent', 'background', 'surface', 'foreground', 'muted', 'border', 'success', 'warning', 'danger'] as $token) {
            $tokens['color.'.$token] = ['category' => 'color', 'type' => 'color', 'value' => $colors[$token]];
        }
        $tokens['radius.control'] = ['category' => 'radius', 'type' => 'text', 'value' => $colors['radius']];
        $tokens['spacing.unit'] = ['category' => 'spacing', 'type' => 'text', 'value' => $colors['space']];
        $tokens['typography.body'] = ['category' => 'typography', 'type' => 'text', 'value' => $font];

        $themeTokens = fn (string $mode): array => [
            ...$tokens,
            'color.background' => ['category' => 'color', 'type' => 'color', 'value' => $mode === 'dark' ? '#111827' : $colors['background']],
            'color.surface' => ['category' => 'color', 'type' => 'color', 'value' => $mode === 'dark' ? '#1F2937' : $colors['surface']],
            'color.foreground' => ['category' => 'color', 'type' => 'color', 'value' => $mode === 'dark' ? '#F8FAFC' : $colors['foreground']],
            'color.border' => ['category' => 'color', 'type' => 'color', 'value' => $mode === 'dark' ? '#475569' : $colors['border']],
        ];

        $components = [
            ['key' => 'button', 'name' => 'Button', 'description' => 'Primary action with a clear hover and focus treatment.', 'configuration' => ['variant' => 'primary', 'radius' => 'radius.control', 'height_px' => 44, 'focus_color' => 'color.accent']],
            ['key' => 'input', 'name' => 'Input', 'description' => 'A readable field with a visible label and focus ring.', 'configuration' => ['radius' => 'radius.control', 'height_px' => 44, 'focus_color' => 'color.primary']],
            ['key' => 'card', 'name' => 'Card', 'description' => 'A calm surface for a related group of information.', 'configuration' => ['radius' => 'radius.control', 'shadow' => 'soft']],
            ['key' => 'badge', 'name' => 'Status badge', 'description' => 'A compact status label with semantic color.', 'configuration' => ['success_color' => 'color.success', 'warning_color' => 'color.warning']],
        ];

        return [
            'category' => $category,
            'attributes' => $attributes + ['access_level' => 'free', 'price_cents' => 0, 'sort_order' => 10],
            'snapshot' => [
                'schema_version' => 1,
                'name' => $attributes['name'],
                'direction' => $direction,
                'typography' => ['family' => $font, 'heading' => $font, 'body' => $font],
                'navigation' => $navigation,
                'themes' => [
                    'light' => ['name' => 'Light', 'mode' => 'light', 'tokens' => $themeTokens('light')],
                    'dark' => ['name' => 'Dark', 'mode' => 'dark', 'tokens' => $themeTokens('dark')],
                ],
                'components' => $components,
                'preview_copy' => $copy,
            ],
            'documentation' => [
                'overview' => $documentation['type'],
                'design_principles' => [
                    'Keep hierarchy clear and actions easy to find.',
                    'Use semantic tokens consistently across both themes.',
                    'Respect keyboard focus and reduced-motion preferences.',
                ],
                'tokens' => $documentation['tokens'],
                'components' => $documentation['components'],
                'direction' => $documentation['rtl'],
                'license' => 'FORMIQ demonstration catalog item. Preview content only; a reuse license, purchase, and download are not currently offered.',
            ],
        ];
    }
}
