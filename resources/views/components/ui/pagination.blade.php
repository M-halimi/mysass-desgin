@props(['pages' => 5, 'currentPage' => 1, 'label' => 'Pagination'])

<nav x-data="{ page: {{ max(1, (int) $currentPage) }} }" class="ui-pagination" aria-label="{{ $label }}">
    <button type="button" class="ui-page-button" aria-label="Previous page" @click="page = Math.max(1, page - 1)" :disabled="page === 1">
        <x-ui.icon name="chevron-left" size="16" class="is-directional" />
    </button>
    @for ($page = 1; $page <= max(1, (int) $pages); $page++)
        <button
            type="button"
            class="ui-page-button"
            :aria-current="page === {{ $page }} ? 'page' : null"
            :aria-label="'Page {{ $page }}'"
            @click="page = {{ $page }}"
        >{{ $page }}</button>
    @endfor
    <button type="button" class="ui-page-button" aria-label="Next page" @click="page = Math.min({{ max(1, (int) $pages) }}, page + 1)" :disabled="page === {{ max(1, (int) $pages) }}">
        <x-ui.icon name="chevron-right" size="16" class="is-directional" />
    </button>
</nav>
