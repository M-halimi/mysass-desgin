<x-layouts::app title="Workspace invitation">
    <main class="mx-auto grid max-w-reading gap-5">
        <header class="app-page-header">
            <div>
                <p class="app-section-label">WORKSPACE INVITATION</p>
                <h1 class="app-page-title mt-2">Join {{ $invitation->workspace->name }}</h1>
                <p class="app-page-intro">This invitation is for {{ $invitation->email }} as a {{ $invitation->role->label() }}.</p>
            </div>
        </header>
        <section class="grid gap-4 rounded-card border border-line bg-surface p-5 tablet:p-7">
            <p class="m-0 text-small text-ink-muted">Accepting will add your verified account to this workspace and make it your active workspace.</p>
            <form method="POST" action="{{ route('invitations.accept', ['token' => request()->route('token')]) }}">
                @csrf
                <button class="ui-button ui-button--primary ui-button--md" type="submit">Accept invitation</button>
            </form>
        </section>
    </main>
</x-layouts::app>
