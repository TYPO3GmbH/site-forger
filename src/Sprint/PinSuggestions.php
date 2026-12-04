<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Sprint;

use App\Entity\SprintBoard;
use App\Enum\PinTypeEnum;
use App\Repository\ChangeRepository;
use App\Repository\IssueRepository;
use App\Search\GlobalSearch;
use App\Search\IssueSearch;
use App\Search\ReviewLists;

/**
 * What the search of a pinned board suggests to pin for the words typed. A number finds the issue and the change
 * with it, an address of Forge, Gerrit or Forger the one it names, closed ones, too: those come first. Words find
 * the open issues and changes, like the search of Forger. Private issues are not in the index, so it never
 * suggests them.
 */
final readonly class PinSuggestions
{
    /**
     * How many issues and how many changes the words find at most.
     */
    public const int SIZE = 5;

    public function __construct(
        private IssueRepository $issues,
        private ChangeRepository $changes,
    ) {
    }

    /**
     * @return list<PinSuggestion>
     */
    public function find(string $term, SprintBoard $board): array
    {
        $term = trim($term);
        $found = $this->exact($term, $board);
        if (null === GlobalSearch::number($term) && [] !== $found) {
            return $found;
        }
        foreach ($this->byWords($term, $board) as $suggestion) {
            if (!self::contains($found, $suggestion)) {
                $found[] = $suggestion;
            }
        }

        return $found;
    }

    /**
     * The issue and the change a number or an address names.
     *
     * @return list<PinSuggestion>
     */
    private function exact(string $term, SprintBoard $board): array
    {
        $number = GlobalSearch::number($term);
        if (null !== $number) {
            $targets = [new PinTarget(PinTypeEnum::ISSUE, $number), new PinTarget(PinTypeEnum::CHANGE, $number)];
        } else {
            $targets = array_filter([PinTarget::fromInput($term, PinTypeEnum::ISSUE)]);
        }
        $found = [];
        foreach ($targets as $target) {
            $suggestion = $this->ofTarget($target, $board);
            if (null !== $suggestion) {
                $found[] = $suggestion;
            }
        }

        return $found;
    }

    private function ofTarget(PinTarget $target, SprintBoard $board): ?PinSuggestion
    {
        $pinned = $board->hasPin($target->type, $target->number);
        if (PinTypeEnum::ISSUE === $target->type) {
            $issue = $this->issues->byId($target->number);

            return null === $issue ? null : PinSuggestion::ofIssue($issue, $pinned);
        }
        $change = $this->changes->byNumber($target->number);

        return null === $change ? null : PinSuggestion::ofChange($change, $pinned);
    }

    /**
     * The open issues and changes the words find, the issues first.
     *
     * @return list<PinSuggestion>
     */
    private function byWords(string $term, SprintBoard $board): array
    {
        if (mb_strlen($term) < 2) {
            return [];
        }
        $found = [];
        $issues = $this->issues->search(['query' => IssueSearch::query($term), 'size' => self::SIZE]);
        foreach ($issues as $issue) {
            $found[] = PinSuggestion::ofIssue($issue, $board->hasPin(PinTypeEnum::ISSUE, $issue->id));
        }
        $query = ReviewLists::query(ReviewLists::SEARCH, false, $term);
        if (null === $query) {
            return $found;
        }
        foreach ($this->changes->search(['query' => $query, 'size' => self::SIZE]) as $change) {
            $found[] = PinSuggestion::ofChange($change, $board->hasPin(PinTypeEnum::CHANGE, $change->id));
        }

        return $found;
    }

    /**
     * @param list<PinSuggestion> $found
     */
    private static function contains(array $found, PinSuggestion $suggestion): bool
    {
        foreach ($found as $other) {
            if ($other->is($suggestion)) {
                return true;
            }
        }

        return false;
    }
}
