<?php

namespace App\Support\DesignSystems;

class ComponentRegistry
{
    /** @return array<string, array{name: string, description: string, fields: array<string, string>, configuration: array<string, string>, mobile_configuration: array<string, string>, motion_configuration: array{effect: string, duration_token: string}, variants: list<string>, states: list<string>}> */
    public function definitions(): array
    {
        $states = ['default', 'hover', 'active', 'focus', 'disabled', 'loading', 'error', 'success'];

        return [
            'button' => [
                'name' => 'Primary button',
                'description' => 'A primary action with accessible foreground and radius tokens.',
                'fields' => [
                    'background_token' => 'color',
                    'foreground_token' => 'color',
                    'radius_token' => 'radius',
                ],
                'configuration' => [
                    'background_token' => 'color_primary',
                    'foreground_token' => 'color_on_primary',
                    'radius_token' => 'radius_control',
                    'variant' => 'primary',
                ],
                'mobile_configuration' => [],
                'motion_configuration' => ComponentMotionCatalog::defaults('button'),
                'variants' => ['primary', 'secondary', 'quiet', 'danger'],
                'states' => $states,
            ],
            'input' => [
                'name' => 'Text input',
                'description' => 'A field with a visible border, focus color, and control radius.',
                'fields' => [
                    'border_token' => 'color',
                    'focus_token' => 'color',
                    'radius_token' => 'radius',
                ],
                'configuration' => [
                    'border_token' => 'color_border',
                    'focus_token' => 'color_primary',
                    'radius_token' => 'radius_control',
                    'variant' => 'text',
                ],
                'mobile_configuration' => [],
                'motion_configuration' => ComponentMotionCatalog::defaults('input'),
                'variants' => ['text', 'email', 'search', 'password'],
                'states' => $states,
            ],
            'card' => [
                'name' => 'Content card',
                'description' => 'A surface component with a border, radius, and shadow.',
                'fields' => [
                    'background_token' => 'color',
                    'border_token' => 'color',
                    'radius_token' => 'radius',
                    'shadow_token' => 'shadow',
                ],
                'configuration' => [
                    'background_token' => 'color_surface',
                    'border_token' => 'color_border',
                    'radius_token' => 'radius_card',
                    'shadow_token' => 'shadow_card',
                    'variant' => 'plain',
                ],
                'mobile_configuration' => [],
                'motion_configuration' => ComponentMotionCatalog::defaults('card'),
                'variants' => ['plain', 'outlined', 'elevated'],
                'states' => $states,
            ],
        ];
    }

    /** @return list<array{key: string, name: string, description: string, configuration: array<string, string>, mobile_configuration: array<string, string>, motion_configuration: array{effect: string, duration_token: string}}> */
    public function defaults(): array
    {
        $components = [];

        foreach ($this->definitions() as $key => $definition) {
            $components[] = [
                'key' => $key,
                'name' => $definition['name'],
                'description' => $definition['description'],
                'configuration' => $definition['configuration'],
                'mobile_configuration' => $definition['mobile_configuration'],
                'motion_configuration' => $definition['motion_configuration'],
            ];
        }

        return $components;
    }

    /** @return array<string, string>|null */
    public function fields(string $key): ?array
    {
        return $this->definitions()[$key]['fields'] ?? null;
    }

    /** @return list<string> */
    public function variants(string $key): array
    {
        return $this->definitions()[$key]['variants'] ?? [];
    }

    public function defaultVariant(string $key): ?string
    {
        return $this->variants($key)[0] ?? null;
    }

    public function supportsVariant(string $key, mixed $variant): bool
    {
        return is_string($variant) && in_array($variant, $this->variants($key), true);
    }

    public function normalizeVariant(string $key, mixed $variant): ?string
    {
        return $this->supportsVariant($key, $variant) ? $variant : $this->defaultVariant($key);
    }

    /** @param list<array<string, mixed>> $components
     * @param  array{source_commit: string, source_url: string, license: string, count: int}  $buttonLibrary
     * @return array{schema_version: int, components: list<array<string, mixed>>, button_library: array{source_commit: string, source_url: string, license: string, count: int, metadata_file: string}}
     */
    public function package(array $components, array $buttonLibrary): array
    {
        $definitions = $this->definitions();
        $registered = [];

        foreach ($components as $component) {
            $key = $component['key'] ?? null;
            if (! is_string($key) || ! isset($definitions[$key])) {
                continue;
            }

            $registered[] = [
                ...$component,
                'definition' => $definitions[$key],
            ];
        }

        return [
            'schema_version' => 1,
            'components' => $registered,
            'button_library' => [
                ...$buttonLibrary,
                'metadata_file' => 'button-library.json',
            ],
        ];
    }
}
