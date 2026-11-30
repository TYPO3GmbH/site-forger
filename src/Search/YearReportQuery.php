<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Search;

use App\Charts\TimeSeries;
use App\Enum\ReviewStatusEnum;
use App\Enum\ReviewTypeEnum;

/**
 * The requests of the report of a year, see App\Report\Year\YearReports: the changes merged, the releases, the
 * security fixes and the issues created in the window. App\Report\Year\YearAggregations reads the answers.
 */
final class YearReportQuery
{
    public const string BRANCHES = 'branches';
    public const string TYPES = 'types';
    public const string MAIN = 'main';
    public const string AUTHORS = 'authors';
    public const string ISSUES = 'issues';
    public const string INSERTIONS = 'insertions';
    public const string DELETIONS = 'deletions';
    public const string FILES = 'files';
    public const string TRACKERS = 'trackers';
    public const string REGRESSIONS = 'regressions';
    public const string MONTHS = 'months';

    /**
     * The branches of the development: "master" before it was renamed.
     */
    public const array MAIN_BRANCHES = ['main', 'master'];

    /**
     * The tag of the release changes in "reviewtags", as the subject has it.
     */
    public const string RELEASE_TAG = 'RELEASE';

    /**
     * More than the releases or the security changes of any year. Each year has some 100 of them.
     */
    private const int LIST_SIZE = 1000;

    /**
     * The changes merged in the window: by branch, by type, on main with their lines, the authors and the issues
     * they resolve.
     *
     * @return array<string, mixed>
     */
    public static function changesRequest(StreamWindow $window): array
    {
        $types = ['terms' => ['field' => 'reviewtags', 'size' => 50]];

        return [
            'size' => 0,
            'track_total_hits' => true,
            'query' => self::merged($window),
            'aggs' => [
                self::BRANCHES => ['terms' => ['field' => 'branch', 'size' => 100]],
                self::TYPES => $types,
                self::MAIN => [
                    'filter' => ['terms' => ['branch' => self::MAIN_BRANCHES]],
                    'aggs' => [
                        self::TYPES => $types,
                        self::INSERTIONS => ['sum' => ['field' => 'insertions']],
                        self::DELETIONS => ['sum' => ['field' => 'deletions']],
                        self::FILES => ['sum' => ['field' => 'affected_files']],
                    ],
                ],
                self::AUTHORS => ['cardinality' => ['field' => 'owner_id']],
                self::ISSUES => ['cardinality' => ['field' => 'resolves']],
                self::MONTHS => self::months('closed_on', $window),
            ],
        ];
    }

    /**
     * The release changes merged in the window, the oldest first.
     *
     * @return array<string, mixed>
     */
    public static function releasesRequest(StreamWindow $window): array
    {
        return self::listRequest($window, self::RELEASE_TAG, ['id', 'subject', 'branch', 'closed_on']);
    }

    /**
     * The security changes merged in the window with their commit messages, for the trailers of the advisories.
     *
     * @return array<string, mixed>
     */
    public static function securityRequest(StreamWindow $window): array
    {
        return self::listRequest(
            $window,
            ReviewTypeEnum::SECURITY->value,
            ['id', 'subject', 'branch', 'closed_on', 'commit_message'],
        );
    }

    /**
     * The issues created in the window, by tracker, and the regressions among them.
     *
     * @return array<string, mixed>
     */
    public static function issuesRequest(StreamWindow $window): array
    {
        return [
            'size' => 0,
            'track_total_hits' => true,
            'query' => ['bool' => ['filter' => [$window->query('created_on')]]],
            'aggs' => [
                self::TRACKERS => ['terms' => ['field' => 'tracker.name', 'size' => 20]],
                self::REGRESSIONS => ['filter' => ['term' => ['isregression' => true]]],
                self::MONTHS => self::months('created_on', $window),
            ],
        ];
    }

    /**
     * The documents of each month of the window, in the time zone of the window.
     *
     * @return array<string, mixed>
     */
    private static function months(string $field, StreamWindow $window): array
    {
        return TimeSeries::histogram(
            $field,
            TimeSeries::MONTH,
            $window->from,
            $window->last(),
            $window->from->getTimezone(),
        );
    }

    /**
     * @param list<string> $fields
     *
     * @return array<string, mixed>
     */
    private static function listRequest(StreamWindow $window, string $tag, array $fields): array
    {
        $query = self::merged($window);
        $query['bool']['filter'][] = ['term' => ['reviewtags' => $tag]];

        return [
            'size' => self::LIST_SIZE,
            '_source' => $fields,
            'query' => $query,
            'sort' => [['closed_on' => 'asc'], ['id' => 'asc']],
        ];
    }

    /**
     * The changes merged in the window. A merged change has "closed_on" since version 5 of ImportSchema, Gerrit
     * leaves "submitted" empty for some.
     *
     * @return array<string, mixed>
     */
    private static function merged(StreamWindow $window): array
    {
        return ['bool' => ['filter' => [
            ['term' => ['reviewstatus' => ReviewStatusEnum::MERGED->value]],
            $window->query('closed_on'),
        ]]];
    }
}
