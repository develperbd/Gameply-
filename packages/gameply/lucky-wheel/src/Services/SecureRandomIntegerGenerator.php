<?php

declare(strict_types=1);

namespace Gameply\LuckyWheel\Services;

use Gameply\LuckyWheel\Contracts\RandomIntegerGenerator;

final class SecureRandomIntegerGenerator implements RandomIntegerGenerator
{
    public function between(int $minimum, int $maximum): int
    {
        return random_int($minimum, $maximum);
    }
}
