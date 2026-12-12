<x-layouts::app.sidebar :title="__('admin.activity')">
    <div class="platform-admin market-page">
        <header class="market-header"><div><p class="app-section-label">FORMIQ / {{ __('admin.navigation') }}</p><h1 class="app-page-title mt-2">{{ __('admin.activity') }}</h1><p class="app-page-intro">{{ __('admin.activity_intro') }}</p></div></header>
        <form class="market-filters" method="GET" action="{{ route('admin.activity') }}">
            <label class="market-search"><span class="sr-only">{{ __('admin.search') }}</span><x-ui.icon name="search" size="17" /><input name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="{{ __('admin.activity_search_placeholder') }}"></label>
            <label><span class="sr-only">{{ __('admin.source') }}</span><select name="source"><option value="">{{ __('admin.all_sources') }}</option>@foreach (['workspace', 'marketplace'] as $source)<option value="{{ $source }}" @selected(($filters['source'] ?? '') === $source)>{{ __('admin.sources.'.$source) }}</option>@endforeach</select></label>
            <label><span class="sr-only">{{ __('admin.from') }}</span><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" aria-label="{{ __('admin.from') }}"></label>
            <label><span class="sr-only">{{ __('admin.to') }}</span><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" aria-label="{{ __('admin.to') }}"></label>
            <button class="ui-button ui-button--secondary ui-button--md" type="submit">{{ __('admin.filter') }}</button>
        </form>
        @if ($errors->any())<x-ui.alert tone="danger"><ul class="mb-0 ps-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></x-ui.alert>@endif
        <section class="market-section"><ol class="market-admin-activity-list">
            @forelse ($activities as $event)
                <li><span class="market-version-dot" aria-hidden="true"></span><div><strong>{{ str($event->event)->replace('.', ' ')->headline() }}</strong><p>{{ $event->actor_name ?: __('admin.system_actor') }} · {{ $event->context_name ?: __('admin.deleted_context') }} · {{ __('admin.sources.'.$event->source) }}</p></div><time datetime="{{ \Illuminate\Support\Carbon::parse($event->created_at)->toIso8601String() }}">{{ \Illuminate\Support\Carbon::parse($event->created_at)->format('M j, Y H:i') }}</time></li>
            @empty
                <li>{{ __('admin.no_activity') }}</li>
            @endforelse
        </ol>{{ $activities->links() }}</section>
    </div>
</x-layouts::app.sidebar>
