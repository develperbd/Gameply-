<?php

declare(strict_types=1);

namespace Gameply\LuckyWheel\Tests\Unit;

use Gameply\LuckyWheel\Contracts\RandomIntegerGenerator;
use Gameply\LuckyWheel\Domain\WeightedSegmentPicker;
use Gameply\LuckyWheel\Domain\WheelConfiguration;
use InvalidArgumentException;
use Tests\TestCase;

final class WheelConfigurationTest extends TestCase
{
    public function test_configuration_is_canonical_and_hash_is_stable(): void
    {
        $segments = $this->segments();
        $reversed = array_reverse($segments);
        $canonical = WheelConfiguration::canonicalize($segments);
        $canonicalReversed = WheelConfiguration::canonicalize($reversed);

        $this->assertSame($canonical, $canonicalReversed);
        $this->assertSame(WheelConfiguration::hash($canonical), WheelConfiguration::hash($canonicalReversed));
        $this->assertCount(8, $canonical);
    }

    public function test_configuration_rejects_too_few_active_segments(): void
    {
        $segments = $this->segments();
        $segments[0]['is_active'] = false;

        $this->expectException(InvalidArgumentException::class);
        WheelConfiguration::canonicalize($segments);
    }

    public function test_configuration_rejects_duplicate_keys_invalid_colors_and_excessive_weight(): void
    {
        $segments = $this->segments();
        $segments[1]['segment_key'] = $segments[0]['segment_key'];

        try {
            WheelConfiguration::canonicalize($segments);
            $this->fail('Duplicate segment keys were accepted.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        $segments = $this->segments();
        $segments[0]['color'] = 'red';

        try {
            WheelConfiguration::canonicalize($segments);
            $this->fail('Invalid segment color was accepted.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        $segments = $this->segments();
        foreach ($segments as &$segment) {
            $segment['weight'] = 100000;
        }
        unset($segment);
        for ($index = 9; $index <= 11; $index++) {
            $segments[] = [
                'segment_key' => 'segment-'.$index,
                'label' => 'Segment '.$index,
                'weight' => 100000,
                'practice_score' => 10,
                'color' => '#12345'.dechex($index),
                'sort_order' => $index,
                'is_active' => true,
            ];
        }

        $this->expectException(InvalidArgumentException::class);
        WheelConfiguration::canonicalize($segments);
    }

    public function test_weighted_picker_respects_every_inclusive_ticket_boundary(): void
    {
        $segments = [
            ['segment_key' => 'first', 'weight' => 2],
            ['segment_key' => 'second', 'weight' => 3],
            ['segment_key' => 'third', 'weight' => 5],
        ];

        foreach ([1 => 'first', 2 => 'first', 3 => 'second', 5 => 'second', 6 => 'third', 10 => 'third'] as $ticket => $expected) {
            $random = new class($ticket) implements RandomIntegerGenerator
            {
                public function __construct(private readonly int $ticket)
                {
                }

                public function between(int $minimum, int $maximum): int
                {
                    if ($minimum !== 1 || $maximum !== 10) {
                        throw new \LogicException('Unexpected random bounds.');
                    }

                    return $this->ticket;
                }
            };

            $this->assertSame($expected, WeightedSegmentPicker::pick($segments, $random)['segment_key']);
        }
    }

    private function segments(): array
    {
        $segments = [];

        for ($index = 1; $index <= 8; $index++) {
            $segments[] = [
                'segment_key' => 'segment-'.$index,
                'label' => 'Segment '.$index,
                'weight' => 10,
                'practice_score' => $index * 5,
                'color' => '#12345'.dechex($index),
                'sort_order' => $index,
                'is_active' => true,
            ];
        }

        return $segments;
    }
}
