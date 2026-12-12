@props([
    'sidebar' => false,
])

<a {{ $attributes->class(['app-brand', $sidebar ? 'app-brand--sidebar' : '']) }} aria-label="FORMIQ home">
    <span class="app-brand-mark"><x-app-logo-icon class="size-5" /></span>
    <span class="app-brand-word">FORMIQ</span>
</a>
