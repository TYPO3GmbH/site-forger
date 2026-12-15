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
 * Builds the ChainTree of a chain. ChainTree says which line each change takes.
 */
final class ChainTreeBuilder
{
    /**
     * @var array<int, list<ChainLink>> the changes of the chain based on each change, by its number
     */
    private array $children = [];

    /**
     * @var array<int, true> the changes the tree has, against a loop in broken data
     */
    private array $placed = [];

    /**
     * @param array<int, ChainLink> $links the changes of the chain by number
     */
    public function __construct(
        private readonly array $links,
    ) {
        foreach ($links as $link) {
            if (null !== $link->parentNumber && isset($links[$link->parentNumber])) {
                $this->children[$link->parentNumber][] = $link;
            }
        }
    }

    public function build(int $number): ChainTree
    {
        $path = $this->pathDown($number);
        foreach ($path as $link) {
            $this->placed[$link->number] = true;
        }
        $above = $this->lineUp($this->links[$number]);
        $current = array_shift($above);
        $below = [];
        foreach (array_slice($path, 1) as $position => $link) {
            $below[] = $this->node($link, $this->branchesOf($link, $path[$position]));
        }
        $others = [];
        foreach ($this->links as $link) {
            if (!isset($this->placed[$link->number]) && !$this->hasParentInChain($link)) {
                $others[] = new ChainBranch(array_reverse($this->lineUp($link)));
            }
        }

        return new ChainTree(array_reverse($above), $current, $below, $others);
    }

    /**
     * The change and those it is based on, the change first.
     *
     * @return list<ChainLink>
     */
    private function pathDown(int $number): array
    {
        $path = [$this->links[$number]];
        $seen = [$number => true];
        $link = $this->links[$number];
        while ($this->hasParentInChain($link) && !isset($seen[(int) $link->parentNumber])) {
            $link = $this->links[(int) $link->parentNumber];
            $seen[$link->number] = true;
            $path[] = $link;
        }

        return $path;
    }

    /**
     * The line from a change to its top, the change first, each change with its branches.
     *
     * @return non-empty-list<ChainNode>
     */
    private function lineUp(ChainLink $link): array
    {
        $this->placed[$link->number] = true;
        $line = [];
        while (true) {
            $next = $this->next($link);
            $line[] = $this->node($link, $this->branchesOf($link, $next));
            if (null === $next) {
                return $line;
            }
            $this->placed[$next->number] = true;
            $link = $next;
        }
    }

    /**
     * The change the line takes above a change, see ChainTree. A closed one on an older patch set ends the line.
     */
    private function next(ChainLink $link): ?ChainLink
    {
        $children = array_filter(
            $this->children[$link->number] ?? [],
            fn (ChainLink $child): bool => !isset($this->placed[$child->number]),
        );
        usort($children, fn (ChainLink $a, ChainLink $b): int => $this->rank($b, $link) <=> $this->rank($a, $link));
        $next = $children[0] ?? null;
        // A closed change on an older patch set is a dead end beside the line, not its top
        if (null !== $next && $next->isClosed() && $next->parentPatchSet !== $link->currentPatchSet) {
            return null;
        }

        return $next;
    }

    /**
     * @return array{bool, bool, int, int} the higher, the rather the line takes the change
     */
    private function rank(ChainLink $child, ChainLink $parent): array
    {
        return [
            $child->parentPatchSet === $parent->currentPatchSet,
            !$child->isClosed(),
            $this->size($child, []),
            -$child->number,
        ];
    }

    /**
     * The number of changes on a change, the change included.
     *
     * @param array<int, true> $seen
     */
    private function size(ChainLink $link, array $seen): int
    {
        $seen[$link->number] = true;
        $size = 1;
        foreach ($this->children[$link->number] ?? [] as $child) {
            if (!isset($seen[$child->number])) {
                $size += $this->size($child, $seen);
            }
        }

        return $size;
    }

    /**
     * The branches on a change: the changes based on it the line does not take, the one with most changes first.
     *
     * @return list<ChainBranch>
     */
    private function branchesOf(ChainLink $link, ?ChainLink $taken): array
    {
        $branches = [];
        foreach ($this->children[$link->number] ?? [] as $child) {
            if ($child->number !== $taken?->number && !isset($this->placed[$child->number])) {
                $branches[] = new ChainBranch(array_reverse($this->lineUp($child)));
            }
        }
        usort($branches, static fn (ChainBranch $a, ChainBranch $b): int => $b->size() <=> $a->size());

        return $branches;
    }

    /**
     * @param list<ChainBranch> $branches
     */
    private function node(ChainLink $link, array $branches): ChainNode
    {
        $parent = $this->hasParentInChain($link) ? $this->links[(int) $link->parentNumber] : null;

        return new ChainNode($link, $parent, $branches);
    }

    private function hasParentInChain(ChainLink $link): bool
    {
        return null !== $link->parentNumber && isset($this->links[$link->parentNumber]);
    }
}
