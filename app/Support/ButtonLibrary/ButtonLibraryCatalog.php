<?php

namespace App\Support\ButtonLibrary;

use RuntimeException;

class ButtonLibraryCatalog
{
    /** @return array{sourceCommit: string, count: int, items: list<array<string, mixed>>} */
    public function catalog(): array
    {
        $path = resource_path('data/uiverse-buttons/manifest.json');
        abort_unless(is_file($path), 503, 'The button catalog is not available.');

        $catalog = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        if (! is_array($catalog)
            || ! is_string($catalog['sourceCommit'] ?? null)
            || preg_match('/\A[a-f0-9]{40}\z/i', $catalog['sourceCommit']) !== 1
            || ! is_array($catalog['items'] ?? null)) {
            abort(503, 'The button catalog is invalid.');
        }

        $items = [];
        foreach ($catalog['items'] as $item) {
            if (! is_array($item) || ! $this->validItem($item)) {
                abort(503, 'A button catalog item is invalid.');
            }
            $items[] = $item;
        }

        if ($items === [] || count($items) !== ($catalog['count'] ?? null)) {
            abort(503, 'The button catalog count does not match its items.');
        }

        return [
            'sourceCommit' => $catalog['sourceCommit'],
            'count' => count($items),
            'items' => $items,
        ];
    }

    /** @return array{source_commit: string, source_url: string, license: string, count: int} */
    public function summary(): array
    {
        $path = resource_path('data/uiverse-buttons/summary.json');
        abort_unless(is_file($path), 503, 'The button catalog summary is not available.');
        $summary = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        abort_unless(is_array($summary)
            && is_string($summary['sourceCommit'] ?? null)
            && preg_match('/\A[a-f0-9]{40}\z/i', $summary['sourceCommit']) === 1
            && is_int($summary['count'] ?? null)
            && $summary['count'] > 0
            && ($summary['sourceUrl'] ?? null) === 'https://uiverse.io/buttons'
            && ($summary['license'] ?? null) === 'MIT', 503, 'The button catalog summary is invalid.');

        return [
            'source_commit' => $summary['sourceCommit'],
            'source_url' => $summary['sourceUrl'],
            'license' => $summary['license'],
            'count' => $summary['count'],
        ];
    }

    /** @return array{schema_version: int, name: string, source_commit: string, source_url: string, license: string, count: int, items: list<array{id: string, title: string, author: string, tags: list<string>, source_url: string, repository_url: string}>} */
    public function exportData(): array
    {
        $catalog = $this->catalog();
        $items = array_map(static fn (array $item): array => [
            'id' => $item['id'],
            'title' => $item['title'],
            'author' => $item['author'],
            'tags' => $item['tags'],
            'source_url' => $item['sourceUrl'],
            'repository_url' => $item['repositoryUrl'],
        ], $catalog['items']);
        usort($items, static fn (array $left, array $right): int => strcmp($left['id'], $right['id']));

        return [
            'schema_version' => 1,
            'name' => 'Uiverse Buttons',
            'source_commit' => $catalog['sourceCommit'],
            'source_url' => 'https://uiverse.io/buttons',
            'license' => 'MIT',
            'count' => count($items),
            'items' => $items,
        ];
    }

    public function licenseText(): string
    {
        $path = resource_path('data/uiverse-buttons/LICENSE');
        if (! is_file($path)) {
            throw new RuntimeException('The button catalog license is not available.');
        }

        return rtrim((string) file_get_contents($path))."\n";
    }

    /** @param array<string, mixed> $item */
    public function snippet(array $item): string
    {
        $filename = $item['filename'] ?? null;
        abort_unless(is_string($filename) && preg_match('/\A[A-Za-z0-9_-]+\.html\z/', $filename) === 1, 503);

        $path = resource_path('data/uiverse-buttons/snippets/'.$filename);
        abort_unless(is_file($path), 503, 'The button snippet is not available.');

        return (string) file_get_contents($path);
    }

    public function snippetById(string $id): string
    {
        if (preg_match('/\A[A-Za-z0-9_-]+\z/', $id) !== 1) {
            abort(404);
        }

        foreach ($this->catalog()['items'] as $item) {
            if ($item['id'] === $id) {
                return $this->snippet($item);
            }
        }

        abort(404);
    }

    /** @param array<string, mixed> $item */
    private function validItem(array $item): bool
    {
        if (! is_string($item['id'] ?? null)
            || preg_match('/\A[A-Za-z0-9_-]+\z/', $item['id']) !== 1
            || ! is_string($item['filename'] ?? null)
            || $item['filename'] !== $item['id'].'.html'
            || ! is_string($item['title'] ?? null)
            || $item['title'] === ''
            || ! is_string($item['author'] ?? null)
            || $item['author'] === ''
            || ! is_array($item['tags'] ?? null)
            || ! array_is_list($item['tags'])
            || ! is_string($item['sourceUrl'] ?? null)
            || ! is_string($item['repositoryUrl'] ?? null)) {
            return false;
        }

        foreach ($item['tags'] as $tag) {
            if (! is_string($tag) || $tag === '') {
                return false;
            }
        }

        return $this->hasHost($item['sourceUrl'], 'uiverse.io')
            && $this->hasHost($item['repositoryUrl'], 'github.com');
    }

    private function hasHost(string $url, string $expectedHost): bool
    {
        $parts = parse_url($url);

        return is_array($parts)
            && ($parts['scheme'] ?? null) === 'https'
            && strtolower((string) ($parts['host'] ?? '')) === $expectedHost;
    }
}
