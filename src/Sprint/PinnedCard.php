<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Sprint;

use App\Document\Change;
use App\Document\Issue;
use App\Entity\SprintBoardPin;

/**
 * A pin of a pinned board with its issue or its change from the index, in the column of its state, see
 * BoardColumnEnum. Both are null if the index no longer has it: the board then shows the number in the column
 * "Open", so people can unpin it.
 */
final readonly class PinnedCard
{
    public function __construct(
        public SprintBoardPin $pin,
        public BoardColumnEnum $column = BoardColumnEnum::OPEN,
        public ?Card $issue = null,
        public ?Change $change = null,
    ) {
    }

    public static function ofIssue(SprintBoardPin $pin, ?Issue $issue): self
    {
        if (null === $issue) {
            return new self($pin);
        }
        $column = BoardColumnEnum::ofIssue($issue);

        return new self($pin, $column, new Card($issue, $column));
    }

    public static function ofChange(SprintBoardPin $pin, ?Change $change): self
    {
        return null === $change ? new self($pin) : new self($pin, BoardColumnEnum::ofChange($change), change: $change);
    }

    public function isMissing(): bool
    {
        return null === $this->issue && null === $this->change;
    }
}
