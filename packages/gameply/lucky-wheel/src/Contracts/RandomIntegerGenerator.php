<?php

declare(strict_types=1);

namespace Gameply\LuckyWheel\Contracts;

interface RandomIntegerGenerator
{
    public function between(int $minimum, int $maximum): int;
}
