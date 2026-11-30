<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Tests\Templates;

use App\Controller\YearReportController;
use App\Enum\StreamCrewEnum;
use App\Enum\StreamMilestoneEnum;
use App\Report\Year\MonthBars;
use App\Report\Year\Release;
use App\Report\Year\SecurityAdvisory;
use App\Report\Year\YearReport;
use App\Report\Year\YearTiles;
use App\Search\StreamWindow;
use App\Stream\StreamCrew;
use App\Stream\StreamHeatmap;
use App\Stream\StreamNewcomers;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Twig\Environment;

/**
 * The content of the report of a year, as YearReportController passes it.
 */
final class YearReportTemplateTest extends KernelTestCase
{
    public function testTheReportListsTheReleasesAndTheAdvisoriesAndComparesTheFigures(): void
    {
        $now = new \DateTimeImmutable('2026-11-30 12:00', new \DateTimeZone('UTC'));
        $report = self::report(StreamWindow::ofYear(2026, $now), 4217, [
            new Release('14.3.0', $now->setDate(2026, 4, 21), lts: true),
            new Release('12.4.46', $now->setDate(2026, 5, 12), security: true, lts: true, elts: true),
        ], advisories: [
            new SecurityAdvisory(
                'TYPO3-CORE-SA-2026-033',
                'Enforce object selector consistency',
                ['CVE-2026-125164'],
                ['main', '14.3'],
                $now->setDate(2026, 11, 17),
                2,
            ),
        ], releasesCheckedOn: $now->modify('-1 hour'));
        $lastYear = StreamWindow::between($now->setDate(2025, 1, 1), $now->setDate(2025, 11, 30), $now);
        $previous = self::report($lastYear, 3800);

        $html = $this->render($report, $previous);
        $text = (string) preg_replace('/\s+/', ' ', strip_tags($html));

        self::assertStringContainsString('TYPO3 in 2026', $text);
        self::assertStringContainsString('The arrows compare with Jan 1 to Nov 30, 2025', $text);
        self::assertStringContainsString('href="https://get.typo3.org/release-notes/14.3.0"', $html);
        // A card per TYPO3 version, the newest first
        self::assertMatchesRegularExpression(
            '/TYPO3 14 LTS 14\.3 Releases 1 Security 0 ELTS 0 .*TYPO3 12 ELTS Releases 1 Security 1 ELTS 1/s',
            $text,
        );
        self::assertStringContainsString('Latest: 12.4.46 on May 12', $text);
        // The ELTS release counts apart from the LTS
        self::assertMatchesRegularExpression('/LTS 1 \+1 Releases of a minor version with long-term support/', $text);
        self::assertStringContainsString('12.4.46, Patch, LTS, ELTS, May 12, 2026, with security fixes', $text);
        self::assertStringContainsString('href="https://typo3.org/security/advisory/typo3-core-sa-2026-033"', $html);
        self::assertStringContainsString('CVE-2026-125164', $text);
        // More changes merged than the year before is better
        self::assertMatchesRegularExpression(
            '/4,217<\/span>\s*<span class="stream-figure-delta is-better"[^>]*>.*?\+417/s',
            $html,
        );
        self::assertStringContainsString('href="/management/leaderboard?from=2026-01-01&amp;to=2026-11-30"', $html);
        self::assertStringContainsString('href="/management/year/2025"', $html);
        self::assertStringContainsString('Net lines 500', $text);
        self::assertStringContainsString('Most active on Tue from 10:00 to 11:00. 20 % of the activity is on', $text);
        self::assertMatchesRegularExpression('/class="stream-heat-7"\s+title="Tue 10:00–11:00: 40"/u', $html);
        self::assertMatchesRegularExpression('/class="stream-heat-2"\s+title="Sat 14:00–15:00: 10"/u', $html);
        self::assertStringContainsString('<span class="visually-hidden">Jan: 0 in 2026, 0 in 2025</span>', $html);
    }

    /**
     * @param list<Release>          $releases
     * @param list<SecurityAdvisory> $advisories
     */
    private static function report(
        StreamWindow $window,
        int $merged,
        array $releases = [],
        array $advisories = [],
        ?\DateTimeImmutable $releasesCheckedOn = null,
    ): YearReport {
        return new YearReport(
            window: $window,
            releases: $releases,
            advisories: $advisories,
            securityChanges: 2,
            merged: $merged,
            branches: ['main' => $merged - 100, '14.3' => 100],
            types: ['BUGFIX' => 1000, '!!!' => 10],
            typesOnMain: ['BUGFIX' => 900, '!!!' => 10],
            linesAdded: 1000,
            linesRemoved: 500,
            filesChanged: 300,
            authors: 140,
            issuesResolvedByChanges: 2000,
            issuesCreated: 2800,
            trackers: ['Bug' => 1300, 'Task' => 1300],
            regressions: 90,
            figures: [],
            people: 500,
            crews: [new StreamCrew(StreamCrewEnum::MERGING, [10, 5, 1], [])],
            newcomers: new StreamNewcomers(100, 90, [StreamMilestoneEnum::FIRST_ISSUE->value => 60], []),
            releasesCheckedOn: $releasesCheckedOn,
        );
    }

    public function testThePageSaysWhenTheReleasesDoNotComeFromAFreshAnswer(): void
    {
        $now = new \DateTimeImmutable('2026-11-30 12:00', new \DateTimeZone('UTC'));
        $window = StreamWindow::ofYear(2026, $now);
        $lastYear = StreamWindow::ofYear(2025, $now);

        $never = $this->render(self::report($window, 1), self::report($lastYear, 1));
        $outdated = $this->render(
            self::report($window, 1, releasesCheckedOn: $now->modify('-5 hours')),
            self::report($lastYear, 1),
            true,
        );

        self::assertStringContainsString('get.typo3.org has not answered yet', $never);
        self::assertStringContainsString('get.typo3.org last answered on Nov 30, 2026, 07:00', $outdated);
    }

    private function render(YearReport $report, YearReport $previous, bool $releasesOutdated = false): string
    {
        self::bootKernel();
        $container = self::getContainer();
        $container->get('request_stack')->push(Request::create('/management/year'));
        /** @var Environment $twig */
        $twig = $container->get('twig');

        // The content only: the layout around reads the menu
        return $twig->load('management/year.html.twig')->renderBlock('body', [
            'year' => 2026,
            'report' => $report,
            'releasesOutdated' => $releasesOutdated,
            'previous' => $previous,
            'tiles' => (new YearTiles($report, $previous))->all(),
            'years' => YearReportController::years(2026, 2026),
            'crews' => StreamCrewEnum::cases(),
            'milestones' => StreamMilestoneEnum::cases(),
            'changeMonths' => MonthBars::changes($report, $previous),
            'issueMonths' => MonthBars::issues($report, $previous),
            'mostActive' => [],
            'mostActiveCards' => [],
            'weekHours' => StreamHeatmap::fromBuckets([210 => 40, 614 => 10]),
        ]);
    }
}
