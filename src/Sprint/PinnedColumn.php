<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Sprint;

/**
 * A column of a pinned board: the pins whose issue or change has its state, in the order of their priority.
 */
final readonly class PinnedColumn
{
    /**
     * @param list<PinnedCard> $cards
     */
    public function __construct(
        public BoardColumnEnum $column,
        public array $cards,
    ) {
    }
}
