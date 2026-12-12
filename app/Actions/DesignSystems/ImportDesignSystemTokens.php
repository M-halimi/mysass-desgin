<?php

namespace App\Actions\DesignSystems;

use App\Models\DesignSystem;
use App\Models\DesignSystemTheme;
use App\Models\User;
use App\Support\DesignSystems\TokenValueValidator;
use Illuminate\Validation\ValidationException;
use JsonException;
use stdClass;

class ImportDesignSystemTokens
{
    public function __construct(
        private readonly SaveDesignSystem $saveDesignSystem,
        private readonly TokenValueValidator $tokenValues,
    ) {}

    public function handle(
        User $user,
        DesignSystem $designSystem,
        DesignSystemTheme $theme,
        string $contents,
        int $lockVersion,
    ): ?DesignSystem {
        try {
            $document = json_decode($contents, false, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages(['import_file' => 'Upload a valid JSON token file.']);
        }

        if (! $document instanceof stdClass) {
            throw ValidationException::withMessages(['import_file' => 'The JSON document must be an object.']);
        }

        $data = get_object_vars($document);
        if (array_diff(array_keys($data), ['schema_version', 'theme_key', 'tokens', 'references']) !== []
            || ($data['schema_version'] ?? null) !== 1
            || ($data['theme_key'] ?? null) !== $theme->theme_key
            || ! ($data['tokens'] ?? null) instanceof stdClass
            || (array_key_exists('references', $data) && ! $data['references'] instanceof stdClass)) {
            throw ValidationException::withMessages(['import_file' => 'Use the exported token format for the selected theme.']);
        }

        $importedTokens = get_object_vars($data['tokens']);
        if ($importedTokens === [] || count($importedTokens) > 256) {
            throw ValidationException::withMessages(['import_file' => 'The file must contain between 1 and 256 token values.']);
        }

        $availableTokens = $theme->tokens()->get()->keyBy('token_key');
        $validatedValues = [];
        foreach ($importedTokens as $key => $value) {
            $token = $availableTokens->get($key);
            if (! $token || ! is_string($value) || ! $this->tokenValues->accepts($token->input_type, $value)) {
                throw ValidationException::withMessages(['import_file' => 'The file contains an unknown token or an unsupported token value.']);
            }

            $validatedValues[$key] = $value;
        }

        $references = $availableTokens
            ->filter(fn ($token): bool => ($token->layer ?? 'semantic') === 'semantic' && is_string($token->reference_token_key))
            ->mapWithKeys(fn ($token): array => [$token->token_key => $token->reference_token_key])
            ->all();
        $importedReferences = array_key_exists('references', $data) ? get_object_vars($data['references']) : [];
        if ($importedReferences !== [] && array_diff(array_keys($importedReferences), array_keys($validatedValues)) !== []) {
            throw ValidationException::withMessages(['import_file' => 'A token reference must belong to a token value included in the file.']);
        }
        foreach ($importedReferences as $semanticKey => $primitiveKey) {
            $semantic = $availableTokens->get($semanticKey);
            if (! $semantic || ($semantic->layer ?? 'semantic') !== 'semantic' || ! is_string($primitiveKey)) {
                throw ValidationException::withMessages(['import_file' => 'The file contains an invalid token reference.']);
            }
            if ($primitiveKey === '') {
                continue;
            }

            $primitive = $availableTokens->get($primitiveKey);
            if (! $primitive || $primitive->layer !== 'primitive'
                || $primitive->category !== $semantic->category
                || $primitive->input_type !== $semantic->input_type) {
                throw ValidationException::withMessages(['import_file' => 'The file references an incompatible primitive token.']);
            }
        }
        foreach ($validatedValues as $key => $_value) {
            $token = $availableTokens->get($key);
            if (($token->layer ?? 'semantic') === 'semantic') {
                unset($references[$key]);
                if (isset($importedReferences[$key])) {
                    $references[$key] = $importedReferences[$key];
                }
            }
        }

        return $this->saveDesignSystem->handle(
            $user,
            $designSystem,
            $theme,
            ['name' => $designSystem->name, 'description' => $designSystem->description],
            $validatedValues,
            [],
            $lockVersion,
            true,
            ['name' => 'Imported token values', 'notes' => 'Imported from a validated JSON token file.'],
            $references,
        );
    }
}
