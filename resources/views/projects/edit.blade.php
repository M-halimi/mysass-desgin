<x-layouts::app :title="'Edit '.$project->name">
    <div class="mx-auto grid max-w-reading gap-6">
        <header class="app-page-header">
            <div>
                <p class="app-section-label">PROJECTS / EDIT</p>
                <h1 class="app-page-title mt-2">Edit project</h1>
            </div>
        </header>

        <form method="POST" action="{{ route('projects.update', $project) }}" class="grid gap-5 rounded-card border border-line bg-surface p-5 tablet:p-7">
            @csrf
            @method('PUT')
            <x-ui.input name="name" label="Project name" value="{{ old('name', $project->name) }}" required maxlength="160" :error="$errors->first('name')" />
            <div class="flex flex-wrap gap-3">
                <button class="ui-button ui-button--primary ui-button--md" type="submit">Save changes</button>
                <a class="ui-button ui-button--secondary ui-button--md" href="{{ route('projects.show', $project) }}">Cancel</a>
            </div>
        </form>
    </div>
</x-layouts::app>
