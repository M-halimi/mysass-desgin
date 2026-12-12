<?php

namespace App\Support\FeatureFlags;

use App\Models\PlatformFeatureFlag;

class FeatureFlagManager
{
    /** @var array<string, bool> */
    private array $resolved = [];

    public function enabled(string $key): bool
    {
        if (array_key_exists($key, $this->resolved)) {
            return $this->resolved[$key];
        }

        $definition = config('features.flags.'.$key);
        if (! is_array($definition)) {
            return $this->resolved[$key] = false;
        }

        if (! ($definition['mutable'] ?? false)) {
            return $this->resolved[$key] = false;
        }

        $enabled = PlatformFeatureFlag::query()->where('key', $key)->value('enabled');

        return $this->resolved[$key] = $enabled === null
            ? (bool) ($definition['default'] ?? false)
            : (bool) $enabled;
    }

    public function mutable(string $key): bool
    {
        $definition = config('features.flags.'.$key);

        return is_array($definition) && (bool) ($definition['mutable'] ?? false);
    }

    /** @return list<array{key: string, enabled: bool, mutable: bool, default: bool}> */
    public function all(): array
    {
        $definitions = config('features.flags', []);
        if (! is_array($definitions)) {
            return [];
        }

        $stored = PlatformFeatureFlag::query()->pluck('enabled', 'key');
        $flags = [];
        foreach ($definitions as $key => $definition) {
            if (! is_string($key) || ! is_array($definition)) {
                continue;
            }

            $mutable = (bool) ($definition['mutable'] ?? false);
            $default = (bool) ($definition['default'] ?? false);
            $enabled = $mutable ? (bool) ($stored[$key] ?? $default) : false;
            $this->resolved[$key] = $enabled;
            $flags[] = compact('key', 'enabled', 'mutable', 'default');
        }

        return $flags;
    }

    public function forget(string $key): void
    {
        unset($this->resolved[$key]);
    }
}
