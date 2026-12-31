<?php

namespace App\Modules\Analytics\Support;

/** Tingkat XP. Tiap tingkat butuh 100 XP lebih banyak dari sebelumnya: 0, 100, 300, 600, 1.000, dan seterusnya. */
final readonly class XpLevel
{
    private const int STEP = 100;

    private function __construct(public int $level, public int $startsAt, public int $endsAt) {}

    public static function of(int $xp): self
    {
        $level = 1;
        $startsAt = 0;

        while ($xp >= $startsAt + $level * self::STEP) {
            $startsAt += $level * self::STEP;
            $level++;
        }

        return new self($level, $startsAt, $startsAt + $level * self::STEP);
    }
}
