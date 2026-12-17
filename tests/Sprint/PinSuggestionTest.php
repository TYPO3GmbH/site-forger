<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Tests\Sprint;

use App\Document\Change;
use App\Document\Issue;
use App\Sprint\PinSuggestion;
use PHPUnit\Framework\TestCase;

/**
 * The preview of an issue or a change the search of a pinned board suggests, see PinSuggestion.
 */
final class PinSuggestionTest extends TestCase
{
    public function testAnIssueShowsItsTrackerCategoryAndColumn(): void
    {
        $issue = Issue::fromDocument([
            'id' => 107915,
            'subject' => 'Workspace switching bridged to all sessions',
            'tracker' => ['id' => 1, 'name' => 'Bug'],
            'status' => ['id' => 1, 'name' => 'New'],
            'category' => ['id' => 9, 'name' => 'Workspaces'],
        ]);

        self::assertSame([
            'name' => 'Workspace switching bridged to all sessions',
            'key' => 107915,
            'prefix' => '#107915',
            'meta' => 'Open · Bug · Workspaces',
            'swatch' => 'board-state-open',
            'icon' => 'issue',
            'disabled' => false,
        ], PinSuggestion::ofIssue($issue, false)->jsonSerialize());
    }

    public function testAChangeShowsItsTitleWithoutTagsAndItsBranch(): void
    {
        $change = Change::fromDocument([
            'id' => 86991,
            'subject' => '[FEATURE] Add workspace overview dashboard widget',
            'reviewtags' => ['FEATURE'],
            'reviewstatus' => 'NEW',
            'branch' => 'main',
        ]);
        $json = PinSuggestion::ofChange($change, true)->jsonSerialize();

        self::assertSame('Review 86991', $json['prefix']);
        self::assertSame('Add workspace overview dashboard widget', $json['name']);
        self::assertSame('Pinned already · In review · FEATURE · main', $json['meta']);
        self::assertTrue($json['disabled']);
    }
}
