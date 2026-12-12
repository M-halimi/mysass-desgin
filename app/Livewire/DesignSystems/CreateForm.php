<?php

namespace App\Livewire\DesignSystems;

use App\Actions\DesignSystems\CreateDesignSystem;
use App\Actions\Workspaces\ResolveCurrentWorkspace;
use App\Models\DesignSystem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;

class CreateForm extends Component
{
    public string $workspaceName = '';

    public string $name = '';

    public string $description = '';

    public string $presetKey = 'saas-tech';

    public string $brandPersonality = 'trustworthy';

    public string $visualDirection = 'geometric';

    public string $colorScheme = 'neutral';

    public string $applicationType = 'web_application';

    public string $themeMode = 'dual';

    public function mount(ResolveCurrentWorkspace $currentWorkspace): void
    {
        $workspace = $currentWorkspace->handle(auth()->user());
        Gate::authorize('create', [DesignSystem::class, $workspace]);
        $this->workspaceName = $workspace->name;
    }

    public function create(CreateDesignSystem $createDesignSystem, ResolveCurrentWorkspace $currentWorkspace): RedirectResponse
    {
        $workspace = $currentWorkspace->handle(auth()->user());
        Gate::authorize('create', [DesignSystem::class, $workspace]);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'presetKey' => ['required', 'string', Rule::in(array_keys(config('studio-presets.presets', [])))],
            'brandPersonality' => ['required', 'string', Rule::in(['bold', 'calm', 'playful', 'refined', 'trustworthy', 'minimal'])],
            'visualDirection' => ['required', 'string', Rule::in(['editorial', 'geometric', 'organic', 'technical', 'classic'])],
            'colorScheme' => ['required', 'string', Rule::in(['warm', 'cool', 'neutral', 'high_contrast'])],
            'applicationType' => ['required', 'string', Rule::in(['marketing_site', 'web_application', 'ecommerce', 'dashboard', 'portfolio', 'content_platform'])],
            'themeMode' => ['required', 'string', Rule::in(['light', 'dark', 'dual'])],
        ]);

        $designSystem = $createDesignSystem->handle(
            auth()->user(),
            $workspace,
            trim($validated['name']),
            trim($validated['description']) ?: null,
            $validated['presetKey'],
            [
                'brand_personality' => $validated['brandPersonality'],
                'visual_direction' => $validated['visualDirection'],
                'color_scheme' => $validated['colorScheme'],
                'application_type' => $validated['applicationType'],
                'theme_mode' => $validated['themeMode'],
            ],
            $validated['themeMode'],
        );

        return redirect()->route('studio.edit', $designSystem);
    }

    public function render(): View
    {
        return view('design-systems.create', [
            'workspace' => app(ResolveCurrentWorkspace::class)->handle(auth()->user()),
            'presets' => config('studio-presets.presets', []),
        ]);
    }
}
