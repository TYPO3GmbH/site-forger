<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Tests\Report\Year;

use App\Report\Year\MonthBars;
use PHPUnit\Framework\TestCase;

final class MonthBarsTest extends TestCase
{
    public function testTheBarsStandInPercentOfTheHighestOfBothYears(): void
    {
        $bars = new MonthBars([50, 100, 0], [200, 0, 25], 2);

        $months = $bars->months();

        self::assertCount(12, $months);
        self::assertSame(200, $bars->maximum());
        self::assertSame(
            ['month' => 'Jan', 'value' => 50, 'previous' => 200, 'height' => 25.0, 'previousHeight' => 100.0],
            $months[0],
        );
        // March is still to come: only the year before has a bar
        self::assertNull($months[2]['value']);
        self::assertSame(12.5, $months[2]['previousHeight']);
    }

    public function testAYearWithoutAnythingHasNoBars(): void
    {
        $bars = new MonthBars([], []);

        self::assertSame(1, $bars->maximum());
        self::assertSame(0.0, $bars->months()[11]['height']);
        self::assertSame(0, $bars->months()[11]['value']);
    }
}
