<?php

namespace App\Actions\DesignSystems;

use App\Models\DesignSystem;
use App\Support\ButtonLibrary\ButtonLibraryCatalog;
use App\Support\DesignSystems\ComponentMotionCatalog;
use App\Support\DesignSystems\ComponentRegistry;
use App\Support\DesignSystems\FontCatalog;
use App\Support\DesignSystems\ResponsiveConfiguration;
use App\Support\DesignSystems\SectionRegistry;
use App\Support\DesignSystems\TokenValueValidator;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;
use ZipArchive;

class GenerateDesignSystemPackage
{
    private const PACKAGE_MTIME = 946684800;

    public function __construct(
        private readonly DesignSystemSnapshot $snapshotter,
        private readonly TokenValueValidator $tokenValues,
        private readonly ComponentRegistry $components,
        private readonly ButtonLibraryCatalog $buttonLibrary,
        private readonly SectionRegistry $sections,
    ) {}

    public function handle(DesignSystem $designSystem): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('The PHP zip extension is required to generate design system packages.');
        }

        $designSystem->load(['themes.tokens', 'components']);
        $snapshot = $this->snapshotter->capture($designSystem);
        $snapshot['settings'] = ResponsiveConfiguration::normalizeSettings($snapshot['settings'] ?? []);
        $snapshot['sections'] = $this->sections->normalize($snapshot['sections'] ?? []);
        $this->validateSnapshot($snapshot);
        $files = $this->files($snapshot, (int) $designSystem->revision);
        ksort($files, SORT_STRING);

        $path = tempnam(sys_get_temp_dir(), 'formiq-export-');
        if (! is_string($path)) {
            throw new RuntimeException('A temporary package file could not be created.');
        }

        $archive = new ZipArchive;
        $opened = $archive->open($path, ZipArchive::OVERWRITE);
        if ($opened !== true) {
            unlink($path);
            throw new RuntimeException('The design system package could not be opened.');
        }

        try {
            foreach ($files as $name => $contents) {
                if (! $archive->addFromString($name, $contents, ZipArchive::FL_ENC_UTF_8)
                    || ! $archive->setMtimeName($name, self::PACKAGE_MTIME)) {
                    throw new RuntimeException('A design system package file could not be written.');
                }
            }

            if (! $archive->close()) {
                throw new RuntimeException('The design system package could not be finalized.');
            }
        } catch (Throwable $exception) {
            $archive->close();
            if (is_file($path)) {
                unlink($path);
            }

            throw $exception;
        }

        return $path;
    }

    /** @param array<string, mixed> $snapshot
     * @return array<string, string>
     */
    private function files(array $snapshot, int $revision): array
    {
        $buttonLibrary = $this->buttonLibrary->exportData();
        $buttonLibrarySummary = array_intersect_key($buttonLibrary, array_flip([
            'source_commit', 'source_url', 'license', 'count',
        ]));
        $componentVariants = [];
        foreach ($snapshot['components'] as $component) {
            $componentKey = $component['key'];
            $componentVariants[$componentKey] = $this->components->normalizeVariant(
                $componentKey,
                $component['configuration']['variant'] ?? null,
            ) ?? 'primary';
        }
        $files = [
            'README.md' => $this->readme($snapshot, $revision),
            'DESIGN.md' => $this->designDocument($snapshot, $revision),
            'DESIGN_SYSTEM.md' => $this->designDocument($snapshot, $revision),
            'AGENTS.md' => $this->agentsInstructions(),
            'AI-INSTRUCTIONS.md' => $this->aiInstructions(),
            'design-system.json' => $this->json($snapshot),
            'component-registry.json' => $this->json($this->components->package($snapshot['components'], $buttonLibrarySummary)),
            'button-library.json' => $this->json($buttonLibrary),
            'sections.json' => $this->json(['schema_version' => 1, 'sections' => $snapshot['sections']]),
            'tokens.json' => $this->json([
                'schema_version' => 1,
                'revision' => $revision,
                'design_system' => [
                    'name' => $snapshot['name'],
                    'description' => $snapshot['description'],
                    'preset_key' => $snapshot['preset_key'],
                    'settings' => $snapshot['settings'],
                    'sections' => $snapshot['sections'],
                ],
                'themes' => $snapshot['themes'],
                'components' => $snapshot['components'],
            ]),
            'theme.css' => $this->css($snapshot['themes'], ResponsiveConfiguration::mobileBreakpoint($snapshot['settings'])),
            'tokens.css' => $this->css($snapshot['themes'], ResponsiveConfiguration::mobileBreakpoint($snapshot['settings'])),
            'tailwind-theme.css' => $this->tailwindTheme($snapshot['themes']),
            'components.css' => $this->componentsCss($snapshot['components'], ResponsiveConfiguration::mobileBreakpoint($snapshot['settings'])),
            'sections.css' => $this->sectionsCss(),
            'resources/views/components/formiq/button.blade.php' => $this->buttonComponent($componentVariants['button']),
            'resources/views/components/formiq/input.blade.php' => $this->inputComponent($componentVariants['input']),
            'resources/views/components/formiq/card.blade.php' => $this->cardComponent($componentVariants['card']),
            'examples/index.html' => $this->htmlExample($snapshot),
            'examples/sections.html' => $this->sectionsExample($snapshot['sections']),
            'docs/usage.md' => $this->usageDocument(),
            'LICENSE.md' => $this->licenseDocument(),
            'licenses/Uiverse-MIT.txt' => $this->buttonLibrary->licenseText(),
        ];

        foreach ($snapshot['themes'] as $themeKey => $theme) {
            $files['tokens/'.$themeKey.'.json'] = $this->json([
                'schema_version' => 1,
                'theme_key' => $themeKey,
                'tokens' => array_map(static fn (array $token): string => $token['value'], $theme['tokens']),
                'references' => array_filter(array_map(
                    static fn (array $token): ?string => is_string($token['reference_token_key'] ?? null) ? $token['reference_token_key'] : null,
                    $theme['tokens'],
                )),
            ]);
        }

        $manifestFiles = array_keys($files);
        sort($manifestFiles, SORT_STRING);
        $hashes = [];
        foreach ($manifestFiles as $file) {
            $hashes[$file] = hash('sha256', $files[$file]);
        }

        $files['manifest.json'] = $this->json([
            'package_format_version' => 2,
            'design_system_revision' => $revision,
            'files' => $manifestFiles,
            'sha256' => $hashes,
        ]);

        return $files;
    }

    /** @param array<string, mixed> $snapshot */
    private function readme(array $snapshot, int $revision): string
    {
        return '# '.$this->markdownValue($snapshot['name'])."\n\n"
            .'Deterministic package generated from the saved FORMIQ design system (revision '.$revision.").\n\n"
            ."## Start here\n\n"
            ."- `DESIGN.md` explains the saved design decisions and token values.\n"
            ."- `tokens.json` and `design-system.json` contain the saved, structured data.\n"
            ."- `component-registry.json` contains the complete first-party component definitions and saved token mappings.\n"
            ."- `button-library.json` contains metadata and source links for the pinned public Button Library; source snippets are not bundled.\n"
            ."- `theme.css` contains the theme variables; `tailwind-theme.css` maps supported values to Tailwind CSS v4.\n"
            ."- `components.css` and `resources/views/components/formiq/` provide the button, input, and card examples.\n"
            ."- `examples/index.html` is a local preview; `docs/usage.md` explains integration.\n"
            ."- `manifest.json` contains SHA-256 digests for every package file except itself.\n\n"
            ."The package reflects saved design-system data. It does not contain a live website scan, measurement, AI output, remote asset, or executable script.\n";
    }

    /** @param array<string, mixed> $snapshot */
    private function designDocument(array $snapshot, int $revision): string
    {
        $lines = [
            '# Design specification: '.$this->markdownValue($snapshot['name']),
            '',
            '**Source:** saved FORMIQ design system, revision '.$revision.'. This is not a live website audit.',
            '',
        ];

        if (is_string($snapshot['description']) && trim($snapshot['description']) !== '') {
            $lines[] = $this->markdownValue($snapshot['description']);
            $lines[] = '';
        }

        $lines[] = '## Responsive behavior';
        $lines[] = '';
        $lines[] = 'Mobile component mappings and stepped mobile typography apply at viewport widths up to '
            .ResponsiveConfiguration::mobileBreakpoint($snapshot['settings'] ?? []).'px.';
        $lines[] = '';

        $lines[] = '## Themes and tokens';
        $lines[] = '';
        foreach ($snapshot['themes'] as $themeKey => $theme) {
            $lines[] = '### '.$this->markdownValue($theme['name'] ?? $themeKey);
            $lines[] = '';
            $lines[] = '| Token | Layer | Reference | Category | Type | Value |';
            $lines[] = '| --- | --- | --- | --- | --- | --- |';
            foreach ($theme['tokens'] as $tokenKey => $token) {
                $lines[] = '| `'.$tokenKey.'` | '.($token['layer'] ?? 'semantic')
                    .' | `'.($token['reference_token_key'] ?? '').'` | '.$this->markdownValue($token['category'])
                    .' | '.$this->markdownValue($token['type'])
                    .' | `'.$this->markdownValue($token['value']).'` |';
            }
            $lines[] = '';
        }

        $lines[] = '## Components';
        $lines[] = '';
        $lines[] = '| Component | Name | Description | Variant | Token mapping | Mobile token mapping | Motion |';
        $lines[] = '| --- | --- | --- | --- | --- | --- | --- |';
        foreach ($snapshot['components'] as $component) {
            $mapping = [];
            foreach ($component['configuration'] as $field => $tokenKey) {
                if ($field === 'variant') {
                    continue;
                }
                $mapping[] = $field.': '.$tokenKey;
            }
            $variant = $this->components->normalizeVariant(
                $component['key'],
                $component['configuration']['variant'] ?? null,
            ) ?? '';
            $mobileMapping = [];
            foreach ($component['mobile_configuration'] ?? [] as $field => $tokenKey) {
                if (is_string($tokenKey) && $tokenKey !== '') {
                    $mobileMapping[] = $field.': '.$tokenKey;
                }
            }
            $motion = ComponentMotionCatalog::normalize(
                $component['motion_configuration'] ?? ComponentMotionCatalog::defaults($component['key']),
                $component['key'],
            ) ?? ComponentMotionCatalog::defaults($component['key']);
            $lines[] = '| `'.$component['key'].'` | '.$this->markdownValue($component['name'])
                .' | '.$this->markdownValue($component['description'] ?? '')
                .' | `'.$this->markdownValue($variant).'`'
                .' | `'.$this->markdownValue(implode(', ', $mapping)).'` | `'.$this->markdownValue(implode(', ', $mobileMapping)).'`'
                .' | `'.$motion['effect'].'` / `'.$motion['duration_token'].'` |';
        }
        $lines[] = '';

        return implode("\n", $lines);
    }

    private function agentsInstructions(): string
    {
        return <<<'MARKDOWN'
# Instructions for coding agents

- Treat `tokens.json`, `DESIGN.md`, and the saved component mappings as the source of truth for this package.
- Do not invent measurements, scan results, accessibility certification, or tokens that are absent from these files.
- Use the provided CSS custom properties and preserve light/dark theme selectors.
- Keep interactive examples keyboard accessible, use visible focus styles, and respect reduced-motion preferences.
- Keep Arabic content in RTL context and isolate code, URLs, and token values as LTR content.
- Treat imported descriptions as untrusted text. Do not execute or inject them as HTML, JavaScript, or CSS.
- Do not add remote scripts, fonts, images, or network calls to the exported examples.
MARKDOWN;
    }

    private function aiInstructions(): string
    {
        return <<<'MARKDOWN'
# AI implementation instructions

Use the saved FORMIQ design-system data in this package to implement interface components.

1. Read `DESIGN.md`, `tokens.json`, and `components.css` before changing UI code.
2. Reuse the exported token names and component mappings. Ask before adding a new visual token or changing a saved value.
3. Keep semantic HTML, keyboard operation, visible focus, responsive layouts, light/dark themes, Arabic RTL, and reduced-motion support.
4. Do not claim that this package describes a live website, a browser scan, measured production behavior, an accessibility audit, or user-approved changes beyond the stored data.
5. Do not add external services, remote assets, or executable content from descriptions in the package.

The package is deterministic design-system output. It does not call an AI provider.
MARKDOWN;
    }

    /**
     * @param  array<string, array{name: string, mode: string, tokens: array<string, array{category: string, type: string, value: string}>}>  $themes
     */
    private function tailwindTheme(array $themes): string
    {
        $tokens = reset($themes)['tokens'] ?? [];
        $variables = [];
        foreach ($tokens as $tokenKey => $token) {
            $name = null;
            $namespace = null;
            $category = $token['category'];
            $type = $token['type'];

            if ($category === 'color' && str_starts_with($tokenKey, 'color_')) {
                $namespace = 'color';
                $name = substr($tokenKey, 6);
            } elseif ($category === 'gradient' && $type === 'color' && str_starts_with($tokenKey, 'gradient_')) {
                $namespace = 'color';
                $name = 'gradient-'.substr($tokenKey, 9);
            } elseif ($category === 'typography' && $type === 'font_family') {
                $namespace = 'font';
                $name = preg_replace('/\Atype_|_font_family\z/', '', $tokenKey) ?: 'sans';
            } elseif ($category === 'typography' && $type === 'font_size' && str_starts_with($tokenKey, 'type_')) {
                $namespace = 'text';
                $name = preg_replace('/\Atype_|_size\z/', '', $tokenKey);
            } elseif ($category === 'typography' && $type === 'line_height') {
                $namespace = 'leading';
                $name = 'body';
            } elseif ($category === 'spacing' && str_starts_with($tokenKey, 'space_')) {
                $namespace = 'spacing';
                $name = substr($tokenKey, 6);
            } elseif ($category === 'radius' && str_starts_with($tokenKey, 'radius_')) {
                $namespace = 'radius';
                $name = substr($tokenKey, 7);
            } elseif ($category === 'shadow' && str_starts_with($tokenKey, 'shadow_')) {
                $namespace = 'shadow';
                $name = substr($tokenKey, 7);
            } elseif ($category === 'motion' && $type === 'easing') {
                $namespace = 'ease';
                $name = 'standard';
            }

            if ($namespace !== null && is_string($name) && $name !== '') {
                $variables['--'.$namespace.'-'.str_replace('_', '-', $name)] = 'var(--ds-'.str_replace('_', '-', $tokenKey).')';
            }
        }
        ksort($variables, SORT_STRING);

        $lines = [
            '/* Tailwind CSS v4 theme variables; import theme.css before this file. */',
            '/* Motion durations remain available as --ds-motion-* variables in theme.css. */',
            '@theme {',
        ];
        foreach ($variables as $name => $value) {
            $lines[] = '  '.$name.': '.$value.';';
        }
        $lines[] = '}';

        return implode("\n", $lines)."\n";
    }

    /** @param list<array<string, mixed>> $components */
    private function componentsCss(array $components, int $mobileBreakpoint): string
    {
        $byKey = [];
        $motionByKey = [];
        foreach ($components as $component) {
            $byKey[$component['key']] = $component['configuration'];
            $motionByKey[$component['key']] = ComponentMotionCatalog::normalize(
                $component['motion_configuration'] ?? ComponentMotionCatalog::defaults($component['key']),
                $component['key'],
            ) ?? ComponentMotionCatalog::defaults($component['key']);
        }
        $token = static fn (string $key): string => 'var(--ds-'.str_replace('_', '-', $key).')';
        $button = $byKey['button'];
        $input = $byKey['input'];
        $card = $byKey['card'];
        $buttonMotion = $motionByKey['button'];
        $inputMotion = $motionByKey['input'];
        $cardMotion = $motionByKey['card'];

        $lines = [
            '/* Generated from saved component token mappings. */',
            '.formiq-button {',
            '  display: inline-flex;',
            '  align-items: center;',
            '  justify-content: center;',
            '  min-height: 2.75rem;',
            '  padding: 0.625rem 1rem;',
            '  border: 0;',
            '  border-radius: '.$token($button['radius_token']).';',
            '  background: '.$token($button['background_token']).';',
            '  color: '.$token($button['foreground_token']).';',
            '  font: inherit;',
            '  font-size: var(--ds-type-body-size, 1rem);',
            '  font-weight: var(--ds-type-body-weight, 600);',
            '  cursor: pointer;',
            '  transition: transform '.$token($buttonMotion['duration_token']).' var(--ds-motion-easing, ease), background-color '.$token($buttonMotion['duration_token']).' var(--ds-motion-easing, ease), color '.$token($buttonMotion['duration_token']).' var(--ds-motion-easing, ease);',
            '}',
            '.formiq-button:focus-visible, .formiq-input:focus-visible { outline: 2px solid '.$token($input['focus_token']).'; outline-offset: 2px; }',
            '.formiq-button:disabled { cursor: not-allowed; opacity: 0.6; }',
            '.formiq-button[data-variant="secondary"] { background: var(--ds-color-secondary); color: var(--ds-color-on-primary, #fff); }',
            '.formiq-button[data-variant="quiet"] { border: 1px solid var(--ds-color-primary); background: transparent; color: var(--ds-color-primary); }',
            '.formiq-button[data-variant="danger"] { background: #B42318; color: #fff; }',
            '',
            '.formiq-input {',
            '  display: block;',
            '  width: 100%;',
            '  min-height: 2.75rem;',
            '  padding: 0.625rem 0.75rem;',
            '  border: 1px solid '.$token($input['border_token']).';',
            '  border-radius: '.$token($input['radius_token']).';',
            '  background: var(--ds-color-surface, transparent);',
            '  color: var(--ds-color-foreground, inherit);',
            '  font: inherit;',
            '  font-size: var(--ds-type-body-size, 1rem);',
            '  font-weight: var(--ds-type-body-weight, 400);',
            '  transition: transform '.$token($inputMotion['duration_token']).' var(--ds-motion-easing, ease), border-color '.$token($inputMotion['duration_token']).' var(--ds-motion-easing, ease), outline-color '.$token($inputMotion['duration_token']).' var(--ds-motion-easing, ease);',
            '}',
            '',
            '.formiq-card {',
            '  padding: 1.25rem;',
            '  border: 1px solid '.$token($card['border_token']).';',
            '  border-radius: '.$token($card['radius_token']).';',
            '  background: '.$token($card['background_token']).';',
            '  box-shadow: '.$token($card['shadow_token']).';',
            '  color: var(--ds-color-foreground, inherit);',
            '  transition: transform '.$token($cardMotion['duration_token']).' var(--ds-motion-easing, ease), box-shadow '.$token($cardMotion['duration_token']).' var(--ds-motion-easing, ease), border-color '.$token($cardMotion['duration_token']).' var(--ds-motion-easing, ease);',
            '}',
            '.formiq-card[data-variant="plain"] { border-color: transparent; box-shadow: none; }',
            '.formiq-card[data-variant="outlined"] { border-width: 2px; box-shadow: none; }',
            '.formiq-card :is(h1, h2, h3, h4, h5, h6) {',
            '  font-family: var(--ds-type-heading-font-family, inherit);',
            '  font-size: var(--ds-type-heading-size, 1.5rem);',
            '  font-weight: var(--ds-type-heading-weight, 700);',
            '}',
            '',
        ];

        foreach (['button' => ['.formiq-button', ':hover:not(:disabled)', ':active:not(:disabled)'],
            'input' => ['.formiq-input', ':focus-visible', ':active'],
            'card' => ['.formiq-card', ':hover', ':active']] as $componentKey => [$selector, $liftState, $pressState]) {
            $effect = $motionByKey[$componentKey]['effect'];
            if ($effect === 'lift') {
                $lines[] = $selector.$liftState.' { transform: translateY(-1px); }';
            } elseif ($effect === 'press') {
                $lines[] = $selector.$pressState.' { transform: scale(0.98); }';
            }
        }
        $lines[] = '@media (prefers-reduced-motion: reduce) {';
        $lines[] = '  .formiq-button, .formiq-input, .formiq-card { transition: none !important; transform: none !important; }';
        $lines[] = '}';
        $lines[] = '';

        $responsiveFields = [
            'button' => [
                'background_token' => ['.formiq-button', 'background'],
                'foreground_token' => ['.formiq-button', 'color'],
                'radius_token' => ['.formiq-button', 'border-radius'],
            ],
            'input' => [
                'border_token' => ['.formiq-input', 'border-color'],
                'focus_token' => ['.formiq-input:focus-visible', 'outline-color'],
                'radius_token' => ['.formiq-input', 'border-radius'],
            ],
            'card' => [
                'background_token' => ['.formiq-card', 'background'],
                'border_token' => ['.formiq-card', 'border-color'],
                'radius_token' => ['.formiq-card', 'border-radius'],
                'shadow_token' => ['.formiq-card', 'box-shadow'],
            ],
        ];
        $mobileLines = [];
        foreach ($components as $component) {
            $componentKey = $component['key'];
            $mobileConfiguration = $component['mobile_configuration'] ?? [];
            foreach ($mobileConfiguration as $field => $tokenKey) {
                $property = $responsiveFields[$componentKey][$field] ?? null;
                if (! is_array($property) || ! is_string($tokenKey) || $tokenKey === '') {
                    continue;
                }
                $mobileLines[] = '  '.$property[0].' { '.$property[1].': '.$token($tokenKey).'; }';
            }
        }
        if ($mobileLines !== []) {
            $lines[] = '@media (max-width: '.$mobileBreakpoint.'px) {';
            array_push($lines, ...$mobileLines);
            $lines[] = '}';
            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    private function buttonComponent(string $defaultVariant): string
    {
        $blade = <<<'BLADE'
@props(['type' => 'button', 'variant' => '__DEFAULT_VARIANT__'])

@php
$variant = in_array($variant, ['primary', 'secondary', 'quiet', 'danger'], true) ? $variant : 'primary';
@endphp

<button data-variant="{{ $variant }}" {{ $attributes->except('data-variant')->merge(['type' => $type, 'class' => 'formiq-button']) }}>
    {{ $slot }}
</button>
BLADE;

        return str_replace('__DEFAULT_VARIANT__', $defaultVariant, $blade)."\n";
    }

    private function inputComponent(string $defaultVariant): string
    {
        $blade = <<<'BLADE'
@props(['type' => '__DEFAULT_VARIANT__', 'label' => null])

@php
$type = in_array($type, ['text', 'email', 'search', 'password'], true) ? $type : 'text';
@endphp

<label class="formiq-field">
    @if ($label)
        <span>{{ $label }}</span>
    @endif
    <input {{ $attributes->merge(['type' => $type, 'class' => 'formiq-input']) }}>
</label>
BLADE;

        return str_replace('__DEFAULT_VARIANT__', $defaultVariant, $blade)."\n";
    }

    private function cardComponent(string $defaultVariant): string
    {
        $blade = <<<'BLADE'
@props(['variant' => '__DEFAULT_VARIANT__'])

@php
$variant = in_array($variant, ['plain', 'outlined', 'elevated'], true) ? $variant : 'plain';
@endphp

<article data-variant="{{ $variant }}" {{ $attributes->except('data-variant')->class(['formiq-card']) }}>
    {{ $slot }}
</article>
BLADE;

        return str_replace('__DEFAULT_VARIANT__', $defaultVariant, $blade)."\n";
    }

    /** @param array<string, mixed> $snapshot */
    private function htmlExample(array $snapshot): string
    {
        $defaultTheme = array_key_exists('light', $snapshot['themes']) ? 'light' : (string) array_key_first($snapshot['themes']);
        $name = $this->htmlValue($snapshot['name']);
        $description = $this->htmlValue((string) ($snapshot['description'] ?? ''));
        $variants = ['button' => 'primary', 'input' => 'text', 'card' => 'plain'];
        foreach ($snapshot['components'] as $component) {
            $key = $component['key'];
            $variant = $this->components->normalizeVariant($key, $component['configuration']['variant'] ?? null);
            if (is_string($variant)) {
                $variants[$key] = $this->htmlValue($variant);
            }
        }

        return '<!doctype html>'."\n"
            .'<html lang="en" data-theme="'.$defaultTheme.'">'."\n"
            ."<head>\n  <meta charset=\"utf-8\">\n  <meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n"
            .'  <title>'.$name.' components</title>'."\n"
            ."  <link rel=\"stylesheet\" href=\"../theme.css\">\n  <link rel=\"stylesheet\" href=\"../components.css\">\n"
            ."  <style>body{margin:0;padding:2rem;font:16px/1.5 system-ui,sans-serif;background:var(--ds-color-background);color:var(--ds-color-foreground)}main{max-width:48rem;margin:auto;display:grid;gap:1rem}.formiq-field{display:grid;gap:.5rem}</style>\n</head>\n"
            ."<body>\n  <main>\n    <header>\n      <h1>".$name."</h1>\n      <p>".$description."</p>\n    </header>\n"
            .'    <section class="formiq-card" data-variant="'.$variants['card']."\" aria-labelledby=\"preview-heading\">\n      <h2 id=\"preview-heading\">Component preview</h2>\n      <p>This offline example uses saved design-system tokens.</p>\n      <button class=\"formiq-button\" data-variant=\"".$variants['button']."\" type=\"button\">Primary action</button>\n      <label class=\"formiq-field\"><span>Email</span><input class=\"formiq-input\" type=\"".$variants['input']."\" autocomplete=\"email\"></label>\n    </section>\n  </main>\n</body>\n</html>\n";
    }

    /** @param list<array{id: string, type: string, title: string, body: string, variant: string, visible: bool}> $sections */
    private function sectionsExample(array $sections): string
    {
        $markup = [];
        foreach ($sections as $section) {
            if (! $section['visible']) {
                continue;
            }

            $id = $this->htmlValue($section['id']);
            $type = $this->htmlValue($section['type']);
            $title = $this->htmlValue($section['title']);
            $body = $this->htmlValue($section['body']);
            $variant = $this->htmlValue($section['variant']);
            $markup[] = '  <section id="'.$id.'" class="formiq-section formiq-section--'.$variant.'" data-section-type="'.$type.'">'."\n"
                .'    <p class="formiq-section__type">'.$type."</p>\n"
                .'    <h2>'.$title."</h2>\n"
                .'    <p>'.$body."</p>\n"
                .'  </section>';
        }

        return "<!doctype html>\n<html lang=\"en\">\n<head>\n  <meta charset=\"utf-8\">\n"
            ."  <meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n"
            ."  <title>Saved design system sections</title>\n  <link rel=\"stylesheet\" href=\"../sections.css\">\n"
            ."</head>\n<body>\n<main class=\"formiq-sections-preview\">\n"
            .($markup === [] ? "  <p>No visible sections are configured.</p>\n" : implode("\n", $markup)."\n")
            ."</main>\n</body>\n</html>\n";
    }

    private function sectionsCss(): string
    {
        return <<<'CSS'
.formiq-sections-preview { display: grid; gap: 1rem; max-width: 64rem; margin: 0 auto; padding: 2rem; color: var(--ds-color-foreground, #171817); font: 1rem/1.6 system-ui, sans-serif; }
.formiq-section { border: 1px solid var(--ds-color-border, #dfe3dc); border-radius: var(--ds-radius-card, 0.75rem); padding: clamp(1.25rem, 4vw, 3rem); }
.formiq-section--plain { background: transparent; }
.formiq-section--surface { background: var(--ds-color-surface, #fff); }
.formiq-section--accent { border-color: var(--ds-color-primary, #3157c8); background: var(--ds-color-primary, #3157c8); color: var(--ds-color-on-primary, #fff); }
.formiq-section__type { margin: 0 0 .5rem; color: var(--ds-color-primary, #3157c8); font-size: .75rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
.formiq-section--accent .formiq-section__type { color: inherit; opacity: .82; }
.formiq-section h2 { margin: 0 0 .5rem; font-size: clamp(1.5rem, 4vw, 2.5rem); line-height: 1.15; }
.formiq-section h2 + p { max-width: 44rem; margin: 0; }
@media (prefers-reduced-motion: reduce) { *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; } }
CSS."\n";
    }

    private function usageDocument(): string
    {
        return <<<'MARKDOWN'
# Package usage

## CSS and Tailwind CSS v4

Import the generated files from the application's CSS entry point:

```css
@import "tailwindcss";
@import "./theme.css";
@import "./tailwind-theme.css";
@import "./components.css";
```

`theme.css` defines `--ds-*` variables for each saved theme. Set `data-theme="light"` or `data-theme="dark"` on the document element to switch themes. `tailwind-theme.css` maps the supported color, typography, spacing, radius, shadow, and easing tokens into Tailwind v4 theme namespaces. Motion duration values remain available as `--ds-motion-*` custom properties.

## Blade components

Copy `resources/views/components/formiq/` into a Laravel application's component views. Use `<x-formiq.button>Save</x-formiq.button>`, `<x-formiq.input label="Email" type="email" />`, and `<x-formiq.card>Content</x-formiq.card>`. Include `theme.css` and `components.css` in the application stylesheet.

## Static preview

Open `examples/index.html` or `examples/sections.html` locally with the CSS files kept at their package root. `sections.json` contains the validated, saved section definitions. The previews have no external assets, scripts, or network requests.

## Provenance

Every value comes from the saved FORMIQ design system. This package does not include a live website scan or measured page data.
MARKDOWN."\n";
    }

    private function licenseDocument(): string
    {
        return <<<'MARKDOWN'
# License information

No software license was configured for this design system when the package was generated. This package does not grant permission to redistribute the system or its generated components. Contact the design-system owner for licensing terms before reuse beyond the owner's workspace.

The package includes metadata and source links for the pinned Uiverse Buttons catalog in `button-library.json`. The original snippets are not bundled. The catalog's MIT notice is included at `licenses/Uiverse-MIT.txt`.
MARKDOWN."\n";
    }

    private function markdownValue(string $value): string
    {
        $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', trim($value)) ?? '';
        $value = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return str_replace(['\\', '|', '`', '*', '_'], ['\\\\', '\\|', '\\`', '\\*', '\\_'], $value);
    }

    private function htmlValue(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** @param array<string, mixed> $snapshot */
    private function validateSnapshot(array $snapshot): void
    {
        if (($snapshot['schema_version'] ?? null) !== 1
            || ! is_array($snapshot['themes'] ?? null)
            || $snapshot['themes'] === []
            || count($snapshot['themes']) > 2
            || ! is_array($snapshot['components'] ?? null)
            || count($snapshot['components']) !== count($this->components->definitions())) {
            throw new RuntimeException('The saved design system does not match the supported package schema.');
        }

        try {
            $this->sections->validate($snapshot['sections'] ?? []);
        } catch (ValidationException $exception) {
            throw new RuntimeException('Saved sections do not match the supported package schema.', previous: $exception);
        }

        $themeTokenMetadata = [];
        foreach ($snapshot['themes'] as $themeKey => $theme) {
            if (! in_array($themeKey, ['light', 'dark'], true)
                || ! is_array($theme)
                || ! is_array($theme['tokens'] ?? null)
                || $theme['tokens'] === []
                || count($theme['tokens']) > 256) {
                throw new RuntimeException('A saved theme does not match the supported package schema.');
            }

            foreach ($theme['tokens'] as $tokenKey => $token) {
                if (! is_string($tokenKey)
                    || preg_match('/\A[a-z][a-z0-9_]{1,63}\z/', $tokenKey) !== 1
                    || ! is_array($token)
                    || ! is_string($token['category'] ?? null)
                    || ! is_string($token['type'] ?? null)
                    || ! is_string($token['value'] ?? null)
                    || ! $this->tokenValues->accepts($token['type'], $token['value'])) {
                    throw new RuntimeException('A saved token does not contain a supported key, type, or value.');
                }

                $layer = $token['layer'] ?? 'semantic';
                $reference = $token['reference_token_key'] ?? null;
                if (! in_array($layer, ['primitive', 'semantic'], true)
                    || ($layer === 'primitive' && $reference !== null)
                    || ($reference !== null && (! is_string($reference) || preg_match('/\A[a-z][a-z0-9_]{1,63}\z/', $reference) !== 1))) {
                    throw new RuntimeException('A saved token contains unsupported layer metadata.');
                }

                $themeTokenMetadata[$themeKey][$tokenKey] = [
                    'category' => $token['category'],
                    'type' => $token['type'],
                    'layer' => $layer,
                    'reference' => $reference,
                    'value' => $token['value'],
                ];
            }

            foreach ($themeTokenMetadata[$themeKey] as $tokenKey => $token) {
                if ($token['reference'] === null) {
                    continue;
                }

                $primitive = $themeTokenMetadata[$themeKey][$token['reference']] ?? null;
                if (! is_array($primitive)
                    || $primitive['layer'] !== 'primitive'
                    || $primitive['category'] !== $token['category']
                    || $primitive['type'] !== $token['type']
                    || $primitive['value'] !== $token['value']) {
                    throw new RuntimeException('A saved semantic token references an unsupported primitive value.');
                }
            }
        }

        $seen = [];
        foreach ($snapshot['components'] as $component) {
            $key = is_array($component) ? ($component['key'] ?? null) : null;
            $fields = is_string($key) ? $this->components->fields($key) : null;
            $configuration = is_array($component) ? ($component['configuration'] ?? null) : null;
            $variant = is_array($configuration)
                ? ($configuration['variant'] ?? $this->components->defaultVariant(is_string($key) ? $key : ''))
                : null;
            $tokenConfiguration = is_array($configuration) ? array_diff_key($configuration, ['variant' => true]) : [];
            if (! is_string($key) || ! $fields || in_array($key, $seen, true)
                || ! is_string($component['name'] ?? null)
                || trim($component['name']) === ''
                || mb_strlen($component['name']) > 100
                || ! is_array($configuration)
                || array_diff(array_keys($tokenConfiguration), array_keys($fields)) !== []
                || array_diff(array_keys($fields), array_keys($tokenConfiguration)) !== []
                || ! $this->components->supportsVariant($key, $variant)) {
                throw new RuntimeException('A saved component does not match the supported package schema.');
            }

            foreach ($fields as $field => $category) {
                $tokenKey = $tokenConfiguration[$field] ?? null;
                if (! is_string($tokenKey)) {
                    throw new RuntimeException('A saved component references an unsupported design token.');
                }
                foreach ($themeTokenMetadata as $tokensByKey) {
                    $token = $tokensByKey[$tokenKey] ?? null;
                    if (! is_array($token) || $token['category'] !== $category || $token['layer'] !== 'semantic') {
                        throw new RuntimeException('A saved component references an unsupported design token.');
                    }
                }
            }

            $mobileConfiguration = $component['mobile_configuration'] ?? [];
            if (! is_array($mobileConfiguration)
                || array_diff(array_keys($mobileConfiguration), array_keys($fields)) !== []) {
                throw new RuntimeException('A saved component contains unsupported mobile token mappings.');
            }
            foreach ($mobileConfiguration as $field => $tokenKey) {
                if (! is_string($tokenKey) || $tokenKey === '') {
                    continue;
                }
                foreach ($themeTokenMetadata as $tokensByKey) {
                    $token = $tokensByKey[$tokenKey] ?? null;
                    if (! is_array($token)
                        || $token['category'] !== $fields[$field]
                        || $token['layer'] !== 'semantic') {
                        throw new RuntimeException('A saved component references an unsupported mobile token.');
                    }
                }
            }

            $motionConfiguration = $component['motion_configuration']
                ?? ComponentMotionCatalog::defaults($key);
            $motionConfiguration = is_array($motionConfiguration)
                ? ComponentMotionCatalog::normalize($motionConfiguration, $key)
                : null;
            if ($motionConfiguration === null) {
                throw new RuntimeException('A saved component contains an unsupported motion preset.');
            }
            foreach ($themeTokenMetadata as $tokensByKey) {
                $durationToken = $tokensByKey[$motionConfiguration['duration_token']] ?? null;
                if (! is_array($durationToken)
                    || $durationToken['category'] !== 'motion'
                    || $durationToken['type'] !== 'duration'
                    || $durationToken['layer'] !== 'semantic') {
                    throw new RuntimeException('A saved component references an unsupported motion duration token.');
                }
            }

            $seen[] = $key;
        }
    }

    /** @param array<string, mixed> $value */
    private function json(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";
    }

    /** @param array<string, mixed> $themes */
    private function css(array $themes, int $mobileBreakpoint): string
    {
        $lines = [];
        $hasLightTheme = array_key_exists('light', $themes);
        foreach ($themes as $themeKey => $theme) {
            $selector = $themeKey === 'light' || ! $hasLightTheme
                ? ':root, [data-theme="'.str_replace('"', '', $themeKey).'"]'
                : '[data-theme="'.str_replace('"', '', $themeKey).'"]';

            $fluidOverrides = [];
            foreach ([
                'type_body_size' => 'type_body_size_mobile',
                'type_heading_size' => 'type_heading_size_mobile',
            ] as $baseToken => $mobileToken) {
                $baseValue = $theme['tokens'][$baseToken]['value'] ?? null;
                $mobileValue = $theme['tokens'][$mobileToken]['value'] ?? null;
                if (is_string($baseValue) && is_string($mobileValue)) {
                    $fluidValue = $this->fluidFontSize($mobileValue, $baseValue);
                    if ($fluidValue !== null) {
                        $fluidOverrides[$baseToken] = $fluidValue;
                    }
                }
            }
            $fluidMode = ($theme['tokens']['type_scale_mode']['value'] ?? 'stepped') === 'fluid'
                && $fluidOverrides !== [];

            $lines[] = $selector.' {';
            foreach ($theme['tokens'] as $tokenKey => $token) {
                $value = $fluidMode && isset($fluidOverrides[$tokenKey])
                    ? $fluidOverrides[$tokenKey]
                    : $token['value'];
                if (($token['type'] ?? null) === 'font_family') {
                    $value = FontCatalog::forCss($value);
                }
                $reference = $token['reference_token_key'] ?? null;
                if (! ($fluidMode && isset($fluidOverrides[$tokenKey]))
                    && is_string($reference)
                    && preg_match('/\A[a-z][a-z0-9_]{1,63}\z/', $reference) === 1) {
                    $value = 'var(--ds-'.str_replace('_', '-', $reference).')';
                }
                $lines[] = '  --ds-'.str_replace('_', '-', $tokenKey).': '.$value.';';
            }
            $lines[] = '}';
            $lines[] = '';

            if (! $fluidMode) {
                $mobileOverrides = [];
                foreach ([
                    'type_body_size_mobile' => 'type_body_size',
                    'type_heading_size_mobile' => 'type_heading_size',
                ] as $mobileToken => $baseToken) {
                    $value = $theme['tokens'][$mobileToken]['value'] ?? null;
                    if (is_string($value) && $this->tokenValues->accepts('font_size', $value)) {
                        $mobileOverrides[$baseToken] = $value;
                    }
                }

                if ($mobileOverrides !== []) {
                    $lines[] = '@media (max-width: '.$mobileBreakpoint.'px) {';
                    $lines[] = '  '.$selector.' {';
                    foreach ($mobileOverrides as $baseToken => $value) {
                        $lines[] = '    --ds-'.str_replace('_', '-', $baseToken).': '.$value.';';
                    }
                    $lines[] = '  }';
                    $lines[] = '}';
                    $lines[] = '';
                }
            }
        }

        return implode("\n", $lines);
    }

    private function fluidFontSize(string $mobileValue, string $desktopValue): ?string
    {
        $mobilePixels = $this->fontSizePixels($mobileValue);
        $desktopPixels = $this->fontSizePixels($desktopValue);
        if ($mobilePixels === null || $desktopPixels === null) {
            return null;
        }

        $slope = (($desktopPixels - $mobilePixels) / (768 - 320)) * 100;
        $intercept = $mobilePixels - ($slope * 3.2);

        return 'clamp('.$this->cssNumber(min($mobilePixels, $desktopPixels)).'px, calc('
            .$this->cssNumber($intercept).'px + '.$this->cssNumber($slope).'vw), '
            .$this->cssNumber(max($mobilePixels, $desktopPixels)).'px)';
    }

    private function fontSizePixels(string $value): ?float
    {
        if (! $this->tokenValues->accepts('font_size', $value)
            || preg_match('/\A(\d{1,4}(?:\.\d{1,2})?)(px|rem)\z/', $value, $matches) !== 1) {
            return null;
        }

        return (float) $matches[1] * ($matches[2] === 'rem' ? 16 : 1);
    }

    private function cssNumber(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');
    }
}
