<x-layouts::app.sidebar :title="__('admin_security.title')">
    <div class="platform-admin market-page">
        <header class="market-header">
            <div>
                <p class="app-section-label">FORMIQ / {{ __('admin.navigation') }}</p>
                <h1 class="app-page-title mt-2">{{ __('admin_security.title') }}</h1>
                <p class="app-page-intro">{{ __('admin_security.intro') }}</p>
            </div>
        </header>

        <x-ui.alert tone="info">{{ __('admin_security.scope_note') }}</x-ui.alert>

        <form class="market-filters" method="GET" action="{{ route('admin.security-events.index') }}">
            <label class="market-search">
                <span class="sr-only">{{ __('admin.search') }}</span>
                <x-ui.icon name="search" size="17" />
                <input name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="{{ __('admin_security.search_placeholder') }}">
            </label>
            <label><span class="sr-only">{{ __('admin.from') }}</span><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" aria-label="{{ __('admin.from') }}"></label>
            <label><span class="sr-only">{{ __('admin.to') }}</span><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" aria-label="{{ __('admin.to') }}"></label>
            <button class="ui-button ui-button--secondary ui-button--md" type="submit">{{ __('admin.filter') }}</button>
        </form>

        @if ($errors->any())
            <x-ui.alert tone="danger"><ul class="mb-0 ps-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></x-ui.alert>
        @endif

        <section class="market-section">
            <ol class="market-admin-activity-list">
                @forelse ($events as $event)
                    <li class="items-start">
                        <span class="market-version-dot" aria-hidden="true"></span>
                        <div class="min-w-0 flex-1">
                            <strong>{{ str($event->event)->replace(['.', '_'], ' ')->headline() }}</strong>
                            <p>{{ $event->actor?->name ?: __('admin.system_actor') }} · {{ $event->workspace?->name ?: __('admin_security.platform_scope') }} · {{ __('admin_security.succeeded') }}</p>
                            @if ($event->subject_type || $event->subject_id)
                                <p>{{ $event->subject_type ?: __('admin_security.subject') }}{{ $event->subject_id ? ' #'.$event->subject_id : '' }}</p>
                            @endif
                            @if ($event->metadata)
                                <details class="mt-2">
                                    <summary>{{ __('admin_security.details') }}</summary>
                                    <pre class="mt-2 overflow-x-auto whitespace-pre-wrap text-xs">{{ json_encode($event->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                </details>
                            @endif
                        </div>
                        <time datetime="{{ $event->created_at->toIso8601String() }}">{{ $event->created_at->format('M j, Y H:i') }}</time>
                    </li>
                @empty
                    <li>{{ __('admin_security.empty') }}</li>
                @endforelse
            </ol>
            {{ $events->links() }}
        </section>
    </div>
</x-layouts::app.sidebar>
