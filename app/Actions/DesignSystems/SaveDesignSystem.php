<?php

namespace App\Actions\DesignSystems;

use App\Models\DesignSystem;
use App\Models\DesignSystemTheme;
use App\Models\User;
use App\Support\DesignSystems\ComponentMotionCatalog;
use App\Support\DesignSystems\ComponentRegistry;
use App\Support\DesignSystems\ResponsiveConfiguration;
use App\Support\DesignSystems\TokenValueValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveDesignSystem
{
    public function __construct(
        private readonly DesignSystemSnapshot $snapshot,
        private readonly ComponentRegistry $components,
        private readonly TokenValueValidator $tokenValues,
    ) {}

    /**
     * @param  array{name: string, description: ?string}  $details
     * @param  array<string, string>  $tokenValues
     * @param  array<string, string>|null  $tokenReferences  Semantic token keys mapped to primitive token keys. Null preserves stored references; an empty array clears them.
     * @param  array<string, array<string, mixed>>  $componentValues
     * @param  array{name?: string|null, notes?: string|null}  $snapshotDetails
     */
    public function handle(
        User $user,
        DesignSystem $designSystem,
        DesignSystemTheme $theme,
        array $details,
        array $tokenValues,
        array $componentValues,
        int $lockVersion,
        bool $createSnapshot = true,
        array $snapshotDetails = [],
        ?array $tokenReferences = null,
        ?int $mobileBreakpoint = null,
    ): ?DesignSystem {
        if ($mobileBreakpoint !== null && ! ResponsiveConfiguration::acceptsMobileBreakpoint($mobileBreakpoint)) {
            throw ValidationException::withMessages(['mobileBreakpoint' => 'Choose a mobile breakpoint between 480px and 1024px.']);
        }

        return DB::transaction(function () use ($user, $designSystem, $theme, $details, $tokenValues, $componentValues, $lockVersion, $createSnapshot, $snapshotDetails, $tokenReferences, $mobileBreakpoint): ?DesignSystem {
            $system = DesignSystem::query()
                ->where('workspace_id', $designSystem->workspace_id)
                ->where('id', $designSystem->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($system->lock_version !== $lockVersion) {
                return null;
            }

            $currentTheme = $system->themes()
                ->where('workspace_id', $system->workspace_id)
                ->where('id', $theme->getKey())
                ->firstOrFail();
            $availableTokens = $currentTheme->tokens()->get()->keyBy('token_key');

            $references = [];
            if ($tokenReferences === null) {
                foreach ($availableTokens as $token) {
                    $incomingValue = $tokenValues[$token->token_key] ?? null;
                    if (($token->layer ?? 'semantic') === 'semantic'
                        && is_string($token->reference_token_key)
                        && (! is_string($incomingValue) || $incomingValue === $token->value)) {
                        $references[$token->token_key] = $token->reference_token_key;
                    }
                }
            } else {
                foreach ($tokenReferences as $semanticKey => $primitiveKey) {
                    $semantic = $availableTokens->get($semanticKey);
                    if (! $semantic || ($semantic->layer ?? 'semantic') !== 'semantic') {
                        throw ValidationException::withMessages(['tokenReferences' => 'Choose a reference for a semantic token.']);
                    }
                    if ($primitiveKey === '') {
                        continue;
                    }

                    $primitive = $availableTokens->get($primitiveKey);
                    if (! $primitive || $primitive->layer !== 'primitive'
                        || $primitive->category !== $semantic->category
                        || $primitive->input_type !== $semantic->input_type) {
                        throw ValidationException::withMessages(["tokenReferences.{$semanticKey}" => 'Choose a primitive token with the matching category and type.']);
                    }

                    $references[$semanticKey] = $primitiveKey;
                }
            }

            foreach ($references as $semanticKey => $primitiveKey) {
                $semantic = $availableTokens->get($semanticKey);
                $primitive = $availableTokens->get($primitiveKey);
                if (! $semantic || ($semantic->layer ?? 'semantic') !== 'semantic'
                    || ! $primitive || $primitive->layer !== 'primitive'
                    || $primitive->category !== $semantic->category
                    || $primitive->input_type !== $semantic->input_type) {
                    throw ValidationException::withMessages(["tokenReferences.{$semanticKey}" => 'Choose a primitive token with the matching category and type.']);
                }
            }

            foreach ($tokenValues as $key => $value) {
                $token = $availableTokens->get($key);

                if (! $token || ! $this->tokenValues->accepts($token->input_type, $value)) {
                    throw ValidationException::withMessages(["tokens.{$key}" => 'Enter a supported value for this design token.']);
                }

                $token->update(['value' => $value]);
            }

            foreach ($availableTokens as $token) {
                if (($token->layer ?? 'semantic') !== 'semantic') {
                    if ($token->reference_token_key !== null) {
                        $token->update(['reference_token_key' => null]);
                    }

                    continue;
                }

                $primitiveKey = $references[$token->token_key] ?? null;
                $updates = ['reference_token_key' => $primitiveKey];
                if ($primitiveKey !== null) {
                    $updates['value'] = $availableTokens->get($primitiveKey)->value;
                }
                if ($token->reference_token_key !== $primitiveKey
                    || ($primitiveKey !== null && $token->value !== $updates['value'])) {
                    $token->update($updates);
                }
            }

            $components = $system->components()->get()->keyBy('component_key');

            foreach ($componentValues as $key => $input) {
                $component = $components->get($key);
                $expectedFields = $this->components->fields($key);
                $configuration = $input['configuration'] ?? null;
                $variant = is_array($configuration)
                    ? ($configuration['variant'] ?? $this->components->defaultVariant($key))
                    : null;
                $mobileConfiguration = $input['mobile_configuration'] ?? $component->mobile_configuration ?? [];
                $motionConfiguration = $input['motion_configuration']
                    ?? $component->motion_configuration
                    ?? ComponentMotionCatalog::defaults($key);

                if (! $component || ! $expectedFields
                    || ! is_array($configuration)
                    || array_diff(array_keys($configuration), [...array_keys($expectedFields), 'variant']) !== []
                    || array_diff(array_keys($expectedFields), array_keys($configuration)) !== []
                    || ! $this->components->supportsVariant($key, $variant)
                    || ! is_array($mobileConfiguration)
                    || array_diff(array_keys($mobileConfiguration), array_keys($expectedFields)) !== []) {
                    throw ValidationException::withMessages(["components.{$key}" => 'Choose a supported component configuration.']);
                }

                $errors = [];
                $validatedConfiguration = [];
                $validatedMobileConfiguration = [];

                foreach ($expectedFields as $field => $category) {
                    $tokenKey = $configuration[$field] ?? null;
                    $token = is_string($tokenKey) ? $availableTokens->get($tokenKey) : null;

                    if (! $token || ($token->layer ?? 'semantic') !== 'semantic' || $token->category !== $category) {
                        $errors["components.{$key}.configuration.{$field}"] = 'Choose a token from the matching category.';
                    } else {
                        $validatedConfiguration[$field] = $tokenKey;
                    }
                }

                foreach ($mobileConfiguration as $field => $tokenKey) {
                    if (! is_string($tokenKey) || $tokenKey === '') {
                        continue;
                    }
                    $token = $availableTokens->get($tokenKey);
                    $category = $expectedFields[$field] ?? null;
                    if (! $token || ! is_string($category)
                        || ($token->layer ?? 'semantic') !== 'semantic'
                        || $token->category !== $category) {
                        $errors["components.{$key}.mobile_configuration.{$field}"] = 'Choose a semantic token from the matching category.';

                        continue;
                    }
                    $validatedMobileConfiguration[$field] = $tokenKey;
                }

                $validatedMotionConfiguration = is_array($motionConfiguration)
                    ? ComponentMotionCatalog::normalize($motionConfiguration, $key)
                    : null;
                if ($validatedMotionConfiguration === null) {
                    throw ValidationException::withMessages(["components.{$key}.motion_configuration" => 'Choose a supported component motion preset.']);
                }
                $durationToken = $availableTokens->get($validatedMotionConfiguration['duration_token']);
                if (! $durationToken || ($durationToken->layer ?? 'semantic') !== 'semantic'
                    || $durationToken->category !== 'motion' || $durationToken->input_type !== 'duration') {
                    throw ValidationException::withMessages(["components.{$key}.motion_configuration.duration_token" => 'Choose a supported motion duration token.']);
                }

                if ($errors !== []) {
                    throw ValidationException::withMessages($errors);
                }
                $validatedConfiguration['variant'] = $variant;

                $name = $input['name'] ?? null;
                $description = $input['description'] ?? null;

                if (! is_string($name)
                    || ($description !== null && ! is_string($description))
                    || trim($name) === ''
                    || mb_strlen($name) > 100
                    || ($description !== null && mb_strlen($description) > 255)) {
                    throw ValidationException::withMessages(["components.{$key}.name" => 'Enter a component name under 100 characters and a description under 255 characters.']);
                }

                $component->update([
                    'name' => trim($name),
                    'description' => $description === null ? null : trim($description),
                    'configuration' => $validatedConfiguration,
                    'mobile_configuration' => $validatedMobileConfiguration,
                    'motion_configuration' => $validatedMotionConfiguration,
                ]);
            }

            $updates = [
                'name' => $details['name'],
                'description' => $details['description'],
                'lock_version' => $system->lock_version + 1,
                'status' => 'draft',
            ];
            if ($createSnapshot) {
                $updates['revision'] = $system->revision + 1;
            }
            if ($mobileBreakpoint !== null) {
                $currentSettings = $system->getAttribute('settings');
                $settings = is_array($currentSettings) ? $currentSettings : [];
                $settings['mobile_breakpoint_px'] = $mobileBreakpoint;
                $updates['settings'] = $settings;
            }
            $system->update($updates);

            $system->load(['themes.tokens', 'components']);
            if ($createSnapshot) {
                $version = ((int) $system->versions()->max('version')) + 1;
                $system->versions()->create([
                    'workspace_id' => $system->workspace_id,
                    'created_by_user_id' => $user->getKey(),
                    'version' => $version,
                    'name' => $snapshotDetails['name'] ?? 'Draft version '.$version,
                    'notes' => $snapshotDetails['notes'] ?? null,
                    'status' => 'draft',
                    'snapshot' => $this->snapshot->capture($system),
                    'created_at' => now(),
                ]);
                $system->forceFill(['revision' => $version])->save();

                $system->workspace->activities()->create([
                    'actor_user_id' => $user->getKey(),
                    'event' => 'design_system.updated',
                    'subject_type' => DesignSystem::class,
                    'subject_id' => $system->getKey(),
                    'created_at' => now(),
                ]);
            }

            return $system->refresh();
        });
    }
}
