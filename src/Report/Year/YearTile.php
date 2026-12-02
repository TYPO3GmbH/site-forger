<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Report\Year;

use App\Enum\StreamBetterEnum;

/**
 * A key figure of the report of a year, with its value in the window before, see YearTiles.
 */
final readonly class YearTile
{
    public function __construct(
        public string $label,
        public string $description,
        public int $value,
        public int $previous,
        public StreamBetterEnum $better = StreamBetterEnum::NEITHER,
    ) {
    }

    public function difference(): int
    {
        return $this->value - $this->previous;
    }

    /**
     * The style key of the change: "better", "worse" or "neutral", see ".stat-tile-delta" of the template bundle.
     */
    public function tone(): string
    {
        $difference = $this->difference();
        if (0 === $difference || StreamBetterEnum::NEITHER === $this->better) {
            return 'neutral';
        }
        $more = StreamBetterEnum::MORE === $this->better;

        return $more === $difference > 0 ? 'better' : 'worse';
    }
}
