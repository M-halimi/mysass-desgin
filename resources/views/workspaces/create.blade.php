<x-layouts::app title="Create workspace">
    <div class="mx-auto grid max-w-reading gap-6">
        <header class="app-page-header">
            <div>
                <p class="app-section-label">WORKSPACE</p>
                <h1 class="app-page-title mt-2">Create a team workspace</h1>
                <p class="app-page-intro">Your account keeps its personal workspace and can also join shared workspaces.</p>
            </div>
        </header>

        @if ($errors->any())
            <x-ui.alert tone="danger" role="alert">Please review the highlighted fields.</x-ui.alert>
        @endif

        <form method="POST" action="{{ route('workspaces.store') }}" class="grid gap-5 rounded-card border border-line bg-surface p-5 tablet:p-7">
            @csrf
            <x-ui.input
                name="name"
                label="Workspace name"
                value="{{ old('name') }}"
                required
                maxlength="120"
                autocomplete="organization"
                :error="$errors->first('name')"
            />
            <div class="flex flex-wrap gap-3">
                <button class="ui-button ui-button--primary ui-button--md" type="submit">Create workspace</button>
                <a class="ui-button ui-button--secondary ui-button--md" href="{{ route('dashboard') }}">Cancel</a>
            </div>
        </form>
    </div>
</x-layouts::app>
