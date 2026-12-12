<?php

namespace App\Http\Controllers;

use App\Support\ButtonLibrary\ButtonLibraryCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PublicButtonCatalogController
{
    public function index(Request $request, ButtonLibraryCatalog $buttonLibrary): View
    {
        $catalog = $buttonLibrary->catalog();
        $queryValue = $request->query('q', '');
        $tagValue = $request->query('tag', '');
        $query = is_string($queryValue) ? trim(substr($queryValue, 0, 100)) : '';
        $selectedTag = is_string($tagValue) ? trim(substr($tagValue, 0, 80)) : '';
        $search = strtolower($query);
        $selectedTagSearch = strtolower($selectedTag);
        $tagCounts = [];

        foreach ($catalog['items'] as $item) {
            foreach ($item['tags'] as $tag) {
                $tagCounts[$tag] = ($tagCounts[$tag] ?? 0) + 1;
            }
        }

        arsort($tagCounts, SORT_NUMERIC);
        $popularTags = array_slice(array_keys($tagCounts), 0, 18);
        $items = array_values(array_filter($catalog['items'], function (array $item) use ($search, $selectedTagSearch): bool {
            $tags = implode(' ', $item['tags']);
            $matchesQuery = $search === '' || str_contains(strtolower($item['title'].' '.$item['author'].' '.$tags), $search);
            $matchesTag = $selectedTagSearch === '' || in_array($selectedTagSearch, array_map('strtolower', $item['tags']), true);

            return $matchesQuery && $matchesTag;
        }));

        usort($items, static fn (array $left, array $right): int => strnatcasecmp($left['title'], $right['title']));

        $total = count($items);
        $perPage = 24;
        $pages = max(1, (int) ceil($total / $perPage));
        $pageValue = $request->query('page', 1);
        $page = is_scalar($pageValue) ? max(1, (int) $pageValue) : 1;
        $page = min($page, $pages);
        $pageItems = array_slice($items, ($page - 1) * $perPage, $perPage);

        foreach ($pageItems as &$item) {
            $item['code'] = $buttonLibrary->snippet($item);
        }
        unset($item);

        return view('buttons.index', [
            'items' => $pageItems,
            'total' => $total,
            'catalogCount' => $catalog['count'],
            'sourceCommit' => $catalog['sourceCommit'],
            'popularTags' => $popularTags,
            'query' => $query,
            'selectedTag' => $selectedTag,
            'page' => $page,
            'pages' => $pages,
            'pageNumbers' => range(max(1, $page - 2), min($pages, $page + 2)),
        ]);
    }

    public function preview(string $button, ButtonLibraryCatalog $buttonLibrary): Response
    {
        $code = $buttonLibrary->snippetById($button);
        $code = preg_replace_callback('/<a\b[^>]*>/i', static function (array $match): string {
            return preg_replace("/\\s+href\\s*=\\s*(?:\"[^\"]*\"|'[^']*'|[^\\s>]+)/i", '', $match[0]) ?? $match[0];
        }, $code) ?? $code;

        $response = response()->view('buttons.preview', [
            'code' => $code,
        ]);

        $styleSources = ["'self'", "'unsafe-inline'"];
        $hotFile = public_path('hot');

        if (app()->environment('local') && is_file($hotFile)) {
            $hotUrl = parse_url(trim((string) file_get_contents($hotFile)));
            $hotHost = $hotUrl['host'] ?? '';

            if (in_array($hotHost, ['localhost', '127.0.0.1', '[::1]'], true)) {
                $styleSources[] = ($hotUrl['scheme'] ?? 'http').'://'.$hotHost.(isset($hotUrl['port']) ? ':'.$hotUrl['port'] : '');
            }
        }

        return $response
            ->header('Content-Security-Policy', "default-src 'none'; img-src data: blob:; style-src ".implode(' ', $styleSources)."; font-src 'self' data:; script-src 'none'; connect-src 'none'; object-src 'none'; frame-src 'none'; form-action 'none'; base-uri 'none'")
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
