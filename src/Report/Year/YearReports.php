<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Report\Year;

use App\Charts\TimeSeries;
use App\Document\Change;
use App\Elastic\Bucket;
use App\Repository\ChangeRepository;
use App\Repository\IssueRepository;
use App\Repository\StreamRepository;
use App\Repository\Typo3ReleaseRepository;
use App\Search\StreamFilter;
use App\Search\StreamInsightsQuery;
use App\Search\StreamWindow;
use App\Search\YearReportQuery;
use App\Stream\NewcomerFinder;
use App\Stream\StreamAggregations;
use App\Stream\StreamCache;

/**
 * Builds the report of a year from the changes, the issues and the activity stream. The key figures of the people
 * count as the statistics do, see StreamInsightsQuery::countRequest(). It keeps a report for a minute.
 */
final readonly class YearReports
{
    public function __construct(
        private ChangeRepository $changes,
        private IssueRepository $issues,
        private StreamRepository $stream,
        private NewcomerFinder $newcomers,
        private Typo3ReleaseRepository $typo3Releases,
        private StreamCache $cache,
    ) {
    }

    public function report(StreamWindow $window): YearReport
    {
        return $this->cache->get('year_report', [$window], fn (): YearReport => $this->compute($window));
    }

    /**
     * The window to compare a year with: the year before, or the same days of it while the year is still open.
     */
    public static function previous(StreamWindow $window, \DateTimeImmutable $now): StreamWindow
    {
        return StreamWindow::between(
            $window->from->modify('-1 year'),
            $window->last()->modify('-1 year'),
            $now,
        );
    }

    private function compute(StreamWindow $window): YearReport
    {
        $zone = $window->from->getTimezone();
        $merged = $this->changes->search(YearReportQuery::changesRequest($window));
        $main = $merged->aggregation(YearReportQuery::MAIN);
        $securityChanges = $this->changes->search(YearReportQuery::securityRequest($window));
        $issues = $this->issues->search(YearReportQuery::issuesRequest($window));
        $checkedOn = $this->typo3Releases->lastFetchedOn()?->setTimezone($zone);
        $activity = $this->stream->search(StreamInsightsQuery::countRequest(new StreamFilter(), $window));

        return new YearReport(
            window: $window,
            releases: $this->releases($window, $securityChanges, $checkedOn),
            advisories: YearAggregations::advisories($securityChanges, $zone),
            securityChanges: $securityChanges->total,
            merged: $merged->total,
            branches: YearAggregations::byBranch($merged->counts(YearReportQuery::BRANCHES)),
            types: $merged->counts(YearReportQuery::TYPES),
            typesOnMain: Bucket::countsOf($main[YearReportQuery::TYPES] ?? null),
            linesAdded: (int) ($main[YearReportQuery::INSERTIONS]['value'] ?? 0),
            linesRemoved: (int) ($main[YearReportQuery::DELETIONS]['value'] ?? 0),
            filesChanged: (int) ($main[YearReportQuery::FILES]['value'] ?? 0),
            authors: StreamAggregations::cardinality($merged->aggregation(YearReportQuery::AUTHORS)),
            issuesResolvedByChanges: StreamAggregations::cardinality($merged->aggregation(YearReportQuery::ISSUES)),
            issuesCreated: $issues->total,
            trackers: $issues->counts(YearReportQuery::TRACKERS),
            regressions: (int) ($issues->aggregation(YearReportQuery::REGRESSIONS)['doc_count'] ?? 0),
            figures: Bucket::countsOf($activity->aggregation(StreamInsightsQuery::FIGURES)),
            people: StreamAggregations::cardinality($activity->aggregation(StreamInsightsQuery::PEOPLE)),
            crews: StreamAggregations::crews($activity->aggregation(StreamInsightsQuery::CREWS), null),
            newcomers: $this->newcomers->find($window),
            changesByMonth: self::months($merged->aggregation(YearReportQuery::MONTHS), $window),
            issuesByMonth: self::months($issues->aggregation(YearReportQuery::MONTHS), $window),
            releasesCheckedOn: $checkedOn,
        );
    }

    /**
     * The releases of get.typo3.org, see App\Import\Typo3ReleaseSync. Before its first answer, those of the release
     * changes in Gerrit.
     *
     * @param iterable<Change> $securityChanges
     *
     * @return list<Release>
     */
    private function releases(StreamWindow $window, iterable $securityChanges, ?\DateTimeImmutable $checkedOn): array
    {
        $zone = $window->from->getTimezone();
        if (null === $checkedOn) {
            $releaseChanges = $this->changes->search(YearReportQuery::releasesRequest($window));

            return YearAggregations::releases($releaseChanges, $securityChanges, $zone);
        }

        return array_map(
            static fn (array $stored): Release => Release::fromStored($stored, $zone),
            $this->typo3Releases->between($window->from, $window->until),
        );
    }

    /**
     * The counts of the twelve months of the year of the window, 0 for the months still to come.
     *
     * @param array<string, mixed>|null $aggregation
     *
     * @return list<int>
     */
    private static function months(?array $aggregation, StreamWindow $window): array
    {
        $first = $window->from->setDate((int) $window->from->format('Y'), 1, 1);
        $keys = TimeSeries::keys($first, $first->setDate((int) $first->format('Y'), 12, 1), TimeSeries::MONTH);

        return TimeSeries::align(TimeSeries::counts($aggregation), $keys);
    }
}
