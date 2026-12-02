<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Tests\Assets;

use App\Enum\StreamFigureEnum;
use App\Enum\StreamKindEnum;
use App\Enum\StreamSourceEnum;
use PHPUnit\Framework\TestCase;

/**
 * The elements of the activity name their color by key, assets/ts/activity/colors.ts maps it to a chart color.
 */
final class StreamColorsTest extends TestCase
{
    public function testEveryChannelAndKindHasItsColor(): void
    {
        $colors = (string) file_get_contents(__DIR__ . '/../../assets/ts/activity/colors.ts');
        $keys = [
            'total',
            ...array_map(
                static fn (StreamSourceEnum $source): string => $source->colorKey(),
                StreamSourceEnum::cases(),
            ),
            ...array_map(static fn (StreamKindEnum $kind): string => $kind->colorKey(), StreamKindEnum::cases()),
            ...array_map(
                static fn (StreamFigureEnum $figure): string => $figure->colorKey(),
                StreamFigureEnum::cases(),
            ),
        ];

        foreach (array_unique($keys) as $key) {
            self::assertMatchesRegularExpression("/'" . preg_quote($key, '/') . "': [1-8],/", $colors, $key);
        }
    }
}
