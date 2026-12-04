<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Tests\Sprint;

use App\Entity\SprintBoard;
use App\Entity\SprintBoardPin;
use App\Enum\BoardTypeEnum;
use App\Enum\PinTypeEnum;
use PHPUnit\Framework\TestCase;

/**
 * The pins of a pinned board in the order of their priority, see SprintBoard::pin() and SprintBoard::order().
 */
final class PinOrderTest extends TestCase
{
    public function testAPinGoesToTheEndOnce(): void
    {
        $board = $this->board();

        self::assertNull($board->pin(PinTypeEnum::ISSUE, 10, 'someone', new \DateTimeImmutable()));
        self::assertNotNull($board->pin(PinTypeEnum::CHANGE, 10, 'someone', new \DateTimeImmutable()));
        self::assertSame(['issue 10', 'change 20', 'issue 30', 'change 10'], self::names($board));
    }

    public function testTheOrderFollowsTheIds(): void
    {
        $board = $this->board();

        $board->order([3, 1, 2]);

        self::assertSame(['issue 30', 'issue 10', 'change 20'], self::names($board));
        self::assertSame([0, 1, 2], self::positions($board));
    }

    public function testPinsTheOrderLeavesOutStayBehind(): void
    {
        $board = $this->board();

        $board->order([3, 99]);

        self::assertSame(['issue 30', 'issue 10', 'change 20'], self::names($board));
    }

    public function testAPinMovesUpDownAndToTheTop(): void
    {
        $board = $this->board();

        self::assertTrue($board->movePin(2, 1));
        self::assertSame(['issue 10', 'issue 30', 'change 20'], self::names($board));
        self::assertTrue($board->movePin(2, -PHP_INT_MAX));
        self::assertSame(['change 20', 'issue 10', 'issue 30'], self::names($board));
        self::assertTrue($board->movePin(2, -1));
        self::assertSame(['change 20', 'issue 10', 'issue 30'], self::names($board));
        self::assertFalse($board->movePin(99, 1));
    }

    public function testAPinMovesAmongThePinsOfItsColumn(): void
    {
        $board = $this->board();

        // Issue 10 and issue 30 share a column, change 20 keeps its place between them
        self::assertTrue($board->movePin(3, -1, [1, 3]));
        self::assertSame(['issue 30', 'change 20', 'issue 10'], self::names($board));
        self::assertFalse($board->movePin(2, -1, [1, 3]));
    }

    public function testAPinTakesAPlaceInItsColumn(): void
    {
        $board = $this->board();

        // As the kanban sends it: the place in the column of issue 10 and issue 30, counted from 0
        self::assertTrue($board->placePin(3, 0, [1, 3]));
        self::assertSame(['issue 30', 'change 20', 'issue 10'], self::names($board));
        self::assertTrue($board->placePin(3, 99, [1, 3]));
        self::assertSame(['issue 10', 'change 20', 'issue 30'], self::names($board));
        self::assertSame([1, 3], $board->pinIdsAmong([1, 3]));
        self::assertFalse($board->placePin(2, 0, [1, 3]));
    }

    public function testUnpinningClosesTheGap(): void
    {
        $board = $this->board();

        self::assertTrue($board->unpin(1));
        self::assertFalse($board->unpin(1));
        self::assertSame(['change 20', 'issue 30'], self::names($board));
        self::assertSame([0, 1], self::positions($board));
    }

    /**
     * A pinned board with issue 10, change 20 and issue 30, with the ids 1, 2 and 3.
     */
    private function board(): SprintBoard
    {
        $board = (new SprintBoard())->setType(BoardTypeEnum::PINNED);
        $targets = [[PinTypeEnum::ISSUE, 10], [PinTypeEnum::CHANGE, 20], [PinTypeEnum::ISSUE, 30]];
        foreach ($targets as $index => [$type, $number]) {
            $pin = $board->pin($type, $number, 'someone', new \DateTimeImmutable());
            self::assertNotNull($pin);
            (new \ReflectionProperty(SprintBoardPin::class, 'id'))->setValue($pin, $index + 1);
        }

        return $board;
    }

    /**
     * @return list<string>
     */
    private static function names(SprintBoard $board): array
    {
        return array_map(
            static fn (SprintBoardPin $pin): string => $pin->getType()->value . ' ' . $pin->getNumber(),
            $board->getPins(),
        );
    }

    /**
     * @return list<int>
     */
    private static function positions(SprintBoard $board): array
    {
        return array_map(static fn (SprintBoardPin $pin): int => $pin->getPosition(), $board->getPins());
    }
}
