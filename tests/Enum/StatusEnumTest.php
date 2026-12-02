<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Tests\Enum;

use App\Document\Change;
use App\Enum\ActivityEnum;
use App\Enum\CommandRunStatusEnum;
use App\Enum\IssueMarkEnum;
use App\Enum\IssueStatusEnum;
use App\Enum\ReviewLabelStateEnum;
use App\Enum\ReviewSizeEnum;
use App\Enum\ReviewStateEnum;
use App\Enum\ReviewStatusEnum;
use App\Enum\ReviewVoteEnum;
use App\Enum\StreamNewcomerStateEnum;
use App\Enum\SystemCheckEnum;
use PHPUnit\Framework\TestCase;

final class StatusEnumTest extends TestCase
{
    public function testIssueStatesLeaveOutTheForgeIdsTheProjectDoesNotUse(): void
    {
        self::assertNotContains(10, array_column(IssueStatusEnum::cases(), 'value'));
    }

    public function testIssueStatesHaveTheForgeNamesAsLabels(): void
    {
        self::assertSame('In Progress', IssueStatusEnum::IN_PROGRESS->label());
        self::assertSame(IssueStatusEnum::NEEDS_FEEDBACK, IssueStatusEnum::tryFromLabel('Needs Feedback'));
        self::assertNull(IssueStatusEnum::tryFromLabel('in progress'));

        $labels = array_map(static fn (IssueStatusEnum $state): string => $state->label(), IssueStatusEnum::cases());
        self::assertSame($labels, array_values(array_unique($labels)));
    }

    public function testClosedIssueStates(): void
    {
        self::assertSame(['Closed', 'Rejected', 'Resolved'], IssueStatusEnum::closedLabels());
        self::assertTrue(IssueStatusEnum::RESOLVED->isClosed());
        self::assertFalse(IssueStatusEnum::UNDER_REVIEW->isClosed());
        self::assertFalse(IssueStatusEnum::POSTPONED->isClosed());
    }

    public function testReviewStatesHaveLabels(): void
    {
        self::assertSame('Open', ReviewStatusEnum::NEW->label());
        self::assertSame(ReviewStatusEnum::ABANDONED, ReviewStatusEnum::tryFromLabel('Abandoned'));
    }

    public function testClosedReviewStates(): void
    {
        self::assertSame(['MERGED', 'ABANDONED'], ReviewStatusEnum::closedValues());
        self::assertTrue(ReviewStatusEnum::ABANDONED->isClosed());
        self::assertFalse(ReviewStatusEnum::NEW->isClosed());
    }

    public function testReviewStateOfAChangeKeepsWorkInProgressApartFromTheStatus(): void
    {
        self::assertSame(ReviewStateEnum::READY, Change::fromDocument(['reviewstatus' => 'NEW', 'work_in_progress' => false])->state());
        self::assertSame(ReviewStateEnum::WORK_IN_PROGRESS, Change::fromDocument(['reviewstatus' => 'NEW', 'work_in_progress' => true])->state());
        self::assertSame(ReviewStateEnum::MERGED, Change::fromDocument(['reviewstatus' => 'MERGED'])->state());
        // Abandoned work in progress is abandoned
        self::assertSame(ReviewStateEnum::ABANDONED, Change::fromDocument(['reviewstatus' => 'ABANDONED', 'work_in_progress' => true])->state());
        self::assertSame(ReviewStatusEnum::NEW, ReviewStateEnum::WORK_IN_PROGRESS->status());
        self::assertTrue(ReviewStateEnum::ABANDONED->isClosed());
        self::assertFalse(ReviewStateEnum::WORK_IN_PROGRESS->isClosed());
    }

    public function testStatesOfOneKindLookDifferent(): void
    {
        $reviewSeverities = array_map(static fn (ReviewStateEnum $state): string => $state->severity(), ReviewStateEnum::cases());

        self::assertSame('info', IssueStatusEnum::IN_PROGRESS->severity());
        self::assertSame('warning', ReviewStateEnum::WORK_IN_PROGRESS->severity());
        // Accepted and In Progress share the blue of info, as before the unified UI
        self::assertSame('info', IssueStatusEnum::ACCEPTED->severity());
        self::assertSame($reviewSeverities, array_values(array_unique($reviewSeverities)));
    }

    public function testEverySeverityIsAToneOfTheTemplateBundle(): void
    {
        $variables = (string) file_get_contents(
            __DIR__ . '/../../vendor/t3g/symfony-template-bundle/assets/css/_variables.scss',
        );
        self::assertSame(1, preg_match('/\$tone-colors: \((.*?)\);/s', $variables, $match));
        self::assertGreaterThan(1, preg_match_all('/"([a-z]+)":/', $match[1], $tones));

        $states = [
            ...IssueStatusEnum::cases(),
            ...ReviewStateEnum::cases(),
            ...ActivityEnum::cases(),
            ...IssueMarkEnum::cases(),
            ...CommandRunStatusEnum::cases(),
            ...SystemCheckEnum::cases(),
            ...ReviewVoteEnum::cases(),
            ...ReviewSizeEnum::cases(),
            ...ReviewLabelStateEnum::cases(),
            ...StreamNewcomerStateEnum::cases(),
        ];
        foreach ($states as $state) {
            self::assertContains($state->severity(), $tones[1], $state->name . ' has no tone of the template bundle');
        }
    }
}
