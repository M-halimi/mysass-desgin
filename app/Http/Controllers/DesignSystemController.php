<?php

namespace App\Http\Controllers;

use App\Actions\DesignSystems\CreateDesignSystem;
use App\Actions\DesignSystems\DeleteDesignSystem;
use App\Actions\DesignSystems\DuplicateDesignSystem;
use App\Actions\DesignSystems\GenerateDesignSystemPackage;
use App\Actions\DesignSystems\ImportDesignSystemTokens;
use App\Actions\DesignSystems\PublishDesignSystem;
use App\Actions\DesignSystems\SaveDesignSystem;
use App\Actions\Workspaces\ResolveCurrentWorkspace;
use App\Models\DesignSystem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DesignSystemController extends Controller
{
    public function index(Request $request, ResolveCurrentWorkspace $currentWorkspace): View
    {
        $workspace = $currentWorkspace->handle($request->user());
        Gate::authorize('viewAny', [DesignSystem::class, $workspace]);

        $designSystems = $workspace->designSystems()
            ->withCount(['themes', 'components', 'versions'])
            ->when($request->query('status') === 'archived', fn ($query) => $query->whereNotNull('archived_at'))
            ->when($request->query('status') !== 'archived', fn ($query) => $query->whereNull('archived_at'))
            ->when($request->filled('q'), fn ($query) => $query->where(function ($query) use ($request): void {
                $term = str_replace(['%', '_'], ['\\%', '\\_'], $request->string('q')->toString());
                $query->where('name', 'like', '%'.$term.'%')
                    ->orWhere('description', 'like', '%'.$term.'%');
            }))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('design-systems.index', compact('workspace', 'designSystems'));
    }

    public function create(Request $request, ResolveCurrentWorkspace $currentWorkspace): View
    {
        $workspace = $currentWorkspace->handle($request->user());
        Gate::authorize('create', [DesignSystem::class, $workspace]);

        return view('design-systems.create-page', compact('workspace'));
    }

    public function store(
        Request $request,
        ResolveCurrentWorkspace $currentWorkspace,
        CreateDesignSystem $createDesignSystem,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        Gate::authorize('create', [DesignSystem::class, $workspace]);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'preset_key' => ['required', 'string', 'in:'.implode(',', array_keys(config('studio-presets.presets')))],
            'brand_personality' => ['required', 'string', 'in:bold,calm,playful,refined,trustworthy,minimal'],
            'visual_direction' => ['required', 'string', 'in:editorial,geometric,organic,technical,classic'],
            'color_scheme' => ['required', 'string', 'in:warm,cool,neutral,high_contrast'],
            'application_type' => ['required', 'string', 'in:marketing_site,web_application,ecommerce,dashboard,portfolio,content_platform'],
            'theme_mode' => ['required', 'string', 'in:light,dark,dual'],
        ]);

        $settings = [
            'brand_personality' => $validated['brand_personality'],
            'visual_direction' => $validated['visual_direction'],
            'color_scheme' => $validated['color_scheme'],
            'application_type' => $validated['application_type'],
            'theme_mode' => $validated['theme_mode'],
        ];
        $designSystem = $createDesignSystem->handle(
            $request->user(),
            $workspace,
            trim($validated['name']),
            isset($validated['description']) ? trim($validated['description']) : null,
            $validated['preset_key'],
            $settings,
            $validated['theme_mode'],
        );

        return redirect()->route('studio.edit', $designSystem)->with('status', 'Design system created.');
    }

    public function edit(
        Request $request,
        int $designSystem,
        ResolveCurrentWorkspace $currentWorkspace,
    ): View {
        $workspace = $currentWorkspace->handle($request->user());
        $system = $workspace->designSystems()
            ->whereNull('archived_at')
            ->with(['themes.tokens', 'components', 'versions.creator'])
            ->findOrFail($designSystem);
        Gate::authorize('view', $system);

        $themes = $system->themes;
        $themeQuery = $request->query('theme');
        $theme = $themes->firstWhere('theme_key', $themeQuery)
            ?? $themes->firstWhere('id', is_numeric($themeQuery) ? (int) $themeQuery : null)
            ?? $themes->first();
        abort_if($theme === null, 404);

        return view('design-systems.editor-page', [
            'designSystem' => $system,
            'themeKey' => $theme->theme_key,
        ]);
    }

    public function update(
        Request $request,
        int $designSystem,
        int $theme,
        ResolveCurrentWorkspace $currentWorkspace,
        SaveDesignSystem $saveDesignSystem,
    ): RedirectResponse|JsonResponse {
        $workspace = $currentWorkspace->handle($request->user());
        $system = $workspace->designSystems()->whereNull('archived_at')->findOrFail($designSystem);
        Gate::authorize('update', $system);
        $themeModel = $system->themes()->where('workspace_id', $workspace->getKey())->findOrFail($theme);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'tokens' => ['sometimes', 'array'],
            'tokens.*' => ['string', 'max:255'],
            'token_references' => ['sometimes', 'array'],
            'token_references.*' => ['string', 'max:64'],
            'components' => ['sometimes', 'array'],
            'components.*.name' => ['sometimes', 'string', 'max:100'],
            'components.*.description' => ['nullable', 'string', 'max:255'],
            'components.*.configuration' => ['sometimes', 'array'],
            'components.*.configuration.*' => ['string', 'max:64'],
            'components.*.mobile_configuration' => ['sometimes', 'array'],
            'components.*.mobile_configuration.*' => ['nullable', 'string', 'max:64'],
            'components.*.motion_configuration' => ['sometimes', 'array'],
            'components.*.motion_configuration.effect' => ['required', 'string', 'in:none,lift,press'],
            'components.*.motion_configuration.duration_token' => ['required', 'string', 'in:motion_fast,motion_standard'],
            'lock_version' => ['required', 'integer', 'min:1'],
            'autosave' => ['sometimes', 'boolean'],
            'version_name' => ['nullable', 'string', 'max:120'],
            'version_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $saveDesignSystem->handle(
            $request->user(),
            $system,
            $themeModel,
            [
                'name' => trim($validated['name']),
                'description' => isset($validated['description']) ? trim($validated['description']) : null,
            ],
            $validated['tokens'] ?? [],
            $validated['components'] ?? [],
            (int) $validated['lock_version'],
            ! (bool) ($validated['autosave'] ?? false),
            [
                'name' => $validated['version_name'] ?? null,
                'notes' => $validated['version_notes'] ?? null,
            ],
            array_key_exists('token_references', $validated) ? $validated['token_references'] : null,
        );

        if (! $updated) {
            return response()->json(['message' => 'This design system changed in another session. Reload before saving.'], 409);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'saved',
                'lock_version' => $updated->lock_version,
                'revision' => $updated->revision,
            ]);
        }

        return redirect()->route('studio.edit', [
            'designSystem' => $updated,
            'theme' => $themeModel,
        ])->with('status', "Saved as version {$updated->revision}.");
    }

    public function import(
        Request $request,
        int $designSystem,
        int $theme,
        ResolveCurrentWorkspace $currentWorkspace,
        ImportDesignSystemTokens $importDesignSystemTokens,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        $system = $workspace->designSystems()->whereNull('archived_at')->findOrFail($designSystem);
        Gate::authorize('update', $system);
        $themeModel = $system->themes()->where('workspace_id', $workspace->getKey())->findOrFail($theme);
        $validated = $request->validate([
            'import_file' => ['required', 'file', 'max:64'],
            'lock_version' => ['required', 'integer', 'min:1'],
        ]);

        $updated = $importDesignSystemTokens->handle(
            $request->user(),
            $system,
            $themeModel,
            $validated['import_file']->getContent(),
            (int) $validated['lock_version'],
        );
        abort_if($updated === null, 409, 'This design system changed in another session. Reload before importing tokens.');

        return redirect()->route('studio.edit', ['designSystem' => $updated, 'theme' => $themeModel])
            ->with('status', 'Imported validated tokens and saved a new draft snapshot.');
    }

    public function export(
        Request $request,
        int $designSystem,
        ResolveCurrentWorkspace $currentWorkspace,
        GenerateDesignSystemPackage $generatePackage,
    ): StreamedResponse {
        $workspace = $currentWorkspace->handle($request->user());
        $system = $workspace->designSystems()->whereNull('archived_at')->findOrFail($designSystem);
        Gate::authorize('export', $system);
        $path = $generatePackage->handle($system);
        $slug = Str::slug($system->name) ?: 'design-system-'.$system->getKey();

        return response()->streamDownload(static function () use ($path): void {
            try {
                $stream = fopen($path, 'rb');
                if ($stream === false) {
                    throw new RuntimeException('The generated design system package could not be read.');
                }

                try {
                    fpassthru($stream);
                } finally {
                    fclose($stream);
                }
            } finally {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }, $slug.'-design-system.zip', [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function duplicate(
        Request $request,
        int $designSystem,
        ResolveCurrentWorkspace $currentWorkspace,
        DuplicateDesignSystem $duplicateDesignSystem,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        $source = $workspace->designSystems()->findOrFail($designSystem);
        Gate::authorize('view', $source);
        Gate::authorize('create', [DesignSystem::class, $workspace]);

        $copy = $duplicateDesignSystem->handle($request->user(), $source);

        return redirect()->route('studio.edit', $copy)->with('status', 'Design system duplicated.');
    }

    public function destroy(
        Request $request,
        int $designSystem,
        ResolveCurrentWorkspace $currentWorkspace,
        DeleteDesignSystem $deleteDesignSystem,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        $system = $workspace->designSystems()->findOrFail($designSystem);
        Gate::authorize('delete', $system);
        $deleteDesignSystem->handle($request->user(), $system);

        return redirect()->route('studio.index')->with('status', 'Design system deleted. Its versions are retained in the local database.');
    }

    public function archive(Request $request, int $designSystem, ResolveCurrentWorkspace $currentWorkspace): RedirectResponse
    {
        $workspace = $currentWorkspace->handle($request->user());
        $system = $workspace->designSystems()->whereNull('archived_at')->findOrFail($designSystem);
        Gate::authorize('update', $system);
        $system->forceFill(['archived_at' => now()])->save();
        $workspace->activities()->create([
            'actor_user_id' => $request->user()->getKey(),
            'event' => 'design_system.archived',
            'subject_type' => DesignSystem::class,
            'subject_id' => $system->getKey(),
            'created_at' => now(),
        ]);

        return redirect()->route('studio.index')->with('status', 'Design system archived.');
    }

    public function restore(Request $request, int $designSystem, ResolveCurrentWorkspace $currentWorkspace): RedirectResponse
    {
        $workspace = $currentWorkspace->handle($request->user());
        $system = $workspace->designSystems()->whereNotNull('archived_at')->findOrFail($designSystem);
        Gate::authorize('update', $system);
        $system->forceFill(['archived_at' => null])->save();
        $workspace->activities()->create([
            'actor_user_id' => $request->user()->getKey(),
            'event' => 'design_system.restored',
            'subject_type' => DesignSystem::class,
            'subject_id' => $system->getKey(),
            'created_at' => now(),
        ]);

        return redirect()->route('studio.index', ['status' => 'archived'])->with('status', 'Design system restored.');
    }

    public function publish(
        Request $request,
        int $designSystem,
        ResolveCurrentWorkspace $currentWorkspace,
        PublishDesignSystem $publishDesignSystem,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        $system = $workspace->designSystems()->whereNull('archived_at')->findOrFail($designSystem);
        Gate::authorize('update', $system);
        $validated = $request->validate([
            'lock_version' => ['required', 'integer', 'min:1'],
            'version_name' => ['nullable', 'string', 'max:120'],
            'version_notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $version = $publishDesignSystem->handle(
            $request->user(),
            $system,
            (int) $validated['lock_version'],
            $validated['version_name'] ?? null,
            $validated['version_notes'] ?? null,
        );

        return redirect()->route('studio.edit', $system)->with('status', 'Published immutable version '.$version->version.'.');
    }
}
