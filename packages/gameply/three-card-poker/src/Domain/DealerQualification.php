<?php

declare(strict_types=1);

namespace Gameply\ThreeCardPoker\Domain;

final class DealerQualification
{
    public static function qualifies(array $evaluation): bool
    {
        if ($evaluation['category'] !== 'high_card') {
            return true;
        }

        return ($evaluation['strength'][1] ?? 0) >= 12;
    }
}
