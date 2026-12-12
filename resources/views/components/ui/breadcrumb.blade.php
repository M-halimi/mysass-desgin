@props(['items' => [], 'label' => 'Breadcrumb'])

<nav aria-label="{{ $label }}">
    <ol class="m-0 flex flex-wrap items-center gap-2 p-0 text-small text-ink-muted">
        @foreach ($items as $index => $item)
            <li class="inline-flex items-center gap-2">
                @if (! $loop->first)
                    <x-ui.icon name="chevron-right" size="14" class="is-directional" />
                @endif
                @if (! empty($item['href']) && ! $loop->last)
                    <a class="rounded-sm underline-offset-4 hover:text-ink hover:underline" href="{{ $item['href'] }}" @if (! empty($item['key'])) data-i18n="{{ $item['key'] }}" @endif>{{ $item['label'] }}</a>
                @else
                    <span @if ($loop->last) aria-current="page" class="font-medium text-ink" @endif @if (! empty($item['key'])) data-i18n="{{ $item['key'] }}" @endif>{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
