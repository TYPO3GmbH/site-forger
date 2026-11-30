<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Tests\Stream;

use App\Stream\StreamHeatmap;
use PHPUnit\Framework\TestCase;

final class StreamHeatmapTest extends TestCase
{
    public function testTheLevelsGoUpToTheMostEvents(): void
    {
        $heatmap = StreamHeatmap::fromBuckets([210 => 70, 314 => 10, 709 => 1]);

        self::assertSame(70, $heatmap->maximum());
        self::assertSame(7, $heatmap->level(70));
        self::assertSame(1, $heatmap->level(10));
        self::assertSame(1, $heatmap->level(1));
        self::assertSame(0, $heatmap->level(0));
    }

    public function testTheBusiestHourAndTheWeekend(): void
    {
        $heatmap = StreamHeatmap::fromBuckets([210 => 60, 614 => 30, 709 => 10]);

        self::assertSame(['weekday' => 'Tue', 'hour' => 10], $heatmap->busiest());
        self::assertSame(40, $heatmap->weekendShare());
    }

    public function testAnEmptyHeatmap(): void
    {
        $heatmap = StreamHeatmap::fromBuckets([]);

        self::assertNull($heatmap->busiest());
        self::assertSame(0, $heatmap->weekendShare());
        self::assertSame(0, $heatmap->level(0));
    }
}
