<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Tests\Sprint;

use App\Enum\PinTypeEnum;
use App\Sprint\PinTarget;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What the field of a pinned board pins, see PinTarget.
 */
final class PinTargetTest extends TestCase
{
    /**
     * @return iterable<string, array{string, PinTypeEnum, PinTypeEnum, int}>
     */
    public static function inputs(): iterable
    {
        $issue = PinTypeEnum::ISSUE;
        $change = PinTypeEnum::CHANGE;
        yield 'a number of the chosen type' => ['1234', $change, $change, 1234];
        yield 'a number with "#"' => [' #1234 ', $issue, $issue, 1234];
        yield 'an issue on Forge' => ['https://forge.typo3.org/issues/105432', $change, $issue, 105432];
        $note = 'https://forge.typo3.org/issues/105432#note-3';
        yield 'an issue on Forge with an anchor' => [$note, $change, $issue, 105432];
        yield 'an issue on Forger' => ['https://forger.typo3.com/issue/105432', $change, $issue, 105432];
        $gerrit = 'https://review.typo3.org/c/Packages/TYPO3.CMS/+/87654';
        yield 'a change on Gerrit' => [$gerrit, $issue, $change, 87654];
        yield 'a patch set on Gerrit' => [$gerrit . '/3', $issue, $change, 87654];
        yield 'an old address of Gerrit' => ['https://review.typo3.org/#/c/87654/', $issue, $change, 87654];
        yield 'a change on Forger' => ['https://forger.typo3.com/change/87654', $issue, $change, 87654];
    }

    #[DataProvider('inputs')]
    public function testItReadsTheInput(string $input, PinTypeEnum $chosen, PinTypeEnum $type, int $number): void
    {
        $target = PinTarget::fromInput($input, $chosen);

        self::assertNotNull($target);
        self::assertSame($type, $target->type);
        self::assertSame($number, $target->number);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function nothing(): iterable
    {
        yield 'empty' => [''];
        yield 'a word' => ['backend'];
        yield 'zero' => ['0'];
        yield 'another address' => ['https://typo3.org/project/news'];
    }

    #[DataProvider('nothing')]
    public function testItFindsNothingElse(string $input): void
    {
        self::assertNull(PinTarget::fromInput($input, PinTypeEnum::ISSUE));
    }
}
