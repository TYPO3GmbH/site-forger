<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Tests\Sprint;

use App\Sprint\BoardFocus;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * Which columns a board shows, see BoardFocus.
 */
final class BoardFocusTest extends TestCase
{
    private const array COLUMNS = ['blocked', 'open', 'done'];

    public function testTheFullBoardShowsEveryColumn(): void
    {
        $focus = BoardFocus::fromRequest(new Request(), self::COLUMNS);

        self::assertTrue($focus->isFull());
        self::assertTrue($focus->shows('blocked', 0));
        self::assertSame([], $focus->parameters());
    }

    public function testItHidesTheEmptyColumns(): void
    {
        $focus = BoardFocus::fromRequest(new Request(['empty' => 'hide']), self::COLUMNS);

        self::assertFalse($focus->isFull());
        self::assertFalse($focus->shows('blocked', 0));
        self::assertTrue($focus->shows('open', 3));
    }

    public function testOneColumnShowsAloneAlsoWhenItIsEmpty(): void
    {
        $focus = BoardFocus::fromRequest(new Request(['focus' => 'blocked', 'empty' => 'hide']), self::COLUMNS);

        self::assertSame('blocked', $focus->column);
        self::assertTrue($focus->shows('blocked', 0));
        self::assertFalse($focus->shows('open', 3));
        self::assertSame(['focus' => 'blocked', 'empty' => 'hide'], $focus->parameters());
    }

    public function testAColumnTheBoardDoesNotHaveShowsTheFullBoard(): void
    {
        $focus = BoardFocus::fromRequest(new Request(['focus' => 'mergeConflict']), self::COLUMNS);

        self::assertNull($focus->column);
        self::assertTrue($focus->isFull());
    }

    public function testTheLinksKeepTheOtherParameters(): void
    {
        $focus = BoardFocus::fromRequest(
            new Request(['view' => 'issues', 'sort' => 'priority', 'focus' => 'open', 'empty' => 'hide']),
            self::COLUMNS,
        );

        self::assertSame('?view=issues&sort=priority&focus=done&empty=hide', $focus->toggle('done'));
        self::assertSame('?view=issues&sort=priority&empty=hide', $focus->toggle('open'));
        self::assertSame('?view=issues&sort=priority', $focus->full());
        self::assertSame('?view=issues&sort=priority&empty=hide', $focus->withoutEmpty());
    }
}
