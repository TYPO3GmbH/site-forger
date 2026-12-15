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
 * The relation chain of a change as a tree, from the parent of each change, see GerritChangeImporter::chainOf().
 * Gerrit lists the chain as one line. A chain forks, though: two changes may be based on the same one, often one of
 * them on an older patch set.
 *
 * The main line runs from the base of the chain through the change of the page to the top. Above the change, each
 * step takes the change based on the current patch set first, then an open one, then the one with the most changes
 * on it. A closed change on an older patch set ends the line. The other changes based on a change of a line start a
 * branch there. Below the change, Gerrit names only the changes it is based on: that part is one line.
 */
final readonly class ChainTree
{
    /**
     * @param list<ChainNode>   $above  the main line above the change, the top first
     * @param list<ChainNode>   $below  the main line below the change, the nearest first
     * @param list<ChainBranch> $others the lines based on a change the chain does not name, if Gerrit names any
     */
    public function __construct(
        public array $above,
        public ChainNode $current,
        public array $below,
        public array $others,
    ) {
    }

    /**
     * The tree of the chain of a change, null when the chain does not tell the parents: the import before
     * ImportSchema::REVIEW 8 did not keep them.
     *
     * @param list<ChainLink> $chain
     */
    public static function of(array $chain, int $number): ?self
    {
        $links = [];
        foreach ($chain as $link) {
            if (!$link->knowsParent) {
                return null;
            }
            $links[$link->number] = $link;
        }
        if (!isset($links[$number])) {
            return null;
        }

        return new ChainTreeBuilder($links)->build($number);
    }
}
