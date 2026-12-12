@props(['title', 'titleKey' => null, 'items' => [], 'open' => true])

@php
    $availabilityId = 'availability-'.\Illuminate\Support\Str::uuid();
    $hasUnavailableItems = collect($items)->contains(fn ($item) => empty($item['available']));
@endphp

<details class="app-nav-group" @if ($open) open @endif>
    <summary class="nav-group-heading cursor-pointer list-none rounded-control py-1.5 hover:text-ink focus-visible:outline-offset-2">
        <span @if ($titleKey) data-i18n="{{ $titleKey }}" @endif>{{ $title }}</span>
    </summary>
    <div class="app-nav-list">
        @foreach ($items as $item)
            @if (! empty($item['available']))
                <a class="app-nav-link" href="{{ $item['href'] }}" aria-label="{{ $item['label'] }}" title="{{ $item['label'] }}" @if (! empty($item['key'])) data-nav-label-key="{{ $item['key'] }}" @endif @if (! empty($item['current'])) aria-current="page" @endif>
                    <x-ui.icon :name="$item['icon']" size="18" class="app-nav-icon" />
                    <span class="sidebar-collapsed-label" @if (! empty($item['key'])) data-i18n="{{ $item['key'] }}" @endif>{{ $item['label'] }}</span>
                    @if (! empty($item['status']))
                        <span class="nav-status-label ms-auto"><x-ui.badge tone="accent"><span data-i18n="{{ $item['statusKey'] ?? 'localReference' }}">{{ $item['status'] }}</span></x-ui.badge></span>
                    @endif
                </a>
            @else
                <button type="button" class="app-nav-link" aria-label="{{ $item['label'] }}" title="{{ $item['label'] }}" @if (! empty($item['key'])) data-nav-label-key="{{ $item['key'] }}" @endif aria-disabled="true" @if ($hasUnavailableItems) aria-describedby="{{ $availabilityId }}" @endif>
                    <x-ui.icon :name="$item['icon']" size="18" class="app-nav-icon" />
                    <span class="sidebar-collapsed-label" @if (! empty($item['key'])) data-i18n="{{ $item['key'] }}" @endif>{{ $item['label'] }}</span>
                </button>
            @endif
        @endforeach
    </div>
    @if ($hasUnavailableItems)
        <span class="sr-only" id="{{ $availabilityId }}" data-i18n="comingSoonNote">Planned feature, not available in this foundation.</span>
    @endif
</details>
