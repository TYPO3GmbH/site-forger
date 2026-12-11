<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Search;

use App\Elastic\Bucket;
use App\Enum\ReviewStateEnum;
use Doctrine\Common\Collections\ReadableCollection;

/**
 * The queries of the states of ReviewStateEnum in the review index, and the filter "Work in progress" of the search.
 */
final class ReviewStateQuery
{
    public const string WORK_IN_PROGRESS_TITLE = 'Work in progress';

    /**
     * The key of the filter "Work in progress" in "filters[<key>][<value>]".
     */
    public const string WORK_IN_PROGRESS_KEY = 'work_in_progress';

    public const string YES = 'Yes';
    public const string NO = 'No';

    /**
     * The Gerrit changes in the state. "work_in_progress" only tells the open changes apart.
     *
     * @return array<string, mixed>
     */
    public static function changes(ReviewStateEnum $state): array
    {
        $status = ['term' => ['reviewstatus' => $state->status()->value]];
        $workInProgress = ['term' => ['work_in_progress' => true]];

        return match ($state) {
            ReviewStateEnum::READY => ['bool' => ['filter' => [$status], 'must_not' => [$workInProgress]]],
            ReviewStateEnum::WORK_IN_PROGRESS => ['bool' => ['filter' => [$status, $workInProgress]]],
            ReviewStateEnum::MERGED, ReviewStateEnum::ABANDONED => $status,
        };
    }

    /**
     * The changes of the filter "Work in progress": "Yes" finds the open changes in work, "No" all others. A merged
     * or abandoned change is no work in progress, as ReviewStateEnum says. Null for another value.
     *
     * @return array<string, mixed>|null
     */
    public static function workInProgress(string $value): ?array
    {
        $workInProgress = self::changes(ReviewStateEnum::WORK_IN_PROGRESS);

        return match ($value) {
            self::YES => $workInProgress,
            self::NO => ['bool' => ['must_not' => [$workInProgress]]],
            default => null,
        };
    }

    /**
     * A "filters" aggregation counting the changes of "Yes" and "No", see workInProgressFacet().
     *
     * @return array<string, mixed>
     */
    public static function workInProgressAggregation(): array
    {
        return ['filters' => ['filters' => [
            self::YES => self::workInProgress(self::YES),
            self::NO => self::workInProgress(self::NO),
        ]]];
    }

    /**
     * The buckets of workInProgressAggregation(), "Yes" first.
     *
     * @param ReadableCollection<int, Bucket> $facet
     *
     * @return ReadableCollection<int, Bucket>
     */
    public static function workInProgressFacet(ReadableCollection $facet): ReadableCollection
    {
        return FacetSelection::inOrderOfLabels($facet, [self::YES, self::NO]);
    }
}
