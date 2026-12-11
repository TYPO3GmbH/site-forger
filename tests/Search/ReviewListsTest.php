<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Tests\Search;

use App\Enum\ReviewStatusEnum;
use App\Enum\WaitingForEnum;
use App\People\UserDirectory;
use App\Search\ReviewLists;
use App\Search\ReviewSearch;
use App\Search\ReviewStateQuery;
use App\Search\WaitingQuery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReviewListsTest extends TestCase
{
    private const array CLOSED = ['terms' => ['reviewstatus' => ['MERGED', 'ABANDONED']]];
    private const array WORK_IN_PROGRESS = ['term' => ['work_in_progress' => true]];

    protected function setUp(): void
    {
        self::assertSame(self::CLOSED['terms']['reviewstatus'], ReviewStatusEnum::closedValues());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function openLists(): iterable
    {
        foreach ([
            ReviewLists::REVIEWED_AND_VERIFIED, ReviewLists::NEEDS_VERIFICATION,
            ReviewLists::NEEDS_REVIEW, ReviewLists::NEEDS_REBASE, ReviewLists::NEGATIVE_VOTES,
        ] as $list) {
            yield $list => [$list];
        }
    }

    #[DataProvider('openLists')]
    public function testListsLeaveOutClosedChangesAndWorkInProgress(string $list): void
    {
        self::assertSame([self::CLOSED, self::WORK_IN_PROGRESS], self::listQuery($list)['bool']['must_not']);
    }

    public function testReadyForReviewHasNoNegativeVoteAndNoConflict(): void
    {
        self::assertSame(
            [['terms' => ['reviewstatus' => ['NEW']]], ['term' => ['mergeable' => 'yes']]],
            self::listQuery(ReviewLists::READY)['bool']['must'],
        );
        self::assertSame([
            self::CLOSED,
            self::WORK_IN_PROGRESS,
            ['range' => ['negative_reviews' => ['gte' => 1]]],
            ['range' => ['negative_verifications' => ['gte' => 1]]],
        ], self::listQuery(ReviewLists::READY)['bool']['must_not']);
    }

    public function testReadyToMergeHasPositiveAndNoNegativeVotes(): void
    {
        self::assertSame(
            ['bool' => [
                'must' => [
                    ['range' => ['positive_reviews' => ['gte' => 1]]],
                    ['range' => ['positive_verifications' => ['gte' => 1]]],
                    ['term' => ['mergeable' => 'yes']],
                ],
                'must_not' => [
                    self::CLOSED,
                    self::WORK_IN_PROGRESS,
                    ['range' => ['negative_reviews' => ['gte' => 1]]],
                    ['range' => ['negative_verifications' => ['gte' => 1]]],
                ],
            ]],
            ReviewLists::query(ReviewLists::READY_TO_MERGE)
        );
    }

    public function testNegativeVotesNeedOneOfThem(): void
    {
        self::assertSame(
            [['range' => ['negative_reviews' => ['gte' => 1]]], ['range' => ['negative_verifications' => ['gte' => 1]]]],
            self::listQuery(ReviewLists::NEGATIVE_VOTES)['bool']['should']
        );
    }

    public function testWorkInProgressShowsOpenOnesOnly(): void
    {
        self::assertSame(
            ['bool' => ['must' => [self::WORK_IN_PROGRESS], 'must_not' => [self::CLOSED]]],
            ReviewLists::query(ReviewLists::WORK_IN_PROGRESS)
        );
    }

    public function testTheFilterFileFindsAFileOrTheFilesOfAFolder(): void
    {
        $query = static fn (string $path): array => ['bool' => [
            'should' => [['term' => ['files' => $path]], ['prefix' => ['files' => $path . '/']]],
            'minimum_should_match' => 1,
        ]];

        self::assertSame($query('typo3/sysext/core/Classes/Foo.php'), ReviewLists::fileQuery('typo3/sysext/core/Classes/Foo.php'));
        // A "/" around the path counts for nothing, a folder finds its files
        self::assertSame($query('typo3/sysext/core'), ReviewLists::fileQuery(' /typo3/sysext/core/ '));
        // As stored: a path with "&" is not escaped
        self::assertSame($query('Build/a&b.json'), ReviewLists::fileQuery('Build/a&b.json'));
        self::assertNull(ReviewLists::fileQuery(' / '));
    }

    public function testTheFilterFileFindsTheFilesOfAPattern(): void
    {
        $query = static fn (string $pattern): array => ['wildcard' => ['files' => ['value' => $pattern]]];

        self::assertSame($query('*.rst'), ReviewLists::fileQuery('*.rst'));
        self::assertSame($query('typo3/sysext/core/*'), ReviewLists::fileQuery(' /typo3/sysext/core/* '));
        // Only "*" is a wildcard, "?" and "\\" stand for themselves
        self::assertSame($query('Build/a\\?b\\\\*'), ReviewLists::fileQuery('Build/a?b\\*'));
    }

    public function testTheFilterFileFindsTheChangesThatTouchEachPath(): void
    {
        $patterns = ReviewLists::fileQuery('*.rst, typo3/sysext/core/*,*.rst, ,');

        self::assertSame(['bool' => [
            'must' => [
                ['wildcard' => ['files' => ['value' => '*.rst']]],
                ['wildcard' => ['files' => ['value' => 'typo3/sysext/core/*']]],
            ],
        ]], $patterns);
        self::assertNull(ReviewLists::fileQuery(' , / '));
        self::assertSame(['*.rst', 'typo3/sysext/core'], ReviewLists::filePaths(' *.rst,/typo3/sysext/core/ ,, *.rst'));
    }

    public function testTheFilterFileFindsTheChangesThatTouchAnyPathOnRequest(): void
    {
        $filters = ['file' => ['path' => '*.rst, *.md', 'match' => ReviewLists::FILES_ANY]];
        $query = ReviewLists::filterQuery($filters, self::createStub(UserDirectory::class))->toArray();

        self::assertSame(
            ReviewLists::anyFileQuery(['*.rst', '*.md']),
            $query['bool']['must'][0],
        );
    }

    public function testTheFilterWaitingForFindsTheChangesOfTheStepsTicked(): void
    {
        $filters = [WaitingQuery::KEY => ['Your_vote' => 'true', 'Owner' => 'false']];
        $query = ReviewLists::filterQuery($filters, self::createStub(UserDirectory::class), [9])->toArray();

        self::assertEquals(
            [WaitingQuery::changes(WaitingForEnum::YOUR_VOTE, [9])],
            $query['bool']['must'][0]['bool']['should'],
        );
        self::assertArrayHasKey(WaitingQuery::TITLE, ReviewLists::aggregations());
    }

    public function testOnlyTheSearchHasTheFilterWorkInProgress(): void
    {
        $filters = [ReviewStateQuery::WORK_IN_PROGRESS_KEY => ['No' => 'true']];
        $query = ReviewLists::filterQuery($filters, self::createStub(UserDirectory::class))->toArray();

        self::assertEquals(
            [ReviewStateQuery::workInProgress(ReviewStateQuery::NO)],
            $query['bool']['must'][0]['bool']['should'],
        );
        self::assertArrayHasKey(ReviewStateQuery::WORK_IN_PROGRESS_TITLE, ReviewLists::searchAggregations());
        self::assertArrayNotHasKey(ReviewStateQuery::WORK_IN_PROGRESS_TITLE, ReviewLists::aggregations());
    }

    public function testUnknownListHasNoQuery(): void
    {
        self::assertNull(ReviewLists::query('issues_stale'));
        self::assertNull(ReviewLists::query(''));
    }

    public function testSearchWordsNarrowDownAList(): void
    {
        $list = self::listQuery(ReviewLists::NEGATIVE_VOTES);
        $query = self::listQuery(ReviewLists::NEGATIVE_VOTES, false, 'cache');

        // Kept apart, so the "should" of the negative votes stays required
        self::assertSame($list, $query['bool']['must'][0]);
        self::assertSame(ReviewSearch::query('cache'), $query['bool']['must'][1]);
        self::assertSame($list, ReviewLists::query(ReviewLists::NEGATIVE_VOTES, false, ' '));
    }

    public function testTheSearchFindsWorkInProgressAndClosedChangesOnRequest(): void
    {
        self::assertSame(['bool' => ['must_not' => [self::CLOSED]]], ReviewLists::query(ReviewLists::SEARCH));
        self::assertEquals(['match_all' => new \stdClass()], ReviewLists::query(ReviewLists::SEARCH, true));
    }

    /**
     * @return array<string, mixed>
     */
    private static function listQuery(string $list, bool $includeClosed = false, string $searchTerms = ''): array
    {
        $query = ReviewLists::query($list, $includeClosed, $searchTerms);
        self::assertNotNull($query);

        return $query;
    }
}
