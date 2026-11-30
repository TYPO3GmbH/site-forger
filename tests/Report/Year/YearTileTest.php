<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Tests\Report\Year;

use App\Enum\StreamBetterEnum;
use App\Report\Year\YearTile;
use PHPUnit\Framework\TestCase;

final class YearTileTest extends TestCase
{
    public function testTheToneFollowsWhichWayTheFigureGetsBetter(): void
    {
        self::assertSame('better', (new YearTile('a', 'b', 10, 8, StreamBetterEnum::MORE))->tone());
        self::assertSame('worse', (new YearTile('a', 'b', 6, 8, StreamBetterEnum::MORE))->tone());
        self::assertSame('better', (new YearTile('a', 'b', 6, 8, StreamBetterEnum::LESS))->tone());
        self::assertSame('neutral', (new YearTile('a', 'b', 6, 8))->tone());
        self::assertSame('neutral', (new YearTile('a', 'b', 8, 8, StreamBetterEnum::MORE))->tone());
        self::assertSame(-2, (new YearTile('a', 'b', 6, 8))->difference());
    }
}
