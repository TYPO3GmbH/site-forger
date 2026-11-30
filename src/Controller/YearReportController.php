<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Controller;

use App\Enum\StreamCrewEnum;
use App\Enum\StreamMilestoneEnum;
use App\Enum\StreamRangeEnum;
use App\People\UserDirectory;
use App\Report\Year\MonthBars;
use App\Report\Year\YearReports;
use App\Report\Year\YearTiles;
use App\Search\StreamFilter;
use App\Search\StreamWindow;
use App\Stream\LeaderboardRow;
use App\Stream\LeaderboardSort;
use App\Stream\StreamStatistics;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The TYPO3 Core in a year, for the admins: the releases, the changes merged, the issues, the people and the
 * security advisories, compared with the year before. See App\Report\Year\YearReports.
 */
#[IsGranted('ROLE_ADMIN')]
class YearReportController extends AbstractController
{
    private const int YEARS_SHOWN = 5;
    private const int PEOPLE_SHOWN = 20;
    private const int AVATAR_SIZE = 32;

    public function __construct(
        private readonly YearReports $reports,
        private readonly StreamStatistics $statistics,
        private readonly UserDirectory $users,
    ) {
    }

    #[Route(
        path: '/management/year/{year}',
        name: 'management_year',
        requirements: ['year' => '\d{4}'],
        defaults: ['year' => null],
        methods: ['GET'],
    )]
    public function index(?int $year): Response
    {
        $now = StreamWindow::now(new \DateTimeZone(date_default_timezone_get()));
        $currentYear = (int) $now->format('Y');
        $year ??= $currentYear;
        if ($year < StreamRangeEnum::FIRST_YEAR || $year > $currentYear) {
            throw new NotFoundHttpException(sprintf('No report for the year %d.', $year));
        }
        $window = StreamWindow::ofYear($year, $now);

        $report = $this->reports->report($window);
        $previous = $this->reports->report(YearReports::previous($window, $now));
        $mostActive = array_slice(
            $this->statistics->leaderboard($window, LeaderboardSort::fromValue('')),
            0,
            self::PEOPLE_SHOWN,
        );

        return $this->render('management/year.html.twig', [
            'year' => $year,
            'report' => $report,
            'releasesOutdated' => $report->areReleasesOutdated($now),
            'previous' => $previous,
            'tiles' => (new YearTiles($report, $previous))->all(),
            'years' => self::years($year, $currentYear),
            'crews' => StreamCrewEnum::cases(),
            'milestones' => StreamMilestoneEnum::cases(),
            'changeMonths' => MonthBars::changes($report, $previous),
            'issueMonths' => MonthBars::issues($report, $previous),
            'mostActive' => $mostActive,
            'mostActiveCards' => array_map(
                fn (LeaderboardRow $row): array => $this->users->card($row->person, self::AVATAR_SIZE),
                $mostActive,
            ),
            'weekHours' => $this->statistics->weekHours(new StreamFilter($window)),
        ]);
    }

    /**
     * The years to pick, the newest first: the last five, or five around an older year picked. The years before
     * and after them are one step further, null without one.
     *
     * @return array{shown: list<int>, older: ?int, newer: ?int}
     */
    public static function years(int $year, int $currentYear): array
    {
        $newest = $year >= $currentYear - self::YEARS_SHOWN + 1
            ? $currentYear
            : min($currentYear, $year + intdiv(self::YEARS_SHOWN, 2));
        $oldest = max(StreamRangeEnum::FIRST_YEAR, $newest - self::YEARS_SHOWN + 1);

        return [
            'shown' => range($newest, $oldest),
            'older' => $oldest > StreamRangeEnum::FIRST_YEAR ? $oldest - 1 : null,
            'newer' => $newest < $currentYear ? $newest + 1 : null,
        ];
    }
}
