<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Document;

/**
 * A change in the tree of a relation chain, see ChainTree: its link, the change it is based on and the branches
 * that start on it.
 */
final readonly class ChainNode
{
    /**
     * @param ChainLink|null    $parent   the change of the chain it is based on
     * @param list<ChainBranch> $branches the other lines of changes based on it
     */
    public function __construct(
        public ChainLink $link,
        public ?ChainLink $parent,
        public array $branches = [],
    ) {
    }

    /**
     * The number of changes it stands for: itself and those of its branches.
     */
    public function size(): int
    {
        return 1 + array_sum(array_map(static fn (ChainBranch $branch): int => $branch->size(), $this->branches));
    }

    /**
     * Whether its parent has a newer patch set than the one it is based on.
     */
    public function isBehind(): bool
    {
        return null !== $this->parent && (int) $this->link->parentPatchSet < $this->parent->currentPatchSet;
    }

    /**
     * Whether it has to move to the current patch set of its parent. A closed change stays where it is.
     */
    public function needsRebase(): bool
    {
        return $this->isBehind() && !$this->link->isClosed();
    }
}
