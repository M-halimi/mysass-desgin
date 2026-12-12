<x-layouts::app.sidebar :title="$designSystem->name">
    <livewire:design-systems.editor :design-system-id="$designSystem->getKey()" :theme-key="$themeKey" />
</x-layouts::app.sidebar>
