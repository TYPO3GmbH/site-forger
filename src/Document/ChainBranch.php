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
 * A line of changes that starts on a change of a relation chain beside its main line, see ChainTree. It may have
 * branches of its own.
 */
final readonly class ChainBranch
{
    /**
     * @param list<ChainNode> $nodes the changes of the line, the top first
     */
    public function __construct(
        public array $nodes,
    ) {
    }

    /**
     * The change of the line that is based on the change the branch starts on.
     */
    public function first(): ChainNode
    {
        return $this->nodes[count($this->nodes) - 1];
    }

    /**
     * The number of changes in the branch, with those of its own branches.
     */
    public function size(): int
    {
        return array_sum(array_map(static fn (ChainNode $node): int => $node->size(), $this->nodes));
    }

    /**
     * Whether it has an open change, with those of its own branches.
     */
    public function isOpen(): bool
    {
        foreach ($this->nodes as $node) {
            if (!$node->link->isClosed()) {
                return true;
            }
            foreach ($node->branches as $branch) {
                if ($branch->isOpen()) {
                    return true;
                }
            }
        }

        return false;
    }
}
