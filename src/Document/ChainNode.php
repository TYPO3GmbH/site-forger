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
     * Whether it is based on an older patch set of its parent than the current one: it needs a rebase.
     */
    public function needsRebase(): bool
    {
        return null !== $this->parent
            && !$this->link->isClosed()
            && (int) $this->link->parentPatchSet < $this->parent->currentPatchSet;
    }
}
