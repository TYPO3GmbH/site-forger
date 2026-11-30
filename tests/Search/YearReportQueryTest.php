<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Tests\Search;

use App\Search\StreamWindow;
use App\Search\YearReportQuery;
use PHPUnit\Framework\TestCase;

final class YearReportQueryTest extends TestCase
{
    public function testTheListsTakeTheChangesMergedInTheYearWithTheirTag(): void
    {
        $now = new \DateTimeImmutable('2026-11-30 12:00', new \DateTimeZone('UTC'));
        $window = StreamWindow::ofYear(2025, $now);

        $request = YearReportQuery::securityRequest($window);

        self::assertSame([
            ['term' => ['reviewstatus' => 'MERGED']],
            ['range' => ['closed_on' => ['gte' => '2025/01/01 00:00:00', 'lt' => '2026/01/01 00:00:00']]],
            ['term' => ['reviewtags' => 'SECURITY']],
        ], $request['query']['bool']['filter']);
        self::assertContains('commit_message', $request['_source']);
        self::assertSame(
            ['term' => ['reviewtags' => 'RELEASE']],
            YearReportQuery::releasesRequest($window)['query']['bool']['filter'][2],
        );
    }

    public function testTheIssuesCountByTheDayTheyWereCreated(): void
    {
        $now = new \DateTimeImmutable('2026-11-30 12:00', new \DateTimeZone('UTC'));

        $request = YearReportQuery::issuesRequest(StreamWindow::ofYear(2026, $now));

        // The current year is open: it takes the issues of now, too
        self::assertSame(
            [['range' => ['created_on' => ['gte' => '2026/01/01 00:00:00']]]],
            $request['query']['bool']['filter'],
        );
    }
}
