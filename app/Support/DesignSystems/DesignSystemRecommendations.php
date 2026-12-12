<?php

namespace App\Support\DesignSystems;

class DesignSystemRecommendations
{
    private const MINIMUM_TEXT_CONTRAST = 4.5;

    public function __construct(private readonly DesignSystemPresentation $presentation) {}

    /** @param array<string, string> $tokens
     * @return list<array{id: string, title_key: string, description_key: string, token_key: string, current_value: string, suggested_value: string, before_ratio: float, after_ratio: float}>
     */
    public function generate(array $tokens): array
    {
        $checks = [
            [
                'id' => 'body-contrast',
                'title_key' => 'studioRecommendationBodyTitle',
                'description_key' => 'studioRecommendationBodyDescription',
                'token_key' => 'color_foreground',
                'background_key' => 'color_background',
            ],
            [
                'id' => 'button-contrast',
                'title_key' => 'studioRecommendationButtonTitle',
                'description_key' => 'studioRecommendationButtonDescription',
                'token_key' => 'color_on_primary',
                'background_key' => 'color_primary',
            ],
        ];
        $recommendations = [];

        foreach ($checks as $check) {
            $current = $tokens[$check['token_key']] ?? null;
            $background = $tokens[$check['background_key']] ?? null;
            if (! is_string($current) || ! is_string($background)) {
                continue;
            }

            $beforeRatio = $this->presentation->contrastRatio($current, $background);
            if ($beforeRatio === null || $beforeRatio >= self::MINIMUM_TEXT_CONTRAST) {
                continue;
            }

            $candidates = [];
            foreach (['#000000', '#FFFFFF'] as $candidate) {
                $ratio = $this->presentation->contrastRatio($candidate, $background);
                if ($ratio !== null) {
                    $candidates[] = ['value' => $candidate, 'ratio' => $ratio];
                }
            }

            usort($candidates, static fn (array $left, array $right): int => $right['ratio'] <=> $left['ratio']);
            $bestCandidate = $candidates[0] ?? null;
            if (! is_array($bestCandidate) || strtolower($bestCandidate['value']) === strtolower($current)) {
                continue;
            }

            $recommendations[] = [
                'id' => $check['id'],
                'title_key' => $check['title_key'],
                'description_key' => $check['description_key'],
                'token_key' => $check['token_key'],
                'current_value' => $current,
                'suggested_value' => $bestCandidate['value'],
                'before_ratio' => $beforeRatio,
                'after_ratio' => $bestCandidate['ratio'],
            ];
        }

        return $recommendations;
    }
}
