<x-layouts::app title="Add project">
    <div class="mx-auto grid max-w-reading gap-6">
        <header class="app-page-header">
            <div>
                <p class="app-section-label">PROJECTS / NEW</p>
                <h1 class="app-page-title mt-2">Add a project</h1>
                <p class="app-page-intro">Save a project name and one page URL. This form does not visit the site or start a scan.</p>
            </div>
        </header>

        <form method="POST" action="{{ route('projects.store') }}" class="grid gap-5 rounded-card border border-line bg-surface p-5 tablet:p-7">
            @csrf
            <x-ui.input name="name" label="Project name" value="{{ old('name') }}" required maxlength="160" autocomplete="organization" :error="$errors->first('name')" />
            <x-ui.input
                name="url"
                label="First page URL"
                type="url"
                value="{{ old('url') }}"
                placeholder="https://example.com/"
                hint="Only public HTTP and HTTPS URLs are accepted. FORMIQ stores this value without visiting it."
                required
                maxlength="2048"
                :error="$errors->first('url')"
            />
            <x-ui.input name="label" label="Page label (optional)" value="{{ old('label') }}" maxlength="120" placeholder="Home page" :error="$errors->first('label')" />
            <div class="flex flex-wrap gap-3">
                <button class="ui-button ui-button--primary ui-button--md" type="submit">Save project</button>
                <a class="ui-button ui-button--secondary ui-button--md" href="{{ route('projects.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</x-layouts::app>
