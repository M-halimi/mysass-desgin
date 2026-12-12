@props(['title', 'open' => false])

<details class="ui-accordion" @if ($open) open @endif {{ $attributes }}>
    <summary>{{ $title }}</summary>
    <div class="ui-accordion-content">{{ $slot }}</div>
</details>
