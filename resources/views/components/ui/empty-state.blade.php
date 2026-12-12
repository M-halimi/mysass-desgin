@props(['title', 'description' => null, 'icon' => 'layers', 'action' => null, 'titleKey' => null, 'descriptionKey' => null])

<section {{ $attributes->class(['grid justify-items-center gap-3 px-5 py-10 text-center']) }}>
    <span class="grid size-11 place-items-center rounded-card border border-line bg-surface-muted text-ink-muted">
        <x-ui.icon :name="$icon" size="20" />
    </span>
    <div class="grid max-w-reading gap-1">
        <h3 class="m-0 text-body font-semibold" @if ($titleKey) data-i18n="{{ $titleKey }}" @endif>{{ $title }}</h3>
        @if ($description)
            <p class="m-0 text-small text-ink-muted" @if ($descriptionKey) data-i18n="{{ $descriptionKey }}" @endif>{{ $description }}</p>
        @endif
    </div>
    @if ($action)
        {{ $action }}
    @endif
    {{ $slot }}
</section>
