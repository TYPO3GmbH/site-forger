<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Tests\Report\Year;

use App\Document\Change;
use App\Enum\ReleaseTypeEnum;
use App\Report\Year\Release;
use App\Report\Year\YearAggregations;
use PHPUnit\Framework\TestCase;

final class YearAggregationsTest extends TestCase
{
    public function testReleasesTakeTheVersionAndTheTypeFromTheSubject(): void
    {
        $releases = YearAggregations::releases(
            [
                self::change(1, '[RELEASE] Release of TYPO3 14.2.0', 'main', '2026/03/31 08:00:00'),
                self::change(2, '[RELEASE] Release of TYPO3 14.3.0', 'main', '2026/04/21 08:00:00'),
                self::change(3, '[RELEASE] Release of TYPO3 13.4.30', '13.4', '2026/05/12 08:00:00'),
                self::change(4, '[RELEASE] Prepare the release notes', 'main', '2026/05/12 09:00:00'),
            ],
            [],
            new \DateTimeZone('UTC'),
        );

        self::assertSame(['14.2.0', '14.3.0', '13.4.30'], array_column($releases, 'version'));
        self::assertSame(
            [ReleaseTypeEnum::SPRINT, ReleaseTypeEnum::SPRINT, ReleaseTypeEnum::PATCH],
            array_column($releases, 'type'),
        );
        self::assertSame(3, $releases[2]->change);
    }

    public function testLtsIsTheStateOfTheMinorVersionNotAType(): void
    {
        $releases = YearAggregations::releases(
            [
                self::change(1, '[RELEASE] Release of TYPO3 14.2.0', 'main', '2026/03/31 08:00:00'),
                self::change(2, '[RELEASE] Release of TYPO3 14.3.0', 'main', '2026/04/21 08:00:00'),
                self::change(3, '[RELEASE] Release of TYPO3 14.3.5', '14.3', '2026/07/14 08:00:00'),
                self::change(4, '[RELEASE] Release of TYPO3 13.4.30', '13.4', '2026/05/12 08:00:00'),
            ],
            [],
            new \DateTimeZone('UTC'),
        );

        self::assertSame(
            [false, true, true, true],
            array_map(static fn (Release $release): bool => $release->isLts(), $releases),
        );
        self::assertSame('14.3', $releases[2]->minorVersion());
    }

    public function testAReleaseHasSecurityFixesWithASecurityChangeOfItsBranchOnTheSameDay(): void
    {
        $releases = YearAggregations::releases(
            [
                self::change(1, '[RELEASE] Release of TYPO3 14.3.12', '14.3', '2026/11/17 10:54:13'),
                self::change(2, '[RELEASE] Release of TYPO3 13.4.40', '13.4', '2026/11/17 10:50:00'),
                self::change(3, '[RELEASE] Release of TYPO3 14.3.11', '14.3', '2026/11/10 10:00:00'),
            ],
            [
                self::change(10, '[SECURITY] Fix it', '14.3', '2026/11/17 10:57:40'),
                self::change(11, '[SECURITY] Fix it', '13.4', '2026/11/16 10:00:00'),
            ],
            new \DateTimeZone('UTC'),
        );

        self::assertSame([true, false, false], array_column($releases, 'security'));
    }

    public function testTheDayOfARelease(): void
    {
        // Merged before midnight in UTC, after midnight in Berlin
        $releases = YearAggregations::releases(
            [self::change(1, '[RELEASE] Release of TYPO3 14.3.1', '14.3', '2026/05/04 23:30:00')],
            [self::change(2, '[SECURITY] Fix it', '14.3', '2026/05/05 08:00:00')],
            new \DateTimeZone('Europe/Berlin'),
        );

        self::assertSame('2026-05-05', $releases[0]->date->format('Y-m-d'));
        self::assertTrue($releases[0]->security);
    }

    public function testAdvisoriesGroupTheSecurityChangesByTheirBulletin(): void
    {
        $advisories = YearAggregations::advisories(
            [
                self::change(1, '[SECURITY] Validate the URL', 'main', '2026/11/17 10:00:00', self::message(
                    'TYPO3-CORE-SA-2026-033',
                    'CVE-2026-125164',
                )),
                self::change(2, '[SECURITY] Validate the URL', '13.4', '2026/11/17 10:01:00', self::message(
                    'TYPO3-CORE-SA-2026-033',
                    'CVE-2026-125164, CVE-2026-9',
                )),
                self::change(3, '[SECURITY] Validate the URL', '14.3', '2026/11/17 10:02:00', self::message(
                    'TYPO3-CORE-SA-2026-033',
                )),
                self::change(4, '[SECURITY] Lock the installer', 'main', '2026/01/13 10:00:00', self::message(
                    'TYPO3-CORE-SA-2026-001',
                    'CVE-2025-59020',
                )),
                self::change(5, '[SECURITY] Without bulletin', 'main', '2026/01/13 10:00:00', "Fix\n\nResolves: #1"),
            ],
            new \DateTimeZone('UTC'),
        );

        self::assertSame(['TYPO3-CORE-SA-2026-001', 'TYPO3-CORE-SA-2026-033'], array_column($advisories, 'id'));
        $advisory = $advisories[1];
        self::assertSame('Validate the URL', $advisory->title);
        self::assertSame(['CVE-2026-9', 'CVE-2026-125164'], $advisory->cves);
        self::assertSame(['main', '14.3', '13.4'], $advisory->branches);
        self::assertSame(3, $advisory->changes);
        self::assertSame('https://typo3.org/security/advisory/typo3-core-sa-2026-033', $advisory->url());
    }

    public function testBranchesStartWithMainThenTheNewestVersion(): void
    {
        self::assertSame(
            ['main' => 5, '14.3' => 4, '13.4' => 3, '9.5' => 2, 'feature' => 1],
            YearAggregations::byBranch(['13.4' => 3, '9.5' => 2, 'feature' => 1, 'main' => 5, '14.3' => 4]),
        );
    }

    private static function change(
        int $id,
        string $subject,
        string $branch,
        string $closedOn,
        string $message = '',
    ): Change {
        return new Change(id: $id, subject: $subject, branch: $branch, commitMessage: $message, closedOn: $closedOn);
    }

    private static function message(string $bulletin, ?string $references = null): string
    {
        $trailers = "Resolves: #110316\nReleases: main, 14.3, 13.4\nChange-Id: I1\nSecurity-Bulletin: " . $bulletin;
        if (null !== $references) {
            $trailers .= "\nSecurity-References: " . $references;
        }

        return "[SECURITY] Validate the URL\n\nThe text.\n\n" . $trailers . "\n";
    }
}
