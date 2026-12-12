<?php

namespace App\Http\Controllers;

use App\Actions\Compliance\CreateComplianceRuleSetVersion;
use App\Actions\Compliance\RunComplianceComparison;
use App\Actions\Workspaces\ResolveCurrentWorkspace;
use App\Models\ComplianceComparison;
use App\Models\DesignSystem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use JsonException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ComplianceController extends Controller
{
    public function index(Request $request, ResolveCurrentWorkspace $currentWorkspace): View
    {
        $workspace = $currentWorkspace->handle($request->user());
        Gate::authorize('viewAny', [ComplianceComparison::class, $workspace]);

        $designSystems = $workspace->designSystems()
            ->whereNull('archived_at')
            ->with('themes')
            ->orderBy('name')
            ->get();
        $ruleSets = $workspace->complianceRuleSets()
            ->with(['designSystem', 'creator'])
            ->orderBy('rule_key')
            ->orderByDesc('version')
            ->get();
        $comparisons = $workspace->complianceComparisons()
            ->with(['designSystem', 'ruleSet', 'creator'])
            ->orderByDesc('generated_at')
            ->limit(20)
            ->get();

        return view('compliance.index', compact('workspace', 'designSystems', 'ruleSets', 'comparisons'));
    }

    public function storeProfile(
        Request $request,
        ResolveCurrentWorkspace $currentWorkspace,
        CreateComplianceRuleSetVersion $createRuleSet,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        $data = $request->validate([
            'design_system_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:120'],
            'theme_key' => ['required', 'string', 'alpha_dash:ascii', 'max:64'],
        ]);
        $designSystem = DesignSystem::query()
            ->where('workspace_id', $workspace->getKey())
            ->whereNull('archived_at')
            ->whereKey($data['design_system_id'])
            ->firstOrFail();
        Gate::authorize('update', $designSystem);
        $this->ensureThemeExists($designSystem, $data['theme_key']);
        $definition = $this->validatedDefinition($request);

        $profile = $createRuleSet->create(
            $request->user(),
            $designSystem,
            $data['name'],
            $data['theme_key'],
            $definition,
        );

        return back()->with('status', __('compliance.profile_created', ['version' => $profile->version]));
    }

    public function storeProfileVersion(
        Request $request,
        int $ruleSet,
        ResolveCurrentWorkspace $currentWorkspace,
        CreateComplianceRuleSetVersion $createRuleSet,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        $source = $workspace->complianceRuleSets()->findOrFail($ruleSet);
        $designSystem = DesignSystem::query()
            ->where('workspace_id', $workspace->getKey())
            ->whereNull('archived_at')
            ->whereKey($source->design_system_id)
            ->firstOrFail();
        Gate::authorize('update', $designSystem);
        $this->ensureThemeExists($designSystem, $source->theme_key);
        $definition = $this->validatedDefinition($request);
        $profile = $createRuleSet->createNext($request->user(), $source, $definition);

        return back()->with('status', __('compliance.profile_version_created', ['version' => $profile->version]));
    }

    /** @throws JsonException */
    public function compare(
        Request $request,
        int $ruleSet,
        ResolveCurrentWorkspace $currentWorkspace,
        RunComplianceComparison $runComparison,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        $profile = $workspace->complianceRuleSets()->findOrFail($ruleSet);
        $designSystem = $workspace->designSystems()->whereNull('archived_at')->findOrFail($profile->design_system_id);
        Gate::authorize('update', $designSystem);

        $validated = $request->validate([
            'source_type' => ['required', Rule::in(['imported_tokens', 'local_fixture'])],
            'actual_json' => ['required', 'string', 'max:262144'],
        ]);
        $actual = $this->decodeActual($validated['actual_json'], $profile->theme_key, $validated['source_type']);
        $comparison = $runComparison->handle($request->user(), $profile, $validated['source_type'], $actual);

        return redirect()->route('compliance.comparisons.show', $comparison)
            ->with('status', __('compliance.comparison_created'));
    }

    public function show(
        Request $request,
        int $comparison,
        ResolveCurrentWorkspace $currentWorkspace,
    ): View {
        $record = $this->workspaceComparison($request, $comparison, $currentWorkspace);

        return view('compliance.show', ['comparison' => $record->load(['designSystem', 'ruleSet', 'creator'])]);
    }

    public function download(
        Request $request,
        int $comparison,
        ResolveCurrentWorkspace $currentWorkspace,
    ): StreamedResponse {
        $record = $this->workspaceComparison($request, $comparison, $currentWorkspace);
        $contents = json_encode(
            $record->snapshot,
            JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        )."\n";

        return response()->streamDownload(
            static function () use ($contents): void {
                echo $contents;
            },
            'compliance-comparison-'.$record->getKey().'.json',
            [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Cache-Control' => 'private, no-store',
                'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'none'; base-uri 'none'",
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    /** @return array<string, mixed> */
    private function validatedDefinition(Request $request): array
    {
        $severities = ['critical', 'high', 'medium', 'low', 'info'];
        $data = $request->validate([
            'normalization.root_font_size_px' => ['required', 'numeric', 'min:8', 'max:24'],
            'tolerances.color_delta' => ['required', 'numeric', 'min:0', 'max:100'],
            'tolerances.typography_px' => ['required', 'numeric', 'min:0', 'max:32'],
            'tolerances.typography_ratio' => ['required', 'numeric', 'min:0', 'max:1'],
            'tolerances.spacing_px' => ['required', 'numeric', 'min:0', 'max:64'],
            'tolerances.radius_px' => ['required', 'numeric', 'min:0', 'max:64'],
            'severities.missing' => ['required', Rule::in($severities)],
            'severities.invalid_actual' => ['required', Rule::in($severities)],
            'severities.invalid_baseline' => ['required', Rule::in($severities)],
            'severities.out_of_tolerance' => ['required', Rule::in($severities)],
            'severities.mismatch' => ['required', Rule::in($severities)],
            'severities.component_missing' => ['required', Rule::in($severities)],
            'severities.component_mismatch' => ['required', Rule::in($severities)],
            'severities.component_unexpected' => ['required', Rule::in($severities)],
            'severities.unexpected' => ['required', Rule::in($severities)],
        ]);

        return [
            'schema_version' => 1,
            'categories' => ['color', 'typography', 'spacing', 'radius', 'component'],
            'normalization' => ['root_font_size_px' => (float) $data['normalization']['root_font_size_px']],
            'tolerances' => array_map(static fn (mixed $value): float => (float) $value, $data['tolerances']),
            'severities' => $data['severities'],
        ];
    }

    /** @return array<string, mixed> */
    private function decodeActual(string $json, string $themeKey, string $sourceType): array
    {
        try {
            $actual = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages(['actual_json' => __('compliance.invalid_json')]);
        }

        $allowed = ['schema_version', 'theme_key', 'tokens', 'measurements', 'components'];
        if (! is_array($actual) || array_is_list($actual) || array_diff(array_keys($actual), $allowed) !== []) {
            throw ValidationException::withMessages(['actual_json' => __('compliance.invalid_document')]);
        }

        if (($actual['schema_version'] ?? null) !== 1 || ($actual['theme_key'] ?? null) !== $themeKey) {
            throw ValidationException::withMessages(['actual_json' => __('compliance.wrong_theme')]);
        }

        foreach (['tokens', 'measurements'] as $field) {
            $values = $actual[$field] ?? [];
            if (! is_array($values) || count($values) > 256) {
                throw ValidationException::withMessages(['actual_json' => __('compliance.invalid_document')]);
            }
            foreach ($values as $key => $value) {
                if (! is_string($key) || preg_match('/\A[A-Za-z0-9_.-]{1,64}\z/', $key) !== 1
                    || (! is_string($value) && ! is_int($value) && ! is_float($value))
                    || strlen((string) $value) > 255) {
                    throw ValidationException::withMessages(['actual_json' => __('compliance.invalid_document')]);
                }
            }
        }

        if (array_intersect(array_keys($actual['tokens'] ?? []), array_keys($actual['measurements'] ?? [])) !== []) {
            throw ValidationException::withMessages(['actual_json' => __('compliance.duplicate_actual_key')]);
        }
        if ($sourceType === 'imported_tokens' && ($actual['measurements'] ?? []) !== []) {
            throw ValidationException::withMessages(['actual_json' => __('compliance.source_mismatch')]);
        }

        $components = $actual['components'] ?? [];
        if (! is_array($components) || count($components) > 60) {
            throw ValidationException::withMessages(['actual_json' => __('compliance.invalid_document')]);
        }
        $seenComponentKeys = [];
        foreach ($components as $component) {
            if (! is_array($component) || ! is_string($component['key'] ?? null)
                || preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $component['key']) !== 1
                || array_diff(array_keys($component), ['key', 'configuration']) !== []
                || ! is_array($component['configuration'] ?? null)
                || count($component['configuration']) > 40) {
                throw ValidationException::withMessages(['actual_json' => __('compliance.invalid_document')]);
            }
            if (isset($seenComponentKeys[$component['key']])) {
                throw ValidationException::withMessages(['actual_json' => __('compliance.invalid_document')]);
            }
            $seenComponentKeys[$component['key']] = true;
            foreach (array_keys($component['configuration']) as $key) {
                if (! is_string($key) || preg_match('/\A[A-Za-z0-9_.-]{1,64}\z/', $key) !== 1) {
                    throw ValidationException::withMessages(['actual_json' => __('compliance.invalid_document')]);
                }
            }
            foreach ($component['configuration'] as $value) {
                if ((! is_string($value) && ! is_int($value) && ! is_float($value) && ! is_bool($value))
                    || strlen((string) $value) > 255) {
                    throw ValidationException::withMessages(['actual_json' => __('compliance.invalid_document')]);
                }
            }
        }

        return $actual;
    }

    private function ensureThemeExists(DesignSystem $designSystem, string $themeKey): void
    {
        abort_unless($designSystem->themes()->where('theme_key', $themeKey)->exists(), 422, __('compliance.theme_not_found'));
    }

    private function workspaceComparison(
        Request $request,
        int $comparison,
        ResolveCurrentWorkspace $currentWorkspace,
    ): ComplianceComparison {
        $workspace = $currentWorkspace->handle($request->user());
        $record = $workspace->complianceComparisons()->findOrFail($comparison);
        Gate::authorize('view', $record);

        return $record;
    }
}
