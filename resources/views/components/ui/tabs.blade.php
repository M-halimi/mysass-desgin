@props(['tabs' => [], 'active' => 0, 'label' => 'Sections'])

<div x-data="{ active: {{ (int) $active }} }" {{ $attributes }}>
    <div class="ui-tab-list" role="tablist" aria-label="{{ $label }}">
        @foreach ($tabs as $index => $tab)
            <button
                type="button"
                class="ui-tab"
                role="tab"
                id="tab-{{ $index }}"
                aria-controls="panel-{{ $index }}"
                :aria-selected="(active === {{ $index }}).toString()"
                @click="active = {{ $index }}"
                @keydown.right.prevent="active = (active + (document.documentElement.dir === 'rtl' ? {{ max(count($tabs) - 1, 0) }} : 1)) % {{ max(count($tabs), 1) }}; $nextTick(() => $el.parentElement.querySelector('[aria-selected=true]').focus())"
                @keydown.left.prevent="active = (active + (document.documentElement.dir === 'rtl' ? 1 : {{ max(count($tabs) - 1, 0) }})) % {{ max(count($tabs), 1) }}; $nextTick(() => $el.parentElement.querySelector('[aria-selected=true]').focus())"
            >
                {{ $tab['label'] ?? $tab }}
            </button>
        @endforeach
    </div>

    @foreach ($tabs as $index => $tab)
        <section
            x-cloak
            x-show="active === {{ $index }}"
            id="panel-{{ $index }}"
            role="tabpanel"
            aria-labelledby="tab-{{ $index }}"
            tabindex="0"
            class="py-4"
        >
            {{ $tab['content'] ?? '' }}
        </section>
    @endforeach
</div>
