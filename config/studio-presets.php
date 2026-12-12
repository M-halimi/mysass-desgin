<?php

return [
    'base_tokens' => [
        'neutral' => [
            '50' => '#F8FAFC', '100' => '#F1F5F9', '200' => '#E2E8F0', '300' => '#CBD5E1',
            '400' => '#94A3B8', '500' => '#64748B', '600' => '#475569', '700' => '#334155',
            '800' => '#1E293B', '900' => '#0F172A', '950' => '#020617',
        ],
        'light' => [
            'background' => '#FFFFFF', 'foreground' => '#17211D', 'surface' => '#F7F8F6', 'border' => '#DDE4DF',
        ],
        'dark' => [
            'background' => '#111714', 'foreground' => '#F2F5F3', 'surface' => '#1A211D', 'border' => '#35413A',
        ],
        'state' => [
            'success' => '#16834A', 'warning' => '#A45A08', 'error' => '#C33C3C', 'information' => '#2563A6',
        ],
        'on_primary' => '#FFFFFF',
        'on_secondary' => '#FFFFFF',
        'typography' => ['heading' => 'noto-sans', 'body' => 'noto-sans', 'base_size_px' => 16, 'scale_ratio' => 1.25],
        'spacing' => ['unit_px' => 4, 'scale' => [0, 4, 8, 12, 16, 24, 32]],
        'radius' => ['sm' => 6, 'md' => 12, 'lg' => 20],
        'motion' => ['fast_ms' => 120, 'standard_ms' => 220, 'respect_reduced_motion' => true],
        'gradient' => ['angle' => 135, 'from' => 'primary', 'to' => 'accent'],
        'components' => [
            'button' => ['variant' => 'primary', 'radius' => 'md', 'height_px' => 44],
            'input' => ['radius' => 'md', 'height_px' => 44, 'focus_color' => 'primary'],
            'card' => ['radius' => 'lg', 'shadow' => 'soft'],
        ],
    ],
    'sections' => [
        'saas-tech' => ['navigation', 'hero', 'features', 'pricing', 'testimonials', 'call_to_action', 'footer'],
        'ecommerce' => ['navigation', 'hero', 'product_grid', 'benefits', 'testimonials', 'footer'],
        'beauty' => ['navigation', 'hero', 'product_grid', 'editorial', 'testimonials', 'footer'],
        'luxury' => ['navigation', 'hero', 'editorial', 'gallery', 'call_to_action', 'footer'],
        'corporate' => ['navigation', 'hero', 'services', 'statistics', 'testimonials', 'contact', 'footer'],
        'portfolio' => ['navigation', 'hero', 'gallery', 'about', 'testimonials', 'contact', 'footer'],
        'creative-agency' => ['navigation', 'hero', 'services', 'gallery', 'testimonials', 'contact', 'footer'],
        'education' => ['navigation', 'hero', 'features', 'courses', 'testimonials', 'call_to_action', 'footer'],
        'healthcare' => ['navigation', 'hero', 'services', 'benefits', 'testimonials', 'contact', 'footer'],
        'restaurant' => ['navigation', 'hero', 'menu', 'gallery', 'testimonials', 'contact', 'footer'],
        'finance' => ['navigation', 'hero', 'features', 'statistics', 'trust', 'call_to_action', 'footer'],
        'minimal-editorial' => ['navigation', 'hero', 'editorial', 'articles', 'newsletter', 'footer'],
    ],
    'presets' => [
        'saas-tech' => ['name' => 'SaaS / technology', 'category' => 'Technology', 'description' => 'A clear, confident foundation for software products.', 'sample_name' => 'Northstar', 'colors' => ['primary' => '#3157C8', 'secondary' => '#243B79', 'accent' => '#B8F36B', 'dark_primary' => '#9FB4FF']],
        'ecommerce' => ['name' => 'E-commerce', 'category' => 'Commerce', 'description' => 'A crisp storefront palette designed around product clarity.', 'sample_name' => 'Common Goods', 'colors' => ['primary' => '#A9442C', 'secondary' => '#59372D', 'accent' => '#F4C66A', 'dark_primary' => '#E79A82']],
        'beauty' => ['name' => 'Beauty', 'category' => 'Lifestyle', 'description' => 'Soft mineral neutrals with a warm, expressive accent.', 'sample_name' => 'Morrow Skin', 'colors' => ['primary' => '#A75669', 'secondary' => '#6E4A54', 'accent' => '#EBC9BF', 'dark_primary' => '#E8AEBB'], 'typography' => ['heading_font' => 'serif']],
        'luxury' => ['name' => 'Luxury', 'category' => 'Lifestyle', 'description' => 'Restrained dark tones and a quiet metallic accent.', 'sample_name' => 'Maison Élan', 'colors' => ['primary' => '#332A22', 'secondary' => '#75634A', 'accent' => '#C5A76B', 'dark_primary' => '#D1B98F'], 'typography' => ['heading_font' => 'serif']],
        'corporate' => ['name' => 'Corporate', 'category' => 'Business', 'description' => 'A dependable, accessible palette for business services.', 'sample_name' => 'Meridian Group', 'colors' => ['primary' => '#174A69', 'secondary' => '#356E72', 'accent' => '#E7B95D', 'dark_primary' => '#93C1DA']],
        'portfolio' => ['name' => 'Portfolio', 'category' => 'Creative', 'description' => 'A focused canvas that lets selected work lead.', 'sample_name' => 'Studio N°8', 'colors' => ['primary' => '#343B55', 'secondary' => '#72788D', 'accent' => '#D5E36F', 'dark_primary' => '#B5BCD4']],
        'creative-agency' => ['name' => 'Creative agency', 'category' => 'Creative', 'description' => 'Expressive color for an independent creative practice.', 'sample_name' => 'Odd Hours', 'colors' => ['primary' => '#6537A8', 'secondary' => '#D14970', 'accent' => '#F2C94C', 'dark_primary' => '#D1B2FA']],
        'education' => ['name' => 'Education', 'category' => 'Education', 'description' => 'Friendly contrast and calm structure for learning tools.', 'sample_name' => 'Open Academy', 'colors' => ['primary' => '#276B57', 'secondary' => '#345A8A', 'accent' => '#F2C45E', 'dark_primary' => '#93D4B6']],
        'healthcare' => ['name' => 'Healthcare', 'category' => 'Healthcare', 'description' => 'Calm, legible colors for care and wellbeing services.', 'sample_name' => 'Kindred Health', 'colors' => ['primary' => '#267A78', 'secondary' => '#385C79', 'accent' => '#E7AFA0', 'dark_primary' => '#8DD0CB']],
        'restaurant' => ['name' => 'Restaurant', 'category' => 'Food and drink', 'description' => 'Warm, ingredient-led tones for hospitality brands.', 'sample_name' => 'Olive & Ember', 'colors' => ['primary' => '#785239', 'secondary' => '#45634B', 'accent' => '#D89A50', 'dark_primary' => '#D6AB88']],
        'finance' => ['name' => 'Finance', 'category' => 'Finance', 'description' => 'Measured blues and greens for a trustworthy financial product.', 'sample_name' => 'Cedar Finance', 'colors' => ['primary' => '#174E67', 'secondary' => '#1F7169', 'accent' => '#D5B65E', 'dark_primary' => '#91C8E0']],
        'minimal-editorial' => ['name' => 'Minimal editorial', 'category' => 'Publishing', 'description' => 'A typography-led starting point with subtle color.', 'sample_name' => 'Field Notes', 'colors' => ['primary' => '#3B4B46', 'secondary' => '#77736B', 'accent' => '#C6A880', 'dark_primary' => '#B5C1BB'], 'typography' => ['base_size_px' => 17, 'scale_ratio' => 1.3, 'heading_font' => 'serif'], 'spacing' => ['unit_px' => 5, 'scale' => [0, 5, 10, 15, 20, 30, 40]], 'radius' => ['sm' => 2, 'md' => 4, 'lg' => 8]],
    ],
];
