<?php

namespace App\Support\DesignSystems;

use Illuminate\Validation\ValidationException;

class SectionRegistry
{
    private const TYPES = [
        'navigation', 'hero', 'features', 'pricing', 'testimonials', 'call_to_action', 'footer',
        'product_grid', 'benefits', 'editorial', 'gallery', 'services', 'statistics', 'contact',
        'about', 'courses', 'menu', 'trust', 'articles', 'newsletter',
    ];

    private const VARIANTS = ['plain', 'surface', 'accent'];

    /** @return list<string> */
    public function types(): array
    {
        return self::TYPES;
    }

    /** @return array{id: string, type: string, title: string, body: string, variant: string, visible: bool} */
    public function make(string $type, ?string $id = null): array
    {
        if (! in_array($type, self::TYPES, true)) {
            throw ValidationException::withMessages(['newSectionType' => 'Choose a supported section type.']);
        }

        return [
            'id' => $id ?? 'section-'.bin2hex(random_bytes(8)),
            'type' => $type,
            'title' => $this->label($type),
            'body' => 'Add a short description for this section.',
            'variant' => in_array($type, ['hero', 'call_to_action'], true) ? 'accent' : 'surface',
            'visible' => true,
        ];
    }

    /**
     * Convert the legacy preset list of section names to the editable schema.
     *
     * @return list<array{id: string, type: string, title: string, body: string, variant: string, visible: bool}>
     */
    public function normalize(mixed $sections): array
    {
        if (! is_array($sections)) {
            return [];
        }

        $normalized = [];
        foreach (array_values($sections) as $index => $section) {
            if (is_string($section)) {
                $type = in_array($section, self::TYPES, true) ? $section : 'about';
                $normalized[] = $this->make($type, 'legacy-'.$index.'-'.$type);

                continue;
            }

            if (! is_array($section)) {
                continue;
            }

            $type = is_string($section['type'] ?? null) && in_array($section['type'], self::TYPES, true)
                ? $section['type']
                : 'about';
            $defaults = $this->make($type, 'legacy-'.$index.'-'.$type);
            $id = is_string($section['id'] ?? null) && preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_-]{1,47}\z/', $section['id']) === 1
                ? $section['id']
                : $defaults['id'];
            $title = is_string($section['title'] ?? null) ? $section['title'] : $defaults['title'];
            $body = is_string($section['body'] ?? null) ? $section['body'] : $defaults['body'];
            $variant = is_string($section['variant'] ?? null) && in_array($section['variant'], self::VARIANTS, true)
                ? $section['variant']
                : $defaults['variant'];

            $normalized[] = [
                'id' => $id,
                'type' => $type,
                'title' => mb_substr($title, 0, 100),
                'body' => mb_substr($body, 0, 320),
                'variant' => $variant,
                'visible' => is_bool($section['visible'] ?? null) ? $section['visible'] : true,
            ];
        }

        return array_slice($normalized, 0, 16);
    }

    /**
     * @param  array<mixed>  $sections
     * @return list<array{id: string, type: string, title: string, body: string, variant: string, visible: bool}>
     */
    public function validate(array $sections): array
    {
        if (count($sections) > 16) {
            throw ValidationException::withMessages(['sections' => 'A design system can contain up to 16 preview sections.']);
        }

        $validated = [];
        $ids = [];

        foreach (array_values($sections) as $index => $section) {
            $path = 'sections.'.$index;
            if (! is_array($section) || array_diff(array_keys($section), ['id', 'type', 'title', 'body', 'variant', 'visible']) !== []) {
                throw ValidationException::withMessages([$path => 'Choose a supported section configuration.']);
            }

            $id = $section['id'] ?? null;
            $type = $section['type'] ?? null;
            $title = $section['title'] ?? null;
            $body = $section['body'] ?? null;
            $variant = $section['variant'] ?? null;
            $visible = $section['visible'] ?? null;

            if (! is_string($id) || preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_-]{1,47}\z/', $id) !== 1 || in_array($id, $ids, true)) {
                throw ValidationException::withMessages([$path.'.id' => 'Each section needs a unique supported identifier.']);
            }
            if (! is_string($type) || ! in_array($type, self::TYPES, true)) {
                throw ValidationException::withMessages([$path.'.type' => 'Choose a supported section type.']);
            }
            if (! is_string($title) || trim($title) === '' || mb_strlen(trim($title)) > 100) {
                throw ValidationException::withMessages([$path.'.title' => 'Enter a section title under 100 characters.']);
            }
            if (! is_string($body) || mb_strlen(trim($body)) > 320) {
                throw ValidationException::withMessages([$path.'.body' => 'Enter section copy under 320 characters.']);
            }
            if (! is_string($variant) || ! in_array($variant, self::VARIANTS, true)) {
                throw ValidationException::withMessages([$path.'.variant' => 'Choose a supported section style.']);
            }
            if (! is_bool($visible)) {
                throw ValidationException::withMessages([$path.'.visible' => 'Choose whether this section appears in the preview.']);
            }

            $ids[] = $id;
            $validated[] = [
                'id' => $id,
                'type' => $type,
                'title' => trim($title),
                'body' => trim($body),
                'variant' => $variant,
                'visible' => $visible,
            ];
        }

        return $validated;
    }

    public function label(string $type): string
    {
        return ucwords(str_replace('_', ' ', $type));
    }
}
