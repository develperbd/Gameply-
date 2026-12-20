<?php

declare(strict_types=1);

namespace Gameply\LuckyWheel\Domain;

use InvalidArgumentException;
use JsonException;

final class WheelConfiguration
{
    public static function canonicalize(array $segments): array
    {
        $active = array_values(array_filter($segments, static fn (array $segment): bool => (bool) $segment['is_active']));

        $minimum = (int) config('lucky-wheel.minimum_segments', 8);
        $maximum = (int) config('lucky-wheel.maximum_segments', 24);

        if (count($active) < $minimum || count($active) > $maximum) {
            throw new InvalidArgumentException('The wheel must have between '.$minimum.' and '.$maximum.' active segments.');
        }

        $keys = [];
        $totalWeight = 0;
        $canonical = [];

        foreach ($active as $segment) {
            $key = (string) ($segment['segment_key'] ?? '');
            $label = trim((string) ($segment['label'] ?? ''));
            $weight = (int) ($segment['weight'] ?? 0);
            $score = (int) ($segment['practice_score'] ?? -1);
            $color = strtoupper((string) ($segment['color'] ?? ''));
            $sortOrder = (int) ($segment['sort_order'] ?? 0);

            if (preg_match('/^[a-z0-9][a-z0-9-]{1,39}$/', $key) !== 1 || isset($keys[$key])) {
                throw new InvalidArgumentException('Every active segment needs a unique stable key.');
            }

            if ($label === '' || mb_strlen($label) > 60 || strip_tags($label) !== $label) {
                throw new InvalidArgumentException('Segment labels must be plain text between 1 and 60 characters.');
            }

            if ($weight < 1 || $weight > 100000) {
                throw new InvalidArgumentException('Each segment weight must be between 1 and 100000.');
            }

            if ($score < 0 || $score > 1000) {
                throw new InvalidArgumentException('Practice score must be between 0 and 1000.');
            }

            if (preg_match('/^#[0-9A-F]{6}$/', $color) !== 1) {
                throw new InvalidArgumentException('Segment color must be a valid six-digit hex color.');
            }

            $keys[$key] = true;
            $totalWeight += $weight;
            $canonical[] = [
                'segment_key' => $key,
                'label' => $label,
                'weight' => $weight,
                'practice_score' => $score,
                'color' => $color,
                'sort_order' => $sortOrder,
            ];
        }

        if ($totalWeight > (int) config('lucky-wheel.max_total_weight', 1000000)) {
            throw new InvalidArgumentException('The total active segment weight is too large.');
        }

        usort($canonical, static fn (array $left, array $right): int => [$left['sort_order'], $left['segment_key']] <=> [$right['sort_order'], $right['segment_key']]);

        return $canonical;
    }

    public static function hash(array $canonicalSegments): string
    {
        try {
            $json = json_encode($canonicalSegments, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('Wheel configuration cannot be encoded.', previous: $exception);
        }

        return hash('sha256', $json);
    }
}
