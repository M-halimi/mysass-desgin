<x-layouts::app.sidebar :title="__('admin.platform')">
    <div class="platform-admin market-page">
        <header class="market-header"><div><p class="app-section-label">FORMIQ / {{ __('admin.navigation') }}</p><h1 class="app-page-title mt-2">{{ __('admin.platform') }}</h1><p class="app-page-intro">{{ __('admin.platform_intro') }}</p></div></header>
        @if (session('status'))<x-ui.alert tone="success" role="status">{{ session('status') }}</x-ui.alert>@endif

        <section class="market-section" aria-labelledby="admin-runtime-title">
            <div class="market-section-heading"><div><p class="app-section-label">{{ __('admin.platform') }}</p><h2 id="admin-runtime-title">{{ __('admin.runtime_configuration') }}</h2></div><a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('admin.failed-jobs.index') }}">{{ __('admin.failed_jobs') }}: {{ number_format($runtime['failed_jobs']) }}</a></div>
            <div class="platform-admin-stats platform-admin-stats--runtime">
                @foreach ([
                    ['environment', 'admin.environment'],
                    ['debug', 'admin.debug_mode'],
                    ['queue_connection', 'admin.queue_connection'],
                    ['queue_driver', 'admin.queue_driver'],
                    ['queue_name', 'admin.queue_name'],
                    ['mail_driver', 'admin.mail_driver'],
                    ['storage_disk', 'admin.storage_disk'],
                ] as [$key, $label])
                    <article class="platform-admin-stat"><p>{{ __($label) }}</p><strong class="platform-admin-text-stat">{{ $key === 'debug' ? ($runtime[$key] ? __('admin.enabled') : __('admin.disabled')) : $runtime[$key] }}</strong></article>
                @endforeach
            </div>
        </section>

        <section class="market-section" aria-labelledby="admin-features-title">
            <div class="market-section-heading"><div><p class="app-section-label">{{ __('admin.platform') }}</p><h2 id="admin-features-title">{{ __('admin.feature_flags') }}</h2><p class="market-admin-help">{{ __('admin.feature_flags_intro') }}</p></div></div>
            <div class="platform-admin-feature-list">
                @foreach ($flags as $flag)
                    <article class="platform-admin-feature-row">
                        <div><strong>{{ __('admin.feature_names.'.$flag['key']) }}</strong><p>{{ __('admin.feature_descriptions.'.$flag['key']) }}</p></div>
                        <span class="market-admin-status {{ $flag['enabled'] ? 'market-admin-status--published' : 'market-admin-status--archived' }}">{{ $flag['mutable'] ? ($flag['enabled'] ? __('admin.enabled') : __('admin.disabled')) : __('admin.locked_off') }}</span>
                        @if ($flag['mutable'])
                            <form method="POST" action="{{ route('admin.platform.features.update', $flag['key']) }}">@csrf @method('PUT')<input type="hidden" name="enabled" value="0"><label class="platform-admin-active"><input type="checkbox" name="enabled" value="1" @checked($flag['enabled'])> {{ __('admin.enabled') }}</label><button class="ui-button ui-button--secondary ui-button--sm" type="submit">{{ __('admin.save_feature') }}</button></form>
                        @else
                            <p class="platform-admin-help">{{ __('admin.feature_locked_help') }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>

        <section class="market-section" aria-labelledby="admin-services-title">
            <div class="market-section-heading"><div><p class="app-section-label">{{ __('admin.platform') }}</p><h2 id="admin-services-title">{{ __('admin.external_credentials') }}</h2><p class="market-admin-help">{{ __('admin.credentials_presence_note') }}</p></div></div>
            <div class="platform-admin-service-list">
                @foreach ($credentials as $service => $configured)
                    <article><strong>{{ __('admin.service_names.'.$service) }}</strong><span class="market-admin-status {{ $configured ? 'market-admin-status--published' : 'market-admin-status--archived' }}">{{ $configured ? __('admin.credentials_present') : __('admin.not_configured') }}</span></article>
                @endforeach
            </div>
        </section>
    </div>
</x-layouts::app.sidebar>
